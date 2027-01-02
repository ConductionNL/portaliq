<?php

/**
 * Client Team Service
 *
 * The client administrator's role change: the role gate, the last-administrator
 * guard, the write and the audit entry, in that order. The team is read by the
 * caller and passed in; this class decides and writes.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Changes the role of a person in the client's team, or withdraws their access.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
 */
class ClientTeamService {
	public const CHANGED = 'changed';

	public const FORBIDDEN = 'forbidden';

	public const NOT_FOUND = 'not_found';

	public const LAST_ADMINISTRATOR = 'last_administrator';

	public const FAILED = 'failed';

	public const NO_SEAT = 'no_seat';

	public const MAY_INVITE = 'may_invite';

	public const INVITED = 'invited';

	/**
	 * Constructor.
	 *
	 * @param ClientTeamRules      $rules    The role gate and guards.
	 * @param PortalAccountService $accounts Withdraws an account.
	 * @param ClientTeamAccounts   $roster   Writes the role and the invitation.
	 * @param AuditTrailService    $audit    Records the change.
	 * @param PortalSessionRevoker $sessions Ends a withdrawn person's sessions.
	 */
	public function __construct(
		private readonly ClientTeamRules $rules,
		private readonly PortalAccountService $accounts,
		private readonly ClientTeamAccounts $roster,
		private readonly AuditTrailService $audit,
		private readonly PortalSessionRevoker $sessions,
	) {
	}//end __construct()

	/**
	 * Change one person's role.
	 *
	 * @param array<string, mixed>       $actor        The acting portal account.
	 * @param string                     $organisation The organisation acted for.
	 * @param list<array<string, mixed>> $team         The accounts of the organisation with access.
	 * @param string                     $subject      The subjectRef of the person changed.
	 * @param string                     $newRole      The new role.
	 *
	 * @return string One of the class constants.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
	 */
	public function changeRole(array $actor, string $organisation, array $team, string $subject, string $newRole): string {
		if ($this->rules->mayManage(actor: $actor, organisation: $organisation) === false) {
			return self::FORBIDDEN;
		}

		$target = $this->memberOf(team: $team, subject: $subject);
		if ($target === null) {
			return self::NOT_FOUND;
		}

		if ($newRole !== ClientTeamRules::ADMINISTRATOR) {
			$newRole = ClientTeamRules::MEMBER;
		}

		if ($this->rules->keepsAnAdministrator(team: $team, subject: $subject, newRole: $newRole) === false) {
			return self::LAST_ADMINISTRATOR;
		}

		$from = $this->rules->roleOf(account: $target);
		if ($this->roster->setRole(account: $target, role: $newRole) === false) {
			return self::FAILED;
		}

		$this->audit->record(
			verb: 'update',
			fact: [
				'subjectRef' => (string)($actor['subjectRef'] ?? ''),
				'organisation' => $organisation,
				'register' => 'portaliq',
				'schema' => 'portalAccount',
				'id' => $subject,
				'detail' => ['clientRole.from' => $from, 'clientRole.to' => $newRole],
			],
		);

		return self::CHANGED;
	}//end changeRole()

	/**
	 * Withdraw one person's access: the account is withdrawn and its portal sessions end.
	 *
	 * @param array<string, mixed>       $actor        The acting portal account.
	 * @param string                     $organisation The client organisation acted for.
	 * @param list<array<string, mixed>> $team         The accounts of the organisation with access.
	 * @param string                     $subject      The subjectRef of the person withdrawn.
	 * @param string                     $tenant       The portal tenant the sessions belong to.
	 *
	 * @return string One of the class constants.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
	 */
	public function withdraw(array $actor, string $organisation, array $team, string $subject, string $tenant): string {
		if ($this->rules->mayManage(actor: $actor, organisation: $organisation) === false) {
			return self::FORBIDDEN;
		}

		$target = $this->memberOf(team: $team, subject: $subject);
		if ($target === null) {
			return self::NOT_FOUND;
		}

		if ($this->rules->keepsAnAdministrator(team: $team, subject: $subject, newRole: null) === false) {
			return self::LAST_ADMINISTRATOR;
		}

		$actorRef = (string)($actor['subjectRef'] ?? '');
		if ($this->accounts->withdraw(account: $target, reason: 'withdrawn by client administrator ' . $actorRef) === false) {
			return self::FAILED;
		}

		$this->sessions->revokeAll(organisation: $tenant, admin: $actorRef, subjectRef: $subject);
		$this->audit->record(
			verb: 'update',
			fact: [
				'subjectRef' => $actorRef,
				'organisation' => $organisation,
				'register' => 'portaliq',
				'schema' => 'portalAccount',
				'id' => $subject,
				'detail' => ['status.from' => 'active', 'status.to' => 'void'],
			],
		);

		return self::CHANGED;
	}//end withdraw()

