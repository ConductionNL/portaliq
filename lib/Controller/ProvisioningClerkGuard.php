<?php

/**
 * Portaliq Provisioning Clerk Guard
 *
 * The one check every staff act on a portal account starts with: a signed-in
 * Nextcloud user who holds the ADR-023 action `portal.provision`. Shared by
 * the controllers that act on accounts, so the gate is written once.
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
 * @spec openspec/specs/portal-identity-space/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Kernel\StaffAction;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IUser;

/**
 * Gate a staff act on the provision action. The using class holds
 * `$userSession` (IUserSession) and `$actionAuth` (ActionAuthServiceInterface).
 *
 * @spec openspec/specs/portal-identity-space/spec.md
 */
trait ProvisioningClerkGuard {
	/**
	 * The signed-in user, once the provision action is confirmed for them.
	 *
	 * @return IUser|JSONResponse The user, or 401 without a session and 403
	 *                            without the action.
	 */
	private function provisioningClerk(): IUser|JSONResponse {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return new JSONResponse(['error' => 'not_authenticated'], Http::STATUS_UNAUTHORIZED);
		}

		try {
			$this->actionAuth->requireAction(user: $user, action: StaffAction::PROVISION);
		} catch (OCSForbiddenException $exception) {
			return new JSONResponse(['error' => 'forbidden'], Http::STATUS_FORBIDDEN);
		}

		return $user;
	}//end provisioningClerk()
}//end trait
