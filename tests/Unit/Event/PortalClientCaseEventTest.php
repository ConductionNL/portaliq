<?php

/**
 * Unit tests for the events of a citizen act on their own case: the shared provenance and each event's own facts.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Event;

use OCA\Portaliq\Event\PortalClientCaseEvent;
use OCA\Portaliq\Event\PortalClientWithdrawalEvent;
use OCA\Portaliq\Event\PortalClientWriteEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Both events hand back the case, identity, mandate and moment they were made with, plus their own facts.
 *
 * @spec openspec/specs/citizen-writes-on-their-own-case/spec.md
 */
#[CoversClass(PortalClientCaseEvent::class)]
#[CoversClass(PortalClientWriteEvent::class)]
#[CoversClass(PortalClientWithdrawalEvent::class)]
class PortalClientCaseEventTest extends TestCase {

	/**
	 * A write event carries the shared provenance and its act and fields.
	 *
	 * @return void
	 */
	public function testAWriteEventCarriesTheProvenanceAndItsOwnFacts(): void {
		$event = new PortalClientWriteEvent(
			register: 'cases',
			schema: 'case',
			caseId: 'c-1',
			act: PortalClientWriteEvent::ACT_AMENDMENT,
			fields: ['street'],
			identity: ['subjectRef' => 'nl-bsn:1'],
			mandate: ['action' => 'amend'],
			occurredAt: '2027-01-02T08:00:00+00:00'
		);

		$this->assertInstanceOf(expected: PortalClientCaseEvent::class, actual: $event);
		$this->assertSame(expected: 'cases', actual: $event->getRegister());
		$this->assertSame(expected: 'case', actual: $event->getSchema());
		$this->assertSame(expected: 'c-1', actual: $event->getCaseId());
		$this->assertSame(expected: ['subjectRef' => 'nl-bsn:1'], actual: $event->getIdentity());
		$this->assertSame(expected: ['action' => 'amend'], actual: $event->getMandate());
		$this->assertSame(expected: '2027-01-02T08:00:00+00:00', actual: $event->getOccurredAt());
		$this->assertSame(expected: 'amendment', actual: $event->getAct());
		$this->assertSame(expected: ['street'], actual: $event->getFields());
	}//end testAWriteEventCarriesTheProvenanceAndItsOwnFacts()

	/**
	 * A withdrawal event carries the shared provenance and its status and reason.
	 *
	 * @return void
	 */
	public function testAWithdrawalEventCarriesTheProvenanceAndItsOwnFacts(): void {
		$event = new PortalClientWithdrawalEvent(
			register: 'cases',
			schema: 'case',
			caseId: 'c-2',
			status: 'withdrawn',
			reason: 'moved',
			identity: ['subjectRef' => 'nl-bsn:2'],
			mandate: ['action' => 'withdraw'],
			occurredAt: '2027-01-02T09:00:00+00:00'
		);

		$this->assertInstanceOf(expected: PortalClientCaseEvent::class, actual: $event);
		$this->assertSame(expected: 'c-2', actual: $event->getCaseId());
		$this->assertSame(expected: ['subjectRef' => 'nl-bsn:2'], actual: $event->getIdentity());
		$this->assertSame(expected: ['action' => 'withdraw'], actual: $event->getMandate());
		$this->assertSame(expected: '2027-01-02T09:00:00+00:00', actual: $event->getOccurredAt());
		$this->assertSame(expected: 'withdrawn', actual: $event->getStatus());
		$this->assertSame(expected: 'moved', actual: $event->getReason());
	}//end testAWithdrawalEventCarriesTheProvenanceAndItsOwnFacts()
}//end class
