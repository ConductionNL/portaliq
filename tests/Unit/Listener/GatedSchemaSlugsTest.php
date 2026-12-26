<?php

/**
 * Portaliq Gated Schema Slugs Test
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Listener
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Listener;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalAdminGrantsInterface;
use OCA\Portaliq\Listener\GatedSchemaSlugs;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * The slug of a row's schema when the portal admin write gate checks that
 * schema: built once from the app's own schemas, never from another app's,
 * and not cached when the lookup fails.
 *
 * @covers \OCA\Portaliq\Listener\GatedSchemaSlugs
 * @uses   \OCA\Portaliq\Listener\SchemaIdMemo
 *
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/specs/portal-tenancy/spec.md
 */
class GatedSchemaSlugsTest extends TestCase {

	private function schema(string $id, string $application = '', string $slug = ''): object {
		return new class($id, $application, $slug) {
			public function __construct(private string $id, private string $application, private string $slug) {
			}

			public function getId(): string {
				return $this->id;
			}

			public function getApplication(): string {
				return $this->application;
			}

			public function getSlug(): string {
				return $this->slug;
			}
		};
	}

	/**
	 * A mapper that knows the gated slugs as schemas 100, 101, ... and a foreign schema 900.
	 */
	private function mapper(): object {
		$gated = array_keys(PortalAdminGrantsInterface::GATED);
		$ids   = [];
		foreach ($gated as $index => $slug) {
			$ids[$slug] = (string)(100 + $index);
		}

		return new class($ids, $this) {
			public int $lookups = 0;

			public function __construct(public array $ids, private GatedSchemaSlugsTest $test) {
			}

			public function find(string $id, array $extend, bool $a, bool $b): object {
				if ($id === '900') {
					return $this->test->foreign();
				}

				throw new RuntimeException('not found');
			}

			public function findByApplicationAndSlug(string $slug, string $application): ?object {
				$this->lookups++;
				if (($this->ids[$slug] ?? null) === null) {
					return null;
				}

				return $this->test->made($this->ids[$slug]);
			}
		};
	}

	public function foreign(): object {
		return $this->schema('900', 'someotherapp', 'case');
	}

	public function made(string $id): object {
		return $this->schema($id, AppIdentity::APP_ID, 'x');
	}

	private function entity(string $schemaId): object {
		return new class($schemaId) {
			public function __construct(private string $schemaId) {
			}

			public function getSchema(): string {
				return $this->schemaId;
			}
		};
	}

	private function slugs(object $mapper, ?LoggerInterface $logger = null): GatedSchemaSlugs {
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($mapper);

		return new GatedSchemaSlugs($container, ($logger ?? $this->createMock(LoggerInterface::class)));
	}

	public function testAGatedSchemaAnswersItsSlugAndTheMapIsBuiltOnce(): void {
		$mapper    = $this->mapper();
		$fetched   = 0;
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturnCallback(function () use (&$fetched, $mapper): object {
			$fetched++;
			return $mapper;
		});
		$slugs = new GatedSchemaSlugs($container, $this->createMock(LoggerInterface::class));
		$first = array_key_first(PortalAdminGrantsInterface::GATED);

		$this->assertSame($first, $slugs->slugOf($this->entity('100')));
		$this->assertNull($slugs->slugOf($this->entity('555')), 'a schema that is not gated');
		$this->assertSame($first, $slugs->slugOf($this->entity('100')));
		$this->assertSame(1, $fetched, 'the map is built once, not on every write');
	}//end testAGatedSchemaAnswersItsSlugAndTheMapIsBuiltOnce()

	public function testAnotherAppsSchemaIsNoneOfTheGatedOnes(): void {
		$mapper = $this->mapper();

		$this->assertNull($this->slugs($mapper)->slugOf($this->entity('900')));
		$this->assertSame(0, $mapper->lookups, 'the map is then built by a later write that needs it');
	}//end testAnotherAppsSchemaIsNoneOfTheGatedOnes()

	public function testASchemaTheMapperDoesNotKnowIsLeftOutOfTheMap(): void {
		$mapper = $this->mapper();
		$gated  = array_keys(PortalAdminGrantsInterface::GATED);
		unset($mapper->ids[$gated[0]]);
		$slugs = $this->slugs($mapper);

		$this->assertNull($slugs->slugOf($this->entity('100')));
		$this->assertSame($gated[1], $slugs->slugOf($this->entity('101')));
	}//end testASchemaTheMapperDoesNotKnowIsLeftOutOfTheMap()

	public function testAFailedLookupIsLoggedAndNotCached(): void {
		$logger = $this->createMock(LoggerInterface::class);
		$logger->expects($this->once())->method('warning');
		$container = $this->createMock(ContainerInterface::class);
		$mapper    = $this->mapper();
		$calls     = 0;
		$container->method('get')->willReturnCallback(function () use (&$calls, $mapper): object {
			$calls++;
			if ($calls === 1) {
				throw new RuntimeException('no mapper yet');
			}

			return $mapper;
		});
		$slugs = new GatedSchemaSlugs($container, $logger);

		$this->assertNull($slugs->slugOf($this->entity('100')));
		$this->assertSame(array_key_first(PortalAdminGrantsInterface::GATED), $slugs->slugOf($this->entity('100')), 'the next write asks again');
	}//end testAFailedLookupIsLoggedAndNotCached()
}//end class
