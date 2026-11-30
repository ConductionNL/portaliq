<?php

/**
 * Portaliq Portal Search
 *
 * The public search of one portal's content: a single delegation to
 * OpenRegister's paginated object search, with RBAC and multitenancy on and
 * the text OpenRegister extracts from attached files included. Who may read
 * a row is OpenRegister's answer (the schema's `public` read rule); portaliq
 * only scopes the search to the serving portal and to published rows, and
 * caps what one request may ask for.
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
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Searches the public content of one portal through OpenRegister.
 *
 * WHAT IS DELIBERATELY ABSENT: any rule about who may see a row. The search
 * runs with `_rbac` on, so a row reaches the answer only when OpenRegister
 * lets the caller read it. The portal and the published status are two
 * filters of their own, applied besides RBAC and not instead of it: an
 * editor with a Nextcloud session can read drafts, and must still not find
 * them through the public search.
 *
 * The search is scoped to this app's register and to the schemas named in
 * SCHEMAS, each of which declares its own authorization block; it never
 * reaches a schema whose read rule is left to OpenRegister's default.
 *
 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-not-return-what-the-caller-may-not-read
 */
class PortalSearch {
	use ObjectServiceLookup;

	/**
	 * This app's register.
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The schema searched, and the kind its rows are reported as. Only
	 * `page` carries a route and a published status today; school news and
	 * media join under task 6 of portal-public-search.
	 */
	public const SCHEMA = 'page';

	/**
	 * The kind a result of SCHEMA is reported as.
	 */
	public const KIND = 'page';

	/**
	 * Rows per page when the caller names none.
	 */
	public const DEFAULT_LIMIT = 20;

	/**
	 * The most rows one page may hold, whatever the caller asks.
	 */
	public const MAX_LIMIT = 50;

	/**
	 * The deepest page a caller may ask for.
	 */
	public const MAX_PAGE = 50;

	/**
	 * The longest term searched; the rest is cut off.
	 */
	public const MAX_TERM_LENGTH = 200;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container For resolving OpenRegister's ObjectService.
	 * @param LoggerInterface    $logger    Records a failed search the visitor never sees.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * One page of a portal's public search.
	 *
	 * @param string   $portal The serving portal's slug.
	 * @param string   $term   What the visitor searches for.
	 * @param int|null $page   The 1-based page; 1 when absent.
	 * @param int|null $limit  Rows per page; DEFAULT_LIMIT when absent, at most MAX_LIMIT.
	 *
	 * @return array{results: list<array<string, string>>, total: int, page: int, pages: int, limit: int}|null
	 *         The page, or null when the search could not run (OpenRegister missing or failing).
	 *
	 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
	 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-the-search-endpoint-must-be-publicly-cacheable-and-rate-limited
	 */
	public function search(string $portal, string $term, ?int $page = null, ?int $limit = null): ?array {
		$page  = max(1, min(self::MAX_PAGE, ($page ?? 1)));
		$limit = max(1, min(self::MAX_LIMIT, ($limit ?? self::DEFAULT_LIMIT)));
		$term  = mb_substr(trim($term), 0, self::MAX_TERM_LENGTH);

		// Nothing to look for is an empty answer, not a listing of every
		// published page, and costs no query.
		if ($term === '' || $portal === '') {
			return ['results' => [], 'total' => 0, 'page' => $page, 'pages' => 0, 'limit' => $limit];
		}

		$answer = $this->run(query: $this->query(portal: $portal, term: $term, page: $page, limit: $limit));
		if ($answer === null) {
			return null;
		}

		return $this->page(answer: $answer, page: $page, limit: $limit);
	}//end search()

	/**
	 * The query handed to OpenRegister.
	 *
	 * @param string $portal The serving portal's slug.
	 * @param string $term   The trimmed term.
	 * @param int    $page   The clamped page.
	 * @param int    $limit  The clamped limit.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-not-return-what-the-caller-may-not-read
	 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
	 */
	private function query(string $portal, string $term, int $page, int $limit): array {
		return [
			// Two independent filters, besides OpenRegister's RBAC.
			'portal'          => $portal,
			'status'          => 'published',
			'_search'         => $term,
			// Widens `_search` to the text extracted from attached files; a
			// hit there is answered as the object that owns the file, and
			// only when the caller may read that object.
			'_content_search' => true,
			'_limit'          => $limit,
			'_page'           => $page,
		];
	}//end query()

	/**
	 * Run the query through OpenRegister, or null when it cannot run.
	 *
	 * @param array<string, mixed> $query The query.
	 *
	 * @return array<string, mixed>|null OpenRegister's paginated answer.
	 *
	 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
	 */
	private function run(array $query): ?array {
		$objectService = $this->objectService();
		if ($objectService === null) {
			return null;
		}

		try {
			$objectService->setRegister(register: self::REGISTER);
			$objectService->setSchema(schema: self::SCHEMA);
			$answer = $objectService->searchObjectsPaginated(query: $query, _rbac: true, _multitenancy: true);
		} catch (Throwable $e) {
			$this->logger->warning('Portaliq: public search failed', ['reason' => $e->getMessage()]);
			return null;
		}

		if (is_array($answer) === false) {
			return null;
		}

		return $answer;
	}//end run()

	/**
	 * The answer as the content API returns it.
	 *
	 * @param array<string, mixed> $answer OpenRegister's paginated answer.
	 * @param int                  $page   The clamped page.
	 * @param int                  $limit  The clamped limit.
	 *
	 * @return array{results: list<array<string, string>>, total: int, page: int, pages: int, limit: int}
	 *
	 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
	 */
	private function page(array $answer, int $page, int $limit): array {
		$results = [];
		$rows    = $answer['results'] ?? [];
		if (is_array($rows) === true) {
			foreach ($rows as $row) {
				$result = $this->result(row: $row);
				if ($result !== null) {
					$results[] = $result;
				}
			}
		}

		// A store that ignores the limit still answers a bounded page.
		$results = array_slice($results, 0, $limit);
		$total   = max(count($results), (int)($answer['total'] ?? 0));

		return [
			'results' => $results,
			'total'   => $total,
			'page'    => $page,
			'pages'   => (int)ceil($total / $limit),
			'limit'   => $limit,
		];
	}//end page()

	/**
	 * One row as a search result, or null when it has no route to link to.
	 *
	 * @param mixed $row The row as OpenRegister returns it.
	 *
	 * @return array<string, string>|null `{id, kind, title, summary, route}`.
	 *
	 * @spec openspec/changes/portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
	 */
	private function result(mixed $row): ?array {
		if (is_object($row) === true && method_exists($row, 'jsonSerialize') === true) {
			$row = $row->jsonSerialize();
		}

		if (is_array($row) === false) {
			return null;
		}

		$route = (string)($row['route'] ?? '');
		if ($route === '') {
			return null;
		}

		$self = $row['@self'] ?? [];
		if (is_array($self) === false) {
			$self = [];
		}

		return [
			'id'      => (string)($row['id'] ?? $self['id'] ?? $self['uuid'] ?? ''),
			'kind'    => self::KIND,
			'title'   => (string)($row['title'] ?? ''),
			'summary' => (string)($row['summary'] ?? ''),
			'route'   => $route,
		];
	}//end result()
}//end class
