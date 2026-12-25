<?php

/**
 * Client Team Rules
 *
 * The three decisions the client administrator's team page makes before it
 * writes: may this person manage people at all, is a seat free for an
 * invitation, and may this role change or withdrawal go through. Pure rules
 * over plain arrays; the callers read the accounts and write the audit trail.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-only-a-client-administrator-manages-people-req-cou-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Role gate, seat check and last-administrator guard of the client team.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-only-a-client-administrator-manages-people-req-cou-001
 */
class ClientTeamRules {
	public const ADMINISTRATOR = 'administrator';

	public const MEMBER = 'member';

	/**
	 * Whether the acting account may manage the team of the organisation it
	 * acts for: it must carry the administrator role and belong to that
	 * organisation. An absent role reads as member.
	 *
	 * @param array<string, mixed> $actor        The acting portal account.
	 * @param string               $organisation The organisation acted for.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-only-a-client-administrator-manages-people-req-cou-001
	 */
	public function mayManage(array $actor, string $organisation): bool {
		if ($organisation === '') {
			return false;
		}

		if ((string)($actor['clientOrganisation'] ?? '') !== $organisation) {
			return false;
		}

		return $this->roleOf(account: $actor) === self::ADMINISTRATOR;
	}//end mayManage()

	/**
	 * The role of an account; anything but administrator reads as member.
	 *
	 * @param array<string, mixed> $account The portal account.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-only-a-client-administrator-manages-people-req-cou-001
	 */
	public function roleOf(array $account): string {
		if (($account['clientRole'] ?? '') === self::ADMINISTRATOR) {
			return self::ADMINISTRATOR;
		}

		return self::MEMBER;
	}//end roleOf()

	/**
	 * Whether a seat is free: people who have access or an open invitation
	 * count against the seats; a limit below 1 means no seats are available.
	 *
	 * @param int $inUse The seats in use, invited people included.
	 * @param int $limit The seats available.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-colleague-req-cou-003
	 */
	public function seatIsFree(int $inUse, int $limit): bool {
		return $limit > 0 && $inUse < $limit;
	}//end seatIsFree()

	/**
	 * Whether changing a person's role (or withdrawing them, newRole null)
	 * would leave the organisation without an administrator.
	 *
	 * @param list<array<string, mixed>> $team    The accounts of the organisation with access.
	 * @param string                     $subject The subjectRef of the person changed.
	 * @param string|null                $newRole The new role, null to withdraw access.
	 *
	 * @return bool True when the change leaves at least one administrator.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
	 */
	public function keepsAnAdministrator(array $team, string $subject, ?string $newRole): bool {
		foreach ($team as $account) {
			if ((string)($account['subjectRef'] ?? '') === $subject) {
				if ($newRole === self::ADMINISTRATOR) {
					return true;
				}

				continue;
			}

			if ($this->roleOf(account: $account) === self::ADMINISTRATOR) {
				return true;
			}
		}

		return $newRole === self::ADMINISTRATOR;
	}//end keepsAnAdministrator()

	/**
	 * The team as the team page shows it: name, e-mail address, role and last activity per
	 * person, and the seats in use against the seats available (null when
	 * the contract's seat limit is not known). Open invitations count against
	 * the seats, as they do at invite time. The visitor's own row carries
	 * `self` true, so the page marks it "Dat ben jij" (board conduction/PtTeam).
	 *
	 * @param list<array<string, mixed>> $team     The accounts of the organisation with access.
	 * @param int|null                   $limit    The seats available, null when unknown.
	 * @param int                        $invited  The open invitations of the organisation.
	 * @param string                     $actorRef The subject reference of the visitor, '' when unknown.
	 *
	 * @return array{
	 *     people: list<array{subjectRef: string, name: string, email: string, role: string, lastActive: string, self: bool}>,
	 *     seats: array{inUse: int, invited: int, limit: int|null}
	 * }
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
	 */
	public function teamView(array $team, ?int $limit, int $invited=0, string $actorRef=''): array {
		$people = [];
		foreach ($team as $account) {
			$subjectRef = (string)($account['subjectRef'] ?? '');
			$people[]   = [
				'subjectRef' => $subjectRef,
				'name'       => (string)($account['displayName'] ?? ''),
				'email'      => (string)($account['email'] ?? ''),
				'role'       => $this->roleOf(account: $account),
				'lastActive' => (string)($account['lastLoginAt'] ?? ''),
				'self'       => ($actorRef !== '' && $subjectRef === $actorRef),
			];
		}

		$invited = max(0, $invited);

		return ['people' => $people, 'seats' => ['inUse' => (count($people) + $invited), 'invited' => $invited, 'limit' => $limit]];
	}//end teamView()
}//end class
