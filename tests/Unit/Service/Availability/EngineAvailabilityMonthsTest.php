<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Availability;

use DateTimeImmutable;
use OCA\Portaliq\Service\Availability\EngineAvailabilityMonths;
use PHPUnit\Framework\TestCase;

/**
 * The month rows read from the engine's document hold the figures of the
 * stored days, the same figures the former report code produced.
 *
 * @spec openspec/changes/availability-engine-template/specs/portal-availability/spec.md
 */
class EngineAvailabilityMonthsTest extends TestCase {
	/**
	 * The stored days the old report and the engine both read.
	 *
	 * @return array<string, array<string, int>> The days by date.
	 */
	private function days(): array {
		return [
			'2026-08-01' => ['intervals' => 288, 'available' => 276, 'degraded' => 0, 'down' => 12, 'noCheck' => 12],
			'2026-08-02' => ['intervals' => 288, 'available' => 288, 'degraded' => 0, 'down' => 0, 'noCheck' => 0],
			'2025-09-15' => ['intervals' => 288, 'available' => 287, 'degraded' => 1, 'down' => 0, 'noCheck' => 0],
		];
	}//end days()

	/**
	 * What the engine's json writer returns for the template over those days:
	 * one grouped section per counter, summed per month, only for months with a record.
	 *
	 * @return array<string, mixed> The document.
	 */
	private function document(): array {
		$perMonth = [];
		foreach ($this->days() as $date => $day) {
			foreach ($day as $counter => $value) {
				$month = substr($date, 0, 7);
				$perMonth[$counter][$month] = (($perMonth[$counter][$month] ?? 0) + $value);
			}
		}

		$sections = [];
		foreach ($perMonth as $counter => $months) {
			$groups = [];
			foreach ($months as $month => $value) {
				$groups[] = ['key' => $month, 'value' => $value];
			}

			$sections[] = ['key' => $counter, 'title' => $counter, 'period' => '', 'type' => 'grouped', 'groups' => $groups];
		}

		$sections[] = ['key' => 'outageMinutes', 'title' => 'Outage minutes', 'period' => '', 'type' => 'total', 'groups' => [['key' => 'Total', 'value' => 60]]];

		return ['version' => 1, 'sections' => $sections];
	}//end document()

	public function testMonthRowsHoldTheStoredFigures(): void {
		$new = (new EngineAvailabilityMonths())->months(
			document: $this->document(),
			first: new DateTimeImmutable('2025-09-01'),
			last: new DateTimeImmutable('2026-08-01'),
		);

		$this->assertCount(12, $new);
		$this->assertSame(['month' => '2025-09', 'intervals' => 288, 'available' => 287, 'degraded' => 1, 'down' => 0, 'noCheck' => 0, 'percentage' => 99.65], $new[0]);
		$this->assertSame(['month' => '2026-08', 'intervals' => 576, 'available' => 564, 'degraded' => 0, 'down' => 12, 'noCheck' => 12, 'percentage' => 97.92], $new[11]);
		$this->assertNull($new[5]['percentage']);
	}//end testMonthRowsHoldTheStoredFigures()

	public function testTheOverallPercentageCountsEveryMonthTogether(): void {
		$engine = new EngineAvailabilityMonths();
		$rows   = $engine->months(document: $this->document(), first: new DateTimeImmutable('2025-09-01'), last: new DateTimeImmutable('2026-08-01'));

		$this->assertSame(98.5, $engine->overall(rows: $rows));
	}//end testTheOverallPercentageCountsEveryMonthTogether()

	public function testNothingMeasuredHasNoPercentage(): void {
		$engine = new EngineAvailabilityMonths();
		$rows   = $engine->months(document: ['sections' => []], first: new DateTimeImmutable('2026-01-01'), last: new DateTimeImmutable('2026-03-01'));

		$this->assertCount(3, $rows);
		$this->assertSame(['month' => '2026-02', 'intervals' => 0, 'available' => 0, 'degraded' => 0, 'down' => 0, 'noCheck' => 0, 'percentage' => null], $rows[1]);
		$this->assertNull($engine->overall(rows: $rows));
	}//end testNothingMeasuredHasNoPercentage()

	public function testTheOutageMinutesComeFromTheTotalSection(): void {
		$engine = new EngineAvailabilityMonths();

		$this->assertSame(60, $engine->outageMinutes(document: $this->document()));
		$this->assertSame(0, $engine->outageMinutes(document: ['sections' => []]));
	}//end testTheOutageMinutesComeFromTheTotalSection()
}//end class
