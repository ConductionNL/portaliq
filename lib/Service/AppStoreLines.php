<?php

/**
 * Portaliq AppStoreLines
 *
 * Adds the app store's newest version to each installed app a collection row
 * lists (`appStore` on the collection; client-environment-status
 * REQ-CES-005). Each line gets `availableVersion` and
 * `availableVersionState`: `current`, `update` (a newer release exists),
 * `unknown` (the app is not in the store) or `unreadable` (the store could
 * not be read; `availableVersion` is then null, never a guess).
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

use OCA\Portaliq\Contribution\CollectionAppStoreKey;

/**
 * Marks the installed apps of collection rows against the app store.
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
class AppStoreLines {

	/**
	 * Constructor.
	 *
	 * @param AppStoreVersions $store The app store reader.
	 */
	public function __construct(
		private readonly AppStoreVersions $store,
	) {
	}//end __construct()

	/**
	 * The rows, each listed app marked, when the collection declares `appStore`.
	 *
	 * @param array<string, mixed> $collection The normalised collection.
	 * @param array<int, mixed>    $rows       The rows the subject reads.
	 *
	 * @return array<int, mixed>
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
	 */
	public function enrich(array $collection, array $rows): array {
		$config = ($collection[CollectionAppStoreKey::KEY] ?? null);
		if (is_array($config) === false) {
			return $rows;
		}

		foreach ($rows as $index => $row) {
			if (is_array($row) === false || is_array($row[$config['field']] ?? null) === false) {
				continue;
			}

			$newest = $this->store->newest(nextcloudVersion: (string)($row[$config['platformField']] ?? ''));
			$rows[$index][$config['field']] = array_map(
				static function (mixed $line) use ($newest, $config): mixed {
					if (is_array($line) === false) {
						return $line;
					}

					return self::marked(line: $line, newest: $newest, config: $config);
				},
				$row[$config['field']]
			);
		}

		return $rows;
	}//end enrich()

	/**
	 * One installed app with the store's newest version and its state.
	 *
	 * @param array<string, mixed>       $line   The installed app.
	 * @param array<string, string>|null $newest The store's newest versions, or null when unreadable.
	 * @param array<string, string>      $config The collection's `appStore`.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
	 */
	public static function marked(array $line, ?array $newest, array $config): array {
		if ($newest === null) {
			return $line + ['availableVersion' => null, 'availableVersionState' => 'unreadable'];
		}

		$available = ($newest[(string)($line[$config['idKey']] ?? '')] ?? null);
		if ($available === null) {
			return $line + ['availableVersion' => null, 'availableVersionState' => 'unknown'];
		}

		return self::withAvailable(line: $line, available: $available, config: $config);
	}//end marked()

	/**
	 * An installed app marked with a store release: current, or an update with
	 * the page of its release notes.
	 *
	 * @param array<string, mixed>  $line      The installed app.
	 * @param string                $available The store's newest version.
	 * @param array<string, string> $config    The collection's `appStore`.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
	 */
	private static function withAvailable(array $line, string $available, array $config): array {
		$installed = (string)($line[$config['installedKey']] ?? '');
		$update    = ($installed !== '' && version_compare($available, $installed, '>') === true);
		$marked    = ($line + ['availableVersion' => $available, 'availableVersionState' => 'current']);
		if ($update === true) {
			$marked['availableVersionState'] = 'update';
			$marked['releaseNotesUrl'] = self::releaseNotesUrl(appId: (string)($line[$config['idKey']] ?? ''));
		}

		return $marked;
	}//end withAvailable()

	/**
	 * The app store page that lists an app's releases with their notes.
	 *
	 * @param string $appId The app id.
	 *
	 * @return string The address.
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
	 */
	private static function releaseNotesUrl(string $appId): string {
		return 'https://apps.nextcloud.com/apps/' . rawurlencode($appId) . '/releases';
	}//end releaseNotesUrl()
}//end class
