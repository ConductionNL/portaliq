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
	 * The most sentences a list of leads keeps.
	 */
	private const MAX_SENTENCES = 4;

	/**
	 * The most conditions one lead's `where` may hold.
	 */
	private const MAX_CONDITIONS = 3;

	/**
	 * Keep a well-formed lead: a `one` text whose places hold as a note's do,
	 * a `many` text whose only place is `{count}`, at least one of the two,
	 * and an optional `where` as a note's. A list of such leads (at most
	 * four, board conduction/PtTickets "3 open. 1 wacht op je antwoord.")
	 * keeps its well-formed entries in order. The key goes otherwise.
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
		if (is_array($declared) === false || $declared === []) {
			return $collection;
		}

		$projected = ($collection['fields'] ?? null);
		if (array_is_list($declared) === false) {
			$lead = $this->sentence(declared: $declared, projected: $projected);
			if ($lead !== []) {
				$collection[self::KEY] = $lead;
			}

			return $collection;
		}

		$leads = $this->sentences(declared: $declared, projected: $projected);
		if ($leads !== []) {
			$collection[self::KEY] = $leads;
		}

		return $collection;
	}//end normalise()

	/**
	 * The well-formed leads of a list, in order, at most four.
	 *
	 * @param array<mixed>      $declared  The declared list.
	 * @param array<mixed>|null $projected The fields the collection projects.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function sentences(array $declared, mixed $projected): array {
		$leads = [];
		foreach ($declared as $entry) {
			if (is_array($entry) === false || count($leads) >= self::MAX_SENTENCES) {
				continue;
			}

			$lead = $this->sentence(declared: $entry, projected: $projected);
			if ($lead !== []) {
				$leads[] = $lead;
			}
		}

		return $leads;
	}//end sentences()

	/**
	 * One well-formed lead sentence, or [] when it does not hold.
	 *
	 * @param array<mixed>      $declared  The declared lead.
	 * @param array<mixed>|null $projected The fields the collection projects.
	 *
	 * @return array<string, mixed>
	 */
	private function sentence(array $declared, mixed $projected): array {
		$notes = new CollectionDetailNotesKey();
		$lead  = [];
		$one   = ($declared['one'] ?? null);
		if ($notes->isText(text: $one, projected: $projected) === true) {
			$lead['one'] = trim($one);
		}

		$many = ($declared['many'] ?? null);
		if ($this->isCountText(text: $many) === true) {
			$lead['many'] = trim($many);
		}

		$none = ($declared['none'] ?? null);
		if ($this->isPlainText(text: $none) === true) {
			$lead['none'] = trim($none);
		}

		if ($lead === []) {
			return [];
		}

		if (array_key_exists('where', $declared) === true) {
			$where = $this->conditions(where: $declared['where'], projected: $projected);
			if ($where === []) {
				// A condition that does not hold would speak of every row.
				return [];
			}

			$lead['where'] = $where;
		}

		return $lead;
	}//end sentence()

	/**
	 * A lead's `where`: one condition as a note's, or a list of at most three
	 * that must all hold (board conduction/PtTickets: open AND breached). A
	 * condition may name `field.key` of a projected object field. [] when any
	 * condition does not hold.
	 *
	 * @param mixed $where     The declared condition(s).
	 * @param mixed $projected The fields the collection projects.
	 *
	 * @return array<mixed>
	 */
	private function conditions(mixed $where, mixed $projected): array {
		if (is_array($where) === false || $where === []) {
			return [];
		}

		if (array_is_list($where) === false) {
			return $this->condition(where: $where, projected: $projected);
		}

		if (count($where) > self::MAX_CONDITIONS) {
			return [];
		}

		$kept = [];
		foreach ($where as $one) {
			$condition = $this->condition(where: $one, projected: $projected);
			if ($condition === []) {
				return [];
			}

			$kept[] = $condition;
		}

		return $kept;
	}//end conditions()

	/**
	 * One condition: a note's `where`, whose field may also be `field.key`
	 * when `field` is projected. [] when it does not hold.
	 *
	 * @param mixed $where     The declared condition.
	 * @param mixed $projected The fields the collection projects.
	 *
	 * @return array<string, mixed>
	 */
	private function condition(mixed $where, mixed $projected): array {
		if (is_array($where) === false || is_string($where['field'] ?? null) === false) {
			return [];
		}

		$path  = $where['field'];
		$parts = explode('.', $path);
		if (count($parts) > 2) {
			return [];
		}

		$kept = (new CollectionDetailNotesKey())->where(
			where: ['field' => $parts[0], 'values' => ($where['values'] ?? [])],
			projected: $projected
		);
		if ($kept === [] || (count($parts) === 2 && preg_match('/^[A-Za-z0-9_]{1,100}$/', $parts[1]) !== 1)) {
			return [];
		}

		$kept['field'] = $path;
		return $kept;
	}//end condition()

	/**
	 * Whether a value is a `none` text: not blank, at most 1000 characters,
	 * and without places (nothing is counted when it is said).
	 *
	 * @param mixed $text The declared text.
	 *
	 * @return bool
	 */
	private function isPlainText(mixed $text): bool {
		return is_string($text) === true
			&& trim($text) !== ''
			&& mb_strlen($text) <= self::MAX_TEXT_LENGTH
			&& preg_match('/[{}]/', $text) !== 1;
	}//end isPlainText()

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
