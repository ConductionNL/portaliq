<?php

/**
 * Portaliq Object Account Controller
 *
 * A clerk creates the portal account a register object's person signs in
 * with, from the page where the clerk sees that object (an organisation in a
 * register, a supplier, a household). Staff only, behind `portal.provision`.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\StaffAction;
use OCA\Portaliq\Service\Identity\ObjectAccountInvitations;
use OCA\Portaliq\Service\Identity\ObjectAccountService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Staff route: an account for a register object.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */
class ObjectAccountController extends Controller {
	/**
	 * The HTTP status of each refusal word.
	 */
	private const REFUSAL_STATUS = [
		'refused'          => Http::STATUS_BAD_REQUEST,
		'invalid_email'    => Http::STATUS_BAD_REQUEST,
		'unknown_object'   => Http::STATUS_NOT_FOUND,
		'unknown_portal'   => Http::STATUS_NOT_FOUND,
		'unknown_user'     => Http::STATUS_SERVICE_UNAVAILABLE,
		'unavailable'      => Http::STATUS_SERVICE_UNAVAILABLE,
		'conflict'         => Http::STATUS_CONFLICT,
		'not_active'       => Http::STATUS_CONFLICT,
		'portal_mismatch'  => Http::STATUS_CONFLICT,
		'mode_not_offered' => Http::STATUS_CONFLICT,
		'mail_not_sent'    => Http::STATUS_SERVICE_UNAVAILABLE,
		'unknown_account'  => Http::STATUS_NOT_FOUND,
		'already_active'   => Http::STATUS_BAD_REQUEST,
		'throttled'        => Http::STATUS_TOO_MANY_REQUESTS,
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest                   $request     The request.
	 * @param ObjectAccountService       $service     Creates the account.
	 * @param ActionAuthServiceInterface $actionAuth  Decides whether this clerk may.
	 * @param IUserSession               $userSession The staff user making the request.
	 * @param IL10N                      $l           Words the clerk's sentence.
	 * @param ObjectAccountInvitations   $invitations The account's state and its re-send.
	 */
	public function __construct(
		IRequest $request,
		private readonly ObjectAccountService $service,
		private readonly ActionAuthServiceInterface $actionAuth,
		private readonly IUserSession $userSession,
		private readonly IL10N $l,
		private readonly ObjectAccountInvitations $invitations,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Whether the clerk can create accounts here: a portal is named and the
	 * clerk holds the right. The clerk's button reads this to show itself.
	 *
	 * @param string $portal The portal the client uses, or '' for the one the deployment named.
	 * @param string $email  A contact's address: the answer then carries that account's `state`.
	 *
	 * @return JSONResponse `{available, portal}`, plus `state` (`none`, `invited`, `active`) for an address.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-the-clerks-button-shows-only-where-a-portal-is-named-req-pis-obj-002
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	#[NoAdminRequired]
	public function availability(string $portal='', string $email=''): JSONResponse {
		$user = $this->userSession->getUser();
		$portal = $this->service->availablePortal(slug: $portal);
		$available = $user !== null && $portal !== '' && $this->actionAuth->can(user: $user, action: StaffAction::PROVISION);

		if ($available === false) {
			$portal = '';
		}

		$answer = ['available' => $available, 'portal' => $portal];
		$published = $this->service->publishedPortal(slug: $portal);
		if ($available === true && $email !== '' && $published !== null) {
			$answer['state'] = $this->invitations->state(portal: $published, email: $email);
		}

		return new JSONResponse($answer);
	}//end availability()

	/**
	 * Send the set-password link again to an account that never signed in.
	 *
	 * @param string $portal The portal the account is on.
	 * @param string $email  The account's address.
	 *
	 * @return JSONResponse `{state: invited, message}`, or a refusal.
	 *
	 * @spec openspec/changes/client-account-invitation/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	#[NoAdminRequired]
	public function resend(string $portal='', string $email=''): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		if ($this->actionAuth->can(user: $user, action: StaffAction::PROVISION) === false) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$published = $this->service->publishedPortal(slug: $this->service->availablePortal(slug: $portal));
		$answer = 'unknown_portal';
		if ($published !== null) {
			$answer = $this->invitations->resend(portal: $published, email: $email);
		}

		if ($answer !== 'sent') {
			return new JSONResponse(
				['error' => $answer, 'message' => $this->refusalText(refusal: $answer)],
				(self::REFUSAL_STATUS[$answer] ?? Http::STATUS_BAD_REQUEST)
			);
		}

		return new JSONResponse(
			[
				'state'   => 'invited',
				'message' => $this->l->t('A new invitation went to %1$s.', [strtolower(trim($email))]),
			]
		);
	}//end resend()

	/**
	 * Create, or find, the account for a register object.
	 *
	 * @param string               $register    The object's register.
	 * @param string               $schema      The object's schema.
	 * @param string               $objectId    The object's id.
	 * @param string               $portal      The portal's slug, or '' for the configured one.
	 * @param string               $email       The person's address; becomes the login name.
	 * @param string               $displayName The person's name, or '' for the object's name.
	 * @param string               $audience    The account's audience, or '' for `supplier`.
	 * @param string               $nameField   The object's name field, or '' for the defaults.
	 * @param array<string, mixed> $claimFields Claim name to object field path, `{path}` template or list field.
	 *
	 * @return JSONResponse The account, or a refusal.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 *
	 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- one parameter per field
	 * of the request body; the service takes them as one ask.
	 */
	#[NoAdminRequired]
	public function create(
		string $register = '',
		string $schema = '',
		string $objectId = '',
		string $portal = '',
		string $email = '',
		string $displayName = '',
		string $audience = '',
		string $nameField = '',
		array $claimFields = [],
	): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		try {
			$this->actionAuth->requireAction(user: $user, action: StaffAction::PROVISION);
		} catch (OCSForbiddenException $exception) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$answer = $this->service->provision(
			ask: [
				'register'    => $register,
				'schema'      => $schema,
				'objectId'    => $objectId,
				'portal'      => $portal,
				'email'       => $email,
				'displayName' => $displayName,
				'audience'    => $audience,
				'nameField'   => $nameField,
				'claimFields' => $claimFields,
			]
		);
		if (is_string($answer) === true) {
			return new JSONResponse(
				['error' => $answer, 'message' => $this->refusalText(refusal: $answer)],
				(self::REFUSAL_STATUS[$answer] ?? Http::STATUS_BAD_REQUEST)
			);
		}

		$answer['message'] = $this->doneText(answer: $answer);
		return new JSONResponse($answer);
	}//end create()

	/**
	 * The sentence the clerk's dialog shows once the account exists.
	 *
	 * @param array<string, mixed> $answer The service's answer.
	 *
	 * @return string
	 */
	private function doneText(array $answer): string {
		$name = (string)$answer['organisationName'];
		$login = (string)$answer['loginName'];
		if (($answer['state'] ?? '') === 'invited') {
			return $this->l->t('%1$s gets an e-mail at %2$s to set a password and sign in to the portal.', [$name, $login]);
		}

		return $this->l->t('%1$s can now sign in to the portal as %2$s, with the password of that account.', [$name, $login]);
	}//end doneText()

	/**
	 * The sentence the clerk's dialog shows for a refusal.
	 *
	 * @param string $refusal The refusal word.
	 *
	 * @return string
	 */
	private function refusalText(string $refusal): string {
		return match ($refusal) {
			'invalid_email' => $this->l->t('Enter a valid e-mail address.'),
			'unknown_object' => $this->l->t('This record cannot be found, or you may not see it.'),
			'unknown_portal', 'portal_mismatch', 'mode_not_offered' => $this->l->t('The portal does not offer sign-in with an account.'),
			'conflict', 'not_active' => $this->l->t('Another portal account already uses this e-mail address.'),
			'mail_not_sent' => $this->l->t('The account exists, but the invitation e-mail was not sent. Try sending it again later.'),
			'unknown_account' => $this->l->t('There is no account for this address on this portal yet.'),
			'already_active' => $this->l->t('This person already signed in. They can reset their own password from the sign-in page.'),
			'throttled' => $this->l->t('The invitation was sent several times already. Try again in an hour.'),
			default => $this->l->t('The account could not be created.'),
		};
	}//end refusalText()
}//end class
