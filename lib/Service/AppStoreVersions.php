<?php

/**
 * Portaliq AppStoreVersions
 *
 * The newest release of each app in the Nextcloud app store for one Nextcloud
 * version (client-environment-status REQ-CES-005). The contributing app says
 * what is installed; the newest version always comes from the app store
 * itself, never from the contributing app.
 *
 * The store's catalogue for a platform is several megabytes, so only the map
 * of app id to newest stable version is kept, per major version, for six
 * hours. A failed read is remembered for five minutes and answers null: the
 * page then says the version cannot be read right now, and no row shows a
 * guess.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCP\Http\Client\IClientService;
use OCP\ICache;
use OCP\ICacheFactory;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads the newest app versions from the Nextcloud app store, cached.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
class AppStoreVersions {

	/**
	 * The store's catalogue for one platform version.
	 */
	private const CATALOGUE = 'https://apps.nextcloud.com/api/v1/platform/%s/apps.json';

	/**
	 * How long a good read and a failed read are kept, in seconds.
	 */
	private const KEEP_SECONDS = 21600;

	private const KEEP_FAILURE_SECONDS = 300;

	/**
	 * The cache, once asked for.
	 *
	 * @var ICache|null
	 */
	private ?ICache $cache = null;

	/**
	 * Constructor.
	 *
	 * @param IClientService $clients The HTTP client.
	 * @param ICacheFactory  $caches  Where the map is kept.
	 * @param LoggerInterface $logger Records a failed read.
	 */
	public function __construct(
		private readonly IClientService $clients,
		private readonly ICacheFactory $caches,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The newest stable version per app id for a Nextcloud version, or null
	 * when the store cannot be read.
	 *
	 * @param string $nextcloudVersion The environment's Nextcloud version, such as `33.0.1`.
	 *
	 * @return array<string, string>|null
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
	 */
	public function newest(string $nextcloudVersion): ?array {
		$platform = self::platform(version: $nextcloudVersion);
		if ($platform === null) {
			return null;
		}

		$key  = 'appstore-newest-' . $platform;
		$kept = $this->cache()->get($key);
		if (is_array($kept) === true) {
			if (($kept['failed'] ?? false) === true) {
				return null;
			}

			return (array)($kept['versions'] ?? []);
		}

		$versions = $this->read(platform: $platform);
		if ($versions === null) {
			$this->cache()->set($key, ['failed' => true], self::KEEP_FAILURE_SECONDS);
			return null;
		}

		$this->cache()->set($key, ['versions' => $versions], self::KEEP_SECONDS);
		return $versions;
	}//end newest()

	/**
	 * The store's newest stable version per app, read once from the store.
	 *
	 * @param string $platform The platform version, `33.0.0`.
	 *
	 * @return array<string, string>|null
	 */
	private function read(string $platform): ?array {
		try {
			$response = $this->clients->newClient()->get(sprintf(self::CATALOGUE, $platform), ['timeout' => 20]);
			$apps     = json_decode((string)$response->getBody(), true);
		} catch (Throwable $failure) {
			$this->logger->info('Portaliq could not read the app store', ['exception' => $failure]);
			return null;
		}

		if (is_array($apps) === false) {
			return null;
		}

		return self::newestOf(apps: $apps);
	}//end read()

	/**
	 * The newest stable release per app in a store catalogue.
	 *
	 * @param array<int, mixed> $apps The catalogue.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
	 */
	public static function newestOf(array $apps): array {
		$newest = [];
		foreach ($apps as $app) {
			$id = self::appId(app: $app);
			if ($id === null) {
				continue;
			}

			foreach ((array)($app['releases'] ?? []) as $release) {
				$newest = self::withRelease(newest: $newest, id: $id, release: $release);
			}
		}

		return $newest;
	}//end newestOf()

	/**
	 * The id of an app entry, or null when it has none.
	 *
	 * @param mixed $app The app entry.
	 *
	 * @return string|null The id, or null.
	 */
	private static function appId(mixed $app): ?string {
		$id = null;
		if (is_array($app) === true) {
			$id = ($app['id'] ?? null);
		}

		if (is_string($id) === false || $id === '') {
			return null;
		}

		return $id;
	}//end appId()

	/**
	 * The newest-versions map, with the release counted when it is a newer stable version of the app.
	 *
	 * @param array<string, string> $newest  The newest versions so far.
	 * @param string                $id      The app id.
	 * @param mixed                 $release The release entry.
	 *
	 * @return array<string, string> The newest versions.
	 */
	private static function withRelease(array $newest, string $id, mixed $release): array {
		$version = self::stableVersion(release: $release);
		if ($version !== null && (isset($newest[$id]) === false || version_compare($version, $newest[$id], '>') === true)) {
			$newest[$id] = $version;
		}

		return $newest;
	}//end withRelease()

	/**
	 * A release's version when it is a stable one, null for a nightly, a
	 * pre-release or a release without a version.
	 *
	 * @param mixed $release The catalogue release.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
	 */
	private static function stableVersion(mixed $release): ?string {
		if (is_array($release) === false) {
			return null;
		}

		$version = ($release['version'] ?? null);
		if (is_string($version) === false || ($release['isNightly'] ?? false) === true || str_contains($version, '-') === true) {
			return null;
		}

		return $version;
	}//end stableVersion()

	/**
	 * The platform the store files a Nextcloud version under: its major with
	 * `.0.0`, or null when the version is not one.
	 *
	 * @param string $version The Nextcloud version.
	 *
	 * @return string|null
	 */
	public static function platform(string $version): ?string {
		if (preg_match('/^(\d{2,3})(\.\d+){0,3}$/', trim($version), $match) !== 1) {
			return null;
		}

		return $match[1] . '.0.0';
	}//end platform()

	/**
	 * The cache, local when no distributed one is there.
	 *
	 * @return ICache
	 */
	private function cache(): ICache {
		if ($this->cache === null) {
			$this->cache = $this->caches->createDistributed('portaliq-appstore');
		}

		return $this->cache;
	}//end cache()
}//end class
