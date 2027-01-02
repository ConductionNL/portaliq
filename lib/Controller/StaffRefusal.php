<?php

/**
 * Portaliq StaffRefusal
 *
 * Answers a request that has no session or lacks the staff action that manages
 * portal accounts, so a staff controller does not carry the check itself.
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

use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\ProvisionStaffAction;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IUserSession;

/**
 * The staff-action check for the portal account staff endpoints.
 *
 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
 */
class StaffRefusal {
	/**
	 * Constructor.
	 *
	 * @param ActionAuthServiceInterface $actionAuth  The staff action check.
	 * @param IUserSession               $userSession The signed-in user.
	 */
	public function __construct(
		private readonly ActionAuthServiceInterface $actionAuth,
		private readonly IUserSession $userSession,
	) {
	}//end __construct()

	/**
	 * The refusal for a request without a session (401) or without the
	 * `portal.provision` staff action (403), or null when it may go on.
	 *
	 * @return JSONResponse|null
	 *
	 * @spec openspec/changes/portal-account-link-events/specs/portal-account-link/spec.md#requirement-a-portal-account-links-to-one-contact-and-announces-it-req-pal-001
	 */
	public function forAccounts(): ?JSONResponse {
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
	}//end forAccounts()
}//end class
