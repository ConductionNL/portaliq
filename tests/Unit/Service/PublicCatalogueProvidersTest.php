<?php

/**
 * Unit tests for PublicCatalogue's provider calls
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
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
 * @spec openspec/specs/portal-public-catalogue/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Kernel\Contracts\PortalProviderLocatorInterface;
use OCA\Portaliq\Kernel\Contracts\PublicDetailShapeInterface;
use OCA\Portaliq\Kernel\Contracts\PublicIndexKindsInterface;
use OCA\Portaliq\Service\CatalogueCache;
use OCA\Portaliq\Service\PublicCatalogue;
use OCA\Portaliq\Service\PublicNewsReader;
use OCP\App\IAppManager;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use RuntimeException;

/**
 * A provider that fails or offers nothing adds nothing; a cache that fails
 * still answers; the kinds, visitor values and detail go through the shapes.
 *
 * @covers \OCA\Portaliq\Service\PublicCatalogue
 * @uses   \OCA\Portaliq\Contribution\PublicIndexItems
 *
 * @spec openspec/specs/portal-public-catalogue/spec.md
 */
class PublicCatalogueProvidersTest extends TestCase {

	/**
	 * The logger.
	 *
	 * @var LoggerInterface&MockObject
	 */
	private LoggerInterface $logger;

	/**
	 * The kinds shape.
	 *
	 * @var PublicIndexKindsInterface&MockObject
	 */
	private PublicIndexKindsInterface $kinds;

	/**
	 * The detail shape.
	 *
	 * @var PublicDetailShapeInterface&MockObject
	 */
	private PublicDetailShapeInterface $detail;

	/**
	 * The cache.
	 *
	 * @var CatalogueCache&MockObject
	 */
	private CatalogueCache $cache;

	/**
	 * Build the shared mocks.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->kinds  = $this->createMock(PublicIndexKindsInterface::class);
		$this->detail = $this->createMock(PublicDetailShapeInterface::class);
		$this->cache  = $this->createMock(CatalogueCache::class);
	}//end setUp()

	/**
	 * A provider that throws from every method.
	 *
	 * @return object
	 */
	private static function failing(): object {
		return new class {
			/**
			 * Fails.
			 *
			 * @return mixed
			 */
			public function getPublicIndex(string $portal): mixed {
				throw new RuntimeException('index down');
			}

			/**
			 * Fails.
			 *
			 * @return mixed
			 */
			public function getPublicIndexKinds(string $portal): mixed {
				throw new RuntimeException('kinds down');
			}

			/**
			 * Fails.
			 *
			 * @return mixed
			 */
			public function getPublicIndexVisitor(string $portal, array $subject): mixed {
				throw new RuntimeException('visitor down');
			}

			/**
			 * Fails.
			 *
			 * @return mixed
			 */
			public function getPublicDetail(string $portal, string $id): mixed {
				throw new RuntimeException('detail down');
			}
		};
	}//end failing()

	/**
	 * A provider that answers every method.
	 *
	 * @return object
	 */
	private static function answering(): object {
		return new class {
			/**
			 * The calls made.
			 *
			 * @var array<int, array<int, mixed>>
			 */
			public array $calls = [];

			/**
			 * Kinds.
			 *
			 * @return mixed
			 */
			public function getPublicIndexKinds(string $portal): mixed {
				return ['kinds-of-' . $portal];
			}

			/**
			 * Visitor.
			 *
			 * @return mixed
			 */
			public function getPublicIndexVisitor(string $portal, array $subject): mixed {
				$this->calls[] = [$portal, $subject];
				return ['visitor'];
			}

			/**
			 * Detail.
			 *
			 * @return mixed
			 */
			public function getPublicDetail(string $portal, string $id): mixed {
				return ['detail-of' => $id];
			}
		};
	}//end answering()

	/**
	 * The catalogue over the given apps and providers.
	 *
	 * @param array<string, object|null> $providers App id to provider.
	 * @param array<int, array>          $news      The news rows.
	 *
	 * @return PublicCatalogue
	 */
	private function catalogue(array $providers, array $news=[]): PublicCatalogue {
		$apps = $this->createMock(IAppManager::class);
		$apps->method('getInstalledApps')->willReturn(array_keys($providers));
		$locator = $this->createMock(PortalProviderLocatorInterface::class);
		$locator->method('locate')->willReturnCallback(fn (string $appId): ?object => $providers[$appId] ?? null);
		$reader = $this->createMock(PublicNewsReader::class);
		$reader->method('allFor')->willReturn($news);

		return new PublicCatalogue(
			apps: $apps,
			locator: $locator,
			news: $reader,
			cache: $this->cache,
			logger: $this->logger,
			publicDetailShape: $this->detail,
			publicIndexKinds: $this->kinds,
		);
	}//end catalogue()

