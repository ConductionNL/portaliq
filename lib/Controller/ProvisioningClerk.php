<?php

/**
 * Portaliq Provisioning Clerk
 *
 * The staff user behind a request, once the ADR-023 action `portal.provision`
 * is confirmed for them: the gate every staff act on a portal account starts with.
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

use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCA\Portaliq\Kernel\StaffAction;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IUser;
use OCP\IUserSession;

/**
 * The provisioning clerk of a request, or the refusal to answer with.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class ProvisioningClerk {

	/**
	 * Constructor.
	 *
	 * @param IUserSession               $userSession The staff user making the request.
	 * @param ActionAuthServiceInterface $actionAuth  Decides whether this clerk may.
	 */
	public function __construct(
		private readonly IUserSession $userSession,
		private readonly ActionAuthServiceInterface $actionAuth,
	) {
	}//end __construct()

	/**
	 * The signed-in user holding the provision action, or 401 without a
	 * session and 403 without the action.
	 *
	 * @return IUser|JSONResponse
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function requireClerk(): IUser|JSONResponse {
		$user = $this->userSession->getUser();
		if ($user instanceof IUser && $this->mayProvision(user: $user) === true) {
			return $user;
		}

		$refusal = ['error' => 'forbidden', 'status' => Http::STATUS_FORBIDDEN];
		if ($user === null) {
			$refusal = ['error' => 'not_authenticated', 'status' => Http::STATUS_UNAUTHORIZED];
		}

		return new JSONResponse(['error' => $refusal['error']], $refusal['status']);
	}//end requireClerk()

	/**
	 * Whether this user holds the provision action.
	 *
	 * @param IUser $user The staff user.
	 *
	 * @return bool
	 */
	private function mayProvision(IUser $user): bool {
		try {
			$this->actionAuth->requireAction(user: $user, action: StaffAction::PROVISION);
		} catch (OCSForbiddenException) {
			return false;
		}

		return true;
	}//end mayProvision()
}//end class
