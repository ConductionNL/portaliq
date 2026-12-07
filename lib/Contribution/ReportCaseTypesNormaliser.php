<?php

/**
 * Portaliq Report Case Types Normaliser
 *
 * Keeps the well-formed `reportCaseTypes` a contribution declares: the case
 * types an app takes reports filed without an account on, offered to an
 * author placing a report block.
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
 * @spec openspec/specs/report-without-an-account/spec.md#requirement-a-report-block-offers-the-case-types-the-apps-declare-req-rwa-008
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * An entry survives with a non-empty id and label; register and schema are
 * kept when they are strings. Anything else is dropped, and so is a second
 * entry with an id already kept.
 *
 * @spec openspec/specs/report-without-an-account/spec.md#requirement-a-report-block-offers-the-case-types-the-apps-declare-req-rwa-008
 */
class ReportCaseTypesNormaliser {

	/**
	 * More than any catalogue offers; the rest is dropped.
	 *
	 * @var int
	 */
	private const MAX = 100;

	/**
	 * The well-formed entries.
	 *
	 * @param mixed $entries The declared `reportCaseTypes`.
	 *
	 * @return array<int, array{id: string, label: string, register: string, schema: string}>
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md#requirement-a-report-block-offers-the-case-types-the-apps-declare-req-rwa-008
	 */
	public function normalise(mixed $entries): array {
		if (is_array($entries) === false) {
			return [];
		}

		$kept = [];
		foreach ($entries as $entry) {
			$clean = $this->entry(entry: $entry);
			if ($clean === null || isset($kept[$clean['id']]) === true) {
				continue;
			}

			$kept[$clean['id']] = $clean;
			if (count($kept) >= self::MAX) {
				break;
			}
		}

		return array_values($kept);
	}//end normalise()

	/**
	 * Replace the declared `reportCaseTypes` of a contribution with the kept entries; none kept drops the key.
	 *
	 * @param array<string, mixed> $contribution The contribution.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/report-without-an-account/spec.md#requirement-a-report-block-offers-the-case-types-the-apps-declare-req-rwa-008
	 */
	public function attach(array $contribution): array {
		$kept = $this->normalise(entries: ($contribution['reportCaseTypes'] ?? null));
		unset($contribution['reportCaseTypes']);
		if ($kept !== []) {
			$contribution['reportCaseTypes'] = $kept;
		}

		return $contribution;
	}//end attach()

	/**
	 * One entry, or null when it has no id or label.
	 *
	 * @param mixed $entry The declared entry.
	 *
	 * @return array{id: string, label: string, register: string, schema: string}|null
	 */
	private function entry(mixed $entry): ?array {
		if (is_array($entry) === false) {
			return null;
		}

		$id    = $this->text(value: ($entry['id'] ?? null));
		$label = $this->text(value: ($entry['label'] ?? null));
		if ($id === '' || $label === '') {
			return null;
		}

		return [
			'id'       => $id,
			'label'    => $label,
			'register' => $this->text(value: ($entry['register'] ?? null)),
			'schema'   => $this->text(value: ($entry['schema'] ?? null)),
		];
	}//end entry()

	/**
	 * A string or number as trimmed text, anything else as ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string
	 */
	private function text(mixed $value): string {
		if (is_string($value) === false && is_int($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end text()
}//end class
