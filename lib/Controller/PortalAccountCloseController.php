<?php

/**
 * Portaliq Portal Account Close Controller
 *
 * A clerk closes an active portal account with a reason, and every live
 * session of it is revoked. Behind the ADR-023 action `portal.provision`,
 * the same right as withdrawing a pending account.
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
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Kernel\StaffAction;
use OCA\Portaliq\Service\Identity\PortalAccountCloser;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Closing an active portal account by staff.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class PortalAccountCloseController extends Controller {
	/**
	 * Constructor.
	 *
	 * @param IRequest                      $request     The request.
	 * @param PortalAccountCloser           $closer      Closes the account.
	 * @param ActionAuthServiceInterface    $actionAuth  Decides whether this clerk may.
	 * @param IUserSession                  $userSession The staff user making the request.
	 * @param PortalSessionServiceInterface $sessions    Revokes the closed account's sessions.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalAccountCloser $closer,
		private readonly ActionAuthServiceInterface $actionAuth,
		private readonly IUserSession $userSession,
		private readonly PortalSessionServiceInterface $sessions,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Close an active account, with the reason on the row, and sign it out
	 * everywhere.
	 *
	 * @param string $subjectRef The account to close.
	 * @param string $reason     Why it is closed.
	 *
	 * @return JSONResponse The new status and the sessions revoked, or a refusal.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	#[NoAdminRequired]
	public function close(string $subjectRef, string $reason = ''): JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		try {
			$this->actionAuth->requireAction(user: $user, action: StaffAction::PROVISION);
		} catch (OCSForbiddenException $exception) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		if (trim($reason) === '') {
			return new JSONResponse(['error' => 'reason_required'], Http::STATUS_BAD_REQUEST);
		}

		$closed = $this->closer->closeActive(subjectRef: $subjectRef, reason: $reason);
		if ($closed === null) {
			return new JSONResponse(['error' => 'not_active'], Http::STATUS_BAD_REQUEST);
		}

		$revoked      = 0;
		$organisation = (string)($closed['organisation'] ?? '');
		if ($organisation !== '') {
			$result  = $this->sessions->revokeAllForOrganisation($organisation, $user->getUID(), $subjectRef);
			$revoked = (int)($result['revoked'] ?? 0);
		}

		return new JSONResponse(['status' => PortalAccountServiceInterface::STATUS_VOID, 'sessionsRevoked' => $revoked]);
	}//end close()
}//end class
