<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Reports;

use OCA\Portaliq\Service\Reports\ReportRowId;
use PHPUnit\Framework\TestCase;

/**
 * The row identifier the report services read: own uuid, own id, then the
 * same under `@self`, skipping empty and non-scalar values.
 *
 * @spec openspec/changes/a-report-without-an-account-and-a-custodian-who-may-reveal-it/specs/report-without-an-account/spec.md
 */
class ReportRowIdTest extends TestCase {

	/**
	 * Each candidate in turn, and none.
	 *
	 * @return void
	 */
	public function testTheFirstUsableCandidateWins(): void {
		$this->assertSame('u', (new ReportRowId())->idOf(row: ['uuid' => 'u', 'id' => 'i', '@self' => ['uuid' => 's']]));
		$this->assertSame('i', (new ReportRowId())->idOf(row: ['uuid' => '', 'id' => 'i']));
		$this->assertSame('7', (new ReportRowId())->idOf(row: ['id' => 7]));
		$this->assertSame('s', (new ReportRowId())->idOf(row: ['uuid' => ['x'], 'id' => 1.5, '@self' => ['uuid' => 's', 'id' => 't']]));
		$this->assertSame('t', (new ReportRowId())->idOf(row: ['@self' => ['uuid' => '', 'id' => 't']]));
		$this->assertSame('', (new ReportRowId())->idOf(row: ['uuid' => '', '@self' => ['id' => null]]));
		$this->assertSame('', (new ReportRowId())->idOf(row: []));

	}//end testTheFirstUsableCandidateWins()

}//end class
