<?php

/**
 * Portaliq Choice Card Keys (site-forms)
 *
 * The companions of `widget: choices`: `choiceOptions` (a subset of the
 * field's options, distinct, capped) and `otherLabel` (the label of the
 * "other" card, only with a subset). Once the action's options are known a
 * subset value that is not one of the static options goes, and the widget
 * goes on a field without options.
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
 * Keeps the choice cards widget and its companions in shape.
 *
 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
 */
class ChoiceCardKeys {
	/**
	 * The most choice cards a field may offer.
	 */
	private const MAX_CHOICE_OPTIONS = 20;

	/**
	 * The longest option value in a subset.
	 */
	private const MAX_VALUE_LENGTH = 100;

	/**
	 * The longest "other" card label.
	 */
	private const MAX_LABEL_LENGTH = 200;

	/**
	 * The `choices` widget with its subset and its "other" card label.
	 *
	 * @param array<string, mixed> $entry The entry built so far.
	 * @param array<string, mixed> $source The declared field config.
	 *
	 * @return array<string, mixed> The entry.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
	 */
	public function apply(array $entry, array $source): array {
		$entry['widget'] = FieldWidgetNormaliser::CHOICES;
		$subset          = $this->choiceOptions(value: ($source['choiceOptions'] ?? null));
		if ($subset === []) {
			return $entry;
		}

		$entry['choiceOptions'] = $subset;
		$label = ($source['otherLabel'] ?? null);
		if (is_string($label) === true && trim($label) !== '' && mb_strlen($label) <= self::MAX_LABEL_LENGTH) {
			$entry['otherLabel'] = $label;
		}

		return $entry;
	}//end apply()

	/**
	 * Keep `choices` only on a field with options, and its subset only within
	 * the field's static options.
	 *
	 * @param array<string, mixed> $config The field config.
	 * @param mixed $provider The field's options provider, if any.
	 *
	 * @return array<string, mixed> The config.
	 *
	 * @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005
	 */
	public function fit(array $config, mixed $provider): array {
		if (is_array($provider) === false) {
			unset($config['widget'], $config['choiceOptions'], $config['otherLabel']);
			return $config;
		}

		if (isset($config['choiceOptions']) === false || ($provider['type'] ?? null) !== 'static') {
			return $config;
		}

		return $this->withStaticSubset(config: $config, known: $this->staticValues(provider: $provider));
	}//end fit()

	/**
	 * The values of a static options provider.
	 *
	 * @param array<string, mixed> $provider The field's static options provider.
	 *
	 * @return array<int, string>
	 */
	private function staticValues(array $provider): array {
		$known = [];
		foreach (($provider['options'] ?? []) as $option) {
			if (is_array($option) === true && isset($option['value']) === true) {
				$known[] = (string)$option['value'];
			}
		}

		return $known;
	}//end staticValues()

	/**
	 * The config with its `choiceOptions` narrowed to the known values, or
	 * without its choices when none is left.
	 *
	 * @param array<string, mixed> $config The field config.
	 * @param array<int, string>   $known  The static option values.
	 *
	 * @return array<string, mixed> The config.
	 */
	private function withStaticSubset(array $config, array $known): array {
		$subset = array_values(array_filter($config['choiceOptions'], static fn (string $value): bool => in_array($value, $known, true)));
		if ($subset === []) {
			unset($config['choiceOptions'], $config['otherLabel']);
			return $config;
		}

		$config['choiceOptions'] = $subset;
		return $config;
	}//end withStaticSubset()

	/**
	 * A list of distinct option values, strings, capped.
	 *
	 * @param mixed $value The declared `choiceOptions`.
	 *
	 * @return array<int, string> The values, in declared order.
	 */
	private function choiceOptions(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		$out = [];
		foreach ($value as $entry) {
			$text = $this->optionText(entry: $entry);
			if ($text === null || in_array($text, $out, true) === true) {
				continue;
			}

			$out[] = $text;
			if (count($out) === self::MAX_CHOICE_OPTIONS) {
				break;
			}
		}

		return $out;
	}//end choiceOptions()

	/**
	 * One declared option as text, or null when it cannot be an option.
	 *
	 * @param mixed $entry The declared entry.
	 *
	 * @return string|null The text, or null for a non-scalar, an empty or an over-long value.
	 */
	private function optionText(mixed $entry): ?string {
		if (is_string($entry) === false && is_int($entry) === false) {
			return null;
		}

		$text = (string)$entry;
		if ($text === '' || mb_strlen($text) > self::MAX_VALUE_LENGTH) {
			return null;
		}

		return $text;
	}//end optionText()
}//end class
