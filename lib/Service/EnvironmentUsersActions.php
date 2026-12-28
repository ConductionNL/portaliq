<?php

/**
 * Portaliq Environment Users Actions
 *
 * The changes a client administrator makes to the users of their environment:
 * revoking licences (the files stay) and inviting a guest from another
 * organisation. Each one checks the administrator role on the server first,
 * goes through the platform API broker, and leaves an audit entry.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-manages-licences-roles-storage-and-groups-req-cou-008
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Licence revoke and guest invite on a client environment, administrator only, audited.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-manages-licences-roles-storage-and-groups-req-cou-008
 */
class EnvironmentUsersActions {
	public const DONE = 'done';

	public const FORBIDDEN = 'forbidden';

	public const INVALID = 'invalid';

	public const FAILED = 'failed';

	/**
	 * Constructor.
	 *
	 * @param ClientTeamRules        $rules  The administrator gate.
	 * @param EnvironmentUsersBroker $broker Sends the change through the platform API broker.
	 * @param AuditTrailService      $audit  Records each change.
	 */
	public function __construct(
		private readonly ClientTeamRules $rules,
		private readonly EnvironmentUsersBroker $broker,
		private readonly AuditTrailService $audit,
	) {
	}//end __construct()

	/**
	 * Whether the actor is a client administrator of the organisation; the gate of every page call.
	 *
	 * @param array<string, mixed> $actor        The acting portal account.
	 * @param string               $organisation The client organisation acted for.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-only-a-client-administrator-manages-people-req-cou-001
	 */
	public function mayManage(array $actor, string $organisation): bool {
		return $this->rules->mayManage(actor: $actor, organisation: $organisation);
	}//end mayManage()

	/**
	 * Revoke the licence of each user; their files stay. Says how many lost it and what
	 * the next month counts.
	 *
	 * @param array<string, mixed> $actor        The acting portal account.
	 * @param string               $organisation The client organisation acted for.
	 * @param string               $environment  The environment's name.
	 * @param list<string>         $userIds      The users whose licence goes.
	 * @param int                  $licensed     The licences in use before the revoke.
	 *
	 * @return array{result: string, revoked: list<string>, nextMonth: int}
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-manages-licences-roles-storage-and-groups-req-cou-008
	 */
	public function revokeLicences(array $actor, string $organisation, string $environment, array $userIds, int $licensed): array {
		if ($this->rules->mayManage(actor: $actor, organisation: $organisation) === false) {
			return ['result' => self::FORBIDDEN, 'revoked' => [], 'nextMonth' => $licensed];
		}

		$revoked = [];
		foreach (array_unique($userIds) as $userId) {
			$path = '/users/' . rawurlencode($userId) . '/licence';
			if ($this->broker->write(environment: $environment, path: $path, payload: ['licensed' => false, 'keepFiles' => true]) === true) {
				$revoked[] = $userId;
				$detail    = ['environment' => $environment, 'licence' => 'revoked', 'filesKept' => true];
				$this->record(actor: $actor, organisation: $organisation, id: $userId, detail: $detail);
			}
		}

		$result = self::DONE;
		if (count($revoked) < count(array_unique($userIds))) {
			$result = self::FAILED;
		}

		return ['result' => $result, 'revoked' => $revoked, 'nextMonth' => max(0, $licensed - count($revoked))];
	}//end revokeLicences()

	/**
	 * Invite a guest from another organisation; the guest's sign-in asks for a second step.
	 *
	 * @param array<string, mixed> $actor        The acting portal account.
	 * @param string               $organisation The client organisation acted for.
	 * @param string               $environment  The environment's name.
	 * @param string               $email        The guest's address.
	 * @param string               $name         The guest's display name.
	 *
	 * @return string One of DONE, FORBIDDEN, INVALID or FAILED.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-invites-a-user-or-a-guest-to-the-environment-req-cou-009
	 */
	public function inviteGuest(array $actor, string $organisation, string $environment, string $email, string $name): string {
		if ($this->rules->mayManage(actor: $actor, organisation: $organisation) === false) {
			return self::FORBIDDEN;
		}

		if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
			return self::INVALID;
		}

		$payload = ['email' => $email, 'displayName' => trim($name), 'secondFactor' => true];
		if ($this->broker->write(environment: $environment, path: '/guests', payload: $payload) === false) {
			return self::FAILED;
		}

		$detail = ['environment' => $environment, 'guest' => 'invited', 'secondFactor' => true];
		$this->record(actor: $actor, organisation: $organisation, id: $email, detail: $detail);
		return self::DONE;
	}//end inviteGuest()

	/**
	 * One audit entry for one change to an environment user.
	 *
	 * @param array<string, mixed> $actor        The acting portal account.
	 * @param string               $organisation The client organisation.
	 * @param string               $id           The user or guest changed.
	 * @param array<string, mixed> $detail       What changed.
	 *
	 * @return void
	 */
	private function record(array $actor, string $organisation, string $id, array $detail): void {
		$this->audit->record(
			verb: 'update',
			subjectRef: (string) ($actor['subjectRef'] ?? ''),
			organisation: $organisation,
			register: 'portaliq',
			schema: 'environmentUser',
			id: $id,
			detail: $detail
		);
	}//end record()
}//end class
