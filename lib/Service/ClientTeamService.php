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
		$target = $this->gate(actor: $actor, organisation: $organisation, team: $team, subject: $subject);
		if (is_string($target) === true) {
			return $target;
		}

		return $this->setRoleOf(context: ['actor' => $actor, 'organisation' => $organisation, 'team' => $team, 'subject' => $subject], target: $target, newRole: $this->clientRole(role: $newRole));
	}//end changeRole()

	/**
	 * Set the new role on a member, unless that leaves the organisation without an administrator.
	 *
	 * @param array{actor: array<string, mixed>, organisation: string, team: list<array<string, mixed>>, subject: string} $context The acting account, the organisation, its team and the subjectRef changed.
	 * @param array<string, mixed> $target  The account whose role changes.
	 * @param string               $newRole The new role, already one of the two roles.
	 *
	 * @return string LAST_ADMINISTRATOR, FAILED or CHANGED.
	 */
	private function setRoleOf(array $context, array $target, string $newRole): string {
		if ($this->rules->keepsAnAdministrator(team: $context['team'], subject: $context['subject'], newRole: $newRole) === false) {
			return self::LAST_ADMINISTRATOR;
		}

		$from = $this->rules->roleOf(account: $target);
		if ($this->roster->setRole(account: $target, role: $newRole) === false) {
			return self::FAILED;
		}

		$detail = ['clientRole.from' => $from, 'clientRole.to' => $newRole];
		$this->auditAccount(verb: 'update', context: $context, id: $context['subject'], detail: $detail);

		return self::CHANGED;
	}//end setRoleOf()

	/**
	 * The role a person can hold: administrator, else member.
	 *
	 * @param string $role The role asked for.
	 *
	 * @return string One of the two roles.
	 */
	private function clientRole(string $role): string {
		if ($role === ClientTeamRules::ADMINISTRATOR) {
			return ClientTeamRules::ADMINISTRATOR;
		}

		return ClientTeamRules::MEMBER;
	}//end clientRole()

	/**
	 * The team member to act on, or the reason the actor may not: FORBIDDEN or NOT_FOUND.
	 *
	 * @param array<string, mixed>       $actor        The acting portal account.
	 * @param string                     $organisation The client organisation acted for.
	 * @param list<array<string, mixed>> $team         The accounts of the organisation with access.
	 * @param string                     $subject      The subjectRef of the person acted on.
	 *
	 * @return array<string, mixed>|string The member, or the refusal constant.
	 */
	private function gate(array $actor, string $organisation, array $team, string $subject): array|string {
		if ($this->rules->mayManage(actor: $actor, organisation: $organisation) === false) {
			return self::FORBIDDEN;
		}

		return ($this->memberOf(team: $team, subject: $subject) ?? self::NOT_FOUND);
	}//end gate()

	/**
	 * Record a change to a portal account in the audit trail.
	 *
	 * @param string $verb    The audit verb.
	 * @param array{actor: array<string, mixed>, organisation: string} $context The acting account and the organisation acted for.
	 * @param string $id      The subjectRef of the account changed.
	 * @param array<string, string> $detail What changed.
	 *
	 * @return void
	 */
	private function auditAccount(string $verb, array $context, string $id, array $detail): void {
		$this->audit->record(
			verb: $verb,
			fact: [
				'subjectRef' => (string)($context['actor']['subjectRef'] ?? ''),
				'organisation' => $context['organisation'],
				'register' => 'portaliq',
				'schema' => 'portalAccount',
				'id' => $id,
				'detail' => $detail,
			],
		);
	}//end auditAccount()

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
		$target = $this->gate(actor: $actor, organisation: $organisation, team: $team, subject: $subject);
		if (is_string($target) === true) {
			return $target;
		}

		return $this->withdrawAccount(context: ['actor' => $actor, 'organisation' => $organisation, 'team' => $team, 'subject' => $subject], target: $target, tenant: $tenant);
	}//end withdraw()

	/**
	 * Withdraw the account and end its portal sessions, unless it is the last administrator.
	 *
	 * @param array{actor: array<string, mixed>, organisation: string, team: list<array<string, mixed>>, subject: string} $context The acting account, the organisation, its team and the subjectRef withdrawn.
	 * @param array<string, mixed> $target The account withdrawn.
	 * @param string               $tenant The portal tenant the sessions belong to.
	 *
	 * @return string LAST_ADMINISTRATOR, FAILED or CHANGED.
	 */
	private function withdrawAccount(array $context, array $target, string $tenant): string {
		if ($this->rules->keepsAnAdministrator(team: $context['team'], subject: $context['subject'], newRole: null) === false) {
			return self::LAST_ADMINISTRATOR;
		}

		$actorRef = (string)($context['actor']['subjectRef'] ?? '');
		if ($this->accounts->withdraw(account: $target, reason: 'withdrawn by client administrator ' . $actorRef) === false) {
			return self::FAILED;
		}

		$this->sessions->revokeAll(organisation: $tenant, admin: $actorRef, subjectRef: $context['subject']);
		$this->auditAccount(verb: 'update', context: $context, id: $context['subject'], detail: ['status.from' => 'active', 'status.to' => 'void']);

		return self::CHANGED;
	}//end withdrawAccount()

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
		$may = $this->mayInvite(actor: $actor, organisation: $invitation['organisation'], seatsInUse: $invitation['seatsInUse'], seatLimit: $invitation['seatLimit']);
		if ($may !== self::MAY_INVITE) {
			return ['result' => $may, 'subjectRef' => ''];
		}

		$subjectRef = $this->invitedRef(actor: $actor, invitation: $invitation);
		if ($subjectRef === null) {
			return ['result' => self::FAILED, 'subjectRef' => ''];
		}

		$detail = ['invited' => 'true', 'clientRole.to' => $this->clientRole(role: $invitation['role'])];
		$this->auditAccount(verb: 'create', context: ['actor' => $actor, 'organisation' => $invitation['organisation']], id: $subjectRef, detail: $detail);

		return ['result' => self::INVITED, 'subjectRef' => $subjectRef];
	}//end invite()

	/**
	 * Create the waiting account for an invitation.
	 *
	 * @param array<string, mixed> $actor The acting portal account.
	 * @param array{organisation: string, tenant: string, email: string, role: string, seatsInUse: int, seatLimit: int} $invitation What to invite for.
	 *
	 * @return string|null The new subjectRef, or null when the account could not be created.
	 */
	private function invitedRef(array $actor, array $invitation): ?string {
		return $this->roster->invite(
			email: trim($invitation['email']),
			organisation: $invitation['tenant'],
			clientOrganisation: $invitation['organisation'],
			role: $invitation['role'],
			invitedBy: (string)($actor['subjectRef'] ?? '')
		);
	}//end invitedRef()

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
