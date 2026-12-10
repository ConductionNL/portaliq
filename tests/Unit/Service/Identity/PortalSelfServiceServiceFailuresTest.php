<?php

// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\Identity\PortalSelfServiceService;
use PHPUnit\Framework\TestCase;

/**
 * The self-service refusals no happy path reaches: an unknown subject has no
 * notification preferences, an empty or unwritable confirmation link confirms
 * nothing, and a preference that cannot be written is not reported as set.
 */
class PortalSelfServiceServiceFailuresTest extends TestCase {
	use PortalIdentityStoreTrait;

	/**
	 * What the account lookup answers, whatever it is asked.
	 *
	 * @var array<string, mixed>|null
	 */
	private ?array $found = null;

	protected function setUp(): void {
		$this->rows = [];
	}//end setUp()

	public function testAnUnknownSubjectHasNoNotificationPreferencesAndCannotSetThem(): void {
		$service = $this->service();

		$this->assertNull($service->notificationPreferences(subjectRef: 'somebody'));
		$this->assertNull($service->updateNotificationPreferences(subjectRef: 'somebody', asked: ['email' => false]));
		$this->assertSame([], $this->rows);
	}//end testAnUnknownSubjectHasNoNotificationPreferencesAndCannotSetThem()

	public function testAPreferenceThatCannotBeWrittenIsNotReportedAsSet(): void {
		// The lookup still answers a row the store no longer holds.
		$this->found = ['uuid' => 'uuid-gone', 'subjectRef' => 'subject-1', 'organisation' => 'gemeente-x'];

		$this->assertNull($this->service()->updateNotificationPreferences(subjectRef: 'subject-1', asked: ['email' => false]));
	}//end testAPreferenceThatCannotBeWrittenIsNotReportedAsSet()

	public function testAnEmptyConfirmationLinkConfirmsNothing(): void {
		$this->assertNull($this->service()->confirmEmail(token: ''));
	}//end testAnEmptyConfirmationLinkConfirmsNothing()

	public function testAConfirmationThatCannotBeWrittenConfirmsNothing(): void {
		$uuid = $this->seedRow('portalAccount', [
			'subjectRef' => 'subject-1',
			'organisation' => 'gemeente-x',
			'audience' => 'client',
			'email' => 'oud@example.org',
			'status' => 'active',
		]);
		$this->found = $this->rows[$uuid];
		$service = $this->service();
		$token = (string)$service->updateDetails(subjectRef: 'subject-1', email: 'nieuw@example.org')['confirmationToken'];
		$this->assertNotSame('', $token);

		// The row goes between the read that finds it and the write.
		$this->afterRead = function () use ($uuid): bool {
			unset($this->rows[$uuid]);
			return false;
		};

		$this->assertNull($service->confirmEmail(token: $token));
	}//end testAConfirmationThatCannotBeWrittenConfirmsNothing()

	private function service(): PortalSelfServiceService {
		$accounts = $this->getMockBuilder(PortalAccountLookup::class)
			->disableOriginalConstructor()
			->onlyMethods(['bySubjectRef'])
			->getMock();
		$accounts->method('bySubjectRef')->willReturnCallback(fn (): ?array => $this->found);

		return new PortalSelfServiceService($accounts, $this->fakeReader(), $this->fakeWriter(), $this->fakeRandom());
	}//end service()
}//end class
