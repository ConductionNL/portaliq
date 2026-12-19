<?php

/**
 * Portaliq Portal Block Layout Search
 *
 * The search field a portal draws over a `collection` table (board
 * conduction/PtTickets: 'Zoek in tickets'): its words, per language under
 * `labels`. The rows it filters are the table's own; it names no fields.
 * Anything else is left out, never guessed.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a collection table's search field, or its export button, to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
class PortalBlockLayoutSearch {

	/**
	 * The entry's `search` (or the part `$key` names, such as `export`) as
	 * `{label, labels?}`, or nothing without a label.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 * @param string               $key   The part of the entry: `search` or `export`.
	 *
	 * @return array<string, array<string, mixed>> `[$key => ...]`, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
	 */
	public function forEntry(array $entry, string $key='search'): array {
		$search = ($entry[$key] ?? null);
		if (is_array($search) === false) {
			return [];
		}

		$words = new PortalBlockLayoutTabs();
		$label = $words->text(value: ($search['label'] ?? ''));
		if ($label === '') {
			return [];
		}

		$out    = ['label' => $label];
		$labels = $words->labels(labels: ($search['labels'] ?? null));
		if ($labels !== []) {
			$out['labels'] = $labels;
		}

		// The hint inside the field, which a board may word apart from the label.
		$placeholder = $words->text(value: ($search['placeholder'] ?? ''));
		if ($placeholder !== '') {
			$out['placeholder'] = $placeholder;
			$placeholders       = $words->labels(labels: ($search['placeholders'] ?? null));
			if ($placeholders !== []) {
				$out['placeholders'] = $placeholders;
			}
		}

		return [$key => $out];
	}//end forEntry()
}//end class
