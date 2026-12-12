<?php

/**
 * CaseRowMarker unit tests: what the portal announces, when a row is
 * closed or ended, and which date a row carries.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/portal-my-cases/spec.md#requirement-your-cases-from-every-app-in-one-list-req-cmc-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\CaseRowMarker;
use OCA\Portaliq\Service\PortalCaseListReader;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Service\CaseRowMarker
 */
class CaseRowMarkerTest extends TestCase {

	public function testAnnounceSkipsRowsThatAreNotContributions(): void {
		$marker = new CaseRowMarker();
		$this->assertSame(['enabled' => false, 'closedMarker' => false], $marker->announce(['contributions' => ['junk', ['collections' => ['junk', ['kind' => 'other']]]]]));
		$this->assertSame(
			['enabled' => true, 'closedMarker' => true],
			$marker->announce(['contributions' => ['junk', ['collections' => [['kind' => PortalCaseListReader::KIND, 'closedField' => 'closedAt']]]]])
		);
	}//end testAnnounceSkipsRowsThatAreNotContributions()

	public function testAWithdrawnRowHasEndedWhateverItsClosedField(): void {
		$marker = new CaseRowMarker();
		$this->assertTrue($marker->hasEnded(['withdrawnAt' => '2026-12-01'], 'closedAt'));
		$this->assertFalse($marker->hasEnded(['withdrawnAt' => ''], 'closedAt'));
		$this->assertTrue($marker->hasEnded(['closedAt' => '2026-12-01'], 'closedAt'));
		$this->assertFalse($marker->hasEnded(['closedAt' => '2026-12-01'], ''), 'no closed field, no closed row');
	}//end testAWithdrawnRowHasEndedWhateverItsClosedField()

	public function testTheDateComesFromTheRowThenItsSelfBlock(): void {
		$marker = new CaseRowMarker();
		$this->assertSame('2026-01-02', $marker->dateOf(['created' => '2026-01-02', '@self' => ['created' => 'x']]));
		$this->assertSame('2026-03-04', $marker->dateOf(['@self' => ['created' => '2026-03-04']]));
		$this->assertSame('', $marker->dateOf(['@self' => 'not a block']));
		$this->assertSame('', $marker->dateOf([]));
	}//end testTheDateComesFromTheRowThenItsSelfBlock()
}//end class
