<?php

/**
 * ReportTermsService: where each declared report term stands.
 *
 * @category Tests
 * @package  OCA\Portaliq\Tests\Unit\Service\Reports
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
 * @spec openspec/specs/report-without-an-account/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Reports;

use DateTimeImmutable;
use OCA\Portaliq\Service\Reports\ReportTermsService;
use PHPUnit\Framework\TestCase;

/**
 * The report terms service.
 */
class ReportTermsServiceTest extends TestCase {
	/**
	 * A case type declaring both terms.
	 *
	 * @param array<string, mixed> $declaration The declared days.
	 *
	 * @return array<string, mixed>
	 */
	private function caseType(array $declaration): array {
		return [ReportTermsService::DECLARATION => $declaration];
	}//end caseType()

	/**
	 * Without a declaration, or with a receipt date that is no date, there are no terms.
	 *
	 * @return void
	 */
	public function testNoDeclarationOrNoReceiptDateGivesNoTerms(): void {
		$service = new ReportTermsService();
		$now     = new DateTimeImmutable('2026-12-29');

		$this->assertSame(expected: [], actual: $service->forReport(caseType: [], report: ['receivedAt' => '2026-12-01'], now: $now));
		$declared = $this->caseType(declaration: ['acknowledgementDays' => 7]);
		$this->assertSame(
			expected: [],
			actual: $service->forReport(caseType: $declared, report: ['receivedAt' => 'not a date'], now: $now)
		);
	}//end testNoDeclarationOrNoReceiptDateGivesNoTerms()

	/**
	 * Only the declared terms with a positive number of days are listed.
	 *
	 * @return void
	 */
	public function testOnlyDeclaredTermsWithPositiveDaysAreListed(): void {
		$terms = (new ReportTermsService())->forReport(
			caseType: $this->caseType(declaration: ['acknowledgementDays' => 0, 'feedbackDays' => 90]),
			report: ['receivedAt' => '2026-12-01T10:00:00+00:00'],
			now: new DateTimeImmutable('2026-12-29T10:00:00+00:00')
		);

		$this->assertCount(expectedCount: 1, haystack: $terms);
		$this->assertSame(expected: 'feedback', actual: $terms[0]['term']);
		$this->assertSame(expected: 90, actual: $terms[0]['days']);
		$this->assertSame(expected: '2027-03-01T10:00:00+00:00', actual: $terms[0]['dueAt']);
	}//end testOnlyDeclaredTermsWithPositiveDaysAreListed()

	/**
	 * A term counts the days left, and is met when its moment is recorded.
	 *
	 * @return void
	 */
	public function testATermCountsDaysLeftAndKnowsWhenItIsMet(): void {
		$terms = (new ReportTermsService())->forReport(
			caseType: $this->caseType(declaration: ['acknowledgementDays' => 7, 'feedbackDays' => 90]),
			report: ['receivedAt' => '2026-12-25T10:00:00+00:00', 'acknowledgedAt' => '2026-12-26T09:00:00+00:00'],
			now: new DateTimeImmutable('2026-12-29T10:00:00+00:00')
		);

		$this->assertSame(expected: 'acknowledgement', actual: $terms[0]['term']);
		$this->assertTrue(condition: $terms[0]['met']);
		$this->assertSame(expected: '2026-12-26T09:00:00+00:00', actual: $terms[0]['metAt']);
		$this->assertSame(expected: 3, actual: $terms[0]['daysLeft']);
		$this->assertFalse(condition: $terms[1]['met']);
		$this->assertSame(expected: '', actual: $terms[1]['metAt']);
		$this->assertSame(expected: 86, actual: $terms[1]['daysLeft']);
	}//end testATermCountsDaysLeftAndKnowsWhenItIsMet()

	/**
	 * A term that has passed counts negative days, so the reporter is told plainly.
	 *
	 * @return void
	 */
	public function testAPassedTermCountsNegativeDays(): void {
		$terms = (new ReportTermsService())->forReport(
			caseType: $this->caseType(declaration: ['acknowledgementDays' => 7]),
			report: ['receivedAt' => '2026-12-01T10:00:00+00:00'],
			now: new DateTimeImmutable('2026-12-29T10:00:00+00:00')
		);

		$this->assertSame(expected: -21, actual: $terms[0]['daysLeft']);
		$this->assertFalse(condition: $terms[0]['met']);
	}//end testAPassedTermCountsNegativeDays()
}//end class
