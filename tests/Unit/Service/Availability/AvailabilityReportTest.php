<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Availability;

use DateTimeImmutable;
use OCA\Portaliq\Service\Availability\AvailabilityReport;
use OCA\Portaliq\Service\Availability\AvailabilityStore;
use PHPUnit\Framework\TestCase;

/**
 * operate-availability-report REQ-OAR-004: twelve full months, each as a
 * percentage to two decimals, the outages of the period, and the same as CSV.
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
 */
class AvailabilityReportTest extends TestCase {
	public function testMonthlyPercentage(): void {
		$store = $this->getMockBuilder(AvailabilityStore::class)
			->disableOriginalConstructor()
			->onlyMethods(['dailyBetween', 'outagesBetween'])
			->getMock();
		$store->expects($this->once())->method('dailyBetween')
			->with('open-tilburg', '2025-09-01', '2026-08-31')
			->willReturn([
				'2026-08-01' => ['intervals' => 288, 'available' => 276, 'degraded' => 0, 'down' => 12, 'noCheck' => 12],
				'2026-08-02' => ['intervals' => 288, 'available' => 288, 'degraded' => 0, 'down' => 0, 'noCheck' => 0],
				'2025-09-15' => ['intervals' => 288, 'available' => 287, 'degraded' => 1, 'down' => 0, 'noCheck' => 0],
			]);
		$store->method('outagesBetween')->willReturn([
			['uuid' => 'o-1', 'startedAt' => '2026-08-01T03:00:00+00:00', 'endedAt' => '2026-08-01T04:00:00+00:00', 'durationMinutes' => 60, 'cause' => 'no-check'],
		]);

		$report = (new AvailabilityReport($store))->forPortal(portal: 'open-tilburg', now: new DateTimeImmutable('2026-09-29T10:00:00+00:00'));

		$this->assertCount(12, $report['months']);
		$this->assertSame('2025-09', $report['months'][0]['month']);
		$this->assertSame('2026-08', $report['months'][11]['month']);
		$this->assertSame(99.65, $report['months'][0]['percentage']);
		$this->assertSame(97.92, $report['months'][11]['percentage']);
		// A month with nothing measured says so rather than reading as 0 or 100.
		$this->assertNull($report['months'][5]['percentage']);
		$this->assertSame([['startedAt' => '2026-08-01T03:00:00+00:00', 'endedAt' => '2026-08-01T04:00:00+00:00', 'durationMinutes' => 60, 'cause' => 'no-check']], $report['outages']);

		$csv = (new AvailabilityReport($store))->csv(report: $report);
		$this->assertStringStartsWith("month,availability_percent,intervals,available,degraded,down,no_check\n2025-09,99.65,288,287,1,0,0\n", $csv);
		$this->assertStringContainsString("2026-02,,0,0,0,0,0\n", $csv);
		$this->assertStringContainsString("outage_started,outage_ended,duration_minutes,cause\n2026-08-01T03:00:00+00:00,2026-08-01T04:00:00+00:00,60,no-check\n", $csv);
	}//end testMonthlyPercentage()

	/**
	 * The figures over the whole period that the PtBeschikbaarheid board shows
	 * above the tables: twelve months together, the outages, the longest.
	 *
	 * @return void
	 */
	public function testSummaryOverThePeriod(): void {
		$store = $this->getMockBuilder(className: AvailabilityStore::class)
			->disableOriginalConstructor()
			->onlyMethods(['dailyBetween', 'outagesBetween'])
			->getMock();
		$store->method('dailyBetween')->willReturn([
			'2026-08-01' => ['intervals' => 300, 'available' => 297, 'degraded' => 0, 'down' => 3, 'noCheck' => 0],
			'2025-09-15' => ['intervals' => 100, 'available' => 100, 'degraded' => 0, 'down' => 0, 'noCheck' => 0],
		]);
		$store->method('outagesBetween')->willReturn([
			[
				'startedAt' => '2026-03-17T11:40:00+00:00',
				'endedAt' => '2026-03-17T12:20:00+00:00',
				'durationMinutes' => 40,
				'cause' => 'site-error',
			],
			[
				'startedAt' => '2026-08-01T03:00:00+00:00',
				'endedAt' => '2026-08-01T03:15:00+00:00',
				'durationMinutes' => 15,
				'cause' => 'no-check',
			],
		]);

		$report = (new AvailabilityReport(store: $store))->forPortal(portal: 'open-tilburg', now: new DateTimeImmutable('2026-09-29T10:00:00+00:00'));

		$this->assertSame(
			expected: [
				'percentage' => 99.25,
				'outageCount' => 2,
				'outageMinutes' => 55,
				'longestMinutes' => 40,
				'longestStartedAt' => '2026-03-17T11:40:00+00:00',
			],
			actual: $report['summary']
		);
	}//end testSummaryOverThePeriod()

