<?php

/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\PasswordSetupLink;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\Security\VerificationToken\IVerificationToken;
use PHPUnit\Framework\TestCase;

/**
 * The set-password link is Nextcloud's own lost-password link.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
 */
class PasswordSetupLinkTest extends TestCase {

	public function testTheLinkIsNextcloudsResetFormWithALostPasswordToken(): void {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('j.bos@example.org');
		$user->method('getEMailAddress')->willReturn('j.bos@example.org');

		$tokens = $this->createMock(IVerificationToken::class);
		$tokens->expects($this->once())->method('create')
			->with($user, 'lostpassword', 'j.bos@example.org')
			->willReturn('tok-1');

		$urls = $this->createMock(IURLGenerator::class);
		$urls->expects($this->once())->method('linkToRouteAbsolute')
			->with('core.lost.resetform', ['userId' => 'j.bos@example.org', 'token' => 'tok-1'])
			->willReturn('https://cloud.example/lostpassword/reset/form/tok-1/j.bos@example.org');

		$this->assertSame(
			'https://cloud.example/lostpassword/reset/form/tok-1/j.bos@example.org',
			(new PasswordSetupLink(tokens: $tokens, urls: $urls))->linkFor(user: $user)
		);
	}//end testTheLinkIsNextcloudsResetFormWithALostPasswordToken()

	public function testWithAPortalHostTheLinkOpensThePortalsOwnSignInCard(): void {
		$user = $this->createMock(IUser::class);
		$user->method('getUID')->willReturn('j.bos@example.org');
		$user->method('getEMailAddress')->willReturn('j.bos@example.org');

		$tokens = $this->createMock(IVerificationToken::class);
		$tokens->method('create')->willReturn('tok-1');

		$urls = $this->createMock(IURLGenerator::class);
		$urls->expects($this->never())->method('linkToRouteAbsolute');

		$this->assertSame(
			'https://zuiddrecht.nl/mijn#resetUser=j.bos%40example.org&resetToken=tok-1',
			(new PasswordSetupLink(tokens: $tokens, urls: $urls))->linkFor(user: $user, portalHost: 'zuiddrecht.nl')
		);
	}//end testWithAPortalHostTheLinkOpensThePortalsOwnSignInCard()

	public function testAUserWithoutAnAddressGetsNoLink(): void {
		$user = $this->createMock(IUser::class);
		$user->method('getEMailAddress')->willReturn(null);

		$tokens = $this->createMock(IVerificationToken::class);
		$tokens->expects($this->never())->method('create');

		$this->assertSame('', (new PasswordSetupLink(tokens: $tokens, urls: $this->createMock(IURLGenerator::class)))->linkFor(user: $user));
	}//end testAUserWithoutAnAddressGetsNoLink()
}//end class
