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
	 * @param OptionSource $source   The declaration and the rows the subject reads.
	 * @param string       $language The page language.
	 *
	 * @return list<array{value: string, label: string}> The options.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function options(OptionSource $source, string $language): array {
		return array_merge(
			$this->entryOptions(entries: $source->rows, optionsFrom: $source->optionsFrom),
			$this->extras(optionsFrom: $source->optionsFrom, language: $language)
		);
	}//end options()

	/**
	 * The options of a dependent field per chosen row id: the entries of the
	 * row's `list` field, then the extras.
	 *
	 * @param OptionSource $source   The declaration with `list` and the rows the subject reads.
	 * @param string       $language The page language.
	 *
	 * @return array<string, list<array{value: string, label: string}>> The options by row id.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function optionsByRow(OptionSource $source, string $language): array {
		if ($source->listField() === '') {
			return [];
		}

		$extras = $this->extras(optionsFrom: $source->optionsFrom, language: $language);
		$byRow  = [];
		foreach ($source->rows as $row) {
			$rowId = $this->rowId(row: $row);
			if ($rowId !== '') {
				$byRow[$rowId] = array_merge($this->rowOptions(row: $row, source: $source), $extras);
			}
		}

		return $byRow;
	}//end optionsByRow()

	/**
	 * Whether a submitted value is one the field offers; for a dependent
	 * field, among the options of the row the source names as chosen.
	 *
	 * @param OptionSource $source The declaration, the rows and the chosen row id.
	 * @param mixed        $value  The submitted value.
	 *
	 * @return bool Whether the value is offered.
	 *
	 * @spec openspec/changes/action-field-options-from-collection/specs/portal-contribution-contract/spec.md#requirement-an-action-field-may-take-its-options-from-a-collection-the-subject-reads
	 */
	public function offers(OptionSource $source, mixed $value): bool {
		$wanted = $this->text(value: $value);
		if ($wanted === '') {
			return false;
		}

		return in_array(needle: $wanted, haystack: array_column(array: $this->offered(source: $source), column_key: 'value'), strict: true);
	}//end offers()

	/**
	 * The options a submitted value is checked against: the flat options, or
	 * those of the chosen row for a dependent field.
	 *
	 * @param OptionSource $source The declaration, the rows and the chosen row id.
	 *
	 * @return list<array{value: string, label: string}> The options.
	 */
	private function offered(OptionSource $source): array {
		if ($source->listField() === '') {
			return $this->options(source: $source, language: '');
		}

		return ($this->optionsByRow(source: $source, language: '')[(string) $source->chosen] ?? []);
	}//end offered()

	/**
	 * The options of one row's `list` field, without the extras.
	 *
	 * @param array<string, mixed> $row    The row.
	 * @param OptionSource         $source The declaration with `list`.
	 *
	 * @return list<array{value: string, label: string}> The options.
	 */
	private function rowOptions(array $row, OptionSource $source): array {
		$entries = ($row[$source->listField()] ?? []);
		if (is_array(value: $entries) === false) {
			return [];
		}

		return $this->entryOptions(entries: $entries, optionsFrom: $source->optionsFrom);
	}//end rowOptions()

	/**
	 * Rows or list entries as options, one per value.
	 *
	 * @param array<int|string, mixed> $entries     The rows or entries.
	 * @param array<string, mixed>     $optionsFrom The declaration.
	 *
	 * @return list<array{value: string, label: string}> The options.
	 */
	private function entryOptions(array $entries, array $optionsFrom): array {
		$options = [];
		foreach ($entries as $entry) {
			$option = $this->optionOf(entry: $entry, optionsFrom: $optionsFrom);
			if ($option !== null) {
				$options[$option['value']] = $option;
			}
		}

		return array_values(array: $options);
	}//end entryOptions()

	/**
	 * One row or list entry as an option, or null without a value or label.
	 *
	 * @param mixed                $entry       The row or entry.
	 * @param array<string, mixed> $optionsFrom The declaration.
	 *
	 * @return array{value: string, label: string}|null The option.
	 */
	private function optionOf(mixed $entry, array $optionsFrom): ?array {
		$entry = $this->asEntry(entry: $entry, optionsFrom: $optionsFrom);
		if ($entry === null) {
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
	 * A row or entry as an array; a plain text entry is both its value and its label.
	 *
	 * @param mixed                $entry       The row or entry.
	 * @param array<string, mixed> $optionsFrom The declaration.
	 *
	 * @return array<string, mixed>|null The entry, or null when it is neither text nor an array.
	 */
	private function asEntry(mixed $entry, array $optionsFrom): ?array {
		if (is_string(value: $entry) === true) {
			return [(string) ($optionsFrom['value'] ?? '') => $entry, (string) ($optionsFrom['label'] ?? '') => $entry];
		}

		if (is_array(value: $entry) === false) {
			return null;
		}

		return $entry;
	}//end asEntry()

	/**
	 * The id of a row as text, '' when the row is not an array or has no id.
	 *
	 * @param mixed $row The row.
	 *
	 * @return string The row id.
	 */
	private function rowId(mixed $row): string {
		if (is_array(value: $row) === false) {
			return '';
		}

		return $this->text(value: ($row['id'] ?? null));
	}//end rowId()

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
