<?php

/**
 * Portaliq media library reader
 *
 * Reads a portal's published media items, and the published pages that use
 * one.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use OCA\Portaliq\Kernel\Contracts\MediaLibraryReaderInterface;
use OCA\Portaliq\Service\PortalRegisterContext;
use OCP\ICache;
use OCP\ICacheFactory;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The media library of ONE portal, read the way CmsReader reads content.
 *
 * Status and portal are filtered in the QUERY: a draft item never reaches
 * this process, so it answers exactly like an unknown id. The items are cached
 * in CmsReader's cache under the portal's prefix, so CmsReader::invalidate()
 * on a media write drops them with the rest of the portal's content.
 */
class MediaLibraryReader implements MediaLibraryReaderInterface {

	private const OBJECT_SERVICE = 'OCA\\OpenRegister\\Service\\ObjectService';

	private const TTL = 300;

	/**
	 * The shared CMS cache.
	 *
	 * @var ICache
	 */
	private readonly ICache $cache;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface    $container    For the lazy OpenRegister lookup.
	 * @param ICacheFactory         $cacheFactory Creates the distributed cache CmsReader uses.
	 * @param LoggerInterface       $logger       The logger.
	 * @param PortalRegisterContext $context      Points the shared ObjectService at this app's schemas.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		ICacheFactory $cacheFactory,
		private readonly LoggerInterface $logger,
		private readonly PortalRegisterContext $context,
	) {
		$this->cache = $cacheFactory->createDistributed('portaliq_cms');
	}//end __construct()

	/**
	 * The published media items of a portal, by id.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return array<string, array{id: string, title: string, alt: string, kind: string}>
	 *
	 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
	 */
	public function items(string $portal): array {
		$key = $portal.'|media|||anonymous';
		$hit = $this->cache->get($key);
		if ($hit !== null) {
			return json_decode($hit, true) ?? [];
		}

		$items = $this->publishedItems(portal: $portal);

		$this->cache->set($key, json_encode($items), self::TTL);

		return $items;
	}//end items()

	/**
	 * The published media items of a portal as stored, by id.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return array<string, array{id: string, title: string, alt: string, kind: string}>
	 *
	 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
	 */
	private function publishedItems(string $portal): array {
		$items = [];
		foreach ($this->query(schema: 'media', filters: ['portal' => $portal, 'status' => 'published']) as $row) {
			$item = $this->itemOf(row: $row, portal: $portal);
			if ($item !== null) {
				$items[$item['id']] = $item;
			}
		}

		return $items;
	}//end publishedItems()

	/**
	 * The media item a row holds, or null when it has no id or is not this
	 * portal's published item.
	 *
	 * @param array<string, mixed> $row    The stored row.
	 * @param string               $portal The portal slug.
	 *
	 * @return array{id: string, title: string, alt: string, kind: string}|null
	 *
	 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
	 */
	private function itemOf(array $row, string $portal): array|null {
		$id = (string)($row['@self']['id'] ?? $row['id'] ?? $row['uuid'] ?? '');
		if ($id === '' || (string)($row['portal'] ?? '') !== $portal || ($row['status'] ?? '') !== 'published') {
			return null;
		}

		return [
			'id'    => $id,
			'title' => (string)($row['title'] ?? ''),
			'alt'   => (string)($row['alt'] ?? ''),
			'kind'  => (string)($row['kind'] ?? 'file'),
		];
	}//end itemOf()

	/**
	 * One published media item of a portal, or null.
	 *
	 * @param string $portal The portal slug.
	 * @param string $id     The item id.
	 *
	 * @return array{id: string, title: string, alt: string, kind: string}|null
	 *
	 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
	 */
	public function item(string $portal, string $id): ?array {
		if ($portal === '' || $id === '') {
			return null;
		}

		return ($this->items(portal: $portal)[$id] ?? null);
	}//end item()

	/**
	 * The routes of the published pages of a portal that use an item, as hero
	 * image, share image or anywhere in the body.
	 *
	 * Uncached: it guards a delete, and a stale answer there removes an image
	 * from a live page.
	 *
	 * @param string $portal The portal slug.
	 * @param string $id     The item id.
	 *
	 * @return list<string> The routes, sorted.
	 *
	 * @spec openspec/specs/site-page-seo-history-and-media/spec.md
	 */
	public function pagesUsing(string $portal, string $id): array {
		if ($portal === '' || $id === '') {
			return [];
		}

		$pattern = '/'.preg_quote(MediaReferencePrefix::VALUE.$id, '/').'(?![A-Za-z0-9-])/';
		$routes  = [];
		foreach ($this->query(schema: 'page', filters: ['portal' => $portal, 'status' => 'published']) as $row) {
			$used = json_encode([$row['heroImage'] ?? null, $row['seoImage'] ?? null, $row['body'] ?? null]);
			if (is_string($used) === true && preg_match($pattern, $used) === 1) {
				$routes[] = (string)($row['route'] ?? '');
			}
		}

		sort($routes);

		return $routes;
	}//end pagesUsing()

	/**
	 * For each media item a published page of the portal uses (hero image,
	 * share image or body), the first route of such a page, sorted, from one
	 * read of the portal's published pages.
	 *
	 * @param string $portal The portal slug.
	 *
	 * @return array<string, string> Route by item id.
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	public function pageRoutesByItem(string $portal): array {
		if ($portal === '') {
			return [];
		}

		$pattern = '/'.preg_quote(MediaReferencePrefix::VALUE, '/').'([A-Za-z0-9-]+)/';
		$routes  = [];
		foreach ($this->query(schema: 'page', filters: ['portal' => $portal, 'status' => 'published']) as $row) {
			$route = (string)($row['route'] ?? '');
			if ($route === '') {
				continue;
			}

			foreach ($this->mediaIdsOf(row: $row, pattern: $pattern) as $id) {
				$routes[$id] = $this->earlierRoute(current: ($routes[$id] ?? null), route: $route);
			}
		}

		return $routes;
	}//end pageRoutesByItem()

	/**
	 * The media item ids a page row references in its hero, SEO image and body.
	 *
	 * @param array<string, mixed> $row     The page row.
	 * @param string               $pattern The media reference pattern, id in group 1.
	 *
	 * @return array<int, string>
	 */
	private function mediaIdsOf(array $row, string $pattern): array {
		$used = json_encode([$row['heroImage'] ?? null, $row['seoImage'] ?? null, $row['body'] ?? null]);
		if (is_string($used) === false || preg_match_all($pattern, $used, $found) === 0) {
			return [];
		}

		return array_values(array_unique($found[1]));
	}//end mediaIdsOf()

	/**
	 * The alphabetically first of the route already held and a candidate.
	 *
	 * @param string|null $current The route held so far, null for none.
	 * @param string      $route   The candidate route.
	 *
	 * @return string
	 */
	private function earlierRoute(?string $current, string $route): string {
		if ($current === null || strcmp($route, $current) < 0) {
			return $route;
		}

		return $current;
	}//end earlierRoute()

	/**
	 * Query one of this app's schemas, scoped to a portal, RBAC off (the
	 * filters are the scope).
	 *
	 * @param string               $schema  The schema slug.
	 * @param array<string, mixed> $filters The filters, always including `portal`.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function query(string $schema, array $filters): array {
		$rows = $this->findRows(schema: $schema, filters: $filters);
		if (is_array($rows) === false) {
			return [];
		}

		return $this->rowsAsArrays(rows: $rows);
	}//end query()

	/**
	 * What the schema's object service finds, or [] when it cannot be read.
	 *
	 * @param string               $schema  The schema slug.
	 * @param array<string, mixed> $filters The filters, always including `portal`.
	 *
	 * @return mixed
	 */
	private function findRows(string $schema, array $filters): mixed {
		try {
			$objects = $this->container->get(self::OBJECT_SERVICE);
			if ($this->context->apply(objectService: $objects, schemaSlug: $schema) === false) {
				return [];
			}

			return $objects->findAll(config: ['filters' => $filters, 'limit' => 500, 'offset' => 0], _rbac: false, _multitenancy: false);
		} catch (Throwable $e) {
			$this->logger->error('Portaliq: media library read failed', ['schema' => $schema, 'reason' => $e->getMessage()]);
			return [];
		}
	}//end findRows()

	/**
	 * The rows as arrays; an object row is serialised.
	 *
	 * @param array $rows The rows as found.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function rowsAsArrays(array $rows): array {
		$out = [];
		foreach ($rows as $row) {
			if (is_array($row) === false) {
				$row = (array)$row->jsonSerialize();
			}

			$out[] = $row;
		}

		return $out;
	}//end rowsAsArrays()
}//end class
