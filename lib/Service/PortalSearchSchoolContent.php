<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Portal Search School Content: the half of a portal's public search that
 * holds a school portal's public news and documents, read through the
 * readers the public website already shows them with.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
 * @author   Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license  EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link     https://conduction.nl
 *
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\MediaLibraryReaderInterface;
use OCA\Portaliq\Kernel\Contracts\PublicNewsReaderInterface;
use Psr\Log\LoggerInterface;

/**
 * Finds a portal's public news and documents for a search term.
 *
 * No OpenRegister read rule is widened for this (decision 30 Nov 2026,
 * portal-public-search task 6 option (a)): a news item is found only when
 * PublicNewsReader shows it on the website (published, public, this portal,
 * never one for single children), a document only when it is a published
 * item of this portal's media library that a published page uses.
 *
 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
 */
class PortalSearchSchoolContent {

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
	 * Constructor.
	 *
	 * @param PublicNewsReaderInterface   $news   The news the portal's website shows.
	 * @param MediaLibraryReaderInterface $media  The portal's published media library.
	 * @param LoggerInterface             $logger Records a failed read the visitor never sees.
	 */
	public function __construct(
		private readonly PublicNewsReaderInterface $news,
		private readonly MediaLibraryReaderInterface $media,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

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
	public function results(string $portal, string $term): array {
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
	}//end results()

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

			$results[] = $this->newsResult(item: $item, fields: ['id' => $id, 'title' => $title, 'intro' => $intro]);
		}

