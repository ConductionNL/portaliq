<?php

/**
 * Tests for SessionDevicesController (sign-out-on-a-device 3).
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

use OCA\Portaliq\Controller\SessionDevicesController;
use OCA\Portaliq\Kernel\Contracts\OwnSessionsInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCP\AppFramework\Http;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

class SessionDevicesControllerTest extends TestCase {

	private const SUBJECT = ['subjectRef' => 'wilma', 'organisation' => 'zuidwaard', 'jti' => 'j1'];

	public function testNoBearerIsUnauthorisedAndNothingIsRead(): void {
		$sessions = $this->createMock(OwnSessionsInterface::class);
		$sessions->expects($this->never())->method($this->anything());
		$controller = $this->controller(null, $sessions);

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->index()->getStatus());
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->destroy('u1')->getStatus());
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $controller->destroyAll()->getStatus());

	}//end testNoBearerIsUnauthorisedAndNothingIsRead()

	public function testTheListIsTheCallersOwn(): void {
		$sessions = $this->createMock(OwnSessionsInterface::class);
		$sessions->expects($this->once())->method('listFor')->with(self::SUBJECT)->willReturn([['id' => 'u1', 'current' => true]]);

		$this->assertSame(['devices' => [['id' => 'u1', 'current' => true]]], $this->controller(self::SUBJECT, $sessions)->index()->getData());

	}//end testTheListIsTheCallersOwn()

	public function testAnUnreadableListIsUnavailable(): void {
		$sessions = $this->createMock(OwnSessionsInterface::class);
		$sessions->method('listFor')->willReturn(null);

		$this->assertSame(Http::STATUS_SERVICE_UNAVAILABLE, $this->controller(self::SUBJECT, $sessions)->index()->getStatus());

	}//end testAnUnreadableListIsUnavailable()

	public function testAnIdThatIsNotTheCallersIsNotFound(): void {
		$sessions = $this->createMock(OwnSessionsInterface::class);
		$sessions->expects($this->once())->method('signOut')->with(self::SUBJECT, 'other')->willReturn(false);

		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller(self::SUBJECT, $sessions)->destroy(' other ')->getStatus());

	}//end testAnIdThatIsNotTheCallersIsNotFound()

	public function testSignOutOneAndEverywhere(): void {
		$sessions = $this->createMock(OwnSessionsInterface::class);
		$sessions->method('signOut')->willReturn(true);
		$sessions->method('signOutEverywhere')->with(self::SUBJECT)->willReturn(['revoked' => 2, 'complete' => true]);
		$controller = $this->controller(self::SUBJECT, $sessions);

		$this->assertSame(['signedOut' => true], $controller->destroy('u2')->getData());
		$this->assertSame(['revoked' => 2, 'complete' => true], $controller->destroyAll()->getData());

	}//end testSignOutOneAndEverywhere()

	/**
	 * The controller over one resolved bearer.
	 *
	 * @param array<string, mixed>|null $subject  The session, or null without one.
	 * @param OwnSessionsInterface      $sessions The person's sessions.
	 *
	 * @return SessionDevicesController
	 */
	private function controller(?array $subject, OwnSessionsInterface $sessions): SessionDevicesController {
		$request = $this->createMock(IRequest::class);
		$request->method('getHeader')->willReturn('Bearer t');
		$session = $this->createMock(PortalSessionServiceInterface::class);
		$session->method('resolveFromBearer')->willReturn($subject);

		return new SessionDevicesController($request, $session, $sessions);

	}//end controller()
}//end class
