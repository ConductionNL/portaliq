<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CatalogueCache;
use OCP\ICache;
use OCP\ICacheFactory;
use OCP\L10N\IFactory;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * @covers \OCA\Portaliq\Service\CatalogueCache
 */
class CatalogueCacheTest extends TestCase {
	public function testAnUnavailableCacheGivesNull(): void {
		$caches = $this->createMock(ICacheFactory::class);
		$caches->method('createDistributed')->willThrowException(new RuntimeException('no cache'));

		$cache = new CatalogueCache(caches: $caches, l10n: $this->createMock(IFactory::class));
		$this->assertNull($cache->get('zuid'));
	}

	public function testALanguageThatCannotBeFoundKeysOnThePortalAlone(): void {
		$store = $this->createMock(ICache::class);
		$store->expects($this->once())->method('get')->with(md5('zuid|'))->willReturn([['id' => 1]]);
		$store->expects($this->once())->method('set')->with(md5('zuid|'), [['id' => 2]], $this->callback(static fn (mixed $value): bool => is_int($value)));
		$caches = $this->createMock(ICacheFactory::class);
		$caches->method('createDistributed')->with('portaliq-catalogue')->willReturn($store);
		$l10n = $this->createMock(IFactory::class);
		$l10n->method('findLanguage')->willThrowException(new RuntimeException('no request'));

		$cache = new CatalogueCache(caches: $caches, l10n: $l10n);
		$this->assertSame([['id' => 1]], $cache->get('zuid'));
		$cache->set('zuid', [['id' => 2]]);
	}

	public function testANonArrayEntryIsNull(): void {
		$store = $this->createMock(ICache::class);
		$store->method('get')->with(md5('zuid|nl'))->willReturn('stale');
		$caches = $this->createMock(ICacheFactory::class);
		$caches->method('createDistributed')->willReturn($store);
		$l10n = $this->createMock(IFactory::class);
		$l10n->method('findLanguage')->willReturn('nl');

		$cache = new CatalogueCache(caches: $caches, l10n: $l10n);
		$this->assertNull($cache->get('zuid'));
	}
}
