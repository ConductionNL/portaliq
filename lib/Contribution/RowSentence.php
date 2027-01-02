<?php

/**
 * Portaliq Row Sentence (row-sentence-field-paths)
 *
 * The rule a dated row's sentence (`titleTemplate`, `subtitleTemplate`)
 * is kept by: a task title's rule, with a place that may name a path into a
 * projected field ("{invoiceLines.0.itemName}").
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-rows-sentence-may-name-a-path-into-a-field
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps one sentence of a `display: rows` block.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-rows-sentence-may-name-a-path-into-a-field
 */
class RowSentence {
	/**
	 * The longest sentence kept.
	 */
	private const MAX_LENGTH = 200;

	/**
	 * A place: a field name, then optionally `.key` or `.index` steps, and optionally `:time`
	 * (the moment with its clock time, row-sub-line-time).
	 */
	private const PLACE = '/\{([A-Za-z_][A-Za-z0-9_]*(?:\.[A-Za-z0-9_]+){0,3})(?::time)?\}/';

	/**
	 * The trimmed sentence when it fits, else null. A sentence without places
	 * is kept as it is; with places, the first step of every place must be a
	 * field the collection projects (any field when it lists none).
	 *
	 * @param mixed                $declared   The declared sentence.
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return string|null
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-rows-sentence-may-name-a-path-into-a-field
	 */
	public function kept(mixed $declared, array $collection): ?string {
		if ($this->fits(declared: $declared) === false) {
			return null;
		}

		if ($this->namesNoPlace(declared: $declared) === true) {
			return trim($declared);
		}

		if ($this->placesAllowed(declared: $declared, collection: $collection) === false) {
			return null;
		}

		return trim($declared);
	}//end kept()

	/**
	 * Whether the declared value is a non-blank string of at most the longest length.
	 *
	 * @param mixed $declared The declared sentence.
	 *
	 * @return bool
	 */
	private function fits(mixed $declared): bool {
		if (is_string($declared) === false || trim($declared) === '') {
			return false;
		}

		return mb_strlen($declared) <= self::MAX_LENGTH;
	}//end fits()

	/**
	 * Whether the sentence holds no brace at all, so it names no place.
	 *
	 * @param string $declared The declared sentence.
	 *
	 * @return bool
	 */
	private function namesNoPlace(string $declared): bool {
		return str_contains($declared, '{') === false && str_contains($declared, '}') === false;
	}//end namesNoPlace()

	/**
	 * Whether the sentence names at least one place and every place starts at a known field.
	 *
	 * @param string               $declared   The declared sentence.
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return bool
	 */
	private function placesAllowed(string $declared, array $collection): bool {
		preg_match_all(self::PLACE, $declared, $places);

		return $places[1] !== [] && $this->fieldsKnown(places: $places[1], fields: ($collection['fields'] ?? null));
	}//end placesAllowed()

	/**
	 * Whether the first step of every place is among the collection's fields.
	 *
	 * @param array<int, string> $places The places in the sentence.
	 * @param mixed              $fields The collection's declared fields.
	 *
	 * @return bool
	 */
	private function fieldsKnown(array $places, mixed $fields): bool {
		if (is_array($fields) === false) {
			return true;
		}

		foreach ($places as $place) {
			if (in_array(explode('.', $place)[0], $fields, true) === false) {
				return false;
			}
		}

		return true;
	}//end fieldsKnown()
}//end class
