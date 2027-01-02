<?php

/**
 * Unit tests for StaffRefusal.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\StaffRefusal;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\ProvisionStaffAction;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\TestCase;

/**
 * A request without a session or without the staff action is refused; any other may go on.
 */
class StaffRefusalTest extends TestCase {
	public function testNoSessionIsAnswered401(): void {
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn(null);
		$auth = $this->createMock(ActionAuthServiceInterface::class);
		$auth->expects($this->never())->method('requireAction');

		$response = (new StaffRefusal($auth, $session))->forAccounts();

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $response->getStatus());
		$this->assertSame(['error' => 'not_authenticated'], $response->getData());
	}//end testNoSessionIsAnswered401()

	public function testAUserWithoutTheStaffActionIsAnswered403(): void {
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($this->createMock(IUser::class));
		$auth = $this->createMock(ActionAuthServiceInterface::class);
		$auth->method('requireAction')->willThrowException(new OCSForbiddenException());

		$response = (new StaffRefusal($auth, $session))->forAccounts();

		$this->assertSame(Http::STATUS_FORBIDDEN, $response->getStatus());
		$this->assertSame(['error' => 'forbidden'], $response->getData());
	}//end testAUserWithoutTheStaffActionIsAnswered403()

	public function testAUserWithTheProvisionActionIsNotRefused(): void {
		$user = $this->createMock(IUser::class);
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($user);
		$auth = $this->createMock(ActionAuthServiceInterface::class);
		$auth->expects($this->once())->method('requireAction')->with($user, ProvisionStaffAction::PROVISION);

		$this->assertNull((new StaffRefusal($auth, $session))->forAccounts());
	}//end testAUserWithTheProvisionActionIsNotRefused()
}//end class