	/**
	 * Whether the actor may invite a colleague now: the role gate, then the seat check.
	 * Seats in use count people with access plus open invitations; the limit is read by
	 * the caller from the client's subscription. Sending the invitation is the caller's step.
	 *
	 * @param array<string, mixed> $actor        The acting portal account.
	 * @param string               $organisation The client organisation acted for.
	 * @param int                  $seatsInUse   People with access plus open invitations.
	 * @param int                  $seatLimit    The seats the subscription allows.
	 *
	 * @return string MAY_INVITE, FORBIDDEN or NO_SEAT.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	public function mayInvite(array $actor, string $organisation, int $seatsInUse, int $seatLimit): string {
		if ($this->rules->mayManage(actor: $actor, organisation: $organisation) === false) {
			return self::FORBIDDEN;
		}

		if ($this->rules->seatIsFree(inUse: $seatsInUse, limit: $seatLimit) === false) {
			return self::NO_SEAT;
		}

		return self::MAY_INVITE;
	}//end mayInvite()

	/**
	 * Invite a colleague: the role gate, the seat check, then the waiting account.
	 * Sending the one-time secret by mail is the caller's next step, through the
	 * existing invitation flow, with the subjectRef returned here.
	 *
	 * @param array<string, mixed> $actor      The acting portal account.
	 * @param array{organisation: string, tenant: string, email: string, role: string, seatsInUse: int, seatLimit: int} $invitation What to invite for:
	 *        the client organisation acted for, the portal tenant, the colleague's address, the role the colleague gets,
	 *        the people with access plus open invitations, and the seats the subscription allows.
	 *
	 * @return array{result: string, subjectRef: string} INVITED with the new subjectRef, else the refusal and ''.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	public function invite(array $actor, array $invitation): array {
		$organisation = $invitation['organisation'];
		$tenant       = $invitation['tenant'];
		$email        = $invitation['email'];
		$role         = $invitation['role'];
		$seatsInUse   = $invitation['seatsInUse'];
		$seatLimit    = $invitation['seatLimit'];

		$may = $this->mayInvite(actor: $actor, organisation: $organisation, seatsInUse: $seatsInUse, seatLimit: $seatLimit);
		if ($may !== self::MAY_INVITE) {
			return ['result' => $may, 'subjectRef' => ''];
		}

		$actorRef   = (string)($actor['subjectRef'] ?? '');
		$newRole    = ClientTeamRules::MEMBER;
		if ($role === ClientTeamRules::ADMINISTRATOR) {
			$newRole = ClientTeamRules::ADMINISTRATOR;
		}

		$subjectRef = $this->roster->invite(
			email: trim($email),
			organisation: $tenant,
			clientOrganisation: $organisation,
			role: $role,
			invitedBy: $actorRef
		);
		if ($subjectRef === null) {
			return ['result' => self::FAILED, 'subjectRef' => ''];
		}

		$this->audit->record(
			verb: 'create',
			fact: [
				'subjectRef' => $actorRef,
				'organisation' => $organisation,
				'register' => 'portaliq',
				'schema' => 'portalAccount',
				'id' => $subjectRef,
				'detail' => ['invited' => 'true', 'clientRole.to' => $newRole],
			],
		);

		return ['result' => self::INVITED, 'subjectRef' => $subjectRef];
	}//end invite()

	/**
	 * The team member with this subjectRef, or null.
	 *
	 * @param list<array<string, mixed>> $team    The team.
	 * @param string                     $subject The subjectRef.
	 *
	 * @return array<string, mixed>|null
	 */
	private function memberOf(array $team, string $subject): ?array {
		foreach ($team as $account) {
			if ((string)($account['subjectRef'] ?? '') === $subject) {
				return $account;
			}
		}

		return null;
	}//end memberOf()
}//end ClientTeamService
