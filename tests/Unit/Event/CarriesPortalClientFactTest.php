<?php

/**
 * Unit tests for CarriesPortalClientFact: the getters both client-fact events share.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Event;

use OCA\Portaliq\Event\CarriesPortalClientFact;
use OCA\Portaliq\Event\PortalClientWithdrawalEvent;
use OCA\Portaliq\Event\PortalClientWriteEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\TestCase;

/**
 * A write event and a withdrawal event answer the shared getters with what they were built with.
 *
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */
#[CoversTrait(CarriesPortalClientFact::class)]
#[CoversClass(PortalClientWriteEvent::class)]
#[CoversClass(PortalClientWithdrawalEvent::class)]
class CarriesPortalClientFactTest extends TestCase {

	/**
	 * Both events carry the same provenance through the trait.
	 *
	 * @return void
	 */
	public function testBothEventsAnswerTheSharedGettersWithTheirConstructorValues(): void {
		$identity = ['subjectRef' => 'bsn:1', 'audience' => 'client'];
		$mandate  = ['action' => 'reply', 'audience' => 'client'];

		$write      = new PortalClientWriteEvent(
			register: 'reg',
			schema: 'case',
			caseId: 'c-1',
			act: 'reply',
			fields: ['note'],
			identity: $identity,
			mandate: $mandate,
			occurredAt: '2027-01-02T08:00:00Z'
		);
		$withdrawal = new PortalClientWithdrawalEvent(
			register: 'reg2',
			schema: 'case2',
			caseId: 'c-2',
			status: 'withdrawn',
			reason: 'changed my mind',
			identity: $identity,
			mandate: $mandate,
			occurredAt: '2027-01-02T09:00:00Z'
		);

		$expected = [
			[$write, 'reg', 'case', 'c-1', '2027-01-02T08:00:00Z'],
			[$withdrawal, 'reg2', 'case2', 'c-2', '2027-01-02T09:00:00Z'],
		];
		foreach ($expected as [$event, $register, $schema, $caseId, $at]) {
			$actual = [$event->getRegister(), $event->getSchema(), $event->getCaseId(), $event->getOccurredAt()];
			$this->assertSame(expected: [$register, $schema, $caseId, $at], actual: $actual);
			$this->assertSame(expected: $identity, actual: $event->getIdentity());
			$this->assertSame(expected: $mandate, actual: $event->getMandate());
		}

		$this->assertSame(expected: 'reply', actual: $write->getAct());
		$this->assertSame(expected: 'withdrawn', actual: $withdrawal->getStatus());
	}//end testBothEventsAnswerTheSharedGettersWithTheirConstructorValues()
}//end class
