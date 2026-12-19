<?php

/**
 * Portaliq Portal Account Closer
 *
 * Closes an active portal account: it becomes void with the clerk's reason on
 * the row, through the same withdraw step a client administrator uses.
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
	 * @param PortalAccountService $accounts Reads and withdraws accounts.
	 */
	public function __construct(
		private readonly PortalAccountService $accounts,
	) {
	}//end __construct()

	/**
	 * Close an active account, with the reason on the row.
	 *
	 * Only an `active` account is closed here: a pending one is withdrawn
	 * with voidPending(), and a void or removed one is already gone. The
	 * account never matches a login again; its cases stay with the
	 * organisation. The caller revokes its live sessions.
	 *
	 * @param string $subjectRef The account to close.
	 * @param string $reason     Why it is closed, kept on the row.
	 *
	 * @return array<string, mixed>|null The account as it was, or null when it
	 *                                   is not active or nothing was saved.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function closeActive(string $subjectRef, string $reason): ?array {
		$reason = trim($reason);
		if ($subjectRef === '' || $reason === '') {
			return null;
		}

		$account = $this->accounts->findBySubjectRef(subjectRef: $subjectRef);
		if ($account === null || ($account['status'] ?? '') !== PortalAccountServiceInterface::STATUS_ACTIVE) {
			return null;
		}

		if ($this->accounts->withdraw(account: $account, reason: $reason) === false) {
			return null;
		}

		return $account;
	}//end closeActive()
}//end class
