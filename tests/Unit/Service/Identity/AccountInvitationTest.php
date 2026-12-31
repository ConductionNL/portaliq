<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\AccountInvitation;
use OCA\Portaliq\Service\Identity\PasswordSetupLink;
use OCA\Portaliq\Service\Identity\PortalIdentityMailer;
use OCP\IUser;
use PHPUnit\Framework\TestCase;

/**
 * The invitation mails Nextcloud's set-password link inside the portal's mail.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
 */
class AccountInvitationTest extends TestCase {

	private const PORTAL = ['slug' => 'mijn-conduction', 'organisation' => 'conduction'];

	public function testTheLinkGoesOutInThePasswordSetupMail(): void {
		$user = $this->createMock(IUser::class);
		$user->method('getEMailAddress')->willReturn('j.bos@example.org');

		$links = $this->createMock(PasswordSetupLink::class);
		$links->method('linkFor')->with($user, '')->willReturn('https://nc.example/lostpassword/reset/form/t/j.bos@example.org');

		$mailer = $this->createMock(PortalIdentityMailer::class);
		$mailer->expects($this->once())->method('send')
			->with('password-setup', 'j.bos@example.org', 'https://nc.example/lostpassword/reset/form/t/j.bos@example.org', 'conduction', self::PORTAL)
			->willReturn(true);

		$this->assertTrue((new AccountInvitation($links, $mailer))->send(user: $user, portal: self::PORTAL));
	}//end testTheLinkGoesOutInThePasswordSetupMail()

	public function testTheLinkUsesThePortalsFirstVerifiedHost(): void {
		$user = $this->createMock(IUser::class);
		$user->method('getEMailAddress')->willReturn('j.bos@example.org');
		$portal = self::PORTAL + ['domains' => [
			['hostname' => 'pending.example', 'verified' => false],
			['hostname' => 'Zuiddrecht.NL', 'verified' => true],
		]];

		$links = $this->createMock(PasswordSetupLink::class);
		$links->expects($this->once())->method('linkFor')->with($user, 'zuiddrecht.nl')->willReturn('https://zuiddrecht.nl/mijn#resetUser=j&resetToken=t');
		$mailer = $this->createMock(PortalIdentityMailer::class);
		$mailer->method('send')->willReturn(true);

		$this->assertTrue((new AccountInvitation($links, $mailer))->send(user: $user, portal: $portal));
	}//end testTheLinkUsesThePortalsFirstVerifiedHost()

	public function testAPortalWithoutAVerifiedHostKeepsNextcloudsLink(): void {
		$user = $this->createMock(IUser::class);
		$user->method('getEMailAddress')->willReturn('j.bos@example.org');

		$links = $this->createMock(PasswordSetupLink::class);
		$links->expects($this->once())->method('linkFor')->with($user, '')->willReturn('https://nc.example/x');
		$mailer = $this->createMock(PortalIdentityMailer::class);
		$mailer->method('send')->willReturn(true);

		$this->assertTrue((new AccountInvitation($links, $mailer))->send(user: $user, portal: self::PORTAL + ['domains' => [['hostname' => 'bad host!', 'verified' => true]]]));
	}//end testAPortalWithoutAVerifiedHostKeepsNextcloudsLink()

	public function testNoLinkMeansNoMail(): void {
		$links = $this->createMock(PasswordSetupLink::class);
		$links->method('linkFor')->willReturn('');
		$mailer = $this->createMock(PortalIdentityMailer::class);
		$mailer->expects($this->never())->method('send');

		$this->assertFalse((new AccountInvitation($links, $mailer))->send(user: $this->createMock(IUser::class), portal: self::PORTAL));
	}//end testNoLinkMeansNoMail()

	public function testPendingMeansNeverSignedIn(): void {
		$invitation = new AccountInvitation($this->createMock(PasswordSetupLink::class), $this->createMock(PortalIdentityMailer::class));

		$fresh = $this->createMock(IUser::class);
		$fresh->method('getLastLogin')->willReturn(0);
		$used = $this->createMock(IUser::class);
		$used->method('getLastLogin')->willReturn(1797600000);

		$this->assertTrue($invitation->isPending(user: $fresh));
		$this->assertFalse($invitation->isPending(user: $used));
	}//end testPendingMeansNeverSignedIn()
}//end class
