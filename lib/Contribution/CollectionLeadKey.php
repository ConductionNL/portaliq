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
		$lead = $this->texts(declared: $declared, projected: $projected);
		if (array_key_exists('average', $declared) === true) {
			$lead = (new CollectionLeadAverage())->sentence(declared: $declared, projected: $projected);
		}

		if ($lead === [] || array_key_exists('where', $declared) === false) {
			return $lead;
		}

		// A condition that does not hold would speak of every row.
		$where = $this->conditions(where: $declared['where'], projected: $projected);
		if ($where === []) {
			return [];
		}

		$lead['where'] = $where;
		return $lead;
	}//end sentence()

	/**
	 * The lead's well-formed texts, trimmed: `one`, `many` and `none`.
	 *
	 * @param array<mixed>      $declared  The declared lead.
	 * @param array<mixed>|null $projected The fields the collection projects.
	 *
	 * @return array<string, string>
	 */
	private function texts(array $declared, mixed $projected): array {
		$texts = array_merge(['one' => null, 'many' => null, 'none' => null], $declared);
		$holds = [
			'one'  => (new CollectionDetailNotesKey())->isText(text: $texts['one'], projected: $projected),
			'many' => $this->isCountText(text: $texts['many']),
			'none' => $this->isPlainText(text: $texts['none']),
		];

		$lead = [];
		foreach (array_keys(array_filter($holds)) as $name) {
			$lead[$name] = trim($texts[$name]);
		}

		return $lead;
	}//end texts()

	/**
	 * A lead's `where`: one condition as a note's, or a list of at most three
	 * that must all hold (board conduction/PtTickets: open AND breached). []
	 * when any condition does not hold.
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

		return $this->allConditions(where: $where, projected: $projected);
	}//end conditions()

	/**
	 * Every condition of a list, or [] when the list is too long or one of
	 * them does not hold.
	 *
	 * @param list<mixed> $where     The declared conditions.
	 * @param mixed       $projected The fields the collection projects.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function allConditions(array $where, mixed $projected): array {
		if (count($where) > self::MAX_CONDITIONS) {
			return [];
		}

		$kept = array_map(fn (mixed $one): array => $this->condition(where: $one, projected: $projected), $where);
		if (in_array([], $kept, true) === true) {
			return [];
		}

		return $kept;
	}//end allConditions()

	/**
	 * One condition: a note's `where`, or one on `field.key`, a key of a
	 * projected object field. [] when it does not hold.
	 *
	 * @param mixed $where     The declared condition.
	 * @param mixed $projected The fields the collection projects.
	 *
	 * @return array<string, mixed>
	 */
	private function condition(mixed $where, mixed $projected): array {
		if (is_array($where) === false) {
			return [];
		}

		$whole = (new CollectionDetailNotesKey())->where(where: $where, projected: $projected);
		if ($whole !== []) {
			return $whole;
		}

		return $this->keyCondition(where: $where, projected: $projected);
	}//end condition()

	/**
	 * A condition on `field.key`: kept when `field` is projected and `key` is
	 * a plain name; [] otherwise.
	 *
	 * @param array<mixed> $where     The declared condition.
	 * @param mixed        $projected The fields the collection projects.
	 *
	 * @return array<string, mixed>
	 */
	private function keyCondition(array $where, mixed $projected): array {
		$where = array_merge(['field' => '', 'values' => []], $where);
		if (is_string($where['field']) === false || preg_match('/^(.+)\.[A-Za-z0-9_]{1,100}$/', $where['field'], $parts) !== 1) {
			return [];
		}

		$kept = (new CollectionDetailNotesKey())->where(where: ['field' => $parts[1], 'values' => $where['values']], projected: $projected);
		if ($kept === []) {
			return [];
		}

		$kept['field'] = $where['field'];
		return $kept;
	}//end keyCondition()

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
