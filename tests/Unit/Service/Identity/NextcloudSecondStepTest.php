<?php

/**
 * Tests for NextcloudSecondStep (client-organisation-users Q5).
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

use OCA\Portaliq\Service\Identity\NextcloudSecondStep;
use OCP\Authentication\TwoFactorAuth\IRegistry;
use OCP\ISession;
use OCP\IUser;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class NextcloudSecondStepTest extends TestCase {

	private const ACCEPTS = ['authentication' => ['secondStepTrust' => 'substantial']];

	public function testAPassedSecondStepOnAPortalThatAcceptsItIsSubstantial(): void {
		$this->assertSame(expected: 'substantial', actual: $this->step(states: ['totp' => true])->trustFor(portal: self::ACCEPTS, user: $this->createMock(IUser::class)));
	}//end testAPassedSecondStepOnAPortalThatAcceptsItIsSubstantial()

	public function testAPortalThatDoesNotAcceptItStaysLow(): void {
		$step = $this->step(states: ['totp' => true]);

		$this->assertSame(expected: 'low', actual: $step->trustFor(portal: [], user: $this->createMock(IUser::class)));
		$this->assertSame(expected: 'low', actual: $step->trustFor(portal: ['authentication' => ['secondStepTrust' => 'high']], user: $this->createMock(IUser::class)));
		$this->assertSame(expected: 'low', actual: $step->trustFor(portal: self::ACCEPTS, user: null));
	}//end testAPortalThatDoesNotAcceptItStaysLow()

	public function testBackupCodesADisabledProviderOrAnAppPasswordStayLow(): void {
		$user = $this->createMock(IUser::class);

		$this->assertSame(expected: 'low', actual: $this->step(states: ['backup_codes' => true, 'totp' => false])->trustFor(portal: self::ACCEPTS, user: $user));
		$this->assertSame(expected: 'low', actual: $this->step(states: [])->trustFor(portal: self::ACCEPTS, user: $user));
		$this->assertSame(expected: 'low', actual: $this->step(states: ['totp' => true], appPassword: 'token')->trustFor(portal: self::ACCEPTS, user: $user));
	}//end testBackupCodesADisabledProviderOrAnAppPasswordStayLow()

	public function testARegistryThatFailsStaysLow(): void {
		$registry = $this->createMock(IRegistry::class);
		$registry->method('getProviderStates')->willThrowException(new RuntimeException('down'));
		$step = new NextcloudSecondStep(registry: $registry, session: $this->createMock(ISession::class));

		$this->assertSame(expected: 'low', actual: $step->trustFor(portal: self::ACCEPTS, user: $this->createMock(IUser::class)));
	}//end testARegistryThatFailsStaysLow()

	/**
	 * @param array<string, bool> $states      The user's provider states.
	 * @param string|null         $appPassword The session's app password, if any.
	 */
	private function step(array $states, ?string $appPassword = null): NextcloudSecondStep {
		$registry = $this->createMock(IRegistry::class);
		$registry->method('getProviderStates')->willReturn($states);
		$session = $this->createMock(ISession::class);
		$session->method('get')->willReturnCallback(static fn (string $key): ?string => ($key === 'app_password') ? $appPassword : null);

		return new NextcloudSecondStep(registry: $registry, session: $session);
	}//end step()
}//end class
