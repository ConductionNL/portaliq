<?php

/**
 * The merged result list of a `nlSiteSearch` block on the plain page.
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
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Turns the answers of the three public reads (content search, subjects,
 * publications) into one list of `{kind, key, title, text, href}` rows, the
 * same way `mergeResults` in `src/site/lib/siteWideSearch.js` does for the
 * JavaScript block, so both renderings show the same results. It reads
 * nothing itself and adds no visibility rule: a row is only what the public
 * read it came from already returned.
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 */
class PlainSiteSearchResults {

	/**
	 * The kind of every row a result can have, in the order the block lists them.
	 *
	 * @var array<int, string>
	 */
	public const KINDS = ['page', 'news', 'subject', 'product', 'publication'];

	/**
	 * The sources of a search, in the order their rows are listed.
	 *
	 * @var array<int, string>
	 */
	private const SOURCES = ['content', 'subjects', 'publications'];

	private const ID_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9_-]{0,127}$/';

	/**
	 * One list from the three answers, a row of a kind and key once.
	 *
	 * @param array{content?: mixed, subjects?: mixed, publications?: mixed} $answers The answers by source.
	 * @param array<string, mixed>                                           $options The routes: `productRoutes`, `subjectRoute`, `detailRoute`.
	 *
	 * @return array<int, array{kind: string, key: string, title: string, text: string, href: string}>
	 *
	 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
	 */
	public function merge(array $answers, array $options=[]): array {
		$rows = [];
		foreach (self::SOURCES as $source) {
			foreach ($this->rowsOf(body: $answers[$source] ?? null) as $row) {
				$rows[] = $this->rowOf(source: $source, row: ['row' => $row, 'options' => $options]);
			}
		}

		return $this->distinct(rows: $rows);
	}//end merge()

	/**
	 * One row of one source as `{kind, key, title, text, href}`, or null when it cannot be listed.
	 *
	 * @param string                                               $source The source the row came from.
	 * @param array{row: mixed, options: array<string, mixed>}     $row    The row and the block's routes.
	 *
	 * @return array{kind: string, key: string, title: string, text: string, href: string}|null
	 */
	private function rowOf(string $source, array $row): ?array {
		return match ($source) {
			'content'  => $this->content(row: $row['row'], options: $row['options']),
			'subjects' => $this->subject(row: $row['row'], options: $row['options']),
			default    => $this->publication(row: $row['row'], options: $row['options']),
		};
	}//end rowOf()

	/**
	 * The rows without the ones that could not be read and without a repeated key.
	 *
	 * @param array<int, array{kind: string, key: string, title: string, text: string, href: string}|null> $rows The rows.
	 *
	 * @return array<int, array{kind: string, key: string, title: string, text: string, href: string}>
	 */
	private function distinct(array $rows): array {
		$seen    = [];
		$results = [];
		foreach ($rows as $row) {
			if ($row === null || isset($seen[$row['key']]) === true) {
				continue;
			}

			$seen[$row['key']] = true;
			$results[]         = $row;
		}

		return $results;
	}//end distinct()

	/**
	 * The rows of an answer: the list itself, or its `results`.
	 *
	 * @param mixed $body The answer.
	 *
	 * @return array<int, mixed>
	 */
	private function rowsOf(mixed $body): array {
		if (is_array($body) === false) {
			return [];
		}

		if (array_is_list($body) === true) {
			return $body;
		}

		if (is_array($body['results'] ?? null) === true) {
			return array_values($body['results']);
		}

		return [];
	}//end rowsOf()

	/**
	 * A page, news item or product from the content search.
	 *
	 * @param mixed                $row     One row.
	 * @param array<string, mixed> $options The block's routes.
	 *
	 * @return array{kind: string, key: string, title: string, text: string, href: string}|null
	 */
	private function content(mixed $row, array $options): ?array {
		$source = $this->arrayOf(value: $row);
		$href   = $this->inSiteRoute(route: $source['route'] ?? null);
		if ($href === '') {
			return null;
		}

		$kind = $this->contentKind(source: $source, options: $options);

		return [
			'kind'  => $kind,
			'key'   => $kind.':'.$this->firstText(values: [$source['id'] ?? null], fallback: $href),
			'title' => $this->firstText(values: [$source['title'] ?? null], fallback: ''),
			'text'  => $this->text(value: $source['summary'] ?? null),
			'href'  => $href,
		];
	}//end content()

	/**
	 * What a content row is: news, a product under one of the product routes, else a page.
	 *
	 * @param array<string, mixed> $source  The row.
	 * @param array<string, mixed> $options The block's routes.
	 *
	 * @return string
	 */
	private function contentKind(array $source, array $options): string {
		if (($source['kind'] ?? null) === 'news') {
			return 'news';
		}

		$href = $this->inSiteRoute(route: $source['route'] ?? null);
		if ($this->under(route: $href, prefixes: $options['productRoutes'] ?? []) === true) {
			return 'product';
		}

		return 'page';
	}//end contentKind()

	/**
	 * A subject from the subjects read.
	 *
	 * @param mixed                $row     One row.
	 * @param array<string, mixed> $options The block's routes.
	 *
	 * @return array{kind: string, key: string, title: string, text: string, href: string}|null
	 */
	private function subject(mixed $row, array $options): ?array {
		$source = $this->arrayOf(value: $row);
		$slug   = $this->idOf(value: $source['slug'] ?? ($source['@self']['slug'] ?? ''));
		if ($slug === '') {
			return null;
		}

		return [
			'kind'  => 'subject',
			'key'   => 'subject:'.$slug,
			'title' => $this->firstText(values: [$source['title'] ?? null, $source['name'] ?? null], fallback: $slug),
			'text'  => $this->text(value: $this->firstText(values: [$source['summary'] ?? null, $source['description'] ?? null], fallback: '')),
			'href'  => $this->trimRoute(route: $options['subjectRoute'] ?? '/onderwerp').'/'.$slug,
		];
	}//end subject()

	/**
	 * A Woo publication from the publications read.
	 *
	 * @param mixed                $row     One row.
	 * @param array<string, mixed> $options The block's routes.
	 *
	 * @return array{kind: string, key: string, title: string, text: string, href: string}|null
	 */
	private function publication(mixed $row, array $options): ?array {
		$fields = $this->publicationFields(source: $this->arrayOf(value: $row));
		if ($fields['id'] === '') {
			return null;
		}

		return [
			'kind'  => 'publication',
			'key'   => 'publication:'.$fields['id'],
			'title' => $this->firstText(values: [$fields['title']], fallback: ''),
			'text'  => $this->text(value: $fields['summary']),
			'href'  => $this->trimRoute(route: $options['detailRoute'] ?? '/publicatie').'/'.$fields['id'],
		];
	}//end publication()

	/**
	 * The id, title and summary of a publication row, read from the row or its `@self` block.
	 *
	 * @param array<string, mixed> $source The row.
	 *
	 * @return array{id: string, title: mixed, summary: mixed}
	 */
	private function publicationFields(array $source): array {
		$self = $this->arrayOf(value: $source['@self'] ?? null);

		return [
			'id'      => $this->idOf(value: $self['id'] ?? ($source['id'] ?? '')),
			'title'   => ($source['name'] ?? ($self['name'] ?? ($self['title'] ?? ($source['title'] ?? '')))),
			'summary' => ($self['summary'] ?? ($source['description'] ?? ($source['summary'] ?? ''))),
		];
	}//end publicationFields()

	/**
	 * The route when it is an in-site path, else ''.
	 *
	 * @param mixed $route The route.
	 *
	 * @return string
	 */
	private function inSiteRoute(mixed $route): string {
		if (is_string($route) === false) {
			return '';
		}

		$path = trim($route);
		if (str_starts_with($path, '/') === false || str_starts_with($path, '//') === true || str_contains($path, '\\') === true) {
			return '';
		}

		return $path;
	}//end inSiteRoute()

	/**
	 * Whether a route is one of the prefixes or below it.
	 *
	 * @param string $route    The route.
	 * @param mixed  $prefixes The prefixes.
	 *
	 * @return boolean
	 */
	private function under(string $route, mixed $prefixes): bool {
		foreach ($this->arrayOf(value: $prefixes) as $prefix) {
			if ($this->isUnder(route: $route, prefix: $prefix) === true) {
				return true;
			}
		}

		return false;
	}//end under()

	/**
	 * Whether a route is this prefix or below it; anything but a string prefix is not.
	 *
	 * @param string $route  The route.
	 * @param mixed  $prefix One prefix.
	 *
	 * @return boolean
	 */
	private function isUnder(string $route, mixed $prefix): bool {
		if (is_string($prefix) === false) {
			return false;
		}

		$head = rtrim($prefix, '/');

		return ($head !== '' && ($route === $head || str_starts_with($route, $head.'/') === true));
	}//end isUnder()

	/**
	 * The value when it is an array, else an empty one.
	 *
	 * @param mixed $value The value.
	 *
	 * @return array<mixed>
	 */
	private function arrayOf(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		return $value;
	}//end arrayOf()

	/**
	 * The id when it is a safe path segment, else ''.
	 *
	 * @param mixed $value The id.
	 *
	 * @return string
	 */
	private function idOf(mixed $value): string {
		if (is_string($value) === false && is_int($value) === false) {
			return '';
		}

		$id = (string) $value;
		if (preg_match(self::ID_PATTERN, $id) !== 1) {
			return '';
		}

		return $id;
	}//end idOf()

	/**
	 * The first value that is a non-empty string, else the fallback.
	 *
	 * @param array<int, mixed> $values   The candidates.
	 * @param string            $fallback The fallback.
	 *
	 * @return string
	 */
	private function firstText(array $values, string $fallback): string {
		foreach ($values as $value) {
			if (is_string($value) === true && trim($value) !== '') {
				return $value;
			}
		}

		return $fallback;
	}//end firstText()

	/**
	 * A short text: trimmed, at most 200 characters, '' when it is no string.
	 *
	 * @param mixed $value The text.
	 *
	 * @return string
	 */
	private function text(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		return mb_substr(trim($value), 0, 200);
	}//end text()

	/**
	 * A route without its trailing slashes.
	 *
	 * @param mixed $route The route.
	 *
	 * @return string
	 */
	private function trimRoute(mixed $route): string {
		if (is_string($route) === false) {
			return '';
		}

		return rtrim($route, '/');
	}//end trimRoute()
}//end class