	/**
	 * Untitled news is skipped, a failing index is logged, a failing cache still answers.
	 *
	 * @return void
	 */
	public function testFailuresAddNothingAndTheCacheIsOptional(): void {
		$this->cache->method('get')->willReturn(null);
		$this->cache->method('set')->willThrowException(new RuntimeException('cache full'));
		$this->logger->expects($this->once())->method('warning')
			->with('Portaliq: public index failed', ['app' => 'broken', 'reason' => 'index down']);
		$this->logger->expects($this->once())->method('debug')
			->with('Portaliq: catalogue not cached', ['reason' => 'cache full']);

		$items = $this->catalogue(
			providers: ['broken' => self::failing(), 'absent' => null, 'plain' => new \stdClass()],
			news: [['id' => '', 'title' => 'No id'], ['id' => 'n1', 'title' => '  '], ['id' => 'n2', 'title' => 'Kept']]
		)->itemsFor(portal: 'p');

		$this->assertSame([['id' => 'news:n2', 'newsId' => 'n2', 'type' => 'news', 'kind' => '', 'title' => 'Kept']], $items);
	}//end testFailuresAddNothingAndTheCacheIsOptional()

	/**
	 * Kinds skip absent and failing providers and shape the rest.
	 *
	 * @return void
	 */
	public function testKindsSkipFailingProviders(): void {
		$this->logger->expects($this->once())->method('warning')
			->with('Portaliq: public index kinds failed', ['app' => 'broken', 'reason' => 'kinds down']);
		$this->kinds->expects($this->once())->method('kinds')->with('good', ['kinds-of-p'])->willReturn([['kind' => 'course']]);

		$out = $this->catalogue(providers: ['broken' => self::failing(), 'absent' => null, 'good' => self::answering()])->kindsFor(portal: 'p');
		$this->assertSame([['kind' => 'course']], $out);
	}//end testKindsSkipFailingProviders()

	/**
	 * Visitor values: unknown app, no method and failure answer nothing; else shaped.
	 *
	 * @return void
	 */
	public function testVisitorValues(): void {
		$good      = self::answering();
		$catalogue = $this->catalogue(providers: ['broken' => self::failing(), 'plain' => new \stdClass(), 'good' => $good]);
		$this->logger->expects($this->once())->method('warning')
			->with('Portaliq: public index visitor failed', ['app' => 'broken', 'reason' => 'visitor down']);
		$this->kinds->expects($this->once())->method('visitorValues')->with(['visitor'])->willReturn(['School' => ['s1']]);

		$this->assertSame([], $catalogue->visitorValuesFor(portal: 'p', appId: 'missing', subject: []));
		$this->assertSame([], $catalogue->visitorValuesFor(portal: 'p', appId: 'plain', subject: []));
		$this->assertSame([], $catalogue->visitorValuesFor(portal: 'p', appId: 'broken', subject: []));
		$this->assertSame(['School' => ['s1']], $catalogue->visitorValuesFor(portal: 'p', appId: 'good', subject: ['sub' => 'x']));
		$this->assertSame([['p', ['sub' => 'x']]], $good->calls);
	}//end testVisitorValues()

	/**
	 * The detail of an indexed item: refused when malformed, unknown, without provider or failing.
	 *
	 * @return void
	 */
	public function testDetailFor(): void {
		$item = ['id' => 'good:c1', 'type' => 'course', 'slug' => 'c-one'];
		$this->cache->method('get')->willReturn([
			$item,
			['id' => 'broken:b1', 'type' => 'course', 'slug' => 'b-one'],
			['id' => 'gone:g1', 'type' => 'course', 'slug' => 'g-one'],
		]);
		$this->logger->expects($this->once())->method('warning')
			->with('Portaliq: public detail failed', ['app' => 'broken', 'reason' => 'detail down']);
		$this->detail->expects($this->once())->method('detail')->with(['detail-of' => 'c1'])->willReturn(['body' => 'B']);

		$catalogue = $this->catalogue(providers: ['broken' => self::failing(), 'good' => self::answering()]);
		$this->assertNull($catalogue->detailFor(portal: 'p', appId: 'good', kind: 'course', slug: ''));
		$this->assertNull($catalogue->detailFor(portal: 'p', appId: 'Bad App', kind: 'course', slug: 'c-one'));
		$this->assertNull($catalogue->detailFor(portal: 'p', appId: 'good', kind: 'event', slug: 'c-one'));
		$this->assertNull($catalogue->detailFor(portal: 'p', appId: 'gone', kind: 'course', slug: 'g-one'));
		$this->assertNull($catalogue->detailFor(portal: 'p', appId: 'broken', kind: 'course', slug: 'b-one'));
		$this->assertSame(['item' => $item, 'detail' => ['body' => 'B']], $catalogue->detailFor(portal: 'p', appId: 'good', kind: 'course', slug: 'c-one'));
	}//end testDetailFor()
}//end class
