<?php

/**
 * Portaliq Portal Account Close Controller
 *
 * Staff close an active portal account with a reason and sign it out
 * everywhere (REQ-ISA-012). Behind the same ADR-023 action as withdrawing a
 * pending account, `portal.provision`; never reachable from the portal itself.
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
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IUserSession;

/**
 * Close an active portal account.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class PortalAccountCloseController extends Controller {
	use ProvisioningClerkGuard;

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request.
	 * @param PortalAccountServiceInterface $accounts Closes the account.
	 * @param ActionAuthServiceInterface $actionAuth Decides whether this clerk may.
	 * @param IUserSession $userSession The staff user making the request.
	 * @param PortalSessionServiceInterface|null $sessions Revokes the live sessions of a closed account.
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalAccountServiceInterface $accounts,
		private readonly ActionAuthServiceInterface $actionAuth,
		private readonly IUserSession $userSession,
		private readonly ?PortalSessionServiceInterface $sessions = null,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Close an active account, with the reason on the row, and sign it out
	 * everywhere. Behind the same right as void.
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
		$user = $this->provisioningClerk();
		if ($user instanceof JSONResponse) {
			return $user;
		}

		if (trim($reason) === '') {
			return new JSONResponse(['error' => 'reason_required'], Http::STATUS_BAD_REQUEST);
		}

		$closed = $this->accounts->closeActive(subjectRef: $subjectRef, reason: $reason);
		if ($closed === null) {
			return new JSONResponse(['error' => 'not_active'], Http::STATUS_BAD_REQUEST);
		}

		$revoked = 0;
		$organisation = (string)($closed['organisation'] ?? '');
		if ($this->sessions !== null && $organisation !== '') {
			$result  = $this->sessions->revokeAllForOrganisation($organisation, $user->getUID(), $subjectRef);
			$revoked = (int)($result['revoked'] ?? 0);
		}

		return new JSONResponse(['status' => PortalAccountServiceInterface::STATUS_VOID, 'sessionsRevoked' => $revoked]);
	}//end close()
}//end class
