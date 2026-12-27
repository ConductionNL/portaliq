<?php

/**
 * Portaliq Block Note Row Filter
 *
 * Which row of its block a note filled from the record is filled from
 * (`fromRow: {field, in}`, board commonground/PtCredentials "Staat klaar":
 * the first handover that waits).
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
 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Keeps a note's `fromRow` in shape. Built by PortalBlockNotes.
 *
 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
 */
class BlockNoteRowFilter {

	/**
	 * The most values a filter keeps.
	 */
	private const MAX_VALUES = 12;

	/**
	 * The note's `fromRow`, only on a note filled from the record and only
	 * when it names a field and at least one value; values are kept as text.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> `['fromRow' => ['field' => ..., 'in' => [...]]]`, or nothing.
	 *
	 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
	 */
	public function project(array $note): array {
		$given = ($note['fromRow'] ?? null);
		if (($note['fromRecord'] ?? null) !== true || is_array($given) === false) {
			return [];
		}

		$field  = ($given['field'] ?? null);
		$values = ($given['in'] ?? null);
		if (is_string($field) === false
			|| preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,79}$/', $field) !== 1
			|| is_array($values) === false
			|| $values === []
		) {
			return [];
		}

		$kept = array_map(
			static fn (mixed $value): string => match (is_scalar($value)) {
				true => (string) $value,
				false => '',
			},
			array_slice(array_values($values), 0, self::MAX_VALUES)
		);

		return ['fromRow' => ['field' => $field, 'in' => $kept]];
	}//end project()
}//end class
