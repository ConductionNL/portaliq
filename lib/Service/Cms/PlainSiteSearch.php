<?php

/**
 * The view model of a `nlSiteSearch` widget on the plain page.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use OCP\IL10N;

/**
 * Builds the `search` block of the site search for the plain page: the form,
 * then the merged rows of the content search, the subjects read and the
 * publications read, each with its kind, title, short text and link. It adds
 * no visibility rule: a row is what a public read returned. When every read
 * fails the block says so (an outage never reads as "nothing found"); when
 * only some fail it lists the rest and adds a notice.
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */
class PlainSiteSearch {

	/**
	 * The content search the block reads when the props name none.
	 *
	 * @var string
	 */
	public const CONTENT_ENDPOINT = '/index.php/apps/portaliq/api/content/search';

	/**
	 * The subjects read the block uses when the props name none.
	 *
	 * @var string
	 */
	public const SUBJECTS_ENDPOINT = '/index.php/apps/portaliq/portal/api/site/subjects';

	/**
	 * The publications read the block uses when the props name none.
	 *
	 * @var string
	 */
	public const PUBLICATIONS_ENDPOINT = '/index.php/apps/portaliq/portal/api/site/publications';

	/**
	 * Constructor.
	 *
	 * @param PlainSiteSearchReader  $reader  The three public reads.
	 * @param PlainSiteSearchResults $results The merge of their answers.
	 * @param IL10N                  $l10n    The words.
	 */
	public function __construct(
		private readonly PlainSiteSearchReader $reader,
		private readonly PlainSiteSearchResults $results,
		private readonly IL10N $l10n,
	) {
	}//end __construct()

	/**
	 * The search block of one widget.
	 *
	 * @param array<string, mixed> $props   The widget's props.
	 * @param string               $route   The route of the page it is on.
	 * @param string               $query   The request's `_search`.
	 * @param PlainAddress         $address The page's addresses.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
	 */
	public function build(array $props, string $route, string $query, PlainAddress $address): array {
		$query = trim($query);
		$block = $this->frame(props: $props, route: $route, query: $query, address: $address);
		if ($query === '') {
			return $block + $this->listing(rows: [], failed: []);
		}

		$endpoints = [
			'content'      => $this->endpoint(props: $props, key: 'contentEndpoint', fallback: $this->contentEndpoint(address: $address)),
			'subjects'     => $this->endpoint(props: $props, key: 'subjectsEndpoint', fallback: self::SUBJECTS_ENDPOINT),
			'publications' => $this->endpoint(props: $props, key: 'publicationsEndpoint', fallback: self::PUBLICATIONS_ENDPOINT),
		];
		$named     = array_filter($endpoints, fn (string $endpoint): bool => $endpoint !== '');
		$read      = $this->reader->read(endpoints: $named, term: $query);
		if ($read['answers'] === []) {
			return $block + $this->unavailable();
		}

		$rows = $this->results->merge(answers: $read['answers'], options: $props);

		return $block + $this->listing(rows: $this->rows(merged: $rows, address: $address, query: $query), failed: $read['failed']);
	}//end build()

	/**
	 * The form half of the block: what it shows whether or not the reads work.
	 *
	 * @param array<string, mixed> $props   The widget's props.
	 * @param string               $route   The page's route.
	 * @param string               $query   The term.
	 * @param PlainAddress         $address The page's addresses.
	 *
	 * @return array<string, mixed>
	 */
	private function frame(array $props, string $route, string $query, PlainAddress $address): array {
		$extra = [];
		if ($query !== '') {
			$extra['_search'] = $query;
		}

		return [
			'kind'      => 'search',
			'title'     => $this->string(value: $props['heading'] ?? null, fallback: ''),
			'action'    => $address->plainBase(),
			'route'     => '/'.trim($route, '/'),
			'portal'    => $address->portalSlug(),
			'label'     => $this->string(value: $props['inputLabel'] ?? null, fallback: $this->l10n->t('Search term')),
			'submit'    => $this->string(value: $props['submitLabel'] ?? null, fallback: $this->l10n->t('Search')),
			'query'     => $query,
			'fullUrl'   => $address->full(route: $route, extra: $extra),
			'fullLabel' => $this->l10n->t('Open the full page'),
		];
	}//end frame()

