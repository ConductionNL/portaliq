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

		$out = [];
		foreach ($filters as $filter) {
			$kept = $this->filter(filter: $filter);
			if ($kept !== [] && isset($out[$kept['field']]) === false) {
				$out[$kept['field']] = $kept;
			}
		}

		if ($out === []) {
			return [];
		}

		return ['filters' => array_slice(array: array_values(array: $out), offset: 0, length: self::MAX)];
	}//end forEntry()

	/**
	 * One filter as `{field, label, labels?}`, or empty without a field name or a label.
	 *
	 * @param mixed $filter The filter as stored.
	 *
	 * @return array<string, mixed> The filter, or empty.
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

		$out    = ['field' => $field, 'label' => $label];
		$labels = $words->labels(labels: ($filter['labels'] ?? null));
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		return $out;
	}//end filter()
}//end class
