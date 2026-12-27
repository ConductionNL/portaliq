<?php

/**
 * Portaliq Column Empty Text Normaliser (client-environment-status)
 *
 * A column of a field of lines MAY carry `emptyText`, the word shown for a
 * line without a value ('geen' under Beschikbaar on board
 * conduction/PtEnvironment). A portal words it in its own language through
 * its texts. Totals never carry one.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a column's `emptyText` when it is a non-empty string of at most 200 characters.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals
 */
class ColumnEmptyTextNormaliser {
	/**
	 * The longest empty text kept.
	 */
	private const MAX_LENGTH = 200;

	/**
	 * The entry with its `emptyText` when the source declares a usable one.
	 *
	 * @param array<string, mixed> $entry   The column so far.
	 * @param array<mixed>         $source  The declared column.
	 * @param bool                 $allowed Whether the entry is a column (a total never carries one).
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-detail-field-may-read-as-a-table-of-lines-with-totals
	 */
	public function apply(array $entry, array $source, bool $allowed): array {
		$text = ($source['emptyText'] ?? null);
		if ($allowed === true && is_string($text) === true && $text !== '' && mb_strlen($text) <= self::MAX_LENGTH) {
			$entry['emptyText'] = $text;
		}

		return $entry;
	}//end apply()
}//end class
