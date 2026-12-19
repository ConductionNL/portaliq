<?php

/**
 * Portaliq Account Closer
 *
 * Closes an active portal account and signs it out everywhere: the two
 * effects of a staff close (REQ-ISA-012), without the request around them.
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
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;

/**
 * Close an account and end its sessions.
 *
 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
 */
class AccountCloser {

	/**
	 * Constructor.
	 *
	 * @param PortalAccountServiceInterface      $accounts Closes the account.
	 * @param PortalSessionServiceInterface|null $sessions Revokes the live sessions of a closed account.
	 */
	public function __construct(
		private readonly PortalAccountServiceInterface $accounts,
		private readonly ?PortalSessionServiceInterface $sessions = null,
	) {
	}//end __construct()

	/**
	 * Close an active account with the reason on the row.
	 *
	 * @param string $subjectRef The account to close.
	 * @param string $reason     Why it is closed.
	 *
	 * @return array<string, mixed>|null The account as it was, or null when it was not active.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function close(string $subjectRef, string $reason): ?array {
		return $this->accounts->closeActive(subjectRef: $subjectRef, reason: $reason);
	}//end close()

	/**
	 * Revoke every live session of a closed account.
	 *
	 * @param array<string, mixed> $closed The account as it was.
	 * @param string               $byUid  The staff user who closed it.
	 *
	 * @return int How many sessions were revoked.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-close-an-active-account-with-a-reason-req-isa-012
	 */
	public function signOut(array $closed, string $byUid): int {
		$organisation = (string)($closed['organisation'] ?? '');
		if ($this->sessions === null || $organisation === '') {
			return 0;
		}

		$result = $this->sessions->revokeAllForOrganisation($organisation, $byUid, (string)($closed['subjectRef'] ?? ''));
		return (int)($result['revoked'] ?? 0);
	}//end signOut()
}//end class