		return $results;
	}//end newsResults()

	/**
	 * The search result of one news item, with its year and audience when it has them.
	 *
	 * @param array<string, mixed>  $item   The news item.
	 * @param array<string, string> $fields Its trimmed `id`, `title` and `intro`.
	 *
	 * @return array<string, string>
	 */
	private function newsResult(array $item, array $fields): array {
		$result = [
			'id'      => $fields['id'],
			'kind'    => self::KIND_NEWS,
			'title'   => $fields['title'],
			'summary' => $fields['intro'],
			'route'   => self::NEWS_ROUTE.'/'.rawurlencode($fields['id']),
		];

		$date = (string)($item['publishedAt'] ?? '');
		if (preg_match('/^(\d{4})-\d{2}-\d{2}/', $date, $match) === 1) {
			$result['date']           = $date;
			$result[self::YEAR_FIELD] = $match[1];
		}

		$audience = trim((string)($item['audienceLabel'] ?? ''));
		if ($audience !== '') {
			$result[self::AUDIENCE_FIELD] = $audience;
		}

		return $result;
	}//end newsResult()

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
		$found = $this->matchingDocuments(portal: $portal, words: $words);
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

			$results[] = $this->documentResult(item: $item, route: $routes[$id]);
		}

		usort($results, static fn (array $left, array $right): int => strcmp($left['title'], $right['title']));

		return $results;
	}//end documentResults()

	/**
	 * The portal's media items whose title or alt text holds every search word.
	 *
	 * @param string             $portal The portal slug.
	 * @param array<int, string> $words  The search words.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function matchingDocuments(string $portal, array $words): array {
		$found = [];
		foreach ($this->media->items(portal: $portal) as $item) {
			$title = trim((string)($item['title'] ?? ''));
			$alt   = trim((string)($item['alt'] ?? ''));
			if ($title !== '' && $this->holds(text: $title.' '.$alt, words: $words) === true) {
				$found[] = $item;
			}
		}

		return $found;
	}//end matchingDocuments()

	/**
	 * The search result of one media item.
	 *
	 * @param array<string, mixed> $item  The media item.
	 * @param string               $route The route of the page that shows it.
	 *
	 * @return array<string, string>
	 */
	private function documentResult(array $item, string $route): array {
		return [
			'id'      => (string)($item['id'] ?? ''),
			'kind'    => self::KIND_DOCUMENT,
			'title'   => trim((string)$item['title']),
			'summary' => trim((string)($item['alt'] ?? '')),
			'route'   => $route,
			'type'    => (string)($item['kind'] ?? ''),
		];
	}//end documentResult()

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
	 * The results that pass every applied facet.
	 *
	 * @param list<array<string, string>> $rows    The term's news and documents.
	 * @param array<string, string>       $applied The applied facets, '' for none.
	 *
	 * @return list<array<string, string>>
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	public function chosen(array $rows, array $applied): array {
		return array_values(array_filter($rows, fn (array $row): bool => $this->matches(row: $row, applied: $applied)));
	}//end chosen()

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
	public function buckets(array $rows, string $field): array {
		$counts = [];
		foreach ($rows as $row) {
			$value = (string)($row[$field] ?? '');
			if ($value !== '') {
				$counts[$value] = ($counts[$value] ?? 0) + 1;
			}
		}

		arsort($counts);
		if ($field === self::YEAR_FIELD) {
			krsort($counts, SORT_STRING);
		}

		$buckets = [];
		foreach ($counts as $value => $count) {
			$buckets[] = ['value' => (string)$value, 'label' => (string)$value, 'count' => $count];
		}

		return $buckets;
	}//end buckets()

	/**
	 * One window of the answer: the pages first, in OpenRegister's order and
	 * paging, then the news and documents that pass the applied facets. An
	 * applied audience or year, or a kind other than the page kind, leaves
	 * the pages out (a page has neither).
	 *
	 * @param array{rows: list<array<string, string>>, total: int} $pages   This window's pages and their total.
	 * @param list<array<string, string>>                          $extras  The term's news and documents.
	 * @param array<string, string>                                $applied The applied facets, '' for none.
	 * @param array{page: int, limit: int}                         $window  The clamped page and limit.
	 *
	 * @return array{results: list<array<string, string>>, total: int}
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	public function window(array $pages, array $extras, array $applied, array $window): array {
		$chosen  = $this->chosen(rows: $extras, applied: $applied);
		$offset  = ($window['page'] - 1) * $window['limit'];
		$results = array_slice($chosen, $offset, $window['limit']);
		$total   = count($chosen);

		$withPages = ($applied[self::AUDIENCE_FIELD] ?? '') === '' && ($applied[self::YEAR_FIELD] ?? '') === ''
			&& in_array($applied['kind'] ?? '', ['', 'page'], true);
		if ($withPages === true) {
			$room    = max(0, $window['limit'] - count($pages['rows']));
			$results = array_merge($pages['rows'], array_slice($chosen, max(0, $offset - $pages['total']), $room));
			$total  += $pages['total'];
		}

		return ['results' => $results, 'total' => $total];
	}//end window()

	/**
	 * The audience and publish year facets over the news and documents.
	 *
	 * @param list<array<string, string>> $rows The term's news and documents.
	 *
	 * @return list<array{field: string, title: string, buckets: list<array{value: string, label: string, count: int}>}>
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	public function rail(array $rows): array {
		$rail = [];
		foreach ([self::AUDIENCE_FIELD, self::YEAR_FIELD] as $field) {
			$buckets = $this->buckets(rows: $rows, field: $field);
			if ($buckets !== []) {
				$rail[] = ['field' => $field, 'title' => $field, 'buckets' => $buckets];
			}
		}

		return $rail;
	}//end rail()

	/**
	 * The applied facets of a search window: `kind`, `audience` and `year`,
	 * each trimmed, '' when absent or not text.
	 *
	 * @param array<string, mixed> $window The search window.
	 *
	 * @return array{kind: string, audience: string, year: string}
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	public function applied(array $window): array {
		$applied = ['kind' => '', self::AUDIENCE_FIELD => '', self::YEAR_FIELD => ''];
		foreach (array_keys($applied) as $field) {
			$value = $window[$field] ?? '';
			if (is_string($value) === true) {
				$applied[$field] = trim($value);
			}
		}

		return $applied;
	}//end applied()

	/**
	 * Whether a search is answered empty without a query: no term, no
	 * portal, or a kind the search does not hold.
	 *
	 * @param string $portal The serving portal's slug.
	 * @param string $term   The trimmed term.
	 * @param string $kind   The applied kind, '' for every kind.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	public function answersNothing(string $portal, string $term, string $kind): bool {
		if ($term === '' || $portal === '') {
			return true;
		}

		return in_array($kind, ['', 'page', self::KIND_NEWS, self::KIND_DOCUMENT], true) === false;
	}//end answersNothing()

	/**
	 * The kind facet as a rail of at most one entry: the readable pages
	 * under `page`, each news item and document under its own kind.
	 *
	 * The page count is the sum of OpenRegister's schema buckets, never more
	 * than the answer's RBAC-scoped total of pages.
	 *
	 * @param array{buckets: list<array{count: int}>, total: int} $pages OpenRegister's schema buckets and the readable pages.
	 * @param list<array<string, string>>                         $rows  The term's news and documents.
	 *
	 * @return list<array{field: string, title: string, buckets: list<array{value: string, label: string, count: int}>}>
	 *
	 * @spec openspec/changes/archive/2026-11-30-portal-public-search/specs/portal-public-search/spec.md#requirement-a-school-portals-public-news-and-documents-are-searchable-with-school-facets
	 */
	public function kindRail(array $pages, array $rows): array {
		$pageCount = min($pages['total'], array_sum(array_column($pages['buckets'], 'count')));
		$buckets   = $this->buckets(rows: $rows, field: 'kind');
		if ($pageCount > 0) {
			array_unshift($buckets, ['value' => 'page', 'label' => 'page', 'count' => $pageCount]);
		}

		if ($buckets === []) {
			return [];
		}

		return [['field' => 'kind', 'title' => 'kind', 'buckets' => $buckets]];
	}//end kindRail()
}//end class
