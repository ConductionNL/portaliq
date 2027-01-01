<?php

/**
 * Portaliq Collection Lead Average
 *
 * A lead sentence MAY say the mean time between two moments of the rows it
 * counts, optionally only the rows of this month: board conduction/PtHome
 * ends "Open tickets" with "Reactietijd deze maand: 1 uur 40." (opened to
 * first answer). Presentation only, and fail-closed: anything malformed is
 * dropped.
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
 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/portal-contribution-contract/spec.md#requirement-a-lead-sentence-may-say-the-mean-time-between-two-moments
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a well-formed average lead sentence, or nothing.
 *
 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/portal-contribution-contract/spec.md#requirement-a-lead-sentence-may-say-the-mean-time-between-two-moments
 */
class CollectionLeadAverage {
	/**
	 * The longest text kept.
	 */
	private const MAX_TEXT_LENGTH = 1000;

	/**
	 * The periods a `since` may name.
	 */
	private const PERIODS = ['month'];

	/**
	 * The sentence: `average` (`from` and `to`, two fields), `text` whose only
	 * place is `{average}`, and an optional `since` (a field and the period
	 * `month`). [] when any part does not hold.
	 *
	 * @param array<mixed> $declared  The declared lead.
	 * @param mixed        $projected The fields the collection projects, or null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-31-overview-lead-average/specs/portal-contribution-contract/spec.md#requirement-a-lead-sentence-may-say-the-mean-time-between-two-moments
	 */
	public function sentence(array $declared, mixed $projected): array {
		$average = $this->moments(average: ($declared['average'] ?? null), projected: $projected);
		$text    = ($declared['text'] ?? null);
		if ($average === [] || $this->isAverageText(text: $text) === false) {
			return [];
		}

		$lead = ['average' => $average, 'text' => trim($text)];
		if (array_key_exists('since', $declared) === false) {
			return $lead;
		}

		return $this->withSince(lead: $lead, since: $this->since(since: $declared['since'], projected: $projected));
	}//end sentence()

	/**
	 * The lead with its well-formed `since`, or [] when the declared since did
	 * not hold.
	 *
	 * @param array<string, mixed>  $lead  The lead.
	 * @param array<string, string> $since The kept since, [] when it did not hold.
	 *
	 * @return array<string, mixed>
	 */
	private function withSince(array $lead, array $since): array {
		if ($since === []) {
			return [];
		}

		$lead['since'] = $since;
		return $lead;
	}//end withSince()

	/**
	 * The two moments, `from` and `to`, each a field; [] when either is not.
	 *
	 * @param mixed $average   The declared average.
	 * @param mixed $projected The fields the collection projects, or null.
	 *
	 * @return array<string, string>
	 */
	private function moments(mixed $average, mixed $projected): array {
		if (is_array($average) === false
			|| $this->isField(field: ($average['from'] ?? null), projected: $projected) === false
			|| $this->isField(field: ($average['to'] ?? null), projected: $projected) === false
		) {
			return [];
		}

		return ['from' => $average['from'], 'to' => $average['to']];
	}//end moments()

	/**
	 * A well-formed `since`: a field and a known period, else [].
	 *
	 * @param mixed $since     The declared since.
	 * @param mixed $projected The fields the collection projects, or null.
	 *
	 * @return array<string, string>
	 */
	private function since(mixed $since, mixed $projected): array {
		if (is_array($since) === false
			|| $this->isField(field: ($since['field'] ?? null), projected: $projected) === false
			|| in_array(($since['period'] ?? null), self::PERIODS, true) === false
		) {
			return [];
		}

		return ['field' => $since['field'], 'period' => $since['period']];
	}//end since()

	/**
	 * Whether a value names a field the collection projects (any field name,
	 * when it projects none), as a note's condition does.
	 *
	 * @param mixed $field     The value.
	 * @param mixed $projected The fields the collection projects, or null.
	 *
	 * @return bool
	 */
	private function isField(mixed $field, mixed $projected): bool {
		$where = ['field' => $field, 'values' => ['x']];
		return (new CollectionDetailNotesKey())->where(where: $where, projected: $projected) !== [];
	}//end isField()

	/**
	 * Whether a value is an average text: not blank, at most 1000 characters,
	 * with `{average}` and no other place.
	 *
	 * @param mixed $text The declared text.
	 *
	 * @return bool
	 */
	private function isAverageText(mixed $text): bool {
		if (is_string($text) === false || trim($text) === '' || mb_strlen($text) > self::MAX_TEXT_LENGTH) {
			return false;
		}

		preg_match_all('/\{([^{}]*)\}/', $text, $places);
		return $places[1] !== [] && array_unique($places[1]) === ['average'];
	}//end isAverageText()
}//end class
