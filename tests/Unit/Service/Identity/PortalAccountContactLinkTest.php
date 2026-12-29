<?php

/**
 * Unit tests for PortalAccountContactLink.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Event\PortalSubjectLinkedEvent;
use OCA\Portaliq\Event\PortalSubjectUnlinkedEvent;
use OCA\Portaliq\Service\Identity\OwnAccountRows;
use OCA\Portaliq\Service\Identity\PortalAccountContactLink;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCP\EventDispatcher\IEventDispatcher;
use PHPUnit\Framework\TestCase;

/**
 * Linking a portal account to a contact raises an event, unlinking raises
 * another, and an account holds one contact only.
 */
class PortalAccountContactLinkTest extends TestCase {
	use PortalIdentityStoreTrait;

	/**
	 * The events the service dispatched.
	 *
	 * @var array<int, object>
	 */
	private array $events = [];

	protected function setUp(): void {
		$this->rows   = [];
		$this->events = [];
		$this->seedRow('portalAccount', [
			'subjectRef' => 'sub-1',
			'organisation' => 'gemeente-x',
			'audience' => 'client',
			'status' => 'active',
		]);

	}//end setUp()

	public function testLinkingStoresTheContactAndRaisesTheLinkedEvent(): void {
		$this->assertSame('', $this->service()->link(subjectRef: 'sub-1', contactId: 'c-1'));

		$this->assertSame('c-1', $this->storedRows('portalAccount')[0]['linkedContactId']);
		$this->assertCount(1, $this->events);
		$this->assertInstanceOf(PortalSubjectLinkedEvent::class, $this->events[0]);
		$this->assertSame('c-1', $this->events[0]->getContactId());
		$this->assertSame('sub-1', $this->events[0]->getSubjectRef());
	}//end testLinkingStoresTheContactAndRaisesTheLinkedEvent()

	public function testUnlinkingClearsTheContactAndRaisesTheUnlinkedEvent(): void {
		$this->service()->link(subjectRef: 'sub-1', contactId: 'c-1');
		$this->events = [];

		$this->assertSame('', $this->service()->unlink(subjectRef: 'sub-1'));

		$this->assertSame('', $this->storedRows('portalAccount')[0]['linkedContactId']);
		$this->assertCount(1, $this->events);
		$this->assertInstanceOf(PortalSubjectUnlinkedEvent::class, $this->events[0]);
		$this->assertSame('c-1', $this->events[0]->getContactId());
		$this->assertSame('sub-1', $this->events[0]->getSubjectRef());
	}//end testUnlinkingClearsTheContactAndRaisesTheUnlinkedEvent()

	public function testASubjectIsLinkedToOneContactOnly(): void {
		$this->service()->link(subjectRef: 'sub-1', contactId: 'c-1');
		$this->events = [];

		$this->assertSame('already_linked', $this->service()->link(subjectRef: 'sub-1', contactId: 'c-2'));

		$this->assertSame('c-1', $this->storedRows('portalAccount')[0]['linkedContactId']);
		$this->assertSame([], $this->events, 'a refused link raises nothing');
	}//end testASubjectIsLinkedToOneContactOnly()

	public function testLinkingTheSameContactAgainRaisesNothing(): void {
		$this->service()->link(subjectRef: 'sub-1', contactId: 'c-1');
		$this->events = [];

		$this->assertSame('', $this->service()->link(subjectRef: 'sub-1', contactId: 'c-1'));
		$this->assertSame([], $this->events);
	}//end testLinkingTheSameContactAgainRaisesNothing()

	public function testAnUnknownAccountOrEmptyContactIsRefused(): void {
		$this->assertSame('no_account', $this->service()->link(subjectRef: 'nobody', contactId: 'c-1'));
		$this->assertSame('invalid', $this->service()->link(subjectRef: 'sub-1', contactId: ''));
		$this->assertSame('no_account', $this->service()->unlink(subjectRef: 'nobody'));
		$this->assertSame('', $this->service()->unlink(subjectRef: 'sub-1'), 'nothing to unlink is not an error');
		$this->assertSame([], $this->events);
	}//end testAnUnknownAccountOrEmptyContactIsRefused()

	/**
	 * The service under test over the fake store, with a recording dispatcher.
	 *
	 * @return PortalAccountContactLink
	 */
	private function service(): PortalAccountContactLink {
		return new PortalAccountContactLink(new OwnAccountRows($this->accounts(), $this->fakeWriter()), $this->dispatcher());
	}//end service()

	/**
	 * An account lookup that reads the fake store.
	 *
	 * @return PortalAccountLookup
	 */
	private function accounts(): PortalAccountLookup {
		$accounts = $this->getMockBuilder(PortalAccountLookup::class)
			->disableOriginalConstructor()
			->onlyMethods(['bySubjectRef'])
			->getMock();
		$accounts->method('bySubjectRef')->willReturnCallback(
			fn (string $subjectRef): ?array => $this->rowOf($subjectRef)
		);

		return $accounts;
	}//end accounts()

	/**
	 * The stored account with this subject reference.
	 *
	 * @param string $subjectRef The subject reference.
	 *
	 * @return array<string, mixed>|null
	 */
	private function rowOf(string $subjectRef): ?array {
		foreach ($this->storedRows('portalAccount') as $row) {
			if (($row['subjectRef'] ?? '') === $subjectRef) {
				return $row;
			}
		}

		return null;
	}//end rowOf()

	/**
	 * A dispatcher that records what it is given.
	 *
	 * @return IEventDispatcher
	 */
	private function dispatcher(): IEventDispatcher {
		$dispatcher = $this->createMock(IEventDispatcher::class);
		$dispatcher->method('dispatchTyped')->willReturnCallback(
			function (object $event): void {
				$this->events[] = $event;
			}
		);

		return $dispatcher;
	}//end dispatcher()
}//end class
