<?php

/**
 * Portaliq availability months from the report engine
 *
 * Reads the JSON document the engine renders for the `availability` report
 * template and gives back the month rows the availability screen and CSV
 * already read, so the figures come from the engine and the screen does not
 * change.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Availability
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @version GIT: <git-id>
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Availability;

use DateTimeImmutable;

/**
 * Turns the engine's per-month sections into one row per month.
 */
class EngineAvailabilityMonths {
	/**
	 * The counters the template has one grouped section for, by section key.
	 *
	 * @var array<int, string>
	 */
	public const COUNTERS = ['intervals', 'available', 'degraded', 'down', 'noCheck'];

	/**
	 * One row per month from `$first` up to and including `$last`.
	 *
	 * A month the engine returned no group for counts as zero, and a month
	 * without intervals has no percentage: it was not measured, which is not
	 * the same as 0 or 100.
	 *
	 * @param array<string, mixed> $document The engine's JSON document.
	 * @param DateTimeImmutable $first The first day of the first month.
	 * @param DateTimeImmutable $last The first day of the last month.
	 *
	 * @return array<int, array<string, mixed>> The month rows, oldest first.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function months(array $document, DateTimeImmutable $first, DateTimeImmutable $last): array {
		$counts = $this->counts(document: $document);
		$rows   = [];
		for ($month = $first; $month <= $last; $month = $month->modify('+1 month')) {
			$key = $month->format('Y-m');
			$row = ['month' => $key];
			foreach (self::COUNTERS as $counter) {
				$row[$counter] = (int)($counts[$counter][$key] ?? 0);
			}

			$row['percentage'] = $this->percentage(available: $row['available'], intervals: $row['intervals']);
			$rows[] = $row;
		}

		return $rows;
	}//end months()

	/**
	 * The availability over all the rows together, or null when nothing was measured.
	 *
	 * @param array<int, array<string, mixed>> $rows The month rows.
	 *
	 * @return float|null The percentage to two decimals.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function overall(array $rows): ?float {
		$intervals = 0;
		$available = 0;
		foreach ($rows as $row) {
			$intervals += (int)$row['intervals'];
			$available += (int)$row['available'];
		}

		return $this->percentage(available: $available, intervals: $intervals);
	}//end overall()

	/**
	 * The outage minutes the engine's total section reports.
	 *
	 * @param array<string, mixed> $document The engine's JSON document.
	 *
	 * @return int The minutes, 0 when the section is missing.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function outageMinutes(array $document): int {
		foreach ($this->sections(document: $document) as $section) {
			if (($section['key'] ?? '') === 'outageMinutes') {
				return (int)round((float)($section['groups'][0]['value'] ?? 0));
			}
		}

		return 0;
	}//end outageMinutes()

	/**
	 * The summed value per month for each counter section.
	 *
	 * @param array<string, mixed> $document The engine's JSON document.
	 *
	 * @return array<string, array<string, int>> Counter, then month, then the sum.
	 */
	private function counts(array $document): array {
		$counts = [];
		foreach ($this->sections(document: $document) as $section) {
			$key = (string)($section['key'] ?? '');
			if (in_array(needle: $key, haystack: self::COUNTERS, strict: true) === false) {
				continue;
			}

			foreach ((array)($section['groups'] ?? []) as $group) {
				$counts[$key][(string)($group['key'] ?? '')] = (int)round((float)($group['value'] ?? 0));
			}
		}

		return $counts;
	}//end counts()

	/**
	 * The document's sections, without anything that is not a section.
	 *
	 * @param array<string, mixed> $document The engine's JSON document.
	 *
	 * @return array<int, array<string, mixed>> The sections.
	 */
	private function sections(array $document): array {
		return array_values(array_filter((array)($document['sections'] ?? []), 'is_array'));
	}//end sections()

	/**
	 * Available over intervals as a percentage to two decimals.
	 *
	 * @param int $available The available intervals.
	 * @param int $intervals The checked intervals.
	 *
	 * @return float|null Null when nothing was checked.
	 */
	private function percentage(int $available, int $intervals): ?float {
		if ($intervals > 0) {
			return round(((float)$available / (float)$intervals) * 100.0, 2);
		}

		return null;
	}//end percentage()
}//end class
