<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\Identity\AccountInvitation;
use OCA\Portaliq\Service\Identity\ObjectAccountInvitations;
use OCP\IUser;
use OCP\IUserManager;
use OCP\Security\RateLimiting\ILimiter;
use OCP\Security\RateLimiting\IRateLimitExceededException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The account's state on a portal, and sending its invitation again.
 *
 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
 */
class ObjectAccountInvitationsTest extends TestCase {

	private const PORTAL = ['slug' => 'mijn-conduction', 'organisation' => 'conduction'];

	/** @var PortalAccountServiceInterface&MockObject */
	private PortalAccountServiceInterface $accounts;

	/** @var IUserManager&MockObject */
	private IUserManager $users;

	/** @var AccountInvitation&MockObject */
	private AccountInvitation $invitation;

	/** @var ILimiter&MockObject */
	private ILimiter $limiter;

	protected function setUp(): void {
		$this->accounts = $this->createMock(PortalAccountServiceInterface::class);
		$this->users = $this->createMock(IUserManager::class);
		$this->invitation = $this->createMock(AccountInvitation::class);
		$this->limiter = $this->createMock(ILimiter::class);
	}//end setUp()

	private function invitations(): ObjectAccountInvitations {
		return new ObjectAccountInvitations($this->accounts, $this->users, $this->invitation, $this->limiter);
	}//end invitations()

	/**
	 * An account in this portal's tenant whose user never signed in.
	 *
	 * @param bool $pending Whether the user never signed in.
	 *
	 * @return IUser
	 */
	private function account(bool $pending, string $organisation = 'conduction'): IUser {
		$user = $this->createMock(IUser::class);
		$this->users->method('get')->with('j.bos@example.org')->willReturn($user);
		$this->accounts->method('findBySubjectRef')->with('j.bos@example.org')
			->willReturn(['subjectRef' => 'j.bos@example.org', 'organisation' => $organisation, 'status' => 'active']);
		$this->invitation->method('isPending')->willReturn($pending);
		return $user;
	}//end account()

	public function testTheStateFollowsTheAccountAndTheFirstSignIn(): void {
		$this->account(pending: true);
		$this->assertSame('invited', $this->invitations()->state(portal: self::PORTAL, email: ' J.Bos@example.org '));
	}//end testTheStateFollowsTheAccountAndTheFirstSignIn()

	public function testASignedInAccountIsActive(): void {
		$this->account(pending: false);
		$this->assertSame('active', $this->invitations()->state(portal: self::PORTAL, email: 'j.bos@example.org'));
	}//end testASignedInAccountIsActive()

	public function testAnAccountOfAnotherTenantIsNone(): void {
		$this->account(pending: true, organisation: 'commonground');
		$this->assertSame('none', $this->invitations()->state(portal: self::PORTAL, email: 'j.bos@example.org'));
		$this->assertSame('none', $this->invitations()->state(portal: self::PORTAL, email: ''));
	}//end testAnAccountOfAnotherTenantIsNone()

	public function testResendMailsAnInvitedAccount(): void {
		$user = $this->account(pending: true);
		$this->limiter->expects($this->once())->method('registerAnonRequest')
			->with('portaliq-account-resend', 3, 3600, 'address:'.hash('sha256', 'j.bos@example.org'));
		$this->invitation->expects($this->once())->method('send')->with($user, self::PORTAL)->willReturn(true);

		$this->assertSame('sent', $this->invitations()->resend(portal: self::PORTAL, email: 'j.bos@example.org'));
	}//end testResendMailsAnInvitedAccount()

	public function testResendRefusesAnActiveAccountAndMailsNothing(): void {
		$this->account(pending: false);
		$this->invitation->expects($this->never())->method('send');

		$this->assertSame('already_active', $this->invitations()->resend(portal: self::PORTAL, email: 'j.bos@example.org'));
	}//end testResendRefusesAnActiveAccountAndMailsNothing()

	public function testResendWithoutAnAccountIsUnknown(): void {
		$this->users->method('get')->willReturn(null);
		$this->assertSame('unknown_account', $this->invitations()->resend(portal: self::PORTAL, email: 'j.bos@example.org'));
	}//end testResendWithoutAnAccountIsUnknown()

	public function testResendOverTheLimitIsThrottled(): void {
		$this->account(pending: true);
		$this->limiter->method('registerAnonRequest')->willThrowException(
			new class extends \RuntimeException implements IRateLimitExceededException {
			}
		);
		$this->invitation->expects($this->never())->method('send');

		$this->assertSame('throttled', $this->invitations()->resend(portal: self::PORTAL, email: 'j.bos@example.org'));
	}//end testResendOverTheLimitIsThrottled()

	public function testResendThatDoesNotLeaveIsMailNotSent(): void {
		$this->account(pending: true);
		$this->invitation->method('send')->willReturn(false);

		$this->assertSame('mail_not_sent', $this->invitations()->resend(portal: self::PORTAL, email: 'j.bos@example.org'));
	}//end testResendThatDoesNotLeaveIsMailNotSent()
}//end class
