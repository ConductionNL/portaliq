<?php

/**
 * Portaliq Field Widget Normaliser (site-multi-step-forms, REQ-SMF-005)
 *
 * An action field MAY ask for a different way to answer it: `widget: choices`
 * draws a field with options as radio cards, and `widget: dateChoices` offers
 * a few named days before the date group. Both are presentation only; the
 * value sent and its validation stay the same.
 *
 * Fail-closed: an unknown widget is dropped and the field renders as its
 * default input. `widget: pills` draws a field with options as a row of
 * chips. `choiceOptions` and `otherLabel` survive only with
 * `choices`, `dateChoices` (a count, 1 to 5, default 2) only with
 * `dateChoices`. Once the options and the input hint are known,
 * `reconcile()` drops a widget that does not fit its field and the
 * `choiceOptions` that are not among the field's static options.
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
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a known `widget` hint and its companions on a field config, or none.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
 */
class FieldWidgetNormaliser {
	/**
	 * Radio cards for a field with options.
	 */
	public const CHOICES = 'choices';

	/**
	 * Named days before the date group, for a date field.
	 */
	public const DATE_CHOICES = 'dateChoices';

	/**
	 * A whole number asked with a stepper (count-field).
	 */
	public const COUNT = 'count';

	/**
	 * Times as radio cards under the day they fall on, for a field whose
	 * options come from a collection that names their moment (`startsField`).
	 */
	public const TIME_CHOICES = 'timeChoices';

	/**
	 * One tick, its label the sentence beside the box, answered true or not
	 * at all (board zuidwaard/PtQuoteAccept's three statements).
	 */
	public const TICK = 'tick';

	/**
	 * A single choice drawn as a row of chips, for a field with options
	 * (board conduction/PtTicketNew: environment and app).
	 */
	public const PILLS = 'pills';

	/**
	 * The highest count a stepper may offer.
	 */
	private const MAX_COUNT = 999;

	/**
	 * Copy a known widget and its companions from a declared config.
	 *
	 * @param array<string, mixed> $entry The sanitised entry built so far.
	 * @param array<string, mixed> $source The declared field config.
	 *
	 * @return array<string, mixed> The entry, with the widget keys when they are valid.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
	 */
	public function apply(array $entry, array $source): array {
		$widget = ($source['widget'] ?? null);
		if ($widget === self::CHOICES) {
			return (new ChoiceCardKeys())->apply(entry: $entry, source: $source);
		}

		if ($widget === self::DATE_CHOICES) {
			$entry['widget']      = self::DATE_CHOICES;
			$entry['dateChoices'] = $this->dayCount(value: ($source['dateChoices'] ?? null));
			// One question for a first and a last day (REQ-SDR-001).
			return (new DateRangeKeys())->apply(entry: $entry, source: $source);
		}

		if ($widget === self::COUNT) {
			return (new CountWidgetKeys())->apply(entry: $entry, source: $source, maxCount: self::MAX_COUNT);
		}

		if (in_array($widget, [self::TIME_CHOICES, self::TICK, self::PILLS], true) === true) {
			$entry['widget'] = $widget;
		}

		return $entry;
	}//end apply()

	/**
	 * Drop the widgets that do not fit their field, once the action's options
	 * and input hints are known: `choices` needs options, `dateChoices` a date
	 * input. A `choiceOptions` entry that is not one of the field's static
	 * options goes; with none left, `otherLabel` goes too.
	 *
	 * @param array<string, mixed> $action The action, after its options and input hints.
	 *
	 * @return array<string, mixed> The action.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
	 */
	public function reconcile(array $action): array {
		$configs = ($action['fieldConfigs'] ?? null);
		if (is_array($configs) === false) {
			return $action;
		}

		$providers = $this->providersOf(action: $action);
		foreach ($configs as $field => $config) {
			if (is_array($config) === true && isset($config['widget']) === true) {
				$configs[$field] = $this->fitWidget(config: $config, provider: ($providers[$field] ?? null));
			}
		}

		$action['fieldConfigs'] = $configs;
		return (new DateRangeKeys())->fit(action: $action);
	}//end reconcile()

	/**
	 * The action's options providers by field, or none.
	 *
	 * @param array<string, mixed> $action The action.
	 *
	 * @return array<string, mixed>
	 */
	private function providersOf(array $action): array {
		if (is_array($action['optionsProviders'] ?? null) === true) {
			return $action['optionsProviders'];
		}

		return [];
	}//end providersOf()

	/**
	 * Keep a field's widget only where it fits: a count stepper and choice
	 * cards by their own rules, named days only on a date input.
	 *
	 * @param array<string, mixed> $config   The field config, with a widget.
	 * @param mixed                $provider The field's options provider, if any.
	 *
	 * @return array<string, mixed> The config.
	 */
	private function fitWidget(array $config, mixed $provider): array {
		if ($config['widget'] === self::COUNT) {
			return (new CountWidgetKeys())->fit(config: $config, provider: $provider);
		}

		if ($config['widget'] === self::CHOICES) {
			return (new ChoiceCardKeys())->fit(config: $config, provider: $provider);
		}

		if ($config['widget'] === self::TIME_CHOICES) {
			return $this->fitTimeChoices(config: $config, provider: $provider);
		}

		if (in_array($config['widget'], [self::TICK, self::PILLS], true) === true) {
			return $this->fitTickOrPills(config: $config, provider: $provider);
		}

		if (($config['input'] ?? null) !== 'date') {
			unset($config['widget'], $config['dateChoices']);
		}

		return $config;
	}//end fitWidget()

	/**
	 * A tick fits any field: it answers true or nothing. Keep `pills` only on
	 * a field with options: a declared options provider, or options a
	 * collection fills when the form is served (`optionsFrom`).
	 *
	 * @param array<string, mixed> $config   The field config.
	 * @param mixed                $provider The field's options provider, if any.
	 *
	 * @return array<string, mixed> The config.
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-pills
	 */
	private function fitTickOrPills(array $config, mixed $provider): array {
		if ($config['widget'] === self::PILLS && is_array($provider) === false && isset($config['optionsFrom']) === false) {
			unset($config['widget']);
		}

		return $config;
	}//end fitTickOrPills()

	/**
	 * Keep `timeChoices` only on a field whose options come from a collection
	 * that names the moment of each option (`startsField`).
	 *
	 * @param array<string, mixed> $config   The field config.
	 * @param mixed                $provider The field's options provider, if any.
	 *
	 * @return array<string, mixed> The config.
	 *
	 * @spec openspec/changes/archive/2026-12-04-a-message-carries-its-answer-form/tasks.md#t2
	 */
	private function fitTimeChoices(array $config, mixed $provider): array {
		if (is_array($provider) === false || ($provider['type'] ?? null) !== 'collection' || is_string($provider['startsField'] ?? null) === false) {
			unset($config['widget']);
		}

		return $config;
	}//end fitTimeChoices()

	/**
	 * How many named days to offer: an integer 1 to 5, else 2.
	 *
	 * @param mixed $value The declared `dateChoices`.
	 *
	 * @return int The count.
	 */
	private function dayCount(mixed $value): int {
		if (is_int($value) === true && $value >= 1 && $value <= 5) {
			return $value;
		}

		return 2;
	}//end dayCount()
}//end class
