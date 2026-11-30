<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Portal Search: the public search of one portal's content, a single
 * delegation to OpenRegister's paginated object search with RBAC and
 * multitenancy on and the text OpenRegister extracts from attached files
 * included. Who may read a row is OpenRegister's answer (the schema's
 * `public` read rule); portaliq scopes the search to the serving portal and
 * to published rows, and caps what one request may ask for.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 * @author   Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\MediaLibraryReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PublicNewsReaderInterface;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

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
 * The search is scoped to this app's register and to the schema named in
 * SCHEMA, which declares its own authorization block; it never reaches a
 * schema whose read rule is left to OpenRegister's default.
 *
 * A school portal's news and documents join the answer through the readers
 * the public website already shows them with (PublicNewsReader: published,
 * public, this portal, never single children; MediaLibraryReader: this
 * portal's published library), not through a wider OpenRegister read rule
 * (decision 30 Nov 2026, portal-public-search task 6 option (a)). Pages come
 * first in OpenRegister's order, then news newest first, then documents.
 *
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-not-return-what-the-caller-may-not-read
 */
class PortalSearch {
	use ObjectServiceLookup;
	use ObjectRowNormaliser;

	/**
	 * This app's register.
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The schema searched through OpenRegister; school news and media join
	 * through their readers (task 6 of portal-public-search).
	 */
	public const SCHEMA = 'page';

	/**
	 * The kind a result of SCHEMA is reported as.
	 */
	public const KIND = 'page';

	/**
	 * The kind a public news item is reported as.
	 */
	public const KIND_NEWS = 'news';

	/**
	 * The kind a document of the portal's media library is reported as.
	 */
	public const KIND_DOCUMENT = 'document';

	/**
	 * The facet field of a result's audience in words.
	 */
	public const AUDIENCE_FIELD = 'audience';

	/**
	 * The facet field of a result's publish year.
	 */
	public const YEAR_FIELD = 'year';

	/**
	 * The route a news item opens under on the portal's website.
	 */
	public const NEWS_ROUTE = '/nieuws';

	/**
	 * The facet field the schema of a row is reported under.
	 */
	public const KIND_FIELD = 'kind';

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
	 * The longest matched file name a result carries.
	 */
	public const MAX_FILE_NAME_LENGTH = 255;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface          $container For resolving OpenRegister's ObjectService.
	 * @param LoggerInterface             $logger    Records a failed search the visitor never sees.
	 * @param PublicNewsReaderInterface   $news      The news the portal's website shows.
	 * @param MediaLibraryReaderInterface $media     The portal's published media library.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
		private readonly PublicNewsReaderInterface $news,
		private readonly MediaLibraryReaderInterface $media,
	) {
	}//end __construct()

	/**
	 * One page of a portal's public search.
	 *
	 * @param string               $portal The serving portal's slug.
	 * @param string               $term   What the visitor searches for.
	 * @param array<string, mixed> $window `page` (1-based; 1 when absent), `limit` (DEFAULT_LIMIT when
	 *                                     absent, at most MAX_LIMIT), `kind` (the applied kind facet;
	 *                                     absent or '' for every kind), `audience` and `year` (the
	 *                                     applied audience and year facets; absent or '' for all).
	 *
	 * @return array<string, mixed>|null `{results, total, page, pages, limit, facets}`, or null when the
	 *                                   search could not run (OpenRegister missing or failing).
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-the-search-endpoint-must-be-publicly-cacheable-and-rate-limited
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	public function search(string $portal, string $term, array $window = []): ?array {
		$page    = max(1, min(self::MAX_PAGE, $this->whole(value: $window['page'] ?? null, default: 1)));
		$limit   = max(1, min(self::MAX_LIMIT, $this->whole(value: $window['limit'] ?? null, default: self::DEFAULT_LIMIT)));
		$term    = mb_substr(trim($term), 0, self::MAX_TERM_LENGTH);
		$applied = [
			self::KIND_FIELD     => $this->text(value: $window['kind'] ?? ''),
			self::AUDIENCE_FIELD => $this->text(value: $window['audience'] ?? ''),
			self::YEAR_FIELD     => $this->text(value: $window['year'] ?? ''),
		];

		// Nothing to look for is an empty answer, not a listing of every
		// published page, and costs no query. A kind this search does not
		// hold narrows to nothing, without asking OpenRegister.
		$kinds = [self::KIND, self::KIND_NEWS, self::KIND_DOCUMENT];
		if ($term === '' || $portal === '' || ($applied[self::KIND_FIELD] !== '' && in_array($applied[self::KIND_FIELD], $kinds, true) === false)) {
			return ['results' => [], 'total' => 0, 'page' => $page, 'pages' => 0, 'limit' => $limit, 'facets' => []];
		}

		$answer = $this->run(query: $this->query(portal: $portal, term: $term, page: $page, limit: $limit));
		if ($answer === null) {
			return null;
		}

		return $this->page(answer: $answer, extras: $this->extras(portal: $portal, term: $term), applied: $applied, window: ['page' => $page, 'limit' => $limit]);
	}//end search()

	/**
	 * A trimmed text from the window, '' when absent or not text.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	private function text(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end text()

	/**
	 * The portal's public news and documents that hold every word of the
	 * term: news newest first, then documents by title.
	 *
	 * Only rows the public website already shows reach this list: the news
	 * reader's public rule (published, public, this portal, never a single
	 * child) and the media library's (this portal, published). A document
	 * opens on the first published page that uses it; one no page uses has
	 * no route and is left out, never answered as a bare file.
	 *
	 * @param string $portal The serving portal's slug.
	 * @param string $term   The trimmed term.
	 *
	 * @return list<array<string, string>> The results, each with `kind`, and `audience`/`year` when known.
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	private function extras(string $portal, string $term): array {
		$words = preg_split('/\s+/u', mb_strtolower($term), -1, PREG_SPLIT_NO_EMPTY);
		if (is_array($words) === false || $words === []) {
			return [];
		}

		try {
			$news      = $this->newsResults(portal: $portal, words: $words);
			$documents = $this->documentResults(portal: $portal, words: $words);
		} catch (\Throwable $e) {
			// The page search still answers; news and documents are left out.
			$this->logger->warning('Portaliq: public search of news and documents failed', ['reason' => $e->getMessage()]);
			return [];
		}

		return array_merge($news, $documents);
	}//end extras()

	/**
	 * The portal's public news items that hold every word.
	 *
	 * @param string       $portal The serving portal's slug.
	 * @param list<string> $words  The lowercased words of the term.
	 *
	 * @return list<array<string, string>>
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	private function newsResults(string $portal, array $words): array {
		$results = [];
		foreach ($this->news->allFor(portal: $portal) as $item) {
			$id    = (string)($item['id'] ?? '');
			$title = trim((string)($item['title'] ?? ''));
			$intro = trim((string)($item['intro'] ?? ''));
			if ($id === '' || $title === '' || $this->holds(text: $title.' '.$intro, words: $words) === false) {
				continue;
			}

			$result = [
				'id'      => $id,
				'kind'    => self::KIND_NEWS,
				'title'   => $title,
				'summary' => $intro,
				'route'   => self::NEWS_ROUTE.'/'.rawurlencode($id),
			];

			$date = (string)($item['publishedAt'] ?? '');
			if (preg_match('/^(\d{4})-\d{2}-\d{2}/', $date, $match) === 1) {
				$result['date']             = $date;
				$result[self::YEAR_FIELD] = $match[1];
			}

			$audience = trim((string)($item['audienceLabel'] ?? ''));
			if ($audience !== '') {
				$result[self::AUDIENCE_FIELD] = $audience;
			}

			$results[] = $result;
		}

		return $results;
	}//end newsResults()

	/**
	 * The portal's published documents that hold every word, by title.
	 *
	 * @param string       $portal The serving portal's slug.
	 * @param list<string> $words  The lowercased words of the term.
	 *
	 * @return list<array<string, string>>
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	private function documentResults(string $portal, array $words): array {
		$found = [];
		foreach ($this->media->items(portal: $portal) as $item) {
			$title = trim((string)($item['title'] ?? ''));
			$alt   = trim((string)($item['alt'] ?? ''));
			if ($title !== '' && $this->holds(text: $title.' '.$alt, words: $words) === true) {
				$found[] = $item;
			}
		}

		if ($found === []) {
			return [];
		}

		$routes  = $this->media->pageRoutesByItem(portal: $portal);
		$results = [];
		foreach ($found as $item) {
			$id = (string)($item['id'] ?? '');
			if ($id === '' || isset($routes[$id]) === false) {
				continue;
			}

			$results[] = [
				'id'      => $id,
				'kind'    => self::KIND_DOCUMENT,
				'title'   => trim((string)$item['title']),
				'summary' => trim((string)($item['alt'] ?? '')),
				'route'   => $routes[$id],
				'type'    => (string)($item['kind'] ?? ''),
			];
		}

		usort($results, static fn (array $left, array $right): int => strcmp($left['title'], $right['title']));

		return $results;
	}//end documentResults()

	/**
	 * Whether a text holds every word, ignoring case.
	 *
	 * @param string       $text  The text.
	 * @param list<string> $words The lowercased words.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	private function holds(string $text, array $words): bool {
		$text = mb_strtolower($text);
		foreach ($words as $word) {
			if (str_contains($text, $word) === false) {
				return false;
			}
		}

		return true;
	}//end holds()

	/**
	 * A whole number from the window, or the default when absent or not one.
	 *
	 * @param mixed $value   The value.
	 * @param int   $default The default.
	 *
	 * @return int
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-the-search-endpoint-must-be-publicly-cacheable-and-rate-limited
	 */
	private function whole(mixed $value, int $default): int {
		if (is_int($value) === true) {
			return $value;
		}

		return $default;
	}//end whole()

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
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-not-return-what-the-caller-may-not-read
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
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
			// Buckets for the schema and every property the schema marks
			// facetable, and the list of those properties, so the rail
			// follows the schema instead of a list kept here.
			'_facets'         => 'extend',
			'_facetable'      => true,
			// OpenRegister computes facets over the query alone, not over
			// the flags of the call, and reads these two from it. They
			// default to on there; saying so here keeps a facet count from
			// ever being taken over rows the caller may not read.
			'_rbac'           => true,
			'_multitenancy'   => true,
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
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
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
		} catch (\Throwable $e) {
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
	 * Pages come first, in OpenRegister's order and paging; the news and
	 * documents follow them in the same window. A facet applied on audience
	 * or year leaves the pages out (a page has neither); an applied kind
	 * keeps that kind only. The rail counts the term's results before any
	 * applied facet, so every choice stays visible.
	 *
	 * @param array<string, mixed>        $answer  OpenRegister's paginated answer.
	 * @param list<array<string, string>> $extras  The term's news and documents.
	 * @param array<string, string>       $applied The applied facets, '' for none.
	 * @param array{page: int, limit: int} $window The clamped page and limit.
	 *
	 * @return array<string, mixed> `{results, total, page, pages, limit, facets}`.
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	private function page(array $answer, array $extras, array $applied, array $window): array {
		$page  = $window['page'];
		$limit = $window['limit'];

		$pages = [];
		$rows  = $answer['results'] ?? [];
		if (is_array($rows) === true) {
			foreach ($rows as $row) {
				$result = $this->result(row: $row);
				if ($result !== null) {
					$pages[] = $result;
				}
			}
		}

		// A store that ignores the limit still answers a bounded page.
		$pages     = array_slice($pages, 0, $limit);
		$pageTotal = max(count($pages), (int)($answer['total'] ?? 0));

		$withPages = $applied[self::AUDIENCE_FIELD] === '' && $applied[self::YEAR_FIELD] === ''
			&& in_array($applied[self::KIND_FIELD], ['', self::KIND], true);
		$chosen    = array_values(array_filter($extras, fn (array $row): bool => $this->matches(row: $row, applied: $applied)));

		if ($withPages === true) {
			$offset  = ($page - 1) * $limit;
			$start   = max(0, $offset - $pageTotal);
			$results = array_merge($pages, array_slice($chosen, $start, max(0, $limit - count($pages))));
			$total   = $pageTotal + count($chosen);
		} else {
			$results = array_slice($chosen, ($page - 1) * $limit, $limit);
			$total   = count($chosen);
		}

		return [
			'results' => $results,
			'total'   => $total,
			'page'    => $page,
			'pages'   => (int)ceil($total / $limit),
			'limit'   => $limit,
			'facets'  => $this->facets(answer: $answer, total: $pageTotal, extras: $extras),
		];
	}//end page()

	/**
	 * Whether a news or document result passes the applied facets.
	 *
	 * @param array<string, string> $row     The result.
	 * @param array<string, string> $applied The applied facets, '' for none.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	private function matches(array $row, array $applied): bool {
		foreach ($applied as $field => $value) {
			if ($value !== '' && ($row[$field] ?? '') !== $value) {
				return false;
			}
		}

		return true;
	}//end matches()

	/**
	 * The facet rail of an answer: the kind, then each facetable property.
	 *
	 * A property facet is shown only when OpenRegister lists the property as
	 * facetable for this caller (`facetable.object_fields`). A count is never
	 * larger than the total of the same answer: that total is the number of
	 * rows the caller may read, so a bucket above it could only have counted
	 * rows the caller may not see.
	 *
	 * The news and documents add their kinds to the kind facet, and the
	 * audience and publish year facets are counted over them alone: they
	 * hold only rows the public website shows, so a group, child or
	 * signed-in item is never counted.
	 *
	 * @param array<string, mixed>        $answer OpenRegister's paginated answer.
	 * @param int                         $total  The pages the caller may read.
	 * @param list<array<string, string>> $extras The term's news and documents.
	 *
	 * @return list<array{field: string, title: string, buckets: list<array{value: string, label: string, count: int}>}>
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	private function facets(array $answer, int $total, array $extras = []): array {
		$facets = $answer['facets'] ?? [];
		if (is_array($facets) === false) {
			$facets = [];
		}

		$rail = [];
		$kind = $this->kindFacet(facets: $facets, total: $total, extras: $extras);
		if ($kind !== null) {
			$rail[] = $kind;
		}

		foreach ($this->facetableFields(answer: $answer) as $field) {
			$facet = $facets[$field] ?? null;
			if (is_array($facet) === false) {
				continue;
			}

			$buckets = $this->buckets(facet: $facet, total: $total);
			if ($buckets === []) {
				continue;
			}

			$rail[] = ['field' => $field, 'title' => (string)($facet['title'] ?? $field), 'buckets' => $buckets];
		}

		foreach ([self::AUDIENCE_FIELD, self::YEAR_FIELD] as $field) {
			$buckets = $this->countedBuckets(rows: $extras, field: $field);
			if ($buckets !== []) {
				$rail[] = ['field' => $field, 'title' => $field, 'buckets' => $buckets];
			}
		}

		return $rail;
	}//end facets()

	/**
	 * Buckets of one field over the news and documents, largest first, a
	 * year newest first.
	 *
	 * @param list<array<string, string>> $rows  The term's news and documents.
	 * @param string                      $field The field.
	 *
	 * @return list<array{value: string, label: string, count: int}>
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	private function countedBuckets(array $rows, string $field): array {
		$counts = [];
		foreach ($rows as $row) {
			$value = (string)($row[$field] ?? '');
			if ($value !== '') {
				$counts[$value] = ($counts[$value] ?? 0) + 1;
			}
		}

		if ($field === self::YEAR_FIELD) {
			krsort($counts, SORT_STRING);
		} else {
			arsort($counts);
		}

		$buckets = [];
		foreach ($counts as $value => $count) {
			$buckets[] = ['value' => (string)$value, 'label' => (string)$value, 'count' => $count];
		}

		return $buckets;
	}//end countedBuckets()

	/**
	 * The kind facet: every row of SCHEMA is one KIND, and each news item
	 * and document counts under its own kind.
	 *
	 * @param array<string, mixed>        $facets OpenRegister's facets.
	 * @param int                         $total  The pages the caller may read.
	 * @param list<array<string, string>> $extras The term's news and documents.
	 *
	 * @return array{field: string, title: string, buckets: list<array{value: string, label: string, count: int}>}|null
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	private function kindFacet(array $facets, int $total, array $extras): ?array {
		$count  = 0;
		$schema = $facets['@self']['schema'] ?? null;
		if (is_array($schema) === true) {
			foreach ($this->buckets(facet: $schema, total: $total) as $bucket) {
				$count += $bucket['count'];
			}
		}

		$buckets = [];
		$count   = min($count, $total);
		if ($count > 0) {
			$buckets[] = ['value' => self::KIND, 'label' => self::KIND, 'count' => $count];
		}

		foreach ($this->countedBuckets(rows: $extras, field: self::KIND_FIELD) as $bucket) {
			$buckets[] = $bucket;
		}

		if ($buckets === []) {
			return null;
		}

		return ['field' => self::KIND_FIELD, 'title' => self::KIND_FIELD, 'buckets' => $buckets];
	}//end kindFacet()

	/**
	 * The properties OpenRegister offers as facets to this caller.
	 *
	 * @param array<string, mixed> $answer OpenRegister's paginated answer.
	 *
	 * @return list<string>
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	private function facetableFields(array $answer): array {
		$fields = $answer['facetable']['object_fields'] ?? [];
		if (is_array($fields) === false) {
			return [];
		}

		$names = [];
		foreach (array_keys($fields) as $name) {
			if (is_string($name) === true && $name !== '' && $name !== '@self') {
				$names[] = $name;
			}
		}

		return $names;
	}//end facetableFields()

	/**
	 * The buckets of one facet, each count at most the total.
	 *
	 * @param array<string, mixed> $facet One facet as OpenRegister returns it (`buckets` of `{key, results, label}`).
	 * @param int                  $total The rows the caller may read.
	 *
	 * @return list<array{value: string, label: string, count: int}>
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-results-must-carry-facets-discovered-from-the-result-set
	 */
	private function buckets(array $facet, int $total): array {
		$raw = $facet['buckets'] ?? [];
		if (is_array($raw) === false) {
			return [];
		}

		$buckets = [];
		foreach ($raw as $bucket) {
			if (is_array($bucket) === false || is_scalar($bucket['key'] ?? null) === false) {
				continue;
			}

			$count = min($total, max(0, (int)($bucket['results'] ?? $bucket['count'] ?? 0)));
			if ($count === 0) {
				continue;
			}

			$value     = (string)$bucket['key'];
			$buckets[] = ['value' => $value, 'label' => (string)($bucket['label'] ?? $value), 'count' => $count];
		}

		return $buckets;
	}//end buckets()

	/**
	 * One row as a search result, or null when it has no route to link to.
	 *
	 * @param mixed $row The row as OpenRegister returns it.
	 *
	 * @return array<string, string>|null `{id, kind, title, summary, route}`, plus `matchedFile` when
	 *                                    the row was found through the text of an attached file.
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-an-anonymous-visitor-must-be-able-to-search-a-portals-public-content
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
	 */
	private function result(mixed $row): ?array {
		$row = $this->normalise(row: $row);
		if ($row === null) {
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

		$result = [
			'id'      => (string)($row['id'] ?? $self['id'] ?? $self['uuid'] ?? ''),
			'kind'    => self::KIND,
			'title'   => (string)($row['title'] ?? ''),
			'summary' => (string)($row['summary'] ?? ''),
			'route'   => $route,
		];

		$file = $this->matchedFile(self: $self);
		if ($file !== null) {
			$result['matchedFile'] = $file;
		}

		return $result;
	}//end result()

	/**
	 * The name of the attached file a row was found through, or null.
	 *
	 * OpenRegister answers a hit in a file's extracted text as the object
	 * that owns the file, and names that file in `@self.matchedFile`. The
	 * result carries the name only: never the file's id, its text, the
	 * chunk's score or a path inside an archive, so the answer says where
	 * the term was found without handing out a way to the file itself.
	 *
	 * @param array<string, mixed> $self The row's `@self` envelope.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-search-must-reach-text-extracted-from-attached-files
	 */
	private function matchedFile(array $self): ?string {
		$name = $self['matchedFile'] ?? null;
		if (is_string($name) === false) {
			return null;
		}

		$name = trim(basename(str_replace('\\', '/', $name)));
		if ($name === '') {
			return null;
		}

		return mb_substr($name, 0, self::MAX_FILE_NAME_LENGTH);
	}//end matchedFile()
}//end class
