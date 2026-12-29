<?php

/**
 * Portaliq Portal Figure State Rules
 *
 * The `stateRules` of a key figure held to a fixed shape: each a state (per
 * language in `states`) that holds while the figure's number lies from
 * `from` up to (not including) `below`, with an optional tone. A rule
 * without a state is left out; a bound that is not a number is left open.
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
 * @spec openspec/changes/archive/2026-12-26-figure-state-from-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-state-may-follow-its-value
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a figure's value-driven state rules to a fixed shape.
 *
 * @spec openspec/changes/archive/2026-12-26-figure-state-from-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-state-may-follow-its-value
 */
class PortalFigureStateRules {

	/**
	 * The most rules one figure keeps.
	 */
	public const MAX_RULES = 4;

	/**
	 * The tones a state may take.
	 */
	private const TONES = ['ok', 'info', 'warn', 'bad'];

	/**
	 * The longest state text kept.
	 */
	private const TEXT_LENGTH = 80;

	/**
	 * The declared rules, held to their shape, in order.
	 *
	 * @param mixed $rules The figure's `stateRules`.
	 *
	 * @return array<int, array<string, mixed>> The rules.
	 *
	 * @spec openspec/changes/archive/2026-12-26-figure-state-from-value/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-state-may-follow-its-value
	 */
	public function project(mixed $rules): array {
		if (is_array($rules) === false || array_is_list($rules) === false) {
			return [];
		}

		$out = [];
		foreach ($rules as $rule) {
			$one = $this->rule(rule: $rule);
			if ($one !== null) {
				$out[] = $one;
			}

			if (count($out) >= self::MAX_RULES) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * One rule, or null without a state.
	 *
	 * @param mixed $rule The declared rule.
	 *
	 * @return array<string, mixed>|null The rule.
	 */
	private function rule(mixed $rule): ?array {
		if (is_array($rule) === false) {
			return null;
		}

		$words = $this->ruleWords(rule: $rule);
		if ($words === []) {
			return null;
		}

		return [...$this->bounds(rule: $rule), ...$words, ...$this->marks(rule: $rule)];
	}//end rule()

	/**
	 * A rule's `state` and `states`, each when it has words.
	 *
	 * @param array<mixed> $rule The declared rule.
	 *
	 * @return array<string, mixed> The words; empty without a state.
	 */
	private function ruleWords(array $rule): array {
		$words = [];
		$state = $this->text(value: ($rule['state'] ?? ''));
		if ($state !== '') {
			$words['state'] = $state;
		}

		$states = $this->states(states: ($rule['states'] ?? null));
		if ($states !== []) {
			$words['states'] = $states;
		}

		return $words;
	}//end ruleWords()

	/**
	 * A rule's `from` and `below`, each when it is a finite number.
	 *
	 * @param array<mixed> $rule The declared rule.
	 *
	 * @return array<string, int|float> The bounds.
	 */
	private function bounds(array $rule): array {
		$out = [];
		foreach (['from', 'below'] as $bound) {
			$value = ($rule[$bound] ?? null);
			if ((is_int($value) === true || is_float($value) === true) && is_finite((float)$value) === true) {
				$out[$bound] = $value;
			}
		}

		return $out;
	}//end bounds()

	/**
	 * A rule's `tone`, when known, and `share` (its bounds hold the figure's
	 * number as a percentage of what it is measured against), when set.
	 *
	 * @param array<mixed> $rule The declared rule.
	 *
	 * @return array<string, mixed> The marks.
	 *
	 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-a-figure-may-be-measured-against-a-second-source
	 */
	private function marks(array $rule): array {
		$out  = [];
		$tone = ($rule['tone'] ?? '');
		if (in_array($tone, self::TONES, true) === true) {
			$out['tone'] = $tone;
		}

		if (($rule['share'] ?? false) === true) {
			$out['share'] = true;
		}

		return $out;
	}//end marks()

	/**
	 * The state per language.
	 *
	 * @param mixed $states The declared `states`.
	 *
	 * @return array<string, string> The states keyed by language.
	 */
	private function states(mixed $states): array {
		if (is_array($states) === false) {
			return [];
		}

		$out = [];
		foreach ($states as $locale => $value) {
			$value = $this->text(value: $value);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $value !== '') {
				$out[$locale] = $value;
			}
		}

		return $out;
	}//end states()

	/**
	 * A scalar as trimmed text, cut to length; '' for anything else.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false || is_bool($value) === true) {
			return '';
		}

		return mb_substr(trim((string)$value), 0, self::TEXT_LENGTH);
	}//end text()
}//end class
