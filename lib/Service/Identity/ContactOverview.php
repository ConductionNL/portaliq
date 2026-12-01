<?php

/**
 * Portaliq Contact Overview (own-contacts-and-invitations)
 *
 * The read side of a resident's contacts: the overview, and who they may choose.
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
 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

/**
 * The resident's contacts, and what waits for an answer.
 *
 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
 */
class ContactOverview {
	/**
	 * Constructor.
	 *
	 * @param ContactRows $rows The contact rows.
	 */
	public function __construct(
		private readonly ContactRows $rows,
	) {
	}//end __construct()

	/**
	 * The resident's contacts, and what waits for an answer.
	 *
	 * @param string $owner The resident's subject reference.
	 * @param string $organisation The tenant.
	 *
	 * @return array<string, mixed> `incoming`, `outgoing` and `contacts` lists of rows, and `counts` per role.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	public function overview(string $owner, string $organisation): array {
		$overview = ['incoming' => [], 'outgoing' => [], 'contacts' => [], 'counts' => ['all' => 0, 'begeleider' => 0, 'contact' => 0, 'organisatie' => 0]];
		foreach ($this->rows->rowsOf(owner: $owner, organisation: $organisation) as $row) {
			$overview = $this->withRow(overview: $overview, state: (string)($row['state'] ?? ''), shown: $this->rows->shown(row: $row));
		}

		return $overview;
	}//end overview()

	/**
	 * The overview with one row placed by its state.
	 *
	 * @param array<string, mixed> $overview The overview so far.
	 * @param string               $state    The row's state.
	 * @param array<string, mixed> $shown    The row as shown.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	private function withRow(array $overview, string $state, array $shown): array {
		switch ($state) {
			case 'requested':
				$overview['incoming'][] = $shown;
				break;
			case 'invited':
			case 'declined':
				$overview['outgoing'][] = $shown;
				break;
			case 'approved':
				$overview = $this->withContact(overview: $overview, shown: $shown);
				break;
			default:
				break;
		}

		return $overview;
	}//end withRow()

	/**
	 * The overview with one approved contact listed and counted.
	 *
	 * @param array<string, mixed> $overview The overview so far.
	 * @param array<string, mixed> $shown    The contact as shown.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t03
	 */
	private function withContact(array $overview, array $shown): array {
		$overview['contacts'][] = $shown;
		$overview['counts']['all']++;
		$role = $shown['role'];
		if (isset($overview['counts'][$role]) === true) {
			$overview['counts'][$role]++;
		}

		return $overview;
	}//end withContact()

	/**
	 * The approved contacts of a resident, each with the other account's
	 * reference, for choosing who takes part in a plan.
	 *
	 * @param string $owner The resident.
	 * @param string $organisation The tenant.
	 *
	 * @return array<int, array{id: string, ref: string, displayName: string, role: string, line: string}> The contacts,
	 *         with how each is shown (`role`: begeleider, contact or organisatie; `line`: the organisation or relation).
	 *
	 * @spec openspec/changes/archive/2026-11-30-shared-plans-with-a-caseworker/tasks.md#t02
	 */
	public function approvedContacts(string $owner, string $organisation): array {
		$out = [];
		foreach ($this->rows->rowsOf(owner: $owner, organisation: $organisation) as $row) {
			if ((string)($row['state'] ?? '') === 'approved' && (string)($row['contactRef'] ?? '') !== '') {
				$out[] = [
					'id' => $this->rows->idOf(row: $row),
					'ref' => (string)$row['contactRef'],
					'displayName' => (string)($row['displayName'] ?? ''),
					'role' => (string)($row['role'] ?? 'contact'),
					'line' => (string)($row['line'] ?? ''),
				];
			}
		}

		return $out;
	}//end approvedContacts()

	/**
	 * One approved contact of a resident by its own row id, or null.
	 *
	 * @param string $owner The resident.
	 * @param string $organisation The tenant.
	 * @param string $id The resident's own contact row.
	 *
	 * @return array{id: string, ref: string, displayName: string, role: string, line: string}|null The contact.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t07
	 */
	public function approvedContact(string $owner, string $organisation, string $id): ?array {
		if ($id === '') {
			return null;
		}

		foreach ($this->approvedContacts(owner: $owner, organisation: $organisation) as $contact) {
			if ($contact['id'] === $id) {
				return $contact;
			}
		}

		return null;
	}//end approvedContact()

	/**
	 * The approved contacts' references of a resident, for a message thread.
	 *
	 * @param string $owner The resident.
	 * @param string $organisation The tenant.
	 *
	 * @return array<int, string> The other accounts' subject references.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t07
	 */
	public function approvedRefs(string $owner, string $organisation): array {
		$refs = [];
		foreach ($this->rows->rowsOf(owner: $owner, organisation: $organisation) as $row) {
			if ((string)($row['state'] ?? '') === 'approved' && (string)($row['contactRef'] ?? '') !== '') {
				$refs[] = (string)$row['contactRef'];
			}
		}

		return $refs;
	}//end approvedRefs()

	/**
	 * The names a resident knows their contacts by, per the other account's
	 * reference, from every row that names one (also a removed contact, so
	 * an old conversation keeps its name).
	 *
	 * @param string $owner The resident.
	 * @param string $organisation The tenant.
	 *
	 * @return array<string, string> Name by subject reference.
	 *
	 * @spec openspec/changes/archive/2026-11-25-own-contacts-and-invitations/tasks.md#t07
	 */
	public function namesByRef(string $owner, string $organisation): array {
		$names = [];
		foreach ($this->rows->rowsOf(owner: $owner, organisation: $organisation) as $row) {
			$ref = (string)($row['contactRef'] ?? '');
			if ($ref !== '' && (string)($row['displayName'] ?? '') !== '') {
				$names[$ref] = (string)$row['displayName'];
			}
		}

		return $names;
	}//end namesByRef()
}//end class
