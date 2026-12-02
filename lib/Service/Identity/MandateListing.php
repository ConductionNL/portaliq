<?php

/**
 * Portaliq Mandate Listing (site-mandates-the-represented-manage)
 *
 * Lists the mandates given on a party's behalf and the ones a session holds.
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
 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/specs/portal-mandates/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use DateTimeImmutable;

/**
 * The read side of the mandates: given on a party's behalf, and held.
 *
 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/specs/portal-mandates/spec.md
 */
class MandateListing {
	/**
	 * Constructor.
	 *
	 * @param MandateStore        $store    The mandate and invitation rows.
	 * @param MandateParties      $parties  Who holds and who is represented.
	 * @param MandateDays         $days     Whether an end has passed.
	 * @param PortalAccountLookup $accounts The accounts that hold or accepted a mandate.
	 */
	public function __construct(
		private readonly MandateStore $store,
		private readonly MandateParties $parties,
		private readonly MandateDays $days,
		private readonly PortalAccountLookup $accounts,
	) {
	}//end __construct()

	/**
	 * Every mandate and open invitation given on this party's behalf.
	 *
	 * @param string                 $party        The session's party.
	 * @param string                 $organisation The tenant.
	 * @param DateTimeImmutable|null $now          The moment.
	 *
	 * @return array<int, array<string, mixed>> `{kind, id, label, caseTypes, expiresAt, state, email|holder}`;
	 *         a mandate also carries the `name` and `email` of its account.
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/specs/portal-mandates/spec.md#requirement-the-represented-party-must-see-who-may-act-for-it-req-smr-002
	 */
	public function given(string $party, string $organisation, ?DateTimeImmutable $now = null): array {
		$moment = ($now ?? new DateTimeImmutable());

		return array_merge(
			$this->givenMandates(party: $party, organisation: $organisation, moment: $moment),
			$this->openInvitations(party: $party, organisation: $organisation)
		);
	}//end given()

	/**
	 * The mandates given on this party's behalf that are not revoked.
	 *
	 * @param string            $party        The session's party.
	 * @param string            $organisation The tenant.
	 * @param DateTimeImmutable $moment       The moment.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function givenMandates(string $party, string $organisation, DateTimeImmutable $moment): array {
		$out = [];
		foreach ($this->store->rows(schema: MandateStore::MANDATES, organisation: $organisation) as $row) {
			if ($this->parties->typed(value: (string)($row['onBehalfOf'] ?? '')) !== $party || ($row['status'] ?? 'active') === 'revoked') {
				continue;
			}

			$out[] = $this->givenMandate(row: $row, moment: $moment);
		}

		return $out;
	}//end givenMandates()

	/**
	 * One given mandate, with the name and email of its account.
	 *
	 * @param array<string, mixed> $row    The mandate.
	 * @param DateTimeImmutable    $moment The moment.
	 *
	 * @return array<string, mixed>
	 */
	private function givenMandate(array $row, DateTimeImmutable $moment): array {
		$mandateState = 'active';
		if ($this->days->expired(value: (string)($row['expiresAt'] ?? ''), now: $moment) === true) {
			$mandateState = 'expired';
		}

		return [
			'kind' => 'mandate',
			'id' => $this->store->idOf(row: $row),
			'holder' => $this->parties->holderOf(row: $row),
			'label' => (string)($row['label'] ?? ''),
			'caseTypes' => array_values((array)($row['caseTypes'] ?? [])),
			'expiresAt' => (string)($row['expiresAt'] ?? ''),
			'state' => $mandateState,
		] + $this->named(row: $row);
	}//end givenMandate()

	/**
	 * The invitations on this party's behalf that are still open.
	 *
	 * @param string $party        The session's party.
	 * @param string $organisation The tenant.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function openInvitations(string $party, string $organisation): array {
		$out = [];
		foreach ($this->store->rows(schema: MandateStore::INVITATIONS, organisation: $organisation) as $row) {
			$state = (string)($row['state'] ?? 'sent');
			if ($this->parties->typed(value: (string)($row['onBehalfOf'] ?? '')) !== $party || in_array($state, ['sent', 'opened'], true) === false) {
				continue;
			}

			$out[] = $this->openInvitation(row: $row);
		}

		return $out;
	}//end openInvitations()

	/**
	 * One open invitation, in the listing's shape.
	 *
	 * @param array<string, mixed> $row The invitation.
	 *
	 * @return array<string, mixed>
	 */
	private function openInvitation(array $row): array {
		$terms = (array)($row['mandate'] ?? []);
		return [
			'kind' => 'invitation',
			'id' => $this->store->idOf(row: $row),
			'email' => (string)($row['email'] ?? ''),
			'label' => (string)($terms['label'] ?? ''),
			'caseTypes' => array_values((array)($terms['caseTypes'] ?? [])),
			'expiresAt' => (string)($terms['expiresAt'] ?? ''),
			'state' => 'pending',
		];
	}//end openInvitation()

