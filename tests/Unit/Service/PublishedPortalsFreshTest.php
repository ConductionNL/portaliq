<?php

/**
 * Unit test for PublishedPortals' fresh read.
 *
 * SPDX-License-Identifier: EUPL-1.2
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 *
 * @category  Test
 * @package   OCA\Portaliq
 * @author    Conduction <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://portaliq.conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalRegisterContext;
use OCA\Portaliq\Service\PublishedPortals;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * The published portals are read once per request, and read again when a
 * fresh list is asked for.
 */
#[CoversClass(PublishedPortals::class)]
class PublishedPortalsFreshTest extends TestCase {

	/**
	 * The cached list stays as first read; the fresh read sees a portal
	 * written since.
	 *
	 * @return void
	 */
	public function testAFreshReadSeesAPortalWrittenSince(): void {
		$store = new class {
			/**
			 * The rows the store holds.
			 *
			 * @var array<int, array<string, mixed>>
			 */
			public array $rows = [['slug' => 'a', 'status' => 'published']];

			/**
			 * How often the store was read.
			 *
			 * @var int
			 */
			public int $reads = 0;

			/**
			 * The published rows.
			 *
			 * @param array<string, mixed> $config        The query.
			 * @param bool                 $_rbac         Access rules.
			 * @param bool                 $_multitenancy Tenancy rules.
			 *
			 * @return array<int, array<string, mixed>>
			 */
			public function findAll(array $config = [], bool $_rbac = true, bool $_multitenancy = true): array {
				$this->reads++;

				return $this->rows;
			}
		};
		$container = $this->createMock(ContainerInterface::class);
		$container->method('get')->willReturn($store);
		$context = $this->createMock(PortalRegisterContext::class);
		$context->method('apply')->willReturn(true);
		$portals = new PublishedPortals($container, $this->createMock(LoggerInterface::class), $context);

		$this->assertSame(['a'], array_column($portals->allPublishedPortals(), 'slug'));
		$store->rows[] = ['slug' => 'b', 'status' => 'published'];
		$this->assertSame(['a'], array_column($portals->allPublishedPortals(), 'slug'), 'the list is read once');
		$this->assertSame(['a', 'b'], array_column($portals->freshPublishedPortals(), 'slug'));
		$this->assertSame(['a', 'b'], array_column($portals->allPublishedPortals(), 'slug'), 'the fresh list is the cached one now');
		$this->assertSame(2, $store->reads);
	}//end testAFreshReadSeesAPortalWrittenSince()
}//end class
