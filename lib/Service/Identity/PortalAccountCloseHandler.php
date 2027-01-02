<?php

/**
 * Portaliq Portal Account Close Handler
 *
 * What the close route answers: the clerk must hold portal.provision, the
 * same right as withdrawing a pending account, and give a reason; only an
 * active account closes.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\ProvisionStaffAction;
use OCA\Portaliq\Service\StaffClerk;
use OCP\AppFramework\Http;

/**
 * The answer to a clerk closing an active portal account.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class PortalAccountCloseHandler {
	/**
	 * Constructor.
	 *
	 * @param StaffClerk          $clerk  The clerk, when they hold the action.
	 * @param PortalAccountCloser $closer Closes the account.
	 */
	public function __construct(
		private readonly StaffClerk $clerk,
		private readonly PortalAccountCloser $closer,
	) {
	}//end __construct()

	/**
	 * Why the signed-in user may not close accounts, or null when they may.
	 *
	 * @return array{status: int, data: array<string, string>}|null The refusal, or null.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function refusal(): ?array {
		$user = $this->clerk->holding(action: ProvisionStaffAction::PROVISION);
		if (is_array($user) === true) {
			return $user;
		}

		return null;
	}//end refusal()

	/**
	 * Close an account for the signed-in clerk.
	 *
	 * @param string $subjectRef The account to close.
	 * @param string $reason     Why it is closed.
	 *
	 * @return array{status: int, data: array<string, mixed>} The answer.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function close(string $subjectRef, string $reason): array {
		$user = $this->clerk->holding(action: ProvisionStaffAction::PROVISION);
		if (is_array($user) === true) {
			return $user;
		}

		if (trim($reason) === '') {
			return ['status' => Http::STATUS_BAD_REQUEST, 'data' => ['error' => 'reason_required']];
		}

		$closed = $this->closer->closeActive(subjectRef: $subjectRef, reason: $reason);
		if ($closed === null) {
			return ['status' => Http::STATUS_BAD_REQUEST, 'data' => ['error' => 'not_active']];
		}

		$revoked = $this->closer->revokeSessions(account: $closed, closedBy: $user->getUID());

		return ['status' => Http::STATUS_OK, 'data' => ['status' => PortalAccountServiceInterface::STATUS_VOID, 'sessionsRevoked' => $revoked]];
	}//end close()
}//end class
