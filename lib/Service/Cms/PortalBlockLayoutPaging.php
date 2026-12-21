<?php

/**
 * Portaliq Portal Block Layout Paging
 *
 * How a portal pages a `collection` table (board conduction/PtTickets: "1 tot
 * 7 van 44 tickets" and the pages under the table): the rows per page and
 * the line under the table, per language under `lines`. Anything else is
 * left out, never guessed.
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
 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a collection table's paging to a fixed shape.
 *
 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
 */
class PortalBlockLayoutPaging {

	/**
	 * The fewest rows on a page.
	 */
	private const MIN_SIZE = 2;

	/**
	 * The most rows on a page.
	 */
	private const MAX_SIZE = 100;

	/**
	 * The entry's `paging` as `{size, line?, lines?}`, or nothing without a
	 * whole size between two and a hundred.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, array<string, mixed>> `['paging' => ...]`, or empty.
	 *
	 * @spec openspec/changes/tickets-table-paging-and-mine-chip/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-page-its-rows
	 */
	public function forEntry(array $entry): array {
		$paging = ($entry['paging'] ?? null);
		if (is_array($paging) === false) {
			return [];
		}

		$size = ($paging['size'] ?? null);
		if (is_int($size) === false || $size < self::MIN_SIZE || $size > self::MAX_SIZE) {
			return [];
		}

		$words = new PortalBlockLayoutTabs();
		$out   = ['size' => $size];
		$line  = $words->text(value: ($paging['line'] ?? ''));
		if ($line !== '') {
			$out['line'] = $line;
		}

		$lines = $words->labels(labels: ($paging['lines'] ?? null));
		if ($lines !== []) {
			$out['lines'] = $lines;
		}

		return ['paging' => $out];
	}//end forEntry()
}//end class
