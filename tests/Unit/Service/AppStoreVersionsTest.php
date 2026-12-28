<?php

/**
 * Tests for AppStoreVersions, AppStoreLines and CollectionAppStoreKey
 * (client-environment-status REQ-CES-005).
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Contribution\CollectionAppStoreKey;
use OCA\Portaliq\Service\AppStoreLines;
use OCA\Portaliq\Service\AppStoreVersions;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\ICache;
use OCP\ICacheFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use RuntimeException;

class AppStoreVersionsTest extends TestCase {

	private const CATALOGUE = [
		['id' => 'dossiq', 'releases' => [['version' => '2.4.1'], ['version' => '2.5.0'], ['version' => '2.6.0-beta.1'], ['version' => '2.7.0', 'isNightly' => true]]],
		['id' => 'pipelinq', 'releases' => [['version' => '1.6.0']]],
		['releases' => [['version' => '9.9.9']]],
	];

	private const COLLECTION = ['appStore' => ['field' => 'apps', 'platformField' => 'nextcloudVersion', 'idKey' => 'appId', 'installedKey' => 'installedVersion']];

	public function testTheNewestStableReleasePerApp(): void {
		$this->assertSame(expected: ['dossiq' => '2.5.0', 'pipelinq' => '1.6.0'], actual: AppStoreVersions::newestOf(apps: self::CATALOGUE));
	}//end testTheNewestStableReleasePerApp()

	public function testAReleaseThatIsNotAnArrayIsSkipped(): void {
		$apps = [['id' => 'dossiq', 'releases' => ['2.9.0', null, ['version' => '2.5.0']]]];

		$this->assertSame(expected: ['dossiq' => '2.5.0'], actual: AppStoreVersions::newestOf(apps: $apps));
	}//end testAReleaseThatIsNotAnArrayIsSkipped()

	public function testThePlatformIsTheMajorVersion(): void {
		$this->assertSame(expected: '33.0.0', actual: AppStoreVersions::platform(version: '33.0.1'));
		$this->assertSame(expected: '35.0.0', actual: AppStoreVersions::platform(version: ' 35 '));
		$this->assertNull(actual: AppStoreVersions::platform(version: ''));
		$this->assertNull(actual: AppStoreVersions::platform(version: '33.0.1/../x'));
	}//end testThePlatformIsTheMajorVersion()

	public function testOneReadIsKeptAndServedFromTheCache(): void {
		$cache    = $this->memoryCache();
		$requests = [];
		$store    = new AppStoreVersions(clients: $this->clientAnswering(body: json_encode(self::CATALOGUE), requests: $requests), caches: $this->factory(cache: $cache), logger: new NullLogger());

		$this->assertSame(expected: '2.5.0', actual: $store->newest(nextcloudVersion: '33.0.1')['dossiq']);
		$this->assertSame(expected: '1.6.0', actual: $store->newest(nextcloudVersion: '33.0.2')['pipelinq']);
		$this->assertSame(expected: ['https://apps.nextcloud.com/api/v1/platform/33.0.0/apps.json'], actual: $requests);
	}//end testOneReadIsKeptAndServedFromTheCache()

	public function testAStoreThatDoesNotAnswerIsNullAndRemembered(): void {
		$cache    = $this->memoryCache();
		$requests = [];
		$store    = new AppStoreVersions(clients: $this->clientAnswering(body: null, requests: $requests), caches: $this->factory(cache: $cache), logger: new NullLogger());

		$this->assertNull(actual: $store->newest(nextcloudVersion: '33.0.1'));
		$this->assertNull(actual: $store->newest(nextcloudVersion: '33.0.1'));
		$this->assertCount(expectedCount: 1, haystack: $requests);
		$this->assertNull(actual: $store->newest(nextcloudVersion: 'unknown'));
	}//end testAStoreThatDoesNotAnswerIsNullAndRemembered()

	public function testEachInstalledAppIsMarkedAgainstTheStore(): void {
		$config = self::COLLECTION['appStore'];

		$this->assertSame(
			expected: ['appId' => 'dossiq', 'installedVersion' => '2.4.1', 'availableVersion' => '2.5.0', 'availableVersionState' => 'update', 'updateVersion' => '2.5.0'],
			actual: AppStoreLines::withUpdateVersion(marked: AppStoreLines::marked(line: ['appId' => 'dossiq', 'installedVersion' => '2.4.1'], newest: ['dossiq' => '2.5.0'], config: $config))
		);
		$this->assertSame(expected: 'current', actual: AppStoreLines::withUpdateVersion(marked: AppStoreLines::marked(line: ['appId' => 'dossiq', 'installedVersion' => '2.5.0'], newest: ['dossiq' => '2.5.0'], config: $config))['availableVersionState']);
		$this->assertSame(expected: 'unknown', actual: AppStoreLines::withUpdateVersion(marked: AppStoreLines::marked(line: ['appId' => 'own'], newest: ['dossiq' => '2.5.0'], config: $config))['availableVersionState']);
		// A current app has nothing to update to, so its update version is empty.
		$this->assertNull(actual: AppStoreLines::withUpdateVersion(marked: AppStoreLines::marked(line: ['appId' => 'dossiq', 'installedVersion' => '2.5.0'], newest: ['dossiq' => '2.5.0'], config: $config))['updateVersion']);

		$unreadable = AppStoreLines::withUpdateVersion(marked: AppStoreLines::marked(line: ['appId' => 'dossiq', 'installedVersion' => '2.4.1'], newest: null, config: $config));
		$this->assertSame(
			expected: 'https://apps.nextcloud.com/apps/dossiq/releases',
			actual: AppStoreLines::withReleaseNotes(marked: AppStoreLines::marked(line: ['appId' => 'dossiq', 'installedVersion' => '2.4.1'], newest: ['dossiq' => '2.5.0'], config: $config), config: $config)['releaseNotesUrl']
		);
		$this->assertArrayNotHasKey(key: 'releaseNotesUrl', array: AppStoreLines::withReleaseNotes(marked: AppStoreLines::marked(line: ['appId' => 'dossiq', 'installedVersion' => '2.5.0'], newest: ['dossiq' => '2.5.0'], config: $config), config: $config));
		$this->assertNull(actual: $unreadable['availableVersion']);
		$this->assertSame(expected: 'unreadable', actual: $unreadable['availableVersionState']);
		$this->assertNull(actual: $unreadable['updateVersion']);
		$this->assertSame(expected: '2.4.1', actual: $unreadable['installedVersion']);
	}//end testEachInstalledAppIsMarkedAgainstTheStore()

	public function testRowsAreMarkedOnlyWhenTheCollectionAsks(): void {
		$store = $this->createMock(AppStoreVersions::class);
		$store->method('newest')->willReturn(['dossiq' => '2.5.0']);
		$lines = new AppStoreLines(store: $store);
		$rows  = [['nextcloudVersion' => '33.0.1', 'apps' => [['appId' => 'dossiq', 'installedVersion' => '2.4.1'], 'x']], ['apps' => 'none']];

		$this->assertSame(expected: $rows, actual: $lines->enrich(collection: [], rows: $rows));
		$marked = $lines->enrich(collection: self::COLLECTION, rows: $rows);
		$this->assertSame(expected: 'update', actual: $marked[0]['apps'][0]['availableVersionState']);
		$this->assertSame(expected: 'x', actual: $marked[0]['apps'][1]);
		$this->assertSame(expected: 'none', actual: $marked[1]['apps']);
	}//end testRowsAreMarkedOnlyWhenTheCollectionAsks()

	public function testTheCollectionKeyNeedsAFieldAndAPlatformField(): void {
		$key = new CollectionAppStoreKey();

		$this->assertSame(
			expected: ['field' => 'apps', 'platformField' => 'nextcloudVersion', 'idKey' => 'appId', 'installedKey' => 'installedVersion'],
			actual: $key->normalise(collection: ['appStore' => ['field' => 'apps', 'platformField' => 'nextcloudVersion']])['appStore']
		);
		$this->assertArrayNotHasKey(key: 'appStore', array: $key->normalise(collection: ['appStore' => ['field' => 'apps']]));
		$this->assertArrayNotHasKey(key: 'appStore', array: $key->normalise(collection: ['appStore' => 'apps']));
		$this->assertArrayNotHasKey(key: 'appStore', array: $key->normalise(collection: ['appStore' => ['field' => 'a b', 'platformField' => 'v']]));
	}//end testTheCollectionKeyNeedsAFieldAndAPlatformField()

	/**
	 * @param string|null        $body     The catalogue, or null for a failure.
	 * @param array<int, string> $requests Collects each requested URL.
	 */
	private function clientAnswering(?string $body, array &$requests): IClientService {
		$client = $this->createMock(IClient::class);
		$client->method('get')->willReturnCallback(
			function (string $url) use ($body, &$requests): IResponse {
				$requests[] = $url;
				if ($body === null) {
					throw new RuntimeException('unreachable');
				}

				$response = $this->createMock(IResponse::class);
				$response->method('getBody')->willReturn($body);
				return $response;
			}
		);
		$service = $this->createMock(IClientService::class);
		$service->method('newClient')->willReturn($client);

		return $service;
	}//end clientAnswering()

	private function memoryCache(): ICache {
		$cache = $this->createMock(ICache::class);
		$kept  = [];
		$cache->method('get')->willReturnCallback(static function (string $key) use (&$kept): mixed {
			return ($kept[$key] ?? null);
		});
		$cache->method('set')->willReturnCallback(static function (string $key, mixed $value) use (&$kept): bool {
			$kept[$key] = $value;
			return true;
		});

		return $cache;
	}//end memoryCache()

	private function factory(ICache $cache): ICacheFactory {
		$factory = $this->createMock(ICacheFactory::class);
		$factory->method('createDistributed')->willReturn($cache);

		return $factory;
	}//end factory()
}//end class
