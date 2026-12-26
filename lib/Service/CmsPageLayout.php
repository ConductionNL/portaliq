<?php

/**
 * Portaliq Cms Page Layout
 *
 * The layout keys of a stored grid page: its aside column and column gap,
 * its rows on a band of the theme, and the trail it names above itself.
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
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Shapes a grid page's layout keys for the API. Built by CmsReader.
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-all-content-must-be-scoped-to-a-portal
 */
final class CmsPageLayout {
	/**
	 * A grid body's layout keys: its columns, its bands and its trail, each
	 * only when the page names them.
	 *
	 * @param array $body The stored body.
	 *
	 * @return array `aside`, `columnGap`, `bands` and `trail` when asked for.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-paint-rows-on-a-band-of-the-theme-req-rob-001
	 * @spec openspec/specs/site-look/spec.md#requirement-a-page-may-name-its-own-trail
	 */
	public function keys(array $body): array {
		return $this->columns(body: $body) + $this->bands(body: $body) + $this->trail(body: $body);
	}//end keys()

	/**
	 * The page's columns: a fixed-width aside column, when the page asks for
	 * one (site-aside-column), and the room between its columns, when it
	 * names one (board rijkshuisstijl/PtStart); the site checks the ranges.
	 *
	 * @param array $body The stored body.
	 *
	 * @return array `aside` and `columnGap` when asked for, or nothing.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-give-its-aside-a-fixed-width
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-name-the-room-between-its-columns
	 */
	private function columns(array $body): array {
		$columns = [];
		if (is_numeric($body['columnGap'] ?? null) === true) {
			$columns['columnGap'] = (int) $body['columnGap'];
		}

		$aside = $body['aside'] ?? null;
		if (is_array($aside) === false || is_numeric($aside['width'] ?? null) === false) {
			return $columns;
		}

		$gap = null;
		if (is_numeric($aside['gap'] ?? null) === true) {
			$gap = (int) $aside['gap'];
		}

		return ['aside' => ['width' => (int) $aside['width'], 'gap' => $gap]] + $columns;
	}//end columns()

	/**
	 * The rows the page paints on a band of the theme, when it names any
	 * (rows-on-a-band): each `from`, `to` and `tone`, as integers and a
	 * string; the site checks the range and the tone.
	 *
	 * @param array $body The stored body.
	 *
	 * @return array `['bands' => ...]`, or nothing.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-paint-rows-on-a-band-of-the-theme-req-rob-001
	 */
	private function bands(array $body): array {
		$bands = [];
		foreach ((array)($body['bands'] ?? []) as $band) {
			if (is_array($band) === false || is_numeric($band['from'] ?? null) === false
				|| is_numeric($band['to'] ?? null) === false || is_string($band['tone'] ?? null) === false
			) {
				continue;
			}

			$bands[] = ['from' => (int)$band['from'], 'to' => (int)$band['to'], 'tone' => $band['tone']];
		}

		if ($bands === []) {
			return [];
		}

		return ['bands' => $bands];
	}//end bands()

	/**
	 * The crumbs a page names above itself, when it names any (board
	 * frankendesk/PtService): each `label` and in-site `route` as strings, at
	 * most five; the site checks the words and the route again.
	 *
	 * @param array $body The stored body.
	 *
	 * @return array `['trail' => ...]`, or nothing.
	 *
	 * @spec openspec/specs/site-look/spec.md#requirement-a-page-may-name-its-own-trail
	 */
	private function trail(array $body): array {
		$named = array_map(fn (mixed $crumb): ?array => $this->crumb(crumb: $crumb), (array)($body['trail'] ?? []));
		$trail = array_slice(array: array_values(array: array_filter(array: $named)), offset: 0, length: 5);
		if ($trail === []) {
			return [];
		}

		return ['trail' => $trail];
	}//end trail()

	/**
	 * One crumb with a label and an in-site route, or null when it names neither properly.
	 *
	 * @param mixed $crumb The stored crumb.
	 *
	 * @return array{label: string, route: string}|null
	 */
	private function crumb(mixed $crumb): ?array {
		$words = $this->words(crumb: $crumb);
		if ($words === null || $words['label'] === '' || str_starts_with($words['route'], '/') === false
			|| str_starts_with($words['route'], '//') === true
		) {
			return null;
		}

		return $words;
	}//end crumb()

	/**
	 * The trimmed label and route of a crumb that holds both as strings, or null.
	 *
	 * @param mixed $crumb The stored crumb.
	 *
	 * @return array{label: string, route: string}|null
	 */
	private function words(mixed $crumb): ?array {
		if (is_array($crumb) === false || is_string($crumb['label'] ?? null) === false
			|| is_string($crumb['route'] ?? null) === false
		) {
			return null;
		}

		return ['label' => trim($crumb['label']), 'route' => trim($crumb['route'])];
	}//end words()
}//end class