	/**
	 * The mandates the session holds, in the shape "Uw machtiging" shows.
	 *
	 * @param array<int, string>     $holders      The parties the session carries.
	 * @param string                 $organisation The tenant.
	 * @param DateTimeImmutable|null $now          The moment.
	 *
	 * @return array<int, array<string, mixed>> `{id, label, onBehalfOf, caseTypes, expiresAt, givenBy, grantedAt, reach}`;
	 *         `givenBy` is `party` when the represented party gave it through an
	 *         invitation, else `organisation` (recorded by the portal's organisation).
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/specs/portal-mandates/spec.md#requirement-either-side-must-be-able-to-end-a-mandate-req-smr-004
	 */
	public function held(array $holders, string $organisation, ?DateTimeImmutable $now = null): array {
		$moment = ($now ?? new DateTimeImmutable());
		$out    = [];
		foreach ($this->store->rows(schema: MandateStore::MANDATES, organisation: $organisation) as $row) {
			if ($this->isNotHeld(row: $row, holders: $holders, moment: $moment) === true) {
				continue;
			}

			$out[] = $this->heldMandate(row: $row);
		}

		return $out;
	}//end held()

	/**
	 * How far down the party tree a mandate reaches: `tree` or `organisation`.
	 *
	 * @param array<string, mixed> $row The mandate.
	 *
	 * @return string The reach.
	 *
	 * @spec openspec/specs/portal-visibility-and-the-party-tree/spec.md
	 */
	private function reachOf(array $row): string {
		if ((string)($row['reach'] ?? '') === PortalMandateService::REACH_TREE) {
			return PortalMandateService::REACH_TREE;
		}

		return PortalMandateService::REACH_ORGANISATION;
	}//end reachOf()

	/**
	 * Whether a mandate is not one the session holds today: another holder,
	 * not active, or expired.
	 *
	 * @param array<string, mixed> $row     The mandate.
	 * @param array<int, string>   $holders The parties the session carries.
	 * @param DateTimeImmutable    $moment  The moment.
	 *
	 * @return bool
	 */
	private function isNotHeld(array $row, array $holders, DateTimeImmutable $moment): bool {
		if (in_array($this->parties->holderOf(row: $row), $holders, true) === false || ($row['status'] ?? 'active') !== 'active') {
			return true;
		}

		return $this->days->expired(value: (string)($row['expiresAt'] ?? ''), now: $moment) === true;
	}//end isNotHeld()

	/**
	 * One held mandate, in the shape "Uw machtiging" shows.
	 *
	 * @param array<string, mixed> $row The mandate.
	 *
	 * @return array<string, mixed>
	 */
	private function heldMandate(array $row): array {
		return [
			'id' => $this->store->idOf(row: $row),
			'label' => (string)($row['label'] ?? ''),
			'onBehalfOf' => $this->parties->typed(value: (string)($row['onBehalfOf'] ?? '')),
			'caseTypes' => array_values((array)($row['caseTypes'] ?? [])),
			'expiresAt' => (string)($row['expiresAt'] ?? ''),
			'givenBy' => $this->givenBy(row: $row),
			'grantedAt' => (string)($row['grantedAt'] ?? ''),
			'reach' => $this->reachOf(row: $row),
		];
	}//end heldMandate()

	/**
	 * The name and address of the account a mandate names: the holder when a
	 * person holds it, else the account that accepted it for its company. A
	 * withdrawn account names nobody.
	 *
	 * @param array<string, mixed> $row The mandate.
	 *
	 * @return array{name?: string, email?: string} Empty when no account is named.
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/specs/portal-mandates/spec.md#requirement-the-represented-party-must-see-who-may-act-for-it-req-smr-002
	 */
	private function named(array $row): array {
		$holder = $this->parties->holderOf(row: $row);
		$ref    = trim((string)($row['subjectRef'] ?? ''));
		if (str_starts_with($holder, 'subject:') === true) {
			$ref = substr($holder, strlen('subject:'));
		}

		if ($ref === '') {
			return [];
		}

		$account = $this->accounts->bySubjectRef(subjectRef: $ref);
		if (($account['status'] ?? '') === PortalAccountLookup::STATUS_VOID) {
			$account = null;
		}

		return ['name' => (string)($account['displayName'] ?? ''), 'email' => (string)($account['email'] ?? '')];
	}//end named()

	/**
	 * Who gave a mandate, without naming the account that recorded it.
	 *
	 * An accepted invitation was given by the represented party; any other
	 * mandate (an answered access request, one recorded by staff) by the
	 * portal's organisation.
	 *
	 * @param array<string, mixed> $row The mandate.
	 *
	 * @return string `party` or `organisation`.
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/specs/portal-mandates/spec.md#requirement-the-holder-must-see-who-gave-a-mandate-and-when-req-smr-007
	 */
	private function givenBy(array $row): string {
		if ((string)($row['invitationId'] ?? '') !== '') {
			return 'party';
		}

		return 'organisation';
	}//end givenBy()
}//end class
