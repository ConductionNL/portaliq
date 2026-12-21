<?php

/**
 * Portaliq Portal Overview Figure States
 *
 * The state a key figure names from its own rows, held to a fixed shape: a
 * `stateTone` for the figure's own `state`, and `stateWhen`, an ordered list
 * of rules that each name a state (per language), a tone and the test that
 * must hold (`atLeast`, `atMost` on the figure's number, `some` rows whose
 * field is one of the `in` values). Board conduction/PtHome: "Alles werkt"
 * over the uptime, "Binnen afspraak" over the open tickets.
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
 * @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-figure-names-its-state-from-its-own-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a figure's state tone and state rules to a fixed shape.
 *
 * @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-figure-names-its-state-from-its-own-rows
 */
class PortalOverviewFigureStates {

	/**
	 * The tones a state may take; the chip's mark takes the tone's colour.
	 */
	public const TONES = ['neutral', 'success', 'info', 'attention', 'warning'];

	/**
	 * At most this many rules on one figure.
	 */
	public const MAX_RULES = 10;

	/**
	 * At most this many values in a rule's `some.in`.
	 */
	private const MAX_VALUES = 20;

	/**
	 * A field a `some` test or a clause's `inMonth` reads: identifiers joined by dots (`agreement.state`).
	 */
	public const FIELD_PATTERN = '/^[A-Za-z0-9_-]{1,64}(\.[A-Za-z0-9_-]{1,64}){0,3}$/';

	/**
	 * A figure's `stateTone` and `stateWhen`, each only when it is valid.
	 *
	 * @param array<string, mixed>  $figure The declared figure.
	 * @param PortalOverviewFigures $texts  The overview's text rules.
	 *
	 * @return array<string, mixed> `stateTone` and/or `stateWhen`, or [].
	 *
	 * @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-figure-names-its-state-from-its-own-rows
	 */
	public function project(array $figure, PortalOverviewFigures $texts): array {
		$out  = [];
		$tone = $this->tone(value: ($figure['stateTone'] ?? null));
		if ($tone !== '') {
			$out['stateTone'] = $tone;
		}

		$rules = $this->rules(rules: ($figure['stateWhen'] ?? null), texts: $texts);
		if ($rules !== []) {
			$out['stateWhen'] = $rules;
		}

		return $out;
	}//end project()

	/**
	 * The rules that name a state (or, for a status line clause, a text), in
	 * order, at most MAX_RULES.
	 *
	 * @param mixed                 $rules The declared rules.
	 * @param PortalOverviewFigures $texts The overview's text rules.
	 * @param string                $field The key of the wording a rule names: `state`, or `text` for a clause.
	 *
	 * @return list<array<string, mixed>> The rules.
	 *
	 * @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-figure-names-its-state-from-its-own-rows
	 */
	public function rules(mixed $rules, PortalOverviewFigures $texts, string $field='state'): array {
		if (is_array($rules) === false || array_is_list($rules) === false) {
			return [];
		}

		$out = [];
		foreach ($rules as $rule) {
			$one = $this->rule(rule: $rule, texts: $texts, field: $field);
			if ($one !== null) {
				$out[] = $one;
			}

			if (count($out) >= self::MAX_RULES) {
				break;
			}
		}

		return $out;
	}//end rules()

	/**
	 * One rule: its state wording, tone and tests, or null without a state.
	 *
	 * @param mixed                 $rule  The declared rule.
	 * @param PortalOverviewFigures $texts The overview's text rules.
	 * @param string                $field The key of the wording the rule names.
	 *
	 * @return array<string, mixed>|null The rule.
	 */
	private function rule(mixed $rule, PortalOverviewFigures $texts, string $field): ?array {
		if (is_array($rule) === false) {
			return null;
		}

		$state = $texts->wording(entry: $rule, field: $field);
		if (isset($state[$field]) === false) {
			return null;
		}

		$one  = $state;
		$tone = $this->tone(value: ($rule['tone'] ?? null));
		if ($tone !== '') {
			$one['tone'] = $tone;
		}

		foreach (['atLeast', 'atMost'] as $bound) {
			$value = ($rule[$bound] ?? null);
			if ((is_int($value) === true || is_float($value) === true) && is_finite((float)$value) === true) {
				$one[$bound] = $value;
			}
		}

		$some = $this->some(some: ($rule['some'] ?? null));
		if ($some !== null) {
			$one['some'] = $some;
		}

		return $one;
	}//end rule()

	/**
	 * A `some` test, `{field, in}`, or null when it is not one.
	 *
	 * @param mixed $some The declared test.
	 *
	 * @return array<string, mixed>|null The test.
	 *
	 * @spec openspec/changes/figure-state-from-data/specs/site-mijn-omgeving/spec.md#requirement-a-figure-names-its-state-from-its-own-rows
	 */
	public function some(mixed $some): ?array {
		if (is_array($some) === false || is_array(($some['in'] ?? null)) === false) {
			return null;
		}

		$field = ($some['field'] ?? '');
		if (is_string($field) === false || preg_match(self::FIELD_PATTERN, $field) !== 1) {
			return null;
		}

		$values = [];
		foreach ($some['in'] as $value) {
			if (is_scalar($value) === true && is_bool($value) === false && trim((string)$value) !== '') {
				$values[] = mb_substr(trim((string)$value), 0, 120);
			}
		}

		if ($values === []) {
			return null;
		}

		return ['field' => $field, 'in' => array_slice($values, 0, self::MAX_VALUES)];
	}//end some()

	/**
	 * A tone the portal knows, else ''.
	 *
	 * @param mixed $value The declared tone.
	 *
	 * @return string The tone.
	 */
	private function tone(mixed $value): string {
		if (is_string($value) === true && in_array($value, self::TONES, true) === true) {
			return $value;
		}

		return '';
	}//end tone()
}//end class
