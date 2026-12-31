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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a collection table's foot line to a fixed shape.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
 */
class PortalBlockLayoutFoot {

	/**
	 * A field name of the rows.
	 */
	private const FIELD = '/^[A-Za-z][A-Za-z0-9_]*$/';

	/**
	 * The entry's `foot` as `{sentence?, sentences?, sumField?, sumLabel?, sumLabels?, yearField?, download?, downloads?,
	 * monthsLabel?, monthsLabels?}`,
	 * or nothing without a sentence and without a sum field.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, array<string, mixed>> `['foot' => ...]`, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
	 * @spec openspec/changes/archive/2026-12-26-foot-line-year/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-name-the-year-of-its-rows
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

		return ['foot' => array_merge($out, $this->yearParts(foot: $foot, out: $out))];
	}//end forEntry()

	/**
	 * The parts of a foot that need its year field: the field itself, the words of the
	 * year download and, beside a sum field, the heading of the cost per month, each with
	 * its texts per language; nothing without a well formed year field.
	 *
	 * @param array<string, mixed> $foot The stored foot.
	 * @param array<string, mixed> $out  The foot's words and sum so far.
	 *
	 * @return array<string, mixed> `['yearField' => ..., 'download'? ..., 'monthsLabel'? ...]`, or empty.
	 *
	 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-year-in-one-download
	 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month
	 */
	private function yearParts(array $foot, array $out): array {
		$year = $this->named(foot: $foot, key: 'yearField');
		if ($year === []) {
			return [];
		}

		$months = [];
		if (isset($out['sumField']) === true) {
			$months = $this->words(foot: $foot, text: 'monthsLabel');
		}

		return array_merge($year, $this->words(foot: $foot, text: 'download'), $months);
	}//end yearParts()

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
	 * @param string               $text The key of the text: `sentence`, `sumLabel`, `download` or `monthsLabel`.
	 *
	 * @return array<string, mixed> `[$text => ..., $plural => ...]`, or empty.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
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
