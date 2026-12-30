<?php

/**
 * Portaliq Portal Account Closer
 *
 * Closes an active portal account: it becomes void with the clerk's reason
 * on the row, through the same withdraw step a client administrator uses,
 * and every live session of it is revoked.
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
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\PortalAccountService;

/**
 * Close an active portal account, with the reason on the row.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class PortalAccountCloser {
	/**
	 * Constructor.
	 *
	 * @param PortalAccountService          $accounts Reads and withdraws accounts.
	 * @param PortalSessionServiceInterface $sessions Revokes a closed account's sessions.
	 * @param PortalAccountContactLink|null $link     Unlinks the account from its contact before it is closed.
	 */
	public function __construct(
		private readonly PortalAccountService $accounts,
		private readonly PortalSessionServiceInterface $sessions,
		private readonly ?PortalAccountContactLink $link = null,
	) {
	}//end __construct()

	/**
	 * Close an active account, with the reason on the row.
	 *
	 * Only an `active` account is closed here: a pending one is withdrawn
	 * with voidPending(), and a void or removed one is already gone. The
	 * account never matches a login again; its cases stay with the
	 * organisation.
	 *
	 * @param string $subjectRef The account to close.
	 * @param string $reason     Why it is closed, kept on the row.
	 *
	 * @return array<string, mixed>|null The account as it was, or null.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function closeActive(string $subjectRef, string $reason): ?array {
		if (trim($reason) === '') {
			return null;
		}

		$account = $this->activeAccount(subjectRef: $subjectRef);
		if ($account === null) {
			return null;
		}

		// A closed account is read as absent, so unlink it first: the contact must not keep its subject.
		$this->link?->unlink(subjectRef: $subjectRef);
		if ($this->accounts->withdraw(account: $account, reason: trim($reason)) === false) {
			return null;
		}

		return $account;
	}//end closeActive()

	/**
	 * The account when it is active.
	 *
	 * @param string $subjectRef The account.
	 *
	 * @return array<string, mixed>|null The account, or null.
	 */
	private function activeAccount(string $subjectRef): ?array {
		if ($subjectRef === '') {
			return null;
		}

		$account = $this->accounts->findBySubjectRef(subjectRef: $subjectRef);
		if (($account['status'] ?? '') !== PortalAccountServiceInterface::STATUS_ACTIVE) {
			return null;
		}

		return $account;
	}//end activeAccount()

	/**
	 * Revoke every live session of a closed account.
	 *
	 * @param array<string, mixed> $account  The account as it was.
	 * @param string               $closedBy The clerk's Nextcloud user id.
	 *
	 * @return int The sessions revoked.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function revokeSessions(array $account, string $closedBy): int {
		$organisation = (string)($account['organisation'] ?? '');
		if ($organisation === '') {
			return 0;
		}

		$result = $this->sessions->revokeAllForOrganisation($organisation, $closedBy, (string)$account['subjectRef']);

		return (int)($result['revoked'] ?? 0);
	}//end revokeSessions()
}//end class
