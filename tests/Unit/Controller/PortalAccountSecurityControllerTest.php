<?php

/**
 * Tests for PortalAccountSecurityController (portal-profile REQ-IPP-007).
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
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

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Controller\PortalAccountSecurityController;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Service\Identity\OwnSignInSecurity;
use OCP\Authentication\TwoFactorAuth\IRegistry;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserManager;
use PHPUnit\Framework\TestCase;

class PortalAccountSecurityControllerTest extends TestCase {

	public function testWithoutABearerNothingIsRead(): void {
		$users = $this->createMock(IUserManager::class);
		$users->expects($this->never())->method('get');

		$response = $this->controller(subject: null, users: $users)->security();

		$this->assertSame(expected: 401, actual: $response->getStatus());
		$this->assertSame(expected: ['authenticated' => false], actual: $response->getData());
	}//end testWithoutABearerNothingIsRead()

	public function testASubjectNamingNoOneIsTreatedAsNoSession(): void {
		$users = $this->createMock(IUserManager::class);
		$users->expects($this->never())->method('get');

		$response = $this->controller(subject: ['provider' => 'nextcloud', 'subjectRef' => ''], users: $users)->security();

		$this->assertSame(expected: 401, actual: $response->getStatus());
	}//end testASubjectNamingNoOneIsTreatedAsNoSession()

	public function testTheBearersOwnSignInIsAnswered(): void {
		$users = $this->createMock(IUserManager::class);
		$users->expects($this->once())->method('get')->with('fatima')->willReturn($this->createMock(IUser::class));

		$response = $this->controller(subject: ['provider' => 'nextcloud', 'subjectRef' => 'fatima', 'authTime' => 5], users: $users)->security();

		$this->assertSame(expected: 200, actual: $response->getStatus());
		$this->assertSame(expected: ['wayIn' => 'nextcloud', 'secondStep' => 'on', 'manageUrl' => 'https://cloud.example/s', 'signedInAt' => 5], actual: $response->getData());
	}//end testTheBearersOwnSignInIsAnswered()

	public function testTheControllerSitsBehindThePortalBearerGuard(): void {
		$this->assertInstanceOf(PortalProtected::class, $this->controller(subject: null, users: $this->createMock(IUserManager::class)));
	}//end testTheControllerSitsBehindThePortalBearerGuard()

	/**
	 * @param array<string, mixed>|null $subject The bearer's subject, null for none.
	 * @param IUserManager              $users   The user manager.
	 */
	private function controller(?array $subject, IUserManager $users): PortalAccountSecurityController {
		$session = $this->createMock(BearerSessionResolverInterface::class);
		$session->method('resolveFromBearer')->willReturn($subject);
		$registry = $this->createMock(IRegistry::class);
		$registry->method('getProviderStates')->willReturn(['totp' => true]);
		$urls = $this->createMock(IURLGenerator::class);
		$urls->method('linkToRouteAbsolute')->willReturn('https://cloud.example/s');

		return new PortalAccountSecurityController(
			request: $this->createMock(IRequest::class),
			session: $session,
			security: new OwnSignInSecurity(registry: $registry, users: $users, urls: $urls),
		);
	}//end controller()
}//end class
