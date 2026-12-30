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
 * Keeps a note's `fromRow` and `whenRecord` in shape. Built by PortalBlockNotes.
 *
 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
 */
class BlockNoteRowFilter {

	/**
	 * The most values a filter keeps.
	 */
	private const MAX_VALUES = 12;

	/**
	 * The note's `fromRow` and `whenRecord`, only on a note filled from the
	 * record and only when each names a field and at least one value; values
	 * are kept as text.
	 *
	 * @param array<string, mixed> $note The note as stored.
	 *
	 * @return array<string, mixed> `fromRow` and `whenRecord` as `['field' => ..., 'in' => [...]]`, or nothing.
	 *
	 * @spec openspec/changes/block-note-from-a-row/specs/portal-contribution-contract/spec.md#requirement-a-note-above-a-block-may-be-filled-from-the-first-row-that-matches
	 */
	public function project(array $note): array {
		if (($note['fromRecord'] ?? null) !== true) {
			return [];
		}

		return array_merge(
			$this->filter(key: 'fromRow', given: ($note['fromRow'] ?? null)),
			$this->filter(key: 'whenRecord', given: ($note['whenRecord'] ?? null))
		);
	}//end project()

	/**
	 * A page head button's `fromRow` (board commonground/PtCredentials "Bekijk
	 * wat klaarstaat"), kept only when it names a field and at least one value.
	 *
	 * @param mixed $given The button's `fromRow` as stored.
	 *
	 * @return array<string, mixed> `['fromRow' => ['field' => ..., 'in' => [...]]]`, or nothing.
	 *
	 * @spec openspec/changes/head-button-opens-a-row-action/specs/portal-contribution-contract/spec.md#requirement-a-page-head-button-may-open-a-row-action-on-the-first-row-that-matches
	 */
	public function fromRow(mixed $given): array {
		return $this->filter(key: 'fromRow', given: $given);
	}//end fromRow()

	/**
	 * One filter kept under its key, only when it names a field and at least
	 * one value: `fromRow` picks the block's row, `whenRecord` the states of
	 * the open record the note is drawn for (board commonground/PtCredentialDone).
	 *
	 * @param string $key   The filter's key.
	 * @param mixed  $given The filter as stored.
	 *
	 * @return array<string, mixed> `[$key => ['field' => ..., 'in' => [...]]]`, or nothing.
	 *
	 * @spec openspec/changes/credential-done-step/specs/portal-contribution-contract/spec.md#requirement-a-main-column-note-may-be-filled-from-the-open-record-and-shown-for-some-of-its-states
	 */
	private function filter(string $key, mixed $given): array {
		if (is_array($given) === false) {
			return [];
		}

		$values = ($given['in'] ?? null);
		if ($this->isField(field: ($given['field'] ?? null)) === false || $this->hasValues(values: $values) === false) {
			return [];
		}

		return [$key => ['field' => $given['field'], 'in' => $this->texts(values: $values)]];
	}//end filter()

	/**
	 * Whether a value is a field name a row may carry.
	 *
	 * @param mixed $field The value.
	 *
	 * @return bool True for a field name.
	 */
	private function isField(mixed $field): bool {
		return is_string($field) === true && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,79}$/', $field) === 1;
	}//end isField()

	/**
	 * Whether a value is a list with at least one value.
	 *
	 * @param mixed $values The value.
	 *
	 * @return bool True for a non-empty list.
	 */
	private function hasValues(mixed $values): bool {
		return is_array($values) === true && $values !== [];
	}//end hasValues()

	/**
	 * The first values as text; a value that is not a scalar reads as ''.
	 *
	 * @param array<mixed> $values The values as stored.
	 *
	 * @return array<int, string> The values.
	 */
	private function texts(array $values): array {
		return array_map(
			static fn (mixed $value): string => match (is_scalar($value)) {
				true => (string) $value,
				false => '',
			},
			array_slice(array_values($values), 0, self::MAX_VALUES)
		);
	}//end texts()
}//end class
