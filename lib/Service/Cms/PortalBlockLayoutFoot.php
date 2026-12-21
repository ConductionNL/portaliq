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
	 * The entry's `foot` as `{sentence?, sentences?, sumField?, sumLabel?, sumLabels?, yearField?}`,
	 * or nothing without a sentence and without a sum field.
	 *
	 * @param array<string, mixed> $entry The entry as stored.
	 *
	 * @return array<string, array<string, mixed>> `['foot' => ...]`, or empty.
	 *
	 * @spec openspec/changes/table-foot-line/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows
	 * @spec openspec/changes/foot-line-year/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-name-the-year-of-its-rows
	 */
	public function forEntry(array $entry): array {
		$foot = ($entry['foot'] ?? null);
		if (is_array($foot) === false) {
			return [];
		}

		$out   = $this->words(foot: $foot, text: 'sentence');
		$field = ($foot['sumField'] ?? null);
		if (is_string($field) === true && preg_match(self::FIELD, $field) === 1) {
			$out = array_merge($out, ['sumField' => $field], $this->words(foot: $foot, text: 'sumLabel'));
		}

		if ($out === []) {
			return [];
		}

		$year = ($foot['yearField'] ?? null);
		if (is_string($year) === true && preg_match(self::FIELD, $year) === 1) {
			$out['yearField'] = $year;
		}

		return ['foot' => $out];
	}//end forEntry()

	/**
	 * One wording of the foot: its text and its texts per language under the plural, or nothing without text.
	 *
	 * @param array<string, mixed> $foot The stored foot.
	 * @param string               $text The key of the text: `sentence` or `sumLabel`.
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
