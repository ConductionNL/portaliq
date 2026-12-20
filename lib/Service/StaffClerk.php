<?php

/**
 * Portaliq Staff Clerk
 *
 * The signed-in Nextcloud user, when they hold an ADR-023 staff action.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\ActionAuthServiceInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\OCS\OCSForbiddenException;
use OCP\IUser;
use OCP\IUserSession;

/**
 * Resolve the clerk behind a staff request, or the refusal to answer.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class StaffClerk {
	/**
	 * Constructor.
	 *
	 * @param IUserSession               $userSession The signed-in user.
	 * @param ActionAuthServiceInterface $actionAuth  Decides whether they hold the action.
	 */
	public function __construct(
		private readonly IUserSession $userSession,
		private readonly ActionAuthServiceInterface $actionAuth,
	) {
	}//end __construct()

	/**
	 * The signed-in user when they hold the action, else the refusal.
	 *
	 * @param string $action The ADR-023 action.
	 *
	 * @return IUser|array{status: int, data: array<string, string>} The clerk, or the answer to give.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function holding(string $action): IUser|array {
		$user = $this->userSession->getUser();
		if ($user === null) {
			return ['status' => Http::STATUS_UNAUTHORIZED, 'data' => ['error' => 'not_authenticated']];
		}

		try {
			$this->actionAuth->requireAction(user: $user, action: $action);
		} catch (OCSForbiddenException $exception) {
			return ['status' => Http::STATUS_FORBIDDEN, 'data' => ['error' => 'forbidden']];
		}

		return $user;
	}//end holding()
}//end class
