<?php

/**
 * Portaliq availability report
 *
 * A portal's availability per month over the last full months, with its
 * outages, for a service level review.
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
use DateTimeZone;
use OCA\Portaliq\Kernel\Contracts\AvailabilityReportInterface;

/**
 * Availability is `available / intervals` as a percentage to two decimals.
 * No maintenance window is subtracted: no planned-maintenance record exists
 * in this app yet. A month with no intervals was not measured and says so
 * (null) rather than reading as 0 or 100.
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
 */
class AvailabilityReport implements AvailabilityReportInterface {
	/**
	 * Constructor.
	 *
	 * @param AvailabilityStore $store The outage records.
	 * @param EngineAvailabilityDocument $document Renders the `availability` template on OpenRegister's report engine.
	 * @param EngineAvailabilityMonths $monthRows Turns the engine's document into month rows.
	 */
	public function __construct(
		private readonly AvailabilityStore $store,
		private readonly EngineAvailabilityDocument $document,
		private readonly EngineAvailabilityMonths $monthRows,
	) {
	}//end __construct()

	/**
	 * The report for one portal over the last full months before now.
	 *
	 * @param string $portal The portal slug.
	 * @param DateTimeImmutable $now The moment the report is asked for.
	 * @param int $months How many full months, 1 to 12.
	 *
	 * @return array{portal: string, from: string, until: string, months: array<int, array<string, mixed>>,
	 *     outages: array<int, array<string, mixed>>, summary: array<string, mixed>}
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function forPortal(string $portal, DateTimeImmutable $now, int $months = 12): array {
		$window = self::window(now: $now, months: $months);
		$totals = $this->monthsOf(portal: $portal, window: $window);
		$listed = $this->store->outagesBetween(portal: $portal, from: $window['from']->format(DATE_ATOM), until: self::lastMoment(window: $window));

		return $this->report(portal: $portal, window: $window, totals: $totals, listed: $listed);
	}//end forPortal()

	/**
	 * The report for several portals over the last full months before now,
	 * keyed by portal: the same report forPortal() gives each, with one read
	 * of the outages for all of them together and one engine render each.
	 *
	 * @param array<int, string> $portals The portal slugs.
	 * @param DateTimeImmutable  $now     The moment the report is asked for.
	 * @param int                $months  How many full months, 1 to 12.
	 *
	 * @return array<string, array<string, mixed>>
	 *
	 * @spec openspec/specs/dashboard-page/spec.md#requirement-the-dashboard-shows-traffic-and-availability-of-all-portals-together-req-dfp-001
	 */
	public function forPortals(array $portals, DateTimeImmutable $now, int $months = 12): array {
		if ($portals === []) {
			return [];
		}

		$window  = self::window(now: $now, months: $months);
		$listed  = $this->store->outagesBetweenFor(portals: $portals, from: $window['from']->format(DATE_ATOM), until: self::lastMoment(window: $window));
		$reports = [];
		foreach ($portals as $portal) {
			$totals = $this->monthsOf(portal: $portal, window: $window);
			$reports[$portal] = $this->report(portal: $portal, window: $window, totals: $totals, listed: ($listed[$portal] ?? []));
		}

		return $reports;
	}//end forPortals()

