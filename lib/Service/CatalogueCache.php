<?php

/**
 * Portaliq Catalogue Cache (portal-public-catalogue)
 *
 * Keeps a portal's gathered public catalogue for five minutes, once per
 * language: the apps word their items' kinds, facets and meta lines in the
 * request's language, so a Dutch visitor and an English one never share an
 * entry.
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
 * @spec openspec/changes/archive/2026-11-29-portal-public-catalogue/tasks.md#T5
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCP\ICacheFactory;
use OCP\L10N\IFactory;
use Throwable;

/**
 * One cache entry per portal and language for the public catalogue.
 *
 * @spec openspec/changes/archive/2026-11-29-portal-public-catalogue/tasks.md#T5
 */
class CatalogueCache {

	/**
	 * How long the gathered items are kept, in seconds.
	 */
	private const TTL = 300;

	/**
	 * Constructor.
	 *
	 * @param ICacheFactory $caches The distributed cache.
	 * @param IFactory      $l10n   Resolves the request's language.
	 */
	public function __construct(
		private readonly ICacheFactory $caches,
		private readonly IFactory $l10n,
	) {
	}//end __construct()

	/**
	 * The items kept for this portal in the request's language.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return array<int, array<string, mixed>>|null Null when nothing is kept or the cache is unavailable.
	 *
	 * @spec openspec/changes/archive/2026-11-29-portal-public-catalogue/tasks.md#T5
	 */
	public function get(string $portal): ?array {
		try {
			$cached = $this->caches->createDistributed('portaliq-catalogue')->get($this->key(portal: $portal));
		} catch (Throwable $e) {
			return null;
		}

		if (is_array($cached) === true) {
			return $cached;
		}

		return null;
	}//end get()

	/**
	 * Keep the items for this portal in the request's language.
	 *
	 * @param string                           $portal The portal slug.
	 * @param array<int, array<string, mixed>> $items  The gathered items.
	 *
	 * @return void
	 *
	 * @throws Throwable When the cache cannot hold the items; the caller logs it.
	 *
	 * @spec openspec/changes/archive/2026-11-29-portal-public-catalogue/tasks.md#T5
	 */
	public function set(string $portal, array $items): void {
		$this->caches->createDistributed('portaliq-catalogue')->set($this->key(portal: $portal), $items, self::TTL);
	}//end set()

	/**
	 * The entry's key: the portal and the request's language.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-11-29-portal-public-catalogue/tasks.md#T5
	 */
	private function key(string $portal): string {
		$language = '';
		try {
			$language = $this->l10n->findLanguage();
		} catch (Throwable $e) {
			$language = '';
		}

		return md5($portal.'|'.$language);
	}//end key()
}//end class
