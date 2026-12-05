<?php

/**
 * Portaliq Collection Lead Key
 *
 * A collection MAY lead its table with one sentence about the rows that match
 * a condition: `one` filled from the single matching row, `many` with their
 * `{count}` ("Eén factuur staat open: € 185 ...", board zuidwaard/PtInvoices).
 * Presentation only, and fail-closed: anything malformed is dropped.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-lead-its-table-with-a-sentence
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a collection's well-formed `lead`, or nothing.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-lead-its-table-with-a-sentence
 */
class CollectionLeadKey {
	/**
	 * The manifest key on a collection.
	 */
	public const KEY = 'lead';

	/**
	 * The longest `many` text kept.
	 */
	private const MAX_TEXT_LENGTH = 1000;

	/**
	 * Keep a well-formed lead: a `one` text whose places hold as a note's do,
	 * a `many` text whose only place is `{count}`, at least one of the two,
	 * and an optional `where` as a note's. The key goes otherwise.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-lead-its-table-with-a-sentence
	 */
	public function normalise(array $collection): array {
		if (array_key_exists(self::KEY, $collection) === false) {
			return $collection;
		}

		$declared = $collection[self::KEY];
		unset($collection[self::KEY]);
		if (is_array($declared) === false) {
			return $collection;
		}

		$projected = ($collection['fields'] ?? null);
		$notes     = new CollectionDetailNotesKey();
		$lead      = [];
		$one       = ($declared['one'] ?? null);
		if ($notes->isText(text: $one, projected: $projected) === true) {
			$lead['one'] = trim($one);
		}

		$many = ($declared['many'] ?? null);
		if ($this->isCountText(text: $many) === true) {
			$lead['many'] = trim($many);
		}

		if ($lead === []) {
			return $collection;
		}

		if (array_key_exists('where', $declared) === true) {
			$where = $notes->where(where: $declared['where'], projected: $projected);
			if ($where === []) {
				// A condition that does not hold would speak of every row.
				return $collection;
			}

			$lead['where'] = $where;
		}

		$collection[self::KEY] = $lead;
		return $collection;
	}//end normalise()

	/**
	 * Whether a value is a `many` text: not blank, at most 1000 characters,
	 * and `{count}` its only kind of place.
	 *
	 * @param mixed $text The declared text.
	 *
	 * @return bool
	 */
	private function isCountText(mixed $text): bool {
		if (is_string($text) === false || trim($text) === '' || mb_strlen($text) > self::MAX_TEXT_LENGTH) {
			return false;
		}

		preg_match_all('/\{([^{}]*)\}/', $text, $places);
		foreach ($places[1] as $place) {
			if ($place !== 'count') {
				return false;
			}
		}

		return true;
	}//end isCountText()
}//end class
