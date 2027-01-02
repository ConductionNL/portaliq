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
use OCA\Portaliq\Kernel\ProvisionStaffAction;
use OCA\Portaliq\Service\Identity\ObjectAccountService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\UserRateLimit;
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
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest                   $request     The request.
	 * @param ObjectAccountService       $service     Creates the account.
	 * @param ActionAuthServiceInterface $actionAuth  Decides whether this clerk may.
	 * @param IUserSession               $userSession The staff user making the request.
	 * @param IL10N                      $l           Words the clerk's sentence.
	 */
	public function __construct(
		IRequest $request,
		private readonly ObjectAccountService $service,
		private readonly ActionAuthServiceInterface $actionAuth,
		private readonly IUserSession $userSession,
		private readonly IL10N $l,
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
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-clerks-button-shows-only-where-a-portal-is-named-req-pis-obj-002
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	#[NoAdminRequired]
	public function availability(string $portal='', string $email=''): JSONResponse {
		$open = $this->openPortal(portal: $portal);
		$answer = ['available' => $open !== '', 'portal' => $open];
		if ($open !== '' && $email !== '') {
			$answer['state'] = $this->service->state(portal: $open, email: $email);
		}

		return new JSONResponse($answer);
	}//end availability()

	/**
	 * Send the set-password link again to an account that never signed in.
	 * Nextcloud's rate limiter holds a clerk to ten an hour.
	 *
	 * @param string $portal The portal the account is on.
	 * @param string $email  The account's address.
	 *
	 * @return JSONResponse `{state: invited, message}`, or a refusal.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-staff-see-the-accounts-state-and-send-the-link-again-req-pis-obj-006
	 */
	#[NoAdminRequired]
	#[UserRateLimit(limit: 10, period: 3600)]
	public function resend(string $portal='', string $email=''): JSONResponse {
		$open = $this->openPortal(portal: $portal);
		if ($open === '') {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		$answer = $this->service->resend(portal: $open, email: $email);
		if ($answer !== 'sent') {
			return $this->refused(refusal: $answer);
		}

		$message = $this->l->t('A new invitation went to %1$s.', [strtolower(trim($email))]);
		return new JSONResponse(['state' => 'invited', 'message' => $message]);
	}//end resend()

	/**
	 * The portal's slug when it is published and the signed-in clerk holds
	 * `portal.provision`, else ''.
	 *
	 * @param string $portal The asked portal, or '' for the configured one.
	 *
	 * @return string
	 */
	private function openPortal(string $portal): string {
		$user = $this->userSession->getUser();
		$slug = $this->service->availablePortal(slug: $portal);
		if ($user === null || $slug === '' || $this->actionAuth->can(user: $user, action: ProvisionStaffAction::PROVISION) === false) {
			return '';
		}

		return $slug;
	}//end openPortal()

	/**
	 * The refusal answer: its error word, its status and the clerk's sentence.
	 *
	 * @param string $refusal The refusal word.
	 *
	 * @return JSONResponse
	 */
	private function refused(string $refusal): JSONResponse {
		return new JSONResponse(
			['error' => $refusal, 'message' => $this->refusalText(refusal: $refusal)],
			(self::REFUSAL_STATUS[$refusal] ?? Http::STATUS_BAD_REQUEST)
		);
	}//end refused()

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
		$ask = compact('register', 'schema', 'objectId', 'portal', 'email', 'displayName', 'audience', 'nameField', 'claimFields');

		return $this->provisionRefusal() ?? $this->provisioned(ask: $ask);
	}//end create()

	/**
	 * The refusal of a provision: no staff user, or a staff user the action is not open to.
	 *
	 * @return JSONResponse|null The refusal, or null when the caller may provision.
	 */
	private function provisionRefusal(): ?JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		try {
			$this->actionAuth->requireAction(user: $user, action: ProvisionStaffAction::PROVISION);
		} catch (OCSForbiddenException $exception) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return null;
	}//end provisionRefusal()

	/**
	 * Provision the account for an ask and answer with it, or with the refusal.
	 *
	 * @param array<string, mixed> $ask The register, schema, object, portal, contact and claim fields.
	 *
	 * @return JSONResponse
	 */
	private function provisioned(array $ask): JSONResponse {
		$answer = $this->service->provision(ask: $ask);
		if (is_string($answer) === true) {
			return $this->refused(refusal: $answer);
		}

		$answer['message'] = $this->doneText(answer: $answer);
		return new JSONResponse($answer);
	}//end provisioned()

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
			default => $this->l->t('The account could not be created.'),
		};
	}//end refusalText()
}//end class
