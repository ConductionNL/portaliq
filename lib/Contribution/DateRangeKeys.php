<?php

/**
 * Portaliq Date Range Keys (a-date-question-may-fill-a-range)
 *
 * A `dateChoices` field MAY name a second date field of the same action as
 * its `rangeEnd`: the site then asks both in one question ("Wanneer?"), a
 * named day or another day filling both, "Meerdere dagen" asking the first
 * and the last day. `openEndWhen` names a field and the values for which a
 * one-day answer leaves the end empty (an illness that is not over yet).
 *
 * Fail-closed: a `rangeEnd` that is not a field name, names the field itself,
 * a field outside the action's `fields` or a field that is no date is
 * dropped, and so is an `openEndWhen` without a known field or values.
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
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps `rangeEnd` and `openEndWhen` on a named-days field, or neither.
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
 */
class DateRangeKeys {
	/**
	 * A field name: a letter, then letters, digits or underscores.
	 */
	private const FIELD_NAME = '/^[A-Za-z][A-Za-z0-9_]{0,63}$/';

	/**
	 * The most values an `openEndWhen` may name.
	 */
	private const MAX_VALUES = 20;

	/**
	 * The longest value an `openEndWhen` entry may have.
	 */
	private const MAX_VALUE_LENGTH = 100;

	/**
	 * Copy `rangeEnd` and `openEndWhen` from a declared named-days field.
	 *
	 * @param array<string, mixed> $entry  The sanitised entry, with `widget: dateChoices`.
	 * @param array<string, mixed> $source The declared field config.
	 *
	 * @return array<string, mixed> The entry, with the range keys when they are well-formed.
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
	 */
	public function apply(array $entry, array $source): array {
		$end = ($source['rangeEnd'] ?? null);
		if ($this->isFieldName(value: $end) === false) {
			return $entry;
		}

		$entry['rangeEnd'] = $end;
		$open = $this->openEndWhen(value: ($source['openEndWhen'] ?? null));
		if ($open !== null) {
			$entry['openEndWhen'] = $open;
		}

		return $entry;
	}//end apply()

	/**
	 * Drop the range keys that do not fit, once the input hints are known.
	 *
	 * @param array<string, mixed> $action The action, after its input hints.
	 *
	 * @return array<string, mixed> The action.
	 *
	 * @spec openspec/specs/site-forms/spec.md#requirement-a-date-question-may-fill-a-range-req-sdr-001
	 */
	public function fit(array $action): array {
		$configs = ($action['fieldConfigs'] ?? null);
		if (is_array($configs) === false) {
			return $action;
		}

		$fields = array_values(array_filter(($action['fields'] ?? []), 'is_string'));
		foreach ($configs as $field => $config) {
			if (is_array($config) === true && isset($config['rangeEnd']) === true) {
				$configs[$field] = $this->fitOne(field: (string) $field, configs: $configs, fields: $fields);
			}
		}

		$action['fieldConfigs'] = $configs;
		return $action;
	}//end fit()

	/**
	 * One field's config, without the range keys when its end does not fit.
	 *
	 * @param string                              $field   The start field.
	 * @param array<string, array<string, mixed>> $configs Every field config of the action.
	 * @param array<int, string>                  $fields  The action's `fields`.
	 *
	 * @return array<string, mixed> The start field's config.
	 */
	private function fitOne(string $field, array $configs, array $fields): array {
		$config = $configs[$field];
		$fits   = $this->endFits(field: $field, action: ['configs' => $configs, 'fields' => $fields]);
		if ($fits === false) {
			unset($config['rangeEnd'], $config['openEndWhen']);
			return $config;
		}

		$openField = ($config['openEndWhen']['field'] ?? null);
		if ($openField !== null && in_array($openField, $fields, true) === false) {
			unset($config['openEndWhen']);
		}

		return $config;
	}//end fitOne()

	/**
	 * Whether a start field's range end is a second date field of the action.
	 *
	 * @param string                                                                                   $field  The start field.
	 * @param array{configs: array<string, array<string, mixed>>, fields: array<int, string>} $action Every field config of the action, and its `fields`.
	 *
	 * @return bool True when the start is a date-choices date input and its end is another date input of the action.
	 */
	private function endFits(string $field, array $action): bool {
		$config = $action['configs'][$field];
		$end    = $config['rangeEnd'];

		return ($config['widget'] ?? null) === FieldWidgetNormaliser::DATE_CHOICES
			&& ($config['input'] ?? null) === 'date'
			&& $end !== $field
			&& in_array($end, $action['fields'], true) === true
			&& (($action['configs'][$end]['input'] ?? null) === 'date');
	}//end endFits()

	/**
	 * `{field, values}` with a field name and distinct short values, or null.
	 *
	 * @param mixed $value The declared `openEndWhen`.
	 *
	 * @return array{field: string, values: array<int, string>}|null
	 */
	private function openEndWhen(mixed $value): ?array {
		if (is_array($value) === false || $this->isFieldName(value: ($value['field'] ?? null)) === false) {
			return null;
		}

		$values = $this->distinctValues(value: ($value['values'] ?? null));
		if ($values === []) {
			return null;
		}

		return ['field' => $value['field'], 'values' => $values];
	}//end openEndWhen()

	/**
	 * Distinct, non-empty short strings, capped.
	 *
	 * @param mixed $value The declared values.
	 *
	 * @return array<int, string>
	 */
	private function distinctValues(mixed $value): array {
		if (is_array($value) === false) {
			return [];
		}

		$values = [];
		foreach ($value as $entry) {
			$fits = is_string($entry) === true && $entry !== '' && mb_strlen($entry) <= self::MAX_VALUE_LENGTH;
			if ($fits === true && in_array($entry, $values, true) === false) {
				$values[] = $entry;
			}
		}

		return array_slice($values, 0, self::MAX_VALUES);
	}//end distinctValues()

	/**
	 * Whether a value is a field name.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isFieldName(mixed $value): bool {
		return is_string($value) === true && preg_match(self::FIELD_NAME, $value) === 1;
	}//end isFieldName()
}//end class
