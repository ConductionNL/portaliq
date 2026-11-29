<?php

/**
 * Only a schema whose own create rule names app:portaliq is closed in the
 * portal's sense, and its write runs for the organisation of the portal the
 * submit came through.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Intake
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Intake;

use OCA\Portaliq\Kernel\Contracts\PublishedPortalsInterface;
use OCA\Portaliq\Service\Intake\ClosedDestinationWrite;
use OCA\Portaliq\Service\PortalOrganisationConfigService;
use OCA\Portaliq\Service\Tenancy\CannotActAsApp;
use OCA\Portaliq\Service\Tenancy\PortalTenantContext;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\Intake\ClosedDestinationWrite
 * @uses   \OCA\Portaliq\Service\Tenancy\PortalTenantContext
 * @uses   \OCA\Portaliq\Service\ObjectServiceLookup
 */
class ClosedDestinationWriteTest extends TestCase {

	/**
	 * A schema entity carrying this authorization block.
	 *
	 * @param mixed $authorization The block.
	 *
	 * @return object
	 */
	public static function schema(mixed $authorization): object {
		return new class($authorization) {
			public function __construct(private mixed $authorization) {
			}

			public function getAuthorization(): mixed {
				return $this->authorization;
			}
		};
	}//end schema()

	/**
	 * A schema entity that answers getAuthorization() through a magic
	 * getter, as OpenRegister's Schema entity does (no declared method).
	 *
	 * @param mixed $authorization The block.
	 *
	 * @return object
	 */
	public static function magicSchema(mixed $authorization): object {
		return new class($authorization) {
			/**
			 * @param mixed $authorization The block.
			 */
			public function __construct(private mixed $authorization) {
			}

			/**
			 * Answer getAuthorization() as an entity's magic getter does.
			 *
			 * @param string            $name      The method called.
			 * @param array<int, mixed> $arguments Its arguments.
			 *
			 * @return mixed
			 */
			public function __call(string $name, array $arguments): mixed {
				if ($name === 'getAuthorization') {
					return $this->authorization;
				}

				throw new \BadFunctionCallException($name);
			}
		};
	}//end magicSchema()

	/**
	 * @return array<string, array{0: object|null, 1: bool}>
	 */
	public static function schemas(): array {
		return [
			'create names the app' => [self::schema(['create' => ['app:portaliq']]), true],
			'create names the app as a rule group' => [self::schema(['create' => [['group' => 'app:portaliq', 'match' => ['kind' => 'x']]], 'read' => ['staff']]), true],
			'another app' => [self::schema(['create' => ['app:shillinq']]), false],
			'create admits public' => [self::schema(['create' => ['public', 'app:portaliq']]), false],
			'public opt-in' => [self::schema(['public' => true, 'create' => ['app:portaliq']]), false],
			'no create rule' => [self::schema(['read' => ['app:portaliq']]), false],
			'empty create rule' => [self::schema(['create' => []]), false],
			'no block' => [self::schema(null), false],
			'create names the app, magic getter' => [self::magicSchema(authorization: ['create' => ['dossiq-medewerkers', 'app:portaliq']]), true],
			'another app, magic getter' => [self::magicSchema(authorization: ['create' => ['dossiq-medewerkers']]), false],
			'no accessor' => [new \stdClass(), false],
			'no schema' => [null, false],
		];
	}//end schemas()

	/**
	 * @dataProvider schemas
	 */
	public function testOnlyACreateRuleNamingPortaliqGrantsIt(?object $schema, bool $grants): void {
		$this->assertSame($grants, $this->write(objectService: self::objectService())->grants(schema: $schema));
	}//end testOnlyACreateRuleNamingPortaliqGrantsIt()

	public function testTheWriteRunsForThePortalsOrganisationAsPortaliq(): void {
		$objectService = self::objectService();
		$write         = $this->write(objectService: $objectService);

		$this->assertTrue($write->available());
		$this->assertSame('done', $write->run(portal: 'zuid', operation: static fn (): string => 'done'));
		$this->assertSame([['portaliq', 'uuid-zuid']], $objectService->calls);
	}//end testTheWriteRunsForThePortalsOrganisationAsPortaliq()

	public function testAPortalWithoutAnOrganisationRunsNothing(): void {
		$objectService = self::objectService();
		$write         = $this->write(objectService: $objectService);

		foreach (['bare', 'unknown', ''] as $portal) {
			try {
				$write->run(portal: $portal, operation: static fn (): string => 'done');
				$this->fail('expected CannotActAsApp for "' . $portal . '"');
			} catch (CannotActAsApp) {
				$this->assertSame([], $objectService->calls);
			}
		}
	}//end testAPortalWithoutAnOrganisationRunsNothing()

	/**
	 * An object service with OpenRegister's app-acting run.
	 *
	 * @return object
	 */
	private static function objectService(): object {
		return new class {
			public array $calls = [];

			public function runForOrganisationAsApp(string $appId, string $organisationUuid, callable $operation): mixed {
				$this->calls[] = [$appId, $organisationUuid];
				return $operation();
			}
		};
	}//end objectService()

	/**
	 * The writer over two portals: `zuid` of organisation `zuid-org`, `bare` of none.
	 *
	 * @param object $objectService The object service.
	 *
	 * @return ClosedDestinationWrite
	 */
	private function write(object $objectService): ClosedDestinationWrite {
		$organisations = $this->createMock(originalClassName: PortalOrganisationConfigService::class);
		$organisations->method('findOrganisationBySlug')->willReturnCallback(
			static fn (string $slug): ?array => ['zuid-org' => ['uuid' => 'uuid-zuid']][$slug] ?? null
		);
		$container = $this->createMock(originalClassName: ContainerInterface::class);
		$container->method('get')->willReturnCallback(
			static fn (string $id): object => match ($id) {
				'OCA\\OpenRegister\\Service\\ObjectService' => $objectService,
				PortalOrganisationConfigService::class => $organisations,
				default => throw new RuntimeException('no service: ' . $id),
			}
		);
		$portals = $this->createMock(originalClassName: PublishedPortalsInterface::class);
		$portals->method('allPublishedPortals')->willReturn([
			['slug' => 'zuid', 'organisation' => ' zuid-org '],
			['slug' => 'bare'],
			'not-a-portal',
		]);

		return new ClosedDestinationWrite(tenant: new PortalTenantContext(container: $container, logger: new NullLogger()), portals: $portals);
	}//end write()
}//end class
