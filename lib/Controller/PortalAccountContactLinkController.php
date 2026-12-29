<?php

/**
 * Portaliq PortalAccountContactLinkController
 *
 * Lets a portal operator link a portal account to a contact and unlink it again.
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
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\StaffAction;
use OCA\Portaliq\Service\Identity\PortalAccountContactLink;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Links and unlinks a portal account and a contact, for staff who may manage accounts.
 *
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */
class PortalAccountContactLinkController extends Controller {
	/**
	 * What each refusal of the link service answers: the status and a message.
	 *
	 * @var array<string, array{0: int, 1: string}>
	 */
	private const REFUSALS = [
		'no_account'     => [Http::STATUS_NOT_FOUND, 'There is no such portal account.'],
		'invalid'        => [Http::STATUS_BAD_REQUEST, 'A contact id is required.'],
		'already_linked' => [Http::STATUS_CONFLICT, 'This account is already linked to another contact. Unlink it first.'],
		'not_written'    => [Http::STATUS_BAD_GATEWAY, 'The link could not be saved.'],
	];

	/**
	 * Constructor.
	 *
	 * @param IRequest                   $request     The request.
	 * @param PortalAccountContactLink   $link        Links and unlinks, and announces it.
	 * @param ActionAuthServiceInterface $actionAuth  The staff action check.
	 * @param IUserSession               $userSession The signed-in user.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalAccountContactLink $link,
		private readonly ActionAuthServiceInterface $actionAuth,
		private readonly IUserSession $userSession,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Link the account to a contact.
	 *
	 * @param string $subjectRef The account's subject reference.
	 * @param string $contactId  The contact to link.
	 *
	 * @return JSONResponse `linked`, 400 without a contact, 401 without a session, 403 without the
	 *                      staff action, 404 for an unknown account, 409 when the account holds
	 *                      another contact, or 502 when the write failed.
	 *
	 * @auth staff-action portal.provision, checked in the body before the account is read.
	 *
	 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
	 */
	#[NoAdminRequired]
	public function link(string $subjectRef, string $contactId=''): JSONResponse {
		$refused = $this->refusal();
		if ($refused !== null) {
			return $refused;
		}

		return $this->answer(result: $this->link->link(subjectRef: $subjectRef, contactId: trim($contactId)));
	}//end link()

	/**
	 * Unlink the account from its contact.
	 *
	 * @param string $subjectRef The account's subject reference.
	 *
	 * @return JSONResponse `linked: false`, 401 without a session, 403 without the staff action,
	 *                      404 for an unknown account, or 502 when the write failed.
	 *
	 * @auth staff-action portal.provision, checked in the body before the account is read.
	 *
	 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
	 */
	#[NoAdminRequired]
	public function unlink(string $subjectRef): JSONResponse {
		$refused = $this->refusal();
		if ($refused !== null) {
			return $refused;
		}

		return $this->answer(result: $this->link->unlink(subjectRef: $subjectRef));
	}//end unlink()

	/**
	 * The response for the link service's answer: '' is success.
	 *
	 * @param string $result '' or the refusal code.
	 *
	 * @return JSONResponse
	 */
	private function answer(string $result): JSONResponse {
		if ($result === '') {
			return new JSONResponse(['ok' => true]);
		}

		[$status, $message] = (self::REFUSALS[$result] ?? [Http::STATUS_BAD_GATEWAY, 'The link could not be saved.']);

		return new JSONResponse(['error' => $result, 'message' => $message], $status);
	}//end answer()

	/**
	 * The refusal for a request without a session or without the staff action, or null.
	 *
	 * @return JSONResponse|null
	 */
	private function refusal(): ?JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		try {
			$this->actionAuth->requireAction(user: $user, action: StaffAction::PROVISION);
		} catch (OCSForbiddenException $exception) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return null;
	}//end refusal()
}//end class
