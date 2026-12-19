<?php

/**
 * Portaliq Account Closing
 *
 * A staff close as one act: the clerk check, the reason, the close and the
 * sign-out, answered as the response the close route returns.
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

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;

/**
 * Close an account on a clerk's request.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class AccountClosing {

	/**
	 * Constructor.
	 *
	 * @param ProvisioningClerk $clerk  The staff user, once allowed.
	 * @param AccountCloser     $closer Closes the account and ends its sessions.
	 */
	public function __construct(
		private readonly ProvisioningClerk $clerk,
		private readonly AccountCloser $closer,
	) {
	}//end __construct()

	/**
	 * Close an active account for the clerk behind the request.
	 *
	 * @param string $subjectRef The account to close.
	 * @param string $reason     Why it is closed.
	 *
	 * @return JSONResponse `{status: void, sessionsRevoked}`, or a refusal.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function close(string $subjectRef, string $reason): JSONResponse {
		$user = $this->clerk->requireClerk();
		if ($user instanceof JSONResponse) {
			return $user;
		}

		if (trim($reason) === '') {
			return new JSONResponse(['error' => 'reason_required'], Http::STATUS_BAD_REQUEST);
		}

		$closed = $this->closer->close(subjectRef: $subjectRef, reason: $reason);
		if ($closed === null) {
			return new JSONResponse(['error' => 'not_active'], Http::STATUS_BAD_REQUEST);
		}

		$revoked = $this->closer->signOut(closed: $closed, byUid: $user->getUID());
		return new JSONResponse(['status' => PortalAccountServiceInterface::STATUS_VOID, 'sessionsRevoked' => $revoked]);
	}//end close()
}//end class
