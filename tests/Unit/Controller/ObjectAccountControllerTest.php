<?php

/**
 * Tests for ObjectAccountController: the clerk's route for an account for a register object.
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Controller;

use OCA\Portaliq\Controller\ObjectAccountController;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Service\Identity\ObjectAccountService;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUser;
use OCP\IUserSession;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */
class ObjectAccountControllerTest extends TestCase {
	/** @var ObjectAccountService&MockObject */
	private ObjectAccountService $service;

	/** @var ActionAuthServiceInterface&MockObject */
	private ActionAuthServiceInterface $actionAuth;

	/**
	 * Build the controller for a signed-in clerk, or none.
	 *
	 * @param bool $signedIn Whether a user is signed in.
	 *
	 * @return ObjectAccountController
	 */
	private function controller(bool $signedIn = true): ObjectAccountController {
		$session = $this->createMock(IUserSession::class);
		$session->method('getUser')->willReturn($signedIn ? $this->createMock(IUser::class) : null);
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array $params = []): string => vsprintf(str_replace(['%1$s', '%2$s', '%3$s'], '%s', $text), $params));

		return new ObjectAccountController($this->createMock(IRequest::class), $this->service, $this->actionAuth, $session, $l10n);
	}//end controller()

	/**
	 * Set up the doubles.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		parent::setUp();
		$this->service = $this->createMock(ObjectAccountService::class);
		$this->actionAuth = $this->createMock(ActionAuthServiceInterface::class);
	}//end setUp()

	/**
	 * A new account says the holder gets the set-password mail; no password.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 *
	 * @return void
	 */
	public function testANewAccountSaysTheInvitationLeft(): void {
		$this->service->expects($this->once())->method('provision')->willReturn(
			['subjectRef' => 'fenna@example.org', 'loginName' => 'fenna@example.org', 'organisationName' => 'Bakkerij De Gouden Korst', 'isNew' => true, 'status' => 'active', 'state' => 'invited']
		);

		$response = $this->controller()->create(register: 'dossiq', schema: 'kvkCompany', objectId: 'o-1', email: 'fenna@example.org');

		$this->assertSame(200, $response->getStatus());
		$this->assertArrayNotHasKey('initialPassword', $response->getData());
		$this->assertSame('Bakkerij De Gouden Korst gets an e-mail at fenna@example.org to set a password and sign in to the portal.', $response->getData()['message']);
	}//end testANewAccountSaysTheInvitationLeft()

	/**
	 * A mail that did not leave answers 503 mail_not_sent.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-the-new-account-holder-sets-their-own-password-from-a-mailed-link-req-pis-obj-005
	 *
	 * @return void
	 */
	public function testAMailNotSentAnswers503(): void {
		$this->service->method('provision')->willReturn('mail_not_sent');

		$response = $this->controller()->create(email: 'fenna@example.org');

		$this->assertSame(503, $response->getStatus());
		$this->assertSame('mail_not_sent', $response->getData()['error']);
	}//end testAMailNotSentAnswers503()

	/**
	 * A clerk without the right reaches nothing.
	 *
	 * @return void
	 */
	public function testWithoutTheRightNothingIsAsked(): void {
		$this->actionAuth->method('requireAction')->willThrowException(new OCSForbiddenException());
		$this->service->expects($this->never())->method('provision');

		$this->assertSame(403, $this->controller()->create(email: 'fenna@example.org')->getStatus());
		$this->assertSame(401, $this->controller(signedIn: false)->create()->getStatus());
	}//end testWithoutTheRightNothingIsAsked()

	/**
	 * Each refusal has its status and a sentence.
	 *
	 * @return void
	 */
	public function testARefusalHasItsStatus(): void {
		$this->service->method('provision')->willReturnOnConsecutiveCalls('unknown_object', 'mode_not_offered', 'invalid_email');

		$this->assertSame(404, $this->controller()->create()->getStatus());
		$conflict = $this->controller()->create();
		$this->assertSame(409, $conflict->getStatus());
		$this->assertSame('mode_not_offered', $conflict->getData()['error']);
		$this->assertSame(400, $this->controller()->create()->getStatus());
	}//end testARefusalHasItsStatus()

	/**
	 * The button shows only for a clerk with the right while a portal is named.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-clerks-button-shows-only-where-a-portal-is-named-req-pis-obj-002
	 *
	 * @return void
	 */
	public function testAvailabilityNeedsAPortalAndTheRight(): void {
		$this->service->method('availablePortal')->willReturnOnConsecutiveCalls('', 'mijn-kvk', 'mijn-kvk');
		$this->actionAuth->method('can')->willReturnOnConsecutiveCalls(true, false);

		$this->assertSame(['available' => false, 'portal' => ''], $this->controller()->availability()->getData());
		$this->assertSame(['available' => true, 'portal' => 'mijn-kvk'], $this->controller()->availability()->getData());
		$this->assertSame(['available' => false, 'portal' => ''], $this->controller()->availability()->getData());
	}//end testAvailabilityNeedsAPortalAndTheRight()

	/**
	 * The client's portal is passed on to the service, not the setting.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-the-clerks-button-shows-only-where-a-portal-is-named-req-pis-obj-002
	 *
	 * @return void
	 */
	public function testAvailabilityAsksForTheClientsPortal(): void {
		$this->service->expects($this->once())->method('availablePortal')->with('mijn-commonground')->willReturn('mijn-commonground');
		$this->actionAuth->method('can')->willReturn(true);

		$this->assertSame(['available' => true, 'portal' => 'mijn-commonground'], $this->controller()->availability(portal: 'mijn-commonground')->getData());
	}//end testAvailabilityAsksForTheClientsPortal()


	/**
	 * An existing account without a fresh password says to use its own password.
	 *
	 * @return void
	 */
	public function testAnExistingAccountNamesNoPassword(): void {
		$this->service->method('provision')->willReturn(
			['subjectRef' => 'fenna@example.org', 'loginName' => 'fenna@example.org', 'organisationName' => 'Bakkerij', 'isNew' => false, 'status' => 'active', 'state' => 'active']
		);

		$message = $this->controller()->create(email: 'fenna@example.org')->getData()['message'];

		$this->assertSame('Bakkerij can now sign in to the portal as fenna@example.org, with the password of that account.', $message);
	}//end testAnExistingAccountNamesNoPassword()

	/**
	 * A conflicting address answers the conflict sentence.
	 *
	 * @return void
	 */
	public function testAConflictNamesTheOtherAccount(): void {
		$this->service->method('provision')->willReturn('conflict');

		$response = $this->controller()->create(email: 'fenna@example.org');

		$this->assertSame('Another portal account already uses this e-mail address.', $response->getData()['message']);
	}//end testAConflictNamesTheOtherAccount()

	/**
	 * With an address, the availability answer carries the account's state.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 *
	 * @return void
	 */
	public function testAvailabilityWithAnAddressCarriesTheState(): void {
		$this->service->method('availablePortal')->willReturn('mijn-conduction');
		$this->actionAuth->method('can')->willReturn(true);
		$this->service->expects($this->once())->method('state')->with('mijn-conduction', 'j.bos@example.org')->willReturn('invited');

		$this->assertSame(
			['available' => true, 'portal' => 'mijn-conduction', 'state' => 'invited'],
			$this->controller()->availability(portal: 'mijn-conduction', email: 'j.bos@example.org')->getData()
		);
	}//end testAvailabilityWithAnAddressCarriesTheState()

	/**
	 * Re-send: sent, each refusal with its status and sentence, and the right is required.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 *
	 * @return void
	 */
	public function testResendAnswersSentOrItsRefusal(): void {
		$this->service->method('availablePortal')->willReturn('mijn-conduction');
		$this->actionAuth->method('can')->willReturnOnConsecutiveCalls(true, true, true, false);
		$this->service->method('resend')->willReturnOnConsecutiveCalls('sent', 'already_active', 'unknown_account');

		$sent = $this->controller()->resend(portal: 'mijn-conduction', email: 'J.Bos@example.org');
		$this->assertSame(200, $sent->getStatus());
		$this->assertSame('invited', $sent->getData()['state']);
		$this->assertSame('A new invitation went to j.bos@example.org.', $sent->getData()['message']);

		$active = $this->controller()->resend(portal: 'mijn-conduction', email: 'j.bos@example.org');
		$this->assertSame(400, $active->getStatus());
		$this->assertSame('already_active', $active->getData()['error']);

		$unknown = $this->controller()->resend(portal: 'mijn-conduction', email: 'j.bos@example.org');
		$this->assertSame(404, $unknown->getStatus());
		$this->assertSame('There is no account for this address on this portal yet.', $unknown->getData()['message']);

		$this->assertSame(403, $this->controller()->resend(portal: 'mijn-conduction', email: 'j.bos@example.org')->getStatus());
		$this->assertSame(403, $this->controller(signedIn: false)->resend()->getStatus());
	}//end testResendAnswersSentOrItsRefusal()

	/**
	 * Nextcloud's rate limiter holds the re-send to ten an hour per clerk.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 *
	 * @return void
	 */
	public function testResendIsRateLimited(): void {
		$attributes = (new \ReflectionMethod(ObjectAccountController::class, 'resend'))->getAttributes(\OCP\AppFramework\Http\Attribute\UserRateLimit::class);
		$this->assertCount(1, $attributes);
		$this->assertSame(['limit' => 10, 'period' => 3600], $attributes[0]->getArguments());
	}//end testResendIsRateLimited()
}//end class