	/**
	 * One portal's report: the months from the engine's render of the
	 * availability template, the outages as read.
	 *
	 * @param string                               $portal The portal slug.
	 * @param array<string, DateTimeImmutable>     $window The report window.
	 * @param array<int, array<string, mixed>>     $totals The month rows from the engine.
	 * @param array<int, array<string, mixed>>     $listed The stored outages of the window.
	 *
	 * @return array{portal: string, from: string, until: string, months: array<int, array<string, mixed>>,
	 *     outages: array<int, array<string, mixed>>, summary: array<string, mixed>}
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	private function report(string $portal, array $window, array $totals, array $listed): array {
		$outages  = self::outages(listed: $listed);

		return [
			'portal' => $portal,
			'from' => $window['from']->format('Y-m-d'),
			'until' => $window['until']->format('Y-m-d'),
			'months' => $totals,
			'outages' => $outages,
			'summary' => $this->summary(totals: $totals, outages: $outages),
		];
	}//end report()

	/**
	 * The window's month rows from the engine's render of the availability template.
	 *
	 * @param string                           $portal The portal slug.
	 * @param array<string, DateTimeImmutable> $window The report window.
	 *
	 * @return array<int, array<string, mixed>> One row per month, oldest first.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	private function monthsOf(string $portal, array $window): array {
		$days     = ['from' => $window['from']->format('Y-m-d'), 'until' => $window['until']->format('Y-m-d')];
		$document = $this->document->document(portal: $portal, days: $days);

		return $this->monthRows->months(document: $document, window: ['first' => $window['from'], 'last' => $window['first']->modify('-1 month')]);
	}//end monthsOf()

	/**
	 * The last moment of the window's last day, ISO 8601.
	 *
	 * @param array<string, DateTimeImmutable> $window The report window.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	private static function lastMoment(array $window): string {
		return $window['until']->setTime(23, 59, 59)->format(DATE_ATOM);
	}//end lastMoment()

	/**
	 * The full months before now, in UTC: the first day of this month, the first reported day and the last.
	 *
	 * @param DateTimeImmutable $now    The moment the report is asked for.
	 * @param int               $months How many full months, clamped to 1 to 12.
	 *
	 * @return array{first: DateTimeImmutable, from: DateTimeImmutable, until: DateTimeImmutable}
	 */
	private static function window(DateTimeImmutable $now, int $months): array {
		$months = max(1, min(12, $months));
		$first  = $now->setTimezone(new DateTimeZone('UTC'))->modify('first day of this month')->setTime(0, 0);

		return ['first' => $first, 'from' => $first->modify('-' . $months . ' months'), 'until' => $first->modify('-1 day')];
	}//end window()

	/**
	 * The stored outages inside the window, each with its four fields.
	 *
	 * @param array<int, array<string, mixed>> $listed The stored outages of the window.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	private static function outages(array $listed): array {
		$outages = [];
		foreach ($listed as $outage) {
			$outages[] = [
				'startedAt' => (string)($outage['startedAt'] ?? ''),
				'endedAt' => (string)($outage['endedAt'] ?? ''),
				'durationMinutes' => (int)($outage['durationMinutes'] ?? 0),
				'cause' => (string)($outage['cause'] ?? ''),
			];
		}

		return $outages;
	}//end outages()

	/**
	 * The figures over the whole period: the availability of all months
	 * together, how many outages there were and how long they took, and the
	 * longest one.
	 *
	 * @param array<int, array<string, mixed>> $totals The month rows.
	 * @param array<int, array<string, mixed>> $outages The outages of the period.
	 *
	 * @return array<string, mixed> percentage (float or null), outageCount, outageMinutes, longestMinutes, longestStartedAt.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	private function summary(array $totals, array $outages): array {

		$minutes = 0;
		$longest = ['durationMinutes' => 0, 'startedAt' => ''];
		foreach ($outages as $outage) {
			$minutes += (int)$outage['durationMinutes'];
			if ((int)$outage['durationMinutes'] > (int)$longest['durationMinutes']) {
				$longest = $outage;
			}
		}

		return [
			'percentage' => $this->monthRows->overall(rows: $totals),
			'outageCount' => count($outages),
			'outageMinutes' => $minutes,
			'longestMinutes' => (int)$longest['durationMinutes'],
			'longestStartedAt' => (string)$longest['startedAt'],
		];
	}//end summary()

	/**
	 * The report as CSV: one line per month, then one line per outage.
	 *
	 * @param array<string, mixed> $report The report from forPortal().
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function csv(array $report): string {
		$lines = [['month', 'availability_percent', 'intervals', 'available', 'degraded', 'down', 'no_check']];
		foreach ($report['months'] as $month) {
			$percentage = '';
			if ($month['percentage'] !== null) {
				$percentage = number_format((float)$month['percentage'], 2, '.', '');
			}

			$lines[] = [$month['month'], $percentage, $month['intervals'], $month['available'], $month['degraded'], $month['down'], $month['noCheck']];
		}

		$lines[] = [];
		$lines[] = ['outage_started', 'outage_ended', 'duration_minutes', 'cause'];
		foreach ($report['outages'] as $outage) {
			$lines[] = [$outage['startedAt'], $outage['endedAt'], $outage['durationMinutes'], $outage['cause']];
		}

		$handle = fopen('php://temp', 'r+');
		foreach ($lines as $line) {
			fputcsv($handle, $line, ',', '"', '');
		}

		rewind($handle);
		$csv = (string)stream_get_contents($handle);
		fclose($handle);

		return $csv;
	}//end csv()
}//end class
