<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\CaseWithdrawal;
use PHPUnit\Framework\TestCase;

/**
 * @covers \OCA\Portaliq\Controller\CaseWithdrawal
 */
class CaseWithdrawalTest extends TestCase {
	public function testCarriesStatusAndReason(): void {
		$withdrawal = new CaseWithdrawal(status: 'ingetrokken', reason: 'Niet meer nodig');

		$this->assertSame('ingetrokken', $withdrawal->status);
		$this->assertSame('Niet meer nodig', $withdrawal->reason);
	}
}
