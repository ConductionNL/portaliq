<?php

/**
 * Portaliq Portal Block Layout Foot
 *
 * The line a portal writes under a `collection` table (board
 * commonground/PtInvoices: "7 van 10 facturen" left, "Totaal: € 12.920,00"
 * right): a sentence with `{count}` and `{all}`, per language under
 * `sentences`, and a field of the rows whose values add up to the total,
 * after a label (per language under `sumLabels`). A date field of the rows
 * under `yearField` fills `{year}` ("7 van 10 facturen in 2026", "Totaal
 * 2026"). Anything else is left out, never guessed.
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
 * @spec openspec/changes/table-foot-line/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a collection table's foot line to a fixed shape.
 *
 * @spec openspec/changes/table-foot-line/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 */
class PortalBlockLayoutFoot {

	/**
	 * A field name of the rows.
	 */
	private const FIELD = '/^[A-Za-z][A-Za-z0-9_]*$/';

	/**
	 * The entry's `foot` as `{sentence?, sentences?, sumField?, sumLabel?, sumLabels?, yearField?, download?, downloads?}`,
	 * or nothing without a sentence and without a sum field.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, array<string, mixed>> `['foot' => ...]`, or empty.
	 *
	 * @spec openspec/changes/table-foot-line/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
	 * @spec openspec/changes/foot-line-year/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-name-the-year-of-its-rows
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	public function forEntry(array $entry): array {
		$foot = ($entry['foot'] ?? null);
		if (is_array($foot) === false) {
			return [];
		}

		$out = array_merge($this->words(foot: $foot, text: 'sentence'), $this->sum(foot: $foot));
		if ($out === []) {
			return [];
		}

		return ['foot' => array_merge($out, $this->extras(foot: $foot))];
	}//end forEntry()

	/**
	 * The foot's optional parts beside its sentence and sum: the year field and the download words.
	 *
	 * @param array<string, mixed> $foot The stored foot.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip
	 */
	private function extras(array $foot): array {
		return array_merge($this->named(foot: $foot, key: 'yearField'), $this->words(foot: $foot, text: 'download'));
	}//end extras()

	/**
	 * The foot's sum field and the words before its total, or nothing without a well formed sum field.
	 *
	 * @param array<string, mixed> $foot The stored foot.
	 *
	 * @return array<string, mixed> `['sumField' => ..., 'sumLabel'? => ..., 'sumLabels'? => ...]`, or empty.
	 */
	private function sum(array $foot): array {
		$field = $this->named(foot: $foot, key: 'sumField');
		if ($field === []) {
			return [];
		}

		return array_merge($field, $this->words(foot: $foot, text: 'sumLabel'));
	}//end sum()

	/**
	 * One field name the foot stores under a key, or nothing when it is not a field name.
	 *
	 * @param array<string, mixed> $foot The stored foot.
	 * @param string               $key  The key: `sumField` or `yearField`.
	 *
	 * @return array<string, string> `[$key => field]`, or empty.
	 */
	private function named(array $foot, string $key): array {
		$value = $this->field(value: ($foot[$key] ?? null));
		if ($value === '') {
			return [];
		}

		return [$key => $value];
	}//end named()

	/**
	 * A field name of the rows as stored, or '' when it is not one.
	 *
	 * @param mixed $value The stored value.
	 *
	 * @return string The field name, or ''.
	 */
	private function field(mixed $value): string {
		if (is_string($value) === false || preg_match(self::FIELD, $value) !== 1) {
			return '';
		}

		return $value;
	}//end field()

	/**
	 * One wording of the foot: its text and its texts per language under the plural, or nothing without text.
	 *
	 * @param array<string, mixed> $foot The stored foot.
	 * @param string               $text The key of the text: `sentence`, `sumLabel` or `download`.
	 *
	 * @return array<string, mixed> `[$text => ..., $plural => ...]`, or empty.
	 */
	private function words(array $foot, string $text): array {
		$rules = new PortalBlockLayoutTabs();
		$value = $rules->text(value: ($foot[$text] ?? ''));
		if ($value === '') {
			return [];
		}

		$out    = [$text => $value];
		$labels = $rules->labels(labels: ($foot[$text.'s'] ?? null));
		if ($labels !== []) {
			$out[$text.'s'] = $labels;
		}

		return $out;
	}//end words()
}//end class
