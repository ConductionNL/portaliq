<?php

/**
 * Portaliq Portal Contacts Controller Test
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
 *
 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Auth\PortalProtected;
use OCA\Portaliq\Controller\PortalContactsController;
use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\Identity\PortalContactService;
use OCA\Portaliq\Kernel\Support\BearerSessionResolver;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The contacts routes answer 401 without a session and map the outcomes to statuses.
 *
 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
 */
class PortalContactsControllerTest extends TestCase {

	/**
	 * A controller whose session resolves to the given subject.
	 *
	 * @param array<string, mixed>|null $subject The subject, or null for none.
	 * @param PortalContactService $service The service.
	 * @param mixed $accept The raw `accept` request parameter.
	 *
	 * @return PortalContactsController
	 */
	private function controller(?array $subject, PortalContactService $service, mixed $accept = false): PortalContactsController {
		$request = $this->createMock(IRequest::class);
		$request->method('getParam')->willReturnCallback(fn (string $key, mixed $default = null): mixed => ($key === 'accept' ? $accept : $default));
		$session = $this->createMock(BearerSessionResolver::class);
		$session->method('resolveFromBearer')->willReturn($subject);
		$lookup = $this->createMock(PortalAccountLookup::class);
		$lookup->method('bySubjectRef')->willReturn(['displayName' => 'Ada']);

		return new PortalContactsController($request, $session, $service, $lookup);
	}//end controller()

	/**
	 * Without a session every route answers 401 and the service is not asked.
	 *
	 * @return void
	 */
	public function testWithoutASessionNothingIsAsked(): void {
		$service = $this->createMock(PortalContactService::class);
		$service->expects($this->never())->method($this->anything());
		$controller = $this->controller(subject: null, service: $service);
		$this->assertInstanceOf(PortalProtected::class, $controller);
		foreach ([$controller->index(), $controller->invite('a@b.nl'), $controller->respond('1', true), $controller->resend('1'), $controller->withdraw('1'), $controller->remove('1'), $controller->acceptInvitation('t')] as $response) {
			$this->assertSame(401, $response->getStatus());
		}
	}//end testWithoutASessionNothingIsAsked()

	/**
	 * Outcomes become statuses, and the inviter's name comes from the account.
	 *
	 * @return void
	 */
	public function testOutcomesBecomeStatusesAndTheNameIsAdded(): void {
		$seen    = [];
		$service = $this->createMock(PortalContactService::class);
		$service->method('invite')->willReturnCallback(
			function (array $subject, string $email, string $message) use (&$seen): string {
				$seen = $subject;
				return $email === 'dup@b.nl' ? PortalContactService::DUPLICATE : ($email === 'max@b.nl' ? PortalContactService::LIMIT : PortalContactService::SENT);
			}
		);
		$controller = $this->controller(subject: ['subjectRef' => 'a', 'organisation' => 'o'], service: $service);
		$this->assertSame(200, $controller->invite('ok@b.nl')->getStatus());
		$this->assertSame('Ada', $seen['displayName']);
		$this->assertSame(409, $controller->invite('dup@b.nl')->getStatus());
		$this->assertSame(429, $controller->invite('max@b.nl')->getStatus());
	}//end testOutcomesBecomeStatusesAndTheNameIsAdded()

	/**
	 * The overview is the owner's, within their organisation.
	 *
	 * @return void
	 */
	public function testTheOverviewIsTheSubjectsOwn(): void {
		$service = $this->createMock(PortalContactService::class);
		$service->expects($this->once())->method('overview')->with('a', 'o')->willReturn(['contacts' => [['id' => '1']]]);
		$response = $this->controller(subject: ['subjectRef' => 'a', 'organisation' => 'o'], service: $service)->index();

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['contacts' => [['id' => '1']]], $response->getData());
	}//end testTheOverviewIsTheSubjectsOwn()

	/**
	 * The raw `accept` parameter reads as the framework reads a bool: the
	 * text "false" and anything falsy decline.
	 *
	 * @return void
	 */
	public function testRespondReadsAcceptAsABool(): void {
		foreach (['false' => false, '0' => false, '' => false, 'true' => true, '1' => true] as $raw => $expected) {
			$service = $this->createMock(PortalContactService::class);
			$service->expects($this->once())->method('respond')
				->with($this->anything(), '7', $expected)
				->willReturn(PortalContactService::SENT);
			$response = $this->controller(subject: ['subjectRef' => 'a'], service: $service, accept: (string)$raw)->respond('7');
			$this->assertSame(['sent' => true], $response->getData(), (string)$raw);
		}
	}//end testRespondReadsAcceptAsABool()

	/**
	 * Resend, withdraw, remove and accepting an invitation map their outcome
	 * to a status; an unknown outcome is a 500.
	 *
	 * @return void
	 */
	public function testEveryRouteMapsItsOutcome(): void {
		$service = $this->createMock(PortalContactService::class);
		$service->expects($this->once())->method('resend')->with($this->anything(), '1')->willReturn(PortalContactService::NOT_FOUND);
		$service->expects($this->once())->method('withdraw')->with($this->anything(), '2')->willReturn(PortalContactService::INVALID);
		$service->expects($this->once())->method('remove')->with($this->anything(), '3')->willReturn('exploded');
		$service->expects($this->once())->method('acceptInvitation')->with($this->anything(), 'tok', 'Ada')->willReturn(PortalContactService::SENT);
		$controller = $this->controller(subject: ['subjectRef' => 'a'], service: $service);

		$resend = $controller->resend('1');
		$this->assertSame(404, $resend->getStatus());
		$this->assertSame(['error' => PortalContactService::NOT_FOUND], $resend->getData());
		$this->assertSame(400, $controller->withdraw('2')->getStatus());
		$this->assertSame(500, $controller->remove('3')->getStatus());
		$this->assertSame(['sent' => true], $controller->acceptInvitation('tok')->getData());
	}//end testEveryRouteMapsItsOutcome()
}//end class
