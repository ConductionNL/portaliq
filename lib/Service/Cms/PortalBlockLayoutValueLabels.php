<?php

/**
 * Portaliq Portal Block Layout Value Labels
 *
 * A collection table's own words per stored value, by field (board
 * conduction/PtTickets reads priorities as P1 to P4): plain field names, each
 * with up to fifty values and their non-blank words. Anything else is left
 * out, never guessed.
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
 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a collection table's words per value to a fixed shape.
 *
 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
 */
class PortalBlockLayoutValueLabels {

	/**
	 * The most fields one table names words for.
	 */
	private const MAX_FIELDS = 20;

	/**
	 * The most values one field names words for.
	 */
	private const MAX_VALUES = 50;

	/**
	 * The longest word for a value.
	 */
	private const MAX_WORD = 80;

	/**
	 * The entry's `valueLabels` as `{field: {value: word}}`, or nothing when none is kept.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, array<string, array<string, string>>> `['valueLabels' => ...]`, or empty.
	 *
	 * @spec openspec/changes/block-value-labels/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-name-its-own-words-per-value
	 */
	public function forEntry(array $entry): array {
		$raw = ($entry['valueLabels'] ?? null);
		if (is_array($raw) === false) {
			return [];
		}

		$out = [];
		foreach (array_slice($raw, 0, self::MAX_FIELDS, true) as $field => $words) {
			if ($this->isField(field: $field) === true) {
				$out[$field] = $this->words(words: $words);
			}
		}

		$out = array_filter($out);
		if ($out === []) {
			return [];
		}

		return ['valueLabels' => $out];
	}//end forEntry()

	/**
	 * Whether a key is a plain field name.
	 *
	 * @param int|string $field The key.
	 *
	 * @return bool
	 */
	private function isField(int|string $field): bool {
		return is_string($field) === true && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,79}$/', $field) === 1;
	}//end isField()

	/**
	 * One field's words: string values to trimmed, non-blank words.
	 *
	 * @param mixed $words The words as stored.
	 *
	 * @return array<string, string>
	 */
	private function words(mixed $words): array {
		if (is_array($words) === false) {
			return [];
		}

		$kept = [];
		foreach (array_slice($words, 0, self::MAX_VALUES, true) as $value => $word) {
			if (is_string($word) === true && trim($word) !== '') {
				$kept[(string)$value] = mb_substr(trim($word), 0, self::MAX_WORD);
			}
		}

		return $kept;
	}//end words()
}//end class
