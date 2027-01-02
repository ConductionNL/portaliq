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
	 * The word a row's kind is shown with, as a key of the catalogue.
	 *
	 * @var array<string, string>
	 */
	private const KINDS = ['page' => 'Page', 'news' => 'News', 'subject' => 'Subject', 'product' => 'Product', 'publication' => 'Publication'];

	/**
	 * The paging the template asks for; the site search has one page.
	 *
	 * @var array<string, string>
	 */
	private const NO_PAGING = ['previous' => '', 'next' => '', 'previousLabel' => '', 'nextLabel' => '', 'pageText' => ''];

	/**
	 * Constructor.
	 *
	 * @param PlainSiteSearchReader  $reader  The three public reads.
	 * @param PlainSiteSearchResults $results The merge of their answers.
	 * @param IL10N                  $l10n    The words.
	 * @param PlainProps             $props   The reads of the widget's props.
	 */
	public function __construct(
		private readonly PlainSiteSearchReader $reader,
		private readonly PlainSiteSearchResults $results,
		private readonly IL10N $l10n,
		private readonly PlainProps $props,
	) {
	}//end __construct()

	/**
	 * The search block of one widget.
	 *
	 * @param array<string, mixed> $props   The widget's props.
	 * @param PlainContext         $context The request: the page's route, the term and the addresses.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
	 */
	public function build(array $props, PlainContext $context): array {
		$term  = trim($context->query);
		$block = $this->form(props: $props, context: $context);
		if ($term === '') {
			return $block + $this->listing(rows: [], failed: []);
		}

		$read = $this->reader->read(endpoints: $this->endpoints(props: $props, context: $context), term: $term);
		if ($read['answers'] === []) {
			return $block + $this->unavailable();
		}

		$rows = $this->results->merge(answers: $read['answers'], options: $props);

		return $block + $this->listing(rows: $this->rows(merged: $rows, context: $context), failed: $read['failed']);
	}//end build()

	/**
	 * The endpoint of each read that the props do not leave out.
	 *
	 * A prop that is an empty string, or not a string, leaves that read out.
	 *
	 * @param array<string, mixed> $props   The widget's props.
	 * @param PlainContext         $context The request.
	 *
	 * @return array<string, string>
	 */
	private function endpoints(array $props, PlainContext $context): array {
		$props += [
			'contentEndpoint'      => $this->contentEndpoint(slug: $context->address->portalSlug()),
			'subjectsEndpoint'     => self::SUBJECTS_ENDPOINT,
			'publicationsEndpoint' => self::PUBLICATIONS_ENDPOINT,
		];
		$named = [
			'content'      => $props['contentEndpoint'],
			'subjects'     => $props['subjectsEndpoint'],
			'publications' => $props['publicationsEndpoint'],
		];

		return array_filter(array_map(fn (mixed $endpoint): string => $this->props->string(value: $endpoint, fallback: ''), $named));
	}//end endpoints()

	/**
	 * The form half of the block: what it shows whether or not the reads work.
	 *
	 * @param array<string, mixed> $props   The widget's props.
	 * @param PlainContext         $context The request.
	 *
	 * @return array<string, mixed>
	 */
	private function form(array $props, PlainContext $context): array {
		$address = $context->address;

		return [
			'kind'   => 'search',
			'title'  => $this->props->string(value: $props['heading'] ?? null, fallback: ''),
			'action' => $address->plainBase(),
			'route'  => '/'.trim($context->route, '/'),
			'portal' => $address->portalSlug(),
			'query'  => trim($context->query),
		] + $this->formWords(props: $props) + ['fullUrl' => $this->fullUrl(context: $context)];
	}//end form()

	/**
	 * The words of the form: the field label, the button and the link to the full page.
	 *
	 * @param array<string, mixed> $props The widget's props.
	 *
	 * @return array<string, string>
	 */
	private function formWords(array $props): array {
		return [
			'label'     => $this->props->string(value: $props['inputLabel'] ?? null, fallback: $this->l10n->t('Search term')),
			'submit'    => $this->props->string(value: $props['submitLabel'] ?? null, fallback: $this->l10n->t('Search')),
			'fullLabel' => $this->l10n->t('Open the full page'),
		];
	}//end formWords()

	/**
	 * The address of the full page, carrying the term.
	 *
	 * @param PlainContext $context The request.
	 *
	 * @return string
	 */
	private function fullUrl(PlainContext $context): string {
		$extra = [];
		if (trim($context->query) !== '') {
			$extra['_search'] = trim($context->query);
		}

		return $context->address->full(route: $context->route, extra: $extra);
	}//end fullUrl()

	/**
	 * The counts, the notices and the rows once at least one read answered.
	 *
	 * @param array<int, array<string, string>> $rows   The rows as the page shows them.
	 * @param array<int, string>                $failed The sources that could not be read.
	 *
	 * @return array<string, mixed>
	 */
	private function listing(array $rows, array $failed): array {
		return [
			'state'         => 'ok',
			'sentence'      => '',
			'notice'        => $this->notice(failed: $failed),
			'total'         => count($rows),
			'totalText'     => $this->l10n->n('%n result', '%n results', count($rows)),
			'empty'         => $this->emptyText(rows: $rows, failed: $failed),
			'results'       => $rows,
		] + self::NO_PAGING;
	}//end listing()

	/**
	 * The notice that part of the site could not be searched, or ''.
	 *
	 * @param array<int, string> $failed The sources that could not be read.
	 *
	 * @return string
	 */
	private function notice(array $failed): string {
		if ($failed === []) {
			return '';
		}

		return $this->l10n->t('Part of the website could not be searched right now. Try again later.');
	}//end notice()

	/**
	 * The sentence for a search that found nothing, or ''.
	 *
	 * @param array<int, array<string, string>> $rows   The rows.
	 * @param array<int, string>                $failed The sources that could not be read.
	 *
	 * @return string
	 */
	private function emptyText(array $rows, array $failed): string {
		if ($rows !== [] || $failed !== []) {
			return '';
		}

		return $this->l10n->t('Nothing found for this search term.');
	}//end emptyText()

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
	 * @param PlainContext                      $context The request.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function rows(array $merged, PlainContext $context): array {
		return array_map(fn (array $row): array => $this->row(row: $row, context: $context), $merged);
	}//end rows()

	/**
	 * One merged row as the page shows it.
	 *
	 * A publication's link carries the term, as the block's does.
	 *
	 * @param array<string, string> $row     The merged row.
	 * @param PlainContext          $context The request.
	 *
	 * @return array<string, string>
	 */
	private function row(array $row, PlainContext $context): array {
		$extra = [];
		if ($row['kind'] === 'publication') {
			$extra['_search'] = trim($context->query);
		}

		return [
			'kind'    => $this->l10n->t(self::KINDS[$row['kind']] ?? $row['kind']),
			'title'   => $this->props->string(value: $row['title'], fallback: $this->l10n->t('Untitled')),
			'href'    => $context->address->plain(route: $row['href'], extra: $extra),
			'date'    => '',
			'summary' => $row['text'],
		];
	}//end row()

	/**
	 * The content search of the request's portal.
	 *
	 * @param string $slug The portal slug, '' when the host names it.
	 *
	 * @return string
	 */
	private function contentEndpoint(string $slug): string {
		if ($slug === '') {
			return self::CONTENT_ENDPOINT;
		}

		return self::CONTENT_ENDPOINT.'?'.http_build_query(['portal' => $slug], '', '&', PHP_QUERY_RFC3986);
	}//end contentEndpoint()
}//end class
