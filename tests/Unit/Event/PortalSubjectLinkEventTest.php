<?php

/**
 * Unit tests for PortalSubjectLinkEvent: the contact and subject both link events announce.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Event;

use OCA\Portaliq\Event\PortalSubjectLinkedEvent;
use OCA\Portaliq\Event\PortalSubjectLinkEvent;
use OCA\Portaliq\Event\PortalSubjectUnlinkedEvent;
use OCP\EventDispatcher\Event;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The linked and unlinked events carry the contact and the subject they were made with.
 *
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */
#[CoversClass(PortalSubjectLinkEvent::class)]
class PortalSubjectLinkEventTest extends TestCase {

	/**
	 * A linked event is a Nextcloud event that names the contact and the subject.
	 *
	 * @return void
	 */
	public function testTheLinkedEventCarriesTheContactAndSubject(): void {
		$event = new PortalSubjectLinkedEvent(contactId: 'contact-1', subjectRef: 'nl-bsn:999993653');

		$this->assertInstanceOf(expected: Event::class, actual: $event);
		$this->assertSame(expected: 'contact-1', actual: $event->getContactId());
		$this->assertSame(expected: 'nl-bsn:999993653', actual: $event->getSubjectRef());
	}//end testTheLinkedEventCarriesTheContactAndSubject()

	/**
	 * An unlinked event names the same pair, so a listener can undo exactly that link.
	 *
	 * @return void
	 */
	public function testTheUnlinkedEventCarriesTheContactAndSubject(): void {
		$event = new PortalSubjectUnlinkedEvent(contactId: 'contact-2', subjectRef: 'nl-kvk:12345678');

		$this->assertInstanceOf(expected: PortalSubjectLinkEvent::class, actual: $event);
		$this->assertSame(expected: 'contact-2', actual: $event->getContactId());
		$this->assertSame(expected: 'nl-kvk:12345678', actual: $event->getSubjectRef());
	}//end testTheUnlinkedEventCarriesTheContactAndSubject()
}//end class
