<?php

/**
 * The options an action field offers from a collection the subject reads.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category  Contribution
 * @package   OCA\Portaliq\Contribution
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 * @link      https://conduction.nl
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Turns a well-formed `optionsFrom` (see OptionsFromDeclaration) and the rows
 * the signed-in subject reads into the options a field offers, and says
 * whether a submitted value is one of them. It reads nothing itself: the
 * caller passes the subject's scoped rows, so no row the subject cannot read
 * is ever offered.
 *
 * Without `list` each row is one option: its `value` field as value, its
 * `label` field as label. With `list` and `dependsOn` the options are the
 * entries of the row's `list` field, grouped by the row's id, so the form can
 * follow the row the `dependsOn` field has chosen; `value` and `label` then
 * name fields of each entry, and a plain text entry is both.
 *
 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
 */
class OptionsFromResolver {

	/**
	 * The options for a field without `list`: the rows, then the extras.
	 *
	 * @param array<string, mixed>     $optionsFrom The normalised declaration.
	 * @param array<int|string, mixed> $rows        The rows the subject reads.
	 * @param string                   $language    The page language.
	 *
	 * @return list<array{value: string, label: string}> The options.
	 *
	* @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function options(array $optionsFrom, array $rows, string $language): array {
		$options = [];
		foreach ($rows as $row) {
			$option = $this->optionOf(entry: $row, optionsFrom: $optionsFrom);
			if ($option !== null) {
				$options[$option['value']] = $option;
			}
		}

		return array_merge(array_values(array: $options), $this->extras(optionsFrom: $optionsFrom, language: $language));
	}//end options()

	/**
	 * The options of a dependent field per chosen row id: the entries of the
	 * row's `list` field, then the extras.
	 *
	 * @param array<string, mixed>     $optionsFrom The normalised declaration with `list`.
	 * @param array<int|string, mixed> $rows        The rows the subject reads.
	 * @param string                   $language    The page language.
	 *
	 * @return array<string, list<array{value: string, label: string}>> The options by row id.
	 *
	* @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function optionsByRow(array $optionsFrom, array $rows, string $language): array {
		$listField = (string) ($optionsFrom['list'] ?? '');
		if ($listField === '') {
			return [];
		}

		$extras = $this->extras(optionsFrom: $optionsFrom, language: $language);
		$byRow  = [];
		foreach ($rows as $row) {
			if (is_array(value: $row) === false) {
				continue;
			}

			$rowId = $this->text(value: ($row['id'] ?? null));
			if ($rowId === '') {
				continue;
			}

			$entries = ($row[$listField] ?? []);
			if (is_array(value: $entries) === false) {
				$entries = [];
			}

			$options = [];
			foreach ($entries as $entry) {
				$option = $this->optionOf(entry: $entry, optionsFrom: $optionsFrom);
				if ($option !== null) {
					$options[$option['value']] = $option;
				}
			}

			$byRow[$rowId] = array_merge(array_values(array: $options), $extras);
		}

		return $byRow;
	}//end optionsByRow()

	/**
	 * Whether a submitted value is one the field offers; for a dependent
	 * field, among the options of the chosen row.
	 *
	 * @param array<string, mixed>     $optionsFrom The normalised declaration.
	 * @param array<int|string, mixed> $rows        The rows the subject reads.
	 * @param mixed                    $value       The submitted value.
	 * @param string|null              $chosen      The row id the `dependsOn` field holds, if any.
	 *
	 * @return bool Whether the value is offered.
	 *
	* @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function offers(array $optionsFrom, array $rows, mixed $value, ?string $chosen=null): bool {
		$wanted = $this->text(value: $value);
		if ($wanted === '') {
			return false;
		}

		$options = $this->options(optionsFrom: $optionsFrom, rows: $rows, language: '');
		if ((string) ($optionsFrom['list'] ?? '') !== '') {
			$byRow   = $this->optionsByRow(optionsFrom: $optionsFrom, rows: $rows, language: '');
			$options = ($byRow[(string) $chosen] ?? []);
		}

		foreach ($options as $option) {
			if ($option['value'] === $wanted) {
				return true;
			}
		}

		return false;
	}//end offers()

	/**
	 * One row or list entry as an option, or null without a value or label.
	 *
	 * @param mixed                $entry       The row or entry.
	 * @param array<string, mixed> $optionsFrom The declaration.
	 *
	 * @return array{value: string, label: string}|null The option.
	 */
	private function optionOf(mixed $entry, array $optionsFrom): ?array {
		if (is_string(value: $entry) === true) {
			$text = trim(string: $entry);
			if ($text === '') {
				return null;
			}

			return ['value' => $text, 'label' => $text];
		}

		if (is_array(value: $entry) === false) {
			return null;
		}

		$value = $this->text(value: ($entry[(string) ($optionsFrom['value'] ?? '')] ?? null));
		$label = $this->text(value: ($entry[(string) ($optionsFrom['label'] ?? '')] ?? null));
		if ($value === '' || $label === '') {
			return null;
		}

		return ['value' => $value, 'label' => $label];
	}//end optionOf()

	/**
	 * The extra options in the page language.
	 *
	 * @param array<string, mixed> $optionsFrom The declaration.
	 * @param string               $language    The page language.
	 *
	 * @return list<array{value: string, label: string}> The extras.
	 */
	private function extras(array $optionsFrom, string $language): array {
		$extras = [];
		foreach ((array) ($optionsFrom['extra'] ?? []) as $extra) {
			if (is_array(value: $extra) === false) {
				continue;
			}

			$label    = (string) ($extra['labels'][$language] ?? ($extra['label'] ?? ''));
			$extras[] = ['value' => (string) ($extra['value'] ?? ''), 'label' => $label];
		}

		return $extras;
	}//end extras()

	/**
	 * A scalar as trimmed text, '' otherwise.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_string(value: $value) === true || is_int(value: $value) === true || is_float(value: $value) === true) {
			return trim(string: (string) $value);
		}

		return '';
	}//end text()
}//end class