	/**
	 * A period with nothing measured and no outage says so: no percentage.
	 *
	 * @return void
	 */
	public function testSummaryOfAnUnmeasuredPeriod(): void {
		$store = $this->getMockBuilder(className: AvailabilityStore::class)
			->disableOriginalConstructor()
			->onlyMethods(['dailyBetween', 'outagesBetween'])
			->getMock();
		$store->method('dailyBetween')->willReturn([]);
		$store->method('outagesBetween')->willReturn([]);

		$report = (new AvailabilityReport(store: $store))->forPortal(portal: 'open-tilburg', now: new DateTimeImmutable('2026-09-29T10:00:00+00:00'));

		$this->assertSame(
			expected: ['percentage' => null, 'outageCount' => 0, 'outageMinutes' => 0, 'longestMinutes' => 0, 'longestStartedAt' => ''],
			actual: $report['summary']
		);
	}//end testSummaryOfAnUnmeasuredPeriod()

	/**
	 * Several portals' reports come from one read of the daily records and
	 * one of the outages, each the same report forPortal() gives that portal.
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#requirement-the-dashboard-shows-traffic-and-availability-of-all-portals-together-req-dfp-001
	 *
	 * @return void
	 */
	public function testSeveralPortalsReportFromOneReadPerSchema(): void {
		$days    = [
			'gem' => ['2026-08-01' => ['intervals' => 288, 'available' => 276, 'degraded' => 0, 'down' => 12, 'noCheck' => 12]],
			'mijn' => ['2026-08-02' => ['intervals' => 100, 'available' => 100, 'degraded' => 0, 'down' => 0, 'noCheck' => 0]],
		];
		$outages = [
			'gem' => [
				[
					'startedAt' => '2026-08-01T03:00:00+00:00',
					'endedAt' => '2026-08-01T04:00:00+00:00',
					'durationMinutes' => 60,
					'cause' => 'no-check',
					'portal' => 'gem',
				],
			],
			'mijn' => [],
		];
		$store   = $this->getMockBuilder(className: AvailabilityStore::class)
			->disableOriginalConstructor()
			->onlyMethods(['dailyBetween', 'outagesBetween', 'dailyBetweenFor', 'outagesBetweenFor'])
			->getMock();
		$store->expects(matcher: $this->once())->method(constraint: 'dailyBetweenFor')
			->with(['gem', 'mijn'], '2026-08-01', '2026-08-31')
			->willReturn(value: $days);
		$store->expects(matcher: $this->once())->method(constraint: 'outagesBetweenFor')
			->with(['gem', 'mijn'], '2026-08-01T00:00:00+00:00', '2026-08-31T23:59:59+00:00')
			->willReturn(value: $outages);
		$store->expects(matcher: $this->any())->method(constraint: 'dailyBetween')
			->willReturnCallback(callback: static fn (string $portal): array => $days[$portal]);
		$store->expects(matcher: $this->any())->method(constraint: 'outagesBetween')
			->willReturnCallback(callback: static fn (string $portal): array => $outages[$portal]);

		$now     = new DateTimeImmutable(datetime: '2026-09-29T10:00:00+00:00');
		$report  = new AvailabilityReport(store: $store);
		$reports = $report->forPortals(portals: ['gem', 'mijn'], now: $now, months: 1);

		$this->assertSame(expected: ['gem', 'mijn'], actual: array_keys($reports));
		$this->assertSame(expected: $report->forPortal(portal: 'gem', now: $now, months: 1), actual: $reports['gem']);
		$this->assertSame(expected: $report->forPortal(portal: 'mijn', now: $now, months: 1), actual: $reports['mijn']);
		$this->assertSame(expected: 95.83, actual: $reports['gem']['months'][0]['percentage']);
		$this->assertSame(expected: 100.0, actual: $reports['mijn']['months'][0]['percentage']);
		$this->assertSame(expected: [], actual: $report->forPortals(portals: [], now: $now));
	}//end testSeveralPortalsReportFromOneReadPerSchema()
}//end class
