<?php

/**
 * Portaliq Client Team Accounts
 *
 * The account reads and writes of a client organisation's team: who is on it,
 * how many invitations are open, and a colleague's role and invitation.
 * Split from {@see PortalAccountService}, which keeps the login and
 * provisioning of an account.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Service\Identity\PortalAccountLookup;

/**
 * Reads and writes the team accounts of a client organisation.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */
class ClientTeamAccounts {
	/**
	 * Constructor.
	 *
	 * @param PortalAccountService $accounts Provisions and finds the account rows.
	 * @param PortalAccountLookup  $lookup   Reads the team and the open invitations.
	 * @param PortalObjectWriter   $writer   Writes the role onto an account row.
	 */
	public function __construct(
		private readonly PortalAccountService $accounts,
		private readonly PortalAccountLookup $lookup,
		private readonly PortalObjectWriter $writer,
	) {
	}//end __construct()

	/**
	 * The accounts of one client organisation with access to the portal.
	 *
	 * @param string $clientOrganisation The client organisation.
	 * @param string $organisation       The portal tenant.
	 *
	 * @return list<array<string, mixed>>
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	public function team(string $clientOrganisation, string $organisation): array {
		return $this->lookup->byClientOrganisation(clientOrganisation: $clientOrganisation, organisation: $organisation);
	}//end team()

	/**
	 * The open invitations of one client organisation.
	 *
	 * @param string $clientOrganisation The client organisation.
	 * @param string $organisation       The portal tenant.
	 *
	 * @return int
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	public function openInvitations(string $clientOrganisation, string $organisation): int {
		return $this->lookup->openInvitations(clientOrganisation: $clientOrganisation, organisation: $organisation);
	}//end openInvitations()

	/**
	 * Provision the waiting account of a colleague a client administrator invites:
	 * pending, no identity yet, in the client organisation with the chosen role.
	 *
	 * @param string $email              The colleague's address.
	 * @param string $organisation       The portal tenant.
	 * @param string $clientOrganisation The client organisation the colleague joins.
	 * @param string $role               administrator or member.
	 * @param string $invitedBy          The subjectRef of the inviting administrator.
	 *
	 * @return string|null The subjectRef of the waiting account, or null when it was refused or failed.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	public function invite(string $email, string $organisation, string $clientOrganisation, string $role, string $invitedBy): ?string {
		$provisioned = $this->accounts->provision(
			run: new AccountProvisionRun(audience: 'client', organisation: $organisation, email: $email, provisionedBy: 'portaliq')
		);
		if ($provisioned === null || $provisioned['isNew'] === false) {
			return null;
		}

		$account = $this->accounts->findBySubjectRef(subjectRef: $provisioned['subjectRef']);
		if ($account === null) {
			return null;
		}

		$clientRole = 'member';
		if ($role === 'administrator') {
			$clientRole = 'administrator';
		}

		$data = ['clientOrganisation' => $clientOrganisation, 'clientRole' => $clientRole, 'invitedBy' => $invitedBy];
		if ($this->update(account: $account, data: $data) === false) {
			return null;
		}

		return $provisioned['subjectRef'];
	}//end invite()

	/**
	 * Write the client role of an account (administrator or member).
	 *
	 * @param array<string, mixed> $account The account to write on.
	 * @param string               $role    The role; anything but administrator is stored as member.
	 *
	 * @return bool True when the account holds the role as asked.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	public function setRole(array $account, string $role): bool {
		if ($role !== 'administrator') {
			$role = 'member';
		}

		if (($account['clientRole'] ?? '') === $role) {
			return true;
		}

		return $this->update(account: $account, data: ['clientRole' => $role]);
	}//end setRole()

	/**
	 * Write `$data` onto an account row already located by this service.
	 *
	 * Internal, privileged update: an empty scopeField/subjectRef/organisation
	 * skips the writer's ownership re-check, as in PortalAccountService.
	 *
	 * @param array<string, mixed> $account The account row.
	 * @param array<string, mixed> $data    The fields to write.
	 *
	 * @return bool False when the row has no identifier or the write failed.
	 */
	private function update(array $account, array $data): bool {
		$uuid = $this->lookup->identifierOf(row: $account);
		if ($uuid === null) {
			return false;
		}

		return $this->writer->updateObject(
			register: PortalAccountService::REGISTER,
			schema: PortalAccountService::SCHEMA,
			scopeField: '',
			subjectRef: '',
			organisation: '',
			id: $uuid,
			data: $data
		) !== null;
	}//end update()
}//end class
