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
 * Changes the role of a person in the client's team.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-changes-a-role-or-withdraws-access-req-cou-004
 */
class ClientTeamService {
	public const CHANGED = 'changed';

	public const FORBIDDEN = 'forbidden';

	public const NOT_FOUND = 'not_found';

	public const LAST_ADMINISTRATOR = 'last_administrator';

	public const FAILED = 'failed';

	/**
	 * Constructor.
	 *
	 * @param ClientTeamRules      $rules    The role gate and guards.
	 * @param PortalAccountService $accounts Writes the role.
	 * @param AuditTrailService    $audit    Records the change.
	 */
	public function __construct(
		private readonly ClientTeamRules $rules,
		private readonly PortalAccountService $accounts,
		private readonly AuditTrailService $audit,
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

		$target = null;
		foreach ($team as $account) {
			if ((string)($account['subjectRef'] ?? '') === $subject) {
				$target = $account;
			}
		}

		if ($target === null) {
			return self::NOT_FOUND;
		}

		$newRole = ($newRole === ClientTeamRules::ADMINISTRATOR) ? ClientTeamRules::ADMINISTRATOR : ClientTeamRules::MEMBER;
		if ($this->rules->keepsAnAdministrator(team: $team, subject: $subject, newRole: $newRole) === false) {
			return self::LAST_ADMINISTRATOR;
		}

		$from = $this->rules->roleOf(account: $target);
		if ($this->accounts->setClientRole(account: $target, role: $newRole) === false) {
			return self::FAILED;
		}

		$this->audit->record(
			verb: 'update',
			subjectRef: (string)($actor['subjectRef'] ?? ''),
			organisation: $organisation,
			register: 'portaliq',
			schema: 'portalAccount',
			id: $subject,
			detail: ['clientRole.from' => $from, 'clientRole.to' => $newRole]
		);

		return self::CHANGED;
	}//end changeRole()
}//end ClientTeamService
