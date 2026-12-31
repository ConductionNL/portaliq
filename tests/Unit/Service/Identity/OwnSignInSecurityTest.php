<?php

/**
 * Tests for OwnSignInSecurity (portal-profile REQ-IPP-007).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service\Identity
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\OwnSignInSecurity;
use OCP\Authentication\TwoFactorAuth\IRegistry;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class OwnSignInSecurityTest extends TestCase {

	private const MANAGE = 'https://cloud.example/settings/user/security';

	private const NEXTCLOUD = ['provider' => 'nextcloud', 'subjectRef' => 'fatima', 'authTime' => 1766534400];

	public function testANextcloudSignInWithAnAuthenticatorReadsOnWithTheManageLink(): void {
		$this->assertSame(
			expected: ['wayIn' => 'nextcloud', 'secondStep' => 'on', 'manageUrl' => self::MANAGE, 'signedInAt' => 1766534400],
			actual: $this->security(states: ['totp' => true])->protectionOf(subject: self::NEXTCLOUD)
		);
	}//end testANextcloudSignInWithAnAuthenticatorReadsOnWithTheManageLink()

	public function testBackupCodesOrADisabledProviderReadOff(): void {
		$this->assertSame(expected: 'off', actual: $this->security(states: ['backup_codes' => true, 'totp' => false])->protectionOf(subject: self::NEXTCLOUD)['secondStep']);
		$this->assertSame(expected: 'off', actual: $this->security(states: [])->protectionOf(subject: self::NEXTCLOUD)['secondStep']);
	}//end testBackupCodesOrADisabledProviderReadOff()

	public function testAnotherWayInClaimsNothingAndAsksNoUser(): void {
		$users = $this->createMock(IUserManager::class);
		$users->expects($this->never())->method('get');
		$security = new OwnSignInSecurity(registry: $this->createMock(IRegistry::class), users: $users, urls: $this->createMock(IURLGenerator::class));

		$this->assertSame(
			expected: ['wayIn' => 'digid', 'secondStep' => 'unknown', 'manageUrl' => null, 'signedInAt' => 0],
			actual: $security->protectionOf(subject: ['provider' => 'digid', 'subjectRef' => 'fatima'])
		);
	}//end testAnotherWayInClaimsNothingAndAsksNoUser()

	/**
	 * A broker session names its way in, and a way in that reads `nextcloud`
	 * never makes it a Nextcloud sign-in: only `provider` does.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
	 */
	public function testABrokerSessionNamesItsWayInAndNeverReadsAsNextcloud(): void {
		$users = $this->createMock(IUserManager::class);
		$users->expects($this->never())->method('get');
		$security = new OwnSignInSecurity(registry: $this->createMock(IRegistry::class), users: $users, urls: $this->createMock(IURLGenerator::class));

		$this->assertSame(expected: 'eherkenning', actual: $security->protectionOf(subject: ['provider' => '', 'wayIn' => 'eherkenning', 'subjectRef' => 'kvk-1'])['wayIn']);
		$this->assertSame(expected: 'unknown', actual: $security->protectionOf(subject: ['provider' => '', 'wayIn' => 'nextcloud', 'subjectRef' => 'admin'])['secondStep']);
	}//end testABrokerSessionNamesItsWayInAndNeverReadsAsNextcloud()

	public function testAMissingUserOrAFailingRegistryReadsUnknown(): void {
		$this->assertSame(expected: 'unknown', actual: $this->security(states: ['totp' => true], user: false)->protectionOf(subject: self::NEXTCLOUD)['secondStep']);
		$this->assertNull($this->security(states: ['totp' => true], user: false)->protectionOf(subject: self::NEXTCLOUD)['manageUrl']);
		$this->assertSame(expected: 'unknown', actual: $this->security(states: null)->protectionOf(subject: self::NEXTCLOUD)['secondStep']);
		$this->assertSame(expected: 'unknown', actual: $this->security(states: ['totp' => true])->protectionOf(subject: ['provider' => 'nextcloud', 'subjectRef' => ''])['secondStep']);
	}//end testAMissingUserOrAFailingRegistryReadsUnknown()

	/**
	 * @param array<string, bool>|null $states The provider states, null for a registry that fails.
	 * @param bool                     $user   Whether the Nextcloud user exists.
	 */
	private function security(?array $states, bool $user = true): OwnSignInSecurity {
		$registry = $this->createMock(IRegistry::class);
		if ($states === null) {
			$registry->method('getProviderStates')->willThrowException(new RuntimeException('down'));
		} else {
			$registry->method('getProviderStates')->willReturn($states);
		}

		$users = $this->createMock(IUserManager::class);
		$users->method('get')->willReturnCallback(fn (string $uid): ?IUser => ($user === true && $uid === 'fatima') ? $this->createMock(IUser::class) : null);
		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('linkToRouteAbsolute')->with('settings.PersonalSettings.index', ['section' => 'security'])->willReturn(self::MANAGE);

		return new OwnSignInSecurity(registry: $registry, users: $users, urls: $urls);
	}//end security()
}//end class
