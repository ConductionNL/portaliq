<?php

/**
 * Staff link and unlink a portal account and a contact through the API: the staff action is checked
 * first, and each answer of the link service has its own status.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Controller
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\PortalAccountContactLinkController;
use OCA\Portaliq\Controller\StaffRefusal;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\ProvisionStaffAction;
use OCA\Portaliq\Service\Identity\PortalAccountContactLink;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */
class PortalAccountContactLinkControllerTest extends TestCase {
	private PortalAccountContactLink&MockObject $link;

	private ActionAuthServiceInterface&MockObject $actionAuth;

	private IUserSession&MockObject $session;

	protected function setUp(): void {
		$this->link       = $this->createMock(PortalAccountContactLink::class);
		$this->actionAuth = $this->createMock(ActionAuthServiceInterface::class);
		$this->session    = $this->createMock(IUserSession::class);
	}//end setUp()

	private function controller(): PortalAccountContactLinkController {
		return new PortalAccountContactLinkController(
			request: $this->createMock(IRequest::class),
			link: $this->link,
			staff: new StaffRefusal($this->actionAuth, $this->session)
		);
	}//end controller()

	private function signedIn(): void {
		$this->session->method('getUser')->willReturn($this->createMock(IUser::class));
	}//end signedIn()

	public function testWithoutASessionIs401AndNothingIsWritten(): void {
		$this->session->method('getUser')->willReturn(null);
		$this->link->expects($this->never())->method('link');
		$this->link->expects($this->never())->method('unlink');

		$this->assertSame(Http::STATUS_UNAUTHORIZED, $this->controller()->link(subjectRef: 'sub-1', contactId: 'c-1')->getStatus());
		$this->assertSame(Http::STATUS_UNAUTHORIZED, $this->controller()->unlink(subjectRef: 'sub-1')->getStatus());
	}//end testWithoutASessionIs401AndNothingIsWritten()

	public function testWithoutTheStaffActionIs403AndNothingIsWritten(): void {
		$this->signedIn();
		$this->actionAuth->method('requireAction')->willThrowException(new OCSForbiddenException());
		$this->link->expects($this->never())->method('link');
		$this->link->expects($this->never())->method('unlink');

		$this->assertSame(Http::STATUS_FORBIDDEN, $this->controller()->link(subjectRef: 'sub-1', contactId: 'c-1')->getStatus());
		$this->assertSame(Http::STATUS_FORBIDDEN, $this->controller()->unlink(subjectRef: 'sub-1')->getStatus());
	}//end testWithoutTheStaffActionIs403AndNothingIsWritten()

	public function testTheProvisionActionIsTheOneRequiredAndALinkIsMade(): void {
		$this->signedIn();
		$this->actionAuth->expects($this->once())->method('requireAction')
			->with($this->isInstanceOf(IUser::class), ProvisionStaffAction::PROVISION);
		$this->link->expects($this->once())->method('link')->with('sub-1', 'c-1')->willReturn('');

		$response = $this->controller()->link(subjectRef: 'sub-1', contactId: ' c-1 ');

		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['ok' => true], $response->getData());
	}//end testTheProvisionActionIsTheOneRequiredAndALinkIsMade()

	public function testAnAccountThatHoldsAnotherContactIs409WithAMessage(): void {
		$this->signedIn();
		$this->link->method('link')->with('sub-1', 'c-2')->willReturn('already_linked');

		$response = $this->controller()->link(subjectRef: 'sub-1', contactId: 'c-2');

		$this->assertSame(Http::STATUS_CONFLICT, $response->getStatus());
		$this->assertSame('already_linked', $response->getData()['error']);
		$this->assertStringContainsString('already linked', $response->getData()['message']);
	}//end testAnAccountThatHoldsAnotherContactIs409WithAMessage()

	public function testEachRefusalOfTheLinkServiceHasItsOwnStatus(): void {
		$this->signedIn();
		$this->link->method('link')->willReturnOnConsecutiveCalls('no_account', 'invalid', 'not_written', 'something_new');

		$statuses = [];
		foreach (['c-1', '', 'c-1', 'c-1'] as $contact) {
			$statuses[] = $this->controller()->link(subjectRef: 'sub-1', contactId: $contact)->getStatus();
		}

		$this->assertSame([Http::STATUS_NOT_FOUND, Http::STATUS_BAD_REQUEST, Http::STATUS_BAD_GATEWAY, Http::STATUS_BAD_GATEWAY], $statuses);
	}//end testEachRefusalOfTheLinkServiceHasItsOwnStatus()

	public function testUnlinkingAnAccountAnswersOkAndAnUnknownAccountIs404(): void {
		$this->signedIn();
		$this->link->method('unlink')->willReturnOnConsecutiveCalls('', 'no_account');

		$this->assertSame(Http::STATUS_OK, $this->controller()->unlink(subjectRef: 'sub-1')->getStatus());
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller()->unlink(subjectRef: 'nobody')->getStatus());
	}//end testUnlinkingAnAccountAnswersOkAndAnUnknownAccountIs404()
}//end class
