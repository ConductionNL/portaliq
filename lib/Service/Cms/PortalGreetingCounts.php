<?php

/**
 * Portaliq Portal Greeting Counts (greeting-intro-and-organisation-chooser)
 *
 * The counted sentence a portal adds to the line under the overview's
 * greeting ("Je inschrijving is vandaag afgerond en één zaak wacht op jou."
 * on board kvk/PtHome): one clause per count the site makes over the
 * overview's own cases, in a singular and a plural wording, each with other
 * languages by language code. The site counts and joins; this class only
 * holds the portal's wording to a fixed shape.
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
 * @spec openspec/changes/greeting-intro-and-organisation-chooser/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-add-a-counted-sentence-to-the-greeting-line
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's counted greeting clauses to a fixed shape.
 *
 * @spec openspec/changes/greeting-intro-and-organisation-chooser/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-add-a-counted-sentence-to-the-greeting-line
 */
class PortalGreetingCounts {

	/**
	 * What the site can count over the overview's cases: the cases closed
	 * today, and the open cases that wait on the signed-in person.
	 */
	public const COUNTS = ['closedToday', 'yourTurn'];

	/**
	 * The longest wording, in characters.
	 */
	private const TEXT_LENGTH = 120;

	/**
	 * The clauses, well formed: `[{count, one, other, labels?}]`, at most one
	 * per count, in the portal's order. A clause with an unknown count or
	 * without a singular wording is left out; a missing plural takes the
	 * singular. `labels` maps a language code to `{one, other}`.
	 *
	 * @param mixed $counts The portal's `greetingCounts`.
	 *
	 * @return array<int, array<string, mixed>> The clauses.
	 *
	 * @spec openspec/changes/greeting-intro-and-organisation-chooser/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-add-a-counted-sentence-to-the-greeting-line
	 */
	public function project(mixed $counts): array {
		if (is_array($counts) === false || array_is_list($counts) === false) {
			return [];
		}

		$out  = [];
		$seen = [];
		foreach ($counts as $clause) {
			$wording = $this->wording(value: $clause);
			if ($wording === []) {
				continue;
			}

			$count = ($clause['count'] ?? '');
			if (in_array($count, self::COUNTS, true) === false || in_array($count, $seen, true) === true) {
				continue;
			}

			$one    = ['count' => $count, ...$wording];
			$labels = $this->labels(labels: ($clause['labels'] ?? null));
			if ($labels !== []) {
				$one['labels'] = $labels;
			}

			$seen[] = $count;
			$out[]  = $one;
		}

		return $out;
	}//end project()

	/**
	 * The wording per language: keys are language tags, values `{one, other}`.
	 *
	 * @param mixed $labels The clause's `labels`.
	 *
	 * @return array<string, array<string, string>> The wordings.
	 */
	private function labels(mixed $labels): array {
		if (is_array($labels) === false) {
			return [];
		}

		$out = [];
		foreach ($labels as $locale => $value) {
			$wording = $this->wording(value: $value);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $wording !== []) {
				$out[$locale] = $wording;
			}
		}

		return $out;
	}//end labels()

	/**
	 * A singular and a plural wording, `{one, other}`, or [] without a singular.
	 *
	 * @param mixed $value The object that carries `one` and `other`.
	 *
	 * @return array<string, string> The wording.
	 */
	private function wording(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		$one   = $this->text(value: ($value['one'] ?? ''));
		$other = $this->text(value: ($value['other'] ?? ''));
		if ($one === '') {
			return [];
		}

		if ($other === '') {
			$other = $one;
		}

		return ['one' => $one, 'other' => $other];
	}//end wording()

	/**
	 * A scalar as trimmed text of at most TEXT_LENGTH characters, else ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return mb_substr(trim((string)$value), 0, self::TEXT_LENGTH);
	}//end text()
}//end class