	/**
	 * The counts, the notice and the rows once at least one read answered.
	 *
	 * @param array<int, array<string, string>> $rows   The rows as the page shows them.
	 * @param array<int, string>                $failed The sources that could not be read.
	 *
	 * @return array<string, mixed>
	 */
	private function listing(array $rows, array $failed): array {
		$empty = '';
		if ($rows === [] && $failed === []) {
			$empty = $this->l10n->t('Nothing found for this search term.');
		}

		$notice = '';
		if ($failed !== []) {
			$notice = $this->l10n->t('Part of the website could not be searched right now. Try again later.');
		}

		return [
			'state'        => 'ok',
			'sentence'     => '',
			'notice'       => $notice,
			'total'        => count($rows),
			'totalText'    => $this->l10n->n('%n result', '%n results', count($rows)),
			'empty'        => $empty,
			'results'      => $rows,
			'previous'     => '',
			'next'         => '',
			'previousLabel' => '',
			'nextLabel'    => '',
			'pageText'     => '',
		];
	}//end listing()

	/**
	 * What a search in which every read failed shows.
	 *
	 * @return array<string, mixed>
	 */
	private function unavailable(): array {
		return [
			'state'    => 'unavailable',
			'sentence' => $this->l10n->t('The website cannot be searched here right now.'),
			'results'  => [],
		];
	}//end unavailable()

	/**
	 * The merged rows in the shape the search template draws.
	 *
	 * @param array<int, array<string, string>> $merged  The merged rows: kind, key, title, text and href.
	 * @param PlainAddress                    $address The page's addresses.
	 * @param string                          $query   The term, carried to a publication's plain page.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function rows(array $merged, PlainAddress $address, string $query): array {
		$rows = [];
		foreach ($merged as $row) {
			$extra = [];
			if ($row['kind'] === 'publication') {
				$extra['_search'] = $query;
			}

			$rows[] = [
				'kind'    => $this->kindLabel(kind: $row['kind']),
				'title'   => $row['title'],
				'href'    => $address->plain(route: $row['href'], extra: $extra),
				'date'    => '',
				'summary' => $row['text'],
			];
		}

		return $rows;
	}//end rows()

	/**
	 * The word a kind is shown with.
	 *
	 * @param string $kind The kind.
	 *
	 * @return string
	 */
	private function kindLabel(string $kind): string {
		return match ($kind) {
			'page'        => $this->l10n->t('Page'),
			'news'        => $this->l10n->t('News'),
			'subject'     => $this->l10n->t('Subject'),
			'product'     => $this->l10n->t('Product'),
			'publication' => $this->l10n->t('Publication'),
			default       => $kind,
		};
	}//end kindLabel()

	/**
	 * The content search of the request's portal.
	 *
	 * @param PlainAddress $address The page's addresses.
	 *
	 * @return string
	 */
	private function contentEndpoint(PlainAddress $address): string {
		$slug = $address->portalSlug();
		if ($slug === '') {
			return self::CONTENT_ENDPOINT;
		}

		return self::CONTENT_ENDPOINT.'?'.http_build_query(['portal' => $slug], '', '&', PHP_QUERY_RFC3986);
	}//end contentEndpoint()

	/**
	 * An endpoint prop: the fallback when absent, '' when the prop is an empty string (the read is left out).
	 *
	 * @param array<string, mixed> $props    The widget's props.
	 * @param string               $key      The prop.
	 * @param string               $fallback The default.
	 *
	 * @return string
	 */
	private function endpoint(array $props, string $key, string $fallback): string {
		if (array_key_exists($key, $props) === false || is_string($props[$key]) === false) {
			return $fallback;
		}

		return trim($props[$key]);
	}//end endpoint()

	/**
	 * A prop as a trimmed string, else the fallback.
	 *
	 * @param mixed  $value    The prop.
	 * @param string $fallback The default.
	 *
	 * @return string
	 */
	private function string(mixed $value, string $fallback): string {
		if (is_string($value) === true && trim($value) !== '') {
			return trim($value);
		}

		return $fallback;
	}//end string()
}//end class
