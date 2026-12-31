<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\ClientSubscriptionSeats;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The seats a client's active subscriptions cover.
 */
final class ClientSubscriptionSeatsTest extends TestCase {
	private ScopedCollectionReaderInterface&MockObject $reader;

	private ClientSubscriptionSeats $seats;

	protected function setUp(): void {
		$this->reader = $this->createMock(ScopedCollectionReaderInterface::class);
		$this->seats  = new ClientSubscriptionSeats($this->reader);
	}

	public function testItReadsTheClientsSubscriptionsThroughTheClaimScopedCollection(): void {
		$this->reader->expects($this->once())->method('readCollection')->with(
			'shillinq',
			'RecurringInvoiceProfile',
			'customerMasterId',
			'a1',
			'conduction'
		)->willReturn([['status' => 'active', 'contractedSeats' => 10]]);
		$this->assertSame(10, $this->seats->contractedSeats('a1', 'conduction'));
	}

	public function testActiveSubscriptionsAreSummedAndOthersLeftOut(): void {
		$this->reader->method('readCollection')->willReturn(
			[
				['status' => 'active', 'contractedSeats' => 10],
				['status' => 'active', 'contractedSeats' => 5],
				['status' => 'paused', 'contractedSeats' => 100],
				['status' => 'active', 'contractedSeats' => null],
			]
		);
		$this->assertSame(15, $this->seats->contractedSeats('a1', 'conduction'));
	}

	public function testNoActiveSubscriptionNamingSeatsGivesNull(): void {
		$this->reader->method('readCollection')->willReturn([['status' => 'ended', 'contractedSeats' => 4], ['status' => 'active']]);
		$this->assertNull($this->seats->contractedSeats('a1', 'conduction'));
	}

	public function testAnActiveSubscriptionOfZeroSeatsMeansNobodyCanBeInvited(): void {
		$this->reader->method('readCollection')->willReturn([['status' => 'active', 'contractedSeats' => 0]]);
		$this->assertSame(0, $this->seats->contractedSeats('a1', 'conduction'));
	}

	public function testAFailedReadFallsBackWithoutAnError(): void {
		$this->reader->method('readCollection')->willThrowException(new \RuntimeException('down'));
		$this->assertNull($this->seats->contractedSeats('a1', 'conduction'));
	}

	public function testWithoutASubjectNothingIsRead(): void {
		$this->reader->expects($this->never())->method('readCollection');
		$this->assertNull($this->seats->contractedSeats('', 'conduction'));
	}
}
