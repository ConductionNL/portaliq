<?php

/**
 * Portaliq Portal Account Status Change
 *
 * The status changes staff make on one account: withdraw a pending one,
 * close an active one, approve a self-registration. Split out of
 * PortalAccountService so that class stays within its complexity bound; the
 * service delegates, so its interface and every caller are unchanged.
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

use Closure;
use OCA\Portaliq\Service\PortalAccountService;

/**
 * Withdraw, close and approve one account.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class PortalAccountStatusChange {

	/**
	 * Constructor.
	 *
	 * @param PortalAccountLookup $lookup Finds the account by its subject reference.
	 * @param Closure             $update Writes fields onto an account row and says whether it landed.
	 *
	 * @phpstan-param Closure(array<string, mixed> $account, array<string, mixed> $data): bool $update
	 */
	public function __construct(
		private readonly PortalAccountLookup $lookup,
		private readonly Closure $update,
	) {
	}//end __construct()

	/**
	 * Withdraw a pending account, with the reason on the row (D6).
	 *
	 * Only a `pending` account can be voided: an active account is somebody's
	 * live session and is suspended, not erased by another name.
	 *
	 * @param string $subjectRef The account to withdraw.
	 * @param string $reason Why it was withdrawn.
	 * @param string $voidedBy The staff user id that withdrew it.
	 *
	 * @return bool True when the account is now void.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function voidPending(string $subjectRef, string $reason, string $voidedBy = ''): bool {
		if ($subjectRef === '' || $reason === '') {
			return false;
		}

		$account = $this->lookup->bySubjectRef(subjectRef: $subjectRef);
		if ($account === null || ($account['status'] ?? '') !== PortalAccountService::STATUS_PENDING) {
			return false;
		}

		return ($this->update)(
			account: $account,
			data: [
				'status' => PortalAccountService::STATUS_VOID,
				'voidReason' => $reason,
				'provisionedBy' => (string)($account['provisionedBy'] ?? $voidedBy),
			]
		);
	}//end voidPending()

	/**
	 * Close an active account, with the reason on the row.
	 *
	 * Only an `active` account is closed here: a pending one is withdrawn
	 * with voidPending(), and a void or removed one is already gone.
	 *
	 * @param string $subjectRef The account to close.
	 * @param string $reason     Why it is closed, kept on the row.
	 *
	 * @return array<string, mixed>|null The account as it was, or null.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function closeActive(string $subjectRef, string $reason): ?array {
		$reason = trim($reason);
		if ($subjectRef === '' || $reason === '') {
			return null;
		}

		$account = $this->lookup->bySubjectRef(subjectRef: $subjectRef);
		if ($account === null || ($account['status'] ?? '') !== PortalAccountService::STATUS_ACTIVE) {
			return null;
		}

		$closed = ($this->update)(account: $account, data: ['status' => PortalAccountService::STATUS_VOID, 'voidReason' => $reason]);
		if ($closed === false) {
			return null;
		}

		return $account;
	}//end closeActive()

	/**
	 * Approve a self-registration that waits for a decision (REQ-ISA-004).
	 *
	 * Only a pending account the registrant created is approved here: a
	 * pending account a clerk provisioned becomes active on its owner's first
	 * sign-in, not by a second clerk's click. `verifiedEmail` stays as the
	 * registrant left it.
	 *
	 * @param string $subjectRef The account.
	 *
	 * @return bool True when the account is now active.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-set-the-registration-policy-and-approve-registrations-req-isa-004
	 */
	public function approvePending(string $subjectRef): bool {
		$account = $this->lookup->bySubjectRef(subjectRef: $subjectRef);
		if ($account === null
			|| ($account['status'] ?? '') !== PortalAccountService::STATUS_PENDING
			|| ($account['provisionedBy'] ?? '') !== PortalAccountService::SELF_REGISTRATION
		) {
			return false;
		}

		return ($this->update)(account: $account, data: ['status' => PortalAccountService::STATUS_ACTIVE]);
	}//end approvePending()
}//end class
