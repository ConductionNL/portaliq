<?php

/**
 * Portaliq Date Range Keys (a-date-answer-may-span-days)
 *
 * The companions of `widget: dateChoices` that let one date question answer
 * two fields: `rangeEnd` names the action's other date field that holds the
 * last day, and `openEndLabel` words a card that answers today as the first
 * day and leaves the last day empty ("Tot hij weer beter is"). A companion
 * that does not fit is dropped; the field is then asked as one date again.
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
 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps `rangeEnd` and `openEndLabel` on a named-days field, or neither.
 *
 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
 */
class DateRangeKeys {
	/**
	 * The longest field name `rangeEnd` may carry.
	 */
	private const MAX_FIELD_LENGTH = 100;

	/**
	 * The longest `openEndLabel`.
	 */
	private const MAX_LABEL_LENGTH = 200;

	/**
	 * Copy `rangeEnd` and, with it, `openEndLabel` from a declared config.
	 *
	 * @param array<string, mixed> $entry  The entry with `widget: dateChoices`.
	 * @param array<string, mixed> $source The declared field config.
	 *
	 * @return array<string, mixed> The entry, with the keys that are well formed.
	 *
	 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
	 */
	public function apply(array $entry, array $source): array {
		$end = ($source['rangeEnd'] ?? null);
		if (is_string($end) === false || trim($end) === '' || mb_strlen($end) > self::MAX_FIELD_LENGTH) {
			return $entry;
		}

		$entry['rangeEnd'] = trim($end);
		$label = ($source['openEndLabel'] ?? null);
		if (is_string($label) === true && trim($label) !== '' && mb_strlen($label) <= self::MAX_LABEL_LENGTH) {
			$entry['openEndLabel'] = trim($label);
		}

		return $entry;
	}//end apply()

	/**
	 * Drop a `rangeEnd` that does not name another date field of the action,
	 * or that sits on a field no longer asked as named days, with its card.
	 *
	 * @param array<string, mixed> $configs The action's field configs, after the widgets fit.
	 * @param array<int, mixed>    $fields  The fields the action declares.
	 *
	 * @return array<string, mixed> The field configs.
	 *
	 * @spec openspec/changes/a-date-answer-may-span-days/specs/site-forms/spec.md#requirement-a-date-answer-may-hold-a-first-and-a-last-day
	 */
	public function fit(array $configs, array $fields): array {
		foreach ($configs as $field => $config) {
			if (is_array($config) === false || isset($config['rangeEnd']) === false) {
				continue;
			}

			if ($this->fits(field: (string) $field, config: $config, configs: $configs, fields: $fields) === false) {
				unset($config['rangeEnd'], $config['openEndLabel']);
				$configs[$field] = $config;
			}
		}

		return $configs;
	}//end fit()

	/**
	 * Whether a field's `rangeEnd` names another declared date field.
	 *
	 * @param string               $field   The start field.
	 * @param array<string, mixed> $config  Its config.
	 * @param array<string, mixed> $configs Every field config of the action.
	 * @param array<int, mixed>    $fields  The fields the action declares.
	 *
	 * @return bool
	 */
	private function fits(string $field, array $config, array $configs, array $fields): bool {
		$end = $config['rangeEnd'];
		if (($config['widget'] ?? null) !== FieldWidgetNormaliser::DATE_CHOICES || $end === $field) {
			return false;
		}

		if (in_array($end, $fields, true) === false) {
			return false;
		}

		return is_array($configs[$end] ?? null) === true && ($configs[$end]['input'] ?? null) === 'date';
	}//end fits()
}//end class
