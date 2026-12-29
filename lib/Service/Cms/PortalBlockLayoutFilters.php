<?php

/**
 * Portaliq Portal Block Layout Filters
 *
 * The choice filters a portal draws over a `collection` table (board
 * conduction/PtTickets: 'Alle apps', 'Prioriteit'): per filter the field it
 * narrows on and its words, per language under `labels`. The values to
 * choose from are the table's own rows; the portal names none. Anything else
 * is left out, never guessed.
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
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a collection table's choice filters to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
 */
class PortalBlockLayoutFilters {

	/**
	 * A field name.
	 */
	private const FIELD = '/^[A-Za-z][A-Za-z0-9_]*$/';

	/**
	 * At most this many filters over one table.
	 */
	private const MAX = 5;

	/**
	 * The entry's `filters` as a list of `{field, label, labels?}`, each
	 * field once; nothing when none is well formed.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, array<int, array<string, mixed>>> The entry's part.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
	 */
	public function forEntry(array $entry): array {
		$filters = ($entry['filters'] ?? null);
		if (is_array($filters) === false || array_is_list($filters) === false) {
			return [];
		}

		$kept = array_values(array_filter(array_map(fn (mixed $filter): array => $this->filter(filter: $filter), $filters)));
		// Each field once: the first filter on it stands.
		$kept = array_values(array_intersect_key($kept, array_unique(array_column($kept, 'field'))));
		if ($kept === []) {
			return [];
		}

		return ['filters' => array_slice(array: $kept, offset: 0, length: self::MAX)];
	}//end forEntry()

	/**
	 * One filter as `{field, label, mine?, pressed?, labels?}`, or empty without a field name or a label.
	 *
	 * @param mixed $filter The filter as stored.
	 *
	 * @return array<string, mixed> The filter, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
	 */
	private function filter(mixed $filter): array {
		if (is_array($filter) === false) {
			return [];
		}

		$words = new PortalBlockLayoutTabs();
		$field = $words->text(value: ($filter['field'] ?? ''));
		$label = $words->text(value: ($filter['label'] ?? ''));
		if (preg_match(self::FIELD, $field) !== 1 || $label === '') {
			return [];
		}

		$labels = $this->labels(words: $words, labels: ($filter['labels'] ?? null));

		return array_merge(['field' => $field, 'label' => $label], $this->chip(filter: $filter), $labels);
	}//end filter()

	/**
	 * The chip flags of a filter: `mine` keeps the signed-in person's own rows
	 * ("Gemeld door mij"), `pressed` starts that chip pressed so the list opens
	 * on them; a plain filter has neither.
	 *
	 * @param array<mixed> $filter The filter as stored.
	 *
	 * @return array<string, bool> The chip flags, or empty.
	 */
	private function chip(array $filter): array {
		if (($filter['mine'] ?? null) !== true) {
			return [];
		}

		if (($filter['pressed'] ?? null) === true) {
			return ['mine' => true, 'pressed' => true];
		}

		return ['mine' => true];
	}//end chip()

	/**
	 * A filter's label per language, as `['labels' => ...]`, or empty.
	 *
	 * @param PortalBlockLayoutTabs $words  The word rules.
	 * @param mixed                 $labels The labels as stored.
	 *
	 * @return array<string, array<string, string>> The labels part, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters
	 */
	private function labels(PortalBlockLayoutTabs $words, mixed $labels): array {
		$kept = $words->labels(labels: $labels);
		if ($kept === []) {
			return [];
		}

		return ['labels' => $kept];
	}//end labels()
}//end class
