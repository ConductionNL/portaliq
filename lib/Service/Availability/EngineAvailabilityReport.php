<?php

/**
 * Availability report whose month figures come from the report engine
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
use OCA\Portaliq\Kernel\Contracts\AvailabilityDocumentSourceInterface;
use OCA\Portaliq\Kernel\Contracts\AvailabilityReportInterface;

/**
 * The same report as AvailabilityReport, with the month rows and the overall
 * percentage read from the engine's document. The outage list and its figures
 * stay with the stored outages, because the engine has no records section.
 *
 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
 */
class EngineAvailabilityReport implements AvailabilityReportInterface {
	/**
	 * Constructor.
	 *
	 * @param AvailabilityReport $stored The report built from the stored records.
	 * @param AvailabilityDocumentSourceInterface $source Renders the engine's document.
	 * @param EngineAvailabilityMonths $months Reads the month rows from that document.
	 */
	public function __construct(
		private readonly AvailabilityReport $stored,
		private readonly AvailabilityDocumentSourceInterface $source,
		private readonly EngineAvailabilityMonths $months,
	) {
	}//end __construct()

	/**
	 * The report for one portal over the last full months before now.
	 *
	 * @param string $portal The portal slug.
	 * @param DateTimeImmutable $now The moment the report is asked for.
	 * @param int $months How many full months, 1 to 12.
	 *
	 * @return array<string, mixed> The report, shaped as AvailabilityReport::forPortal() shapes it.
	 *
	 * @spec openspec/specs/portal-availability/spec.md#requirement-an-administrator-reads-a-twelve-month-report-req-oar-004
	 */
	public function forPortal(string $portal, DateTimeImmutable $now, int $months = 12): array {
		$report = $this->stored->forPortal(portal: $portal, now: $now, months: $months);
		$first  = new DateTimeImmutable($report['from']);
		$until  = new DateTimeImmutable($report['until']);
		$rows   = $this->months->months(
			document: $this->source->document(portal: $portal, from: $report['from'], until: $report['until']),
			first: $first->modify('first day of this month'),
			last: $until->modify('first day of this month')
		);

		$report['months'] = $rows;
		$report['summary']['percentage'] = $this->months->overall(rows: $rows);

		return $report;
	}//end forPortal()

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
		return $this->stored->csv(report: $report);
	}//end csv()
}//end class
