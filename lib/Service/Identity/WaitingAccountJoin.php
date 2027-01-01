<?php

/**
 * Portaliq Waiting Account Join
 *
 * A person who signed in before an app provisioned a waiting account for
 * their verified address (a school inviting a guardian who already used
 * DigiD) would never reach that account: the sign-in finds their own account
 * on its identity reference and stops there. This gives the signed-in account
 * the waiting account's claims and withdraws the waiting one.
 *
 * Split out of PortalAccountService, which builds it the way it builds its
 * lookup, so the service's constructor is unchanged.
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
 * @spec openspec/specs/portal-identity-space/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Service\PortalObjectWriter;

/**
 * Joins a waiting account into the account that signed in.
 *
 * @spec openspec/specs/portal-identity-space/spec.md
 */
class WaitingAccountJoin {
	/**
	 * The register the account lives in.
	 */
	private const REGISTER = 'portaliq';

	/**
	 * The schema recording an account.
	 */
	private const SCHEMA = 'portalAccount';

	/**
	 * The reason written on the withdrawn waiting account.
	 */
	public const VOID_REASON = 'Joined the account that signed in with this verified address';

	/**
	 * Constructor.
	 *
	 * @param PortalAccountLookup $lookup Finds the waiting account.
	 * @param PortalObjectWriter $writer Writes both accounts.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly PortalAccountLookup $lookup,
		private readonly PortalObjectWriter $writer,
	) {
	}//end __construct()

	/**
	 * Give a signed-in account the claims of the waiting account for the same
	 * verified address, and withdraw the waiting one.
	 *
	 * The match is the one REQ-PIS-002 already trusts for activating a waiting
	 * account: an address the person is known to hold (the broker says it
	 * verified it, or the person followed the confirmation mail sent to it),
	 * against a pending, email-only account whose address was verified out of
	 * band, in the same organisation and audience. A waiting account that
	 * carries a claim the signed-in account holds with another value is left
	 * alone; an address the account already has is kept. Best-effort: a
	 * failed write leaves the waiting account pending and never blocks the
	 * caller.
	 *
	 * @param array<string, mixed> $account The account found on its identity reference.
	 * @param string $verifiedEmail The verified address, or ''.
	 * @param string $organisation The tenant slug.
	 *
	 * @return string|null The identifier of the waiting account that was
	 *                     joined, or null when nothing was.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function join(array $account, string $verifiedEmail, string $organisation): ?string {
		if ($verifiedEmail === '') {
			return null;
		}

		$waiting = $this->lookup->pendingByVerifiedEmail(email: $verifiedEmail, organisation: $organisation);
		if ($waiting === null) {
			return null;
		}

		return $this->joinWaiting(account: $account, waiting: $waiting);
	}//end join()

	/**
	 * Give an account the claims of a waiting account the caller has already
	 * located, and withdraw the waiting one.
	 *
	 * The caller answers for how the waiting account was found. This method
	 * still refuses everything that is not a waiting account: one that is not
	 * pending, one with an identity reference of its own, one in another
	 * organisation or audience, one whose claims conflict with the
	 * receiver's, and the account itself.
	 *
	 * @param array<string, mixed> $account The account that receives the claims.
	 * @param array<string, mixed> $waiting The waiting account.
	 * @param string $reason The reason written on the withdrawn account.
	 * @param bool $addressProven Whether the way in proved the invited
	 *                            address (an address or a mailed link did; a
	 *                            code on paper did not).
	 * @param UnboundAccount|null $unbound The rules for an unbound account, given
	 *                                     only by the redeem of a mailed link,
	 *                                     or null for every other way in. Only
	 *                                     with them may an account take on the
	 *                                     waiting account's audience, see
	 *                                     mayAdoptAudience().
	 *
	 * @return string|null The identifier of the waiting account that was
	 *                     joined, or null when nothing was.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 * @spec openspec/specs/portal-identity-space/spec.md
	 * @spec openspec/specs/portal-identity-space/spec.md
	 * @spec openspec/specs/portal-identity-space/spec.md
	 *
	 * @SuppressWarnings(PHPMD.BooleanArgumentFlag) -- one field of the write
	 * depends on it; two methods would differ in that value only.
	 */
	public function joinWaiting(
		array $account,
		array $waiting,
		string $reason = self::VOID_REASON,
		bool $addressProven = true,
		?UnboundAccount $unbound = null,
	): ?string {
		$plan = $this->joinPlan(account: $account, waiting: $waiting, unbound: $unbound);
		if ($plan === null) {
			return null;
		}

		$data = $this->withAudience(
			data: $this->joinData(account: $account, waiting: $waiting, addressProven: $addressProven),
			audience: $plan['audience']
		);
		if ($this->wroteJoin(plan: $plan, data: $data, reason: $reason) === false) {
			return null;
		}

		return $plan['waitingId'];
	}//end joinWaiting()

	/**
	 * The audience after the join and the two accounts' ids, or null when
	 * the join may not happen or either account has no id.
	 *
	 * @param array<string, mixed> $account The receiving account.
	 * @param array<string, mixed> $waiting The waiting account.
	 * @param UnboundAccount|null  $unbound The redeemed link's facts, or null.
	 *
	 * @return array{audience: string, accountId: string, waitingId: string}|null
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	private function joinPlan(array $account, array $waiting, UnboundAccount|null $unbound): array|null {
		$audience = $this->audienceAfterJoin(account: $account, waiting: $waiting, unbound: $unbound);
		if ($audience === null) {
			return null;
		}

		$accountId = $this->lookup->identifierOf(row: $account);
		$waitingId = $this->lookup->identifierOf(row: $waiting);
		if ($accountId === null || $waitingId === null) {
			return null;
		}

		return ['audience' => $audience, 'accountId' => $accountId, 'waitingId' => $waitingId];
	}//end joinPlan()

	/**
	 * The join's write with the audience the account takes on, when it changes.
	 *
	 * @param array<string, mixed> $data     The join's write.
	 * @param string               $audience The audience after the join, or '' to keep it.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	private function withAudience(array $data, string $audience): array {
		if ($audience !== '') {
			$data['audience'] = $audience;
		}

		return $data;
	}//end withAudience()

	/**
	 * Write the join onto the receiving account, then withdraw the waiting one.
	 *
	 * @param array{audience: string, accountId: string, waitingId: string} $plan   The join's ids.
	 * @param array<string, mixed>                                         $data   The join's write.
	 * @param string                                                       $reason Why the waiting account is withdrawn.
	 *
	 * @return bool True when both writes landed.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	private function wroteJoin(array $plan, array $data, string $reason): bool {
		if ($data !== [] && $this->write(id: $plan['accountId'], data: $data) === false) {
			return false;
		}

		return $this->write(id: $plan['waitingId'], data: ['status' => PortalAccountLookup::STATUS_VOID, 'voidReason' => $reason]);
	}//end wroteJoin()

	/**
	 * Whether one account may take over the claims of another: the other is
	 * pending, has no identity reference of its own, is a different account,
	 * belongs to the same organisation and the same audience, and carries no
	 * claim the receiver holds with a different value.
	 *
	 * The audience: a supplier or business account in the same organisation
	 * never takes over a parent's invitation (security review M3). The
	 * conflict: an account that already holds `learniq.guardianRef = G1`
	 * never silently drops an invitation for `G2` while voiding it, so the
	 * real holder of `G2` can still take it up (security review M1).
	 *
	 * @param array<string, mixed> $account The account that would receive the claims.
	 * @param array<string, mixed> $waiting The account that would be withdrawn.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function isJoinable(array $account, array $waiting): bool {
		return self::isUnboundPending(waiting: $waiting)
			&& self::sharesOrganisationAndAudience(account: $account, waiting: $waiting)
			&& $this->claimsConflict(account: $account, waiting: $waiting) === false;
	}//end isJoinable()

	/**
	 * Whether the waiting account is pending and has no identity reference of its own.
	 *
	 * @param array<string, mixed> $waiting The account that would be withdrawn.
	 *
	 * @return bool
	 */
	private static function isUnboundPending(array $waiting): bool {
		return ($waiting['status'] ?? '') === PortalAccountLookup::STATUS_PENDING
			&& (string)($waiting['identityRef'] ?? '') === '';
	}//end isUnboundPending()

	/**
	 * Whether the two are different accounts of the same organisation and the
	 * same audience, neither of them empty.
	 *
	 * @param array<string, mixed> $account The account that would receive the claims.
	 * @param array<string, mixed> $waiting The account that would be withdrawn.
	 *
	 * @return bool
	 */
	private static function sharesOrganisationAndAudience(array $account, array $waiting): bool {
		return (string)($waiting['subjectRef'] ?? '') !== (string)($account['subjectRef'] ?? '')
			&& self::isSameSet(value: (string)($waiting['organisation'] ?? ''), other: (string)($account['organisation'] ?? ''))
			&& self::isSameSet(value: (string)($waiting['audience'] ?? ''), other: (string)($account['audience'] ?? ''));
	}//end sharesOrganisationAndAudience()

	/**
	 * Whether a value is set and equal to the other.
	 *
	 * @param string $value The waiting account's value.
	 * @param string $other The receiving account's value.
	 *
	 * @return bool
	 */
	private static function isSameSet(string $value, string $other): bool {
		return $value !== '' && $value === $other;
	}//end isSameSet()

	/**
	 * Whether an account of another audience may still take over a waiting
	 * account by its invitation's secret, and take on its audience.
	 *
	 * 🔑 A GUARDIAN WHO SIGNED IN BEFORE SHE WAS INVITED. Her first DigiD
	 * sign-in made an account with the sign-in route's audience (`client`).
	 * The school's invitation then made a `parent` account, and the audience
	 * check (security review M3) refused every join between the two, so she
	 * stood on an empty page with an invitation she could never accept
	 * (proof run 3, 09 Oct 2026). This lets exactly that account through:
	 *
	 * - it names one natural person (DigiD or eIDAS) and carries its
	 *   identity reference: the session's own sign-in, never an address;
	 * - nobody provisioned it: no app and no clerk gave it an audience;
	 * - it holds no claims yet, so no access is moved from one audience to
	 *   another;
	 * - the invitation's audience is one the organisation allows an unbound
	 *   account to take on (default `parent`, never `supplier`), and the
	 *   account is no company account, so a supplier still never takes over
	 *   a parent's invitation (M3, review L1);
	 * - the session is at substantial or higher;
	 * - everything else isJoinable() asks holds, with the waiting account's
	 *   audience in place of the account's own: pending, no identity
	 *   reference, the same organisation, no conflicting claim (M1).
	 *
	 * Only the redeem of a mailed link passes these rules, so an address
	 * alone (the join at sign-in, a confirmed address) and a code from a
	 * paper letter never move an audience (second review M1).
	 *
	 * @param array<string, mixed> $account The account that would receive the claims.
	 * @param array<string, mixed> $waiting The account that would be withdrawn.
	 * @param UnboundAccount $unbound The rules: the session's trust and the
	 *                                audiences the organisation allows.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function mayAdoptAudience(array $account, array $waiting, UnboundAccount $unbound): bool {
		return $unbound->mayTakeOn(account: $account, waiting: $waiting)
			&& $this->isJoinable(account: ['audience' => (string)($waiting['audience'] ?? '')] + $account, waiting: $waiting) === true;
	}//end mayAdoptAudience()

	/**
	 * The audience the receiver holds after the join: '' when it keeps its
	 * own, the waiting account's when an unbound account takes it on, and
	 * null when the join is refused.
	 *
	 * @param array<string, mixed> $account The account that receives the claims.
	 * @param array<string, mixed> $waiting The waiting account.
	 * @param UnboundAccount|null $unbound The rules for an unbound account, or null.
	 *
	 * @return string|null
	 */
	private function audienceAfterJoin(array $account, array $waiting, ?UnboundAccount $unbound): ?string {
		if ($this->isJoinable(account: $account, waiting: $waiting) === true) {
			return '';
		}

		if ($unbound !== null && $this->mayAdoptAudience(account: $account, waiting: $waiting, unbound: $unbound) === true) {
			return (string)$waiting['audience'];
		}

		return null;
	}//end audienceAfterJoin()

	/**
	 * Whether the waiting account carries a claim the receiver already holds
	 * under the same app and name with a different value.
	 *
	 * @param array<string, mixed> $account The account that would receive the claims.
	 * @param array<string, mixed> $waiting The account that would be withdrawn.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function claimsConflict(array $account, array $waiting): bool {
		$held = (array)($account['claims'] ?? []);
		foreach ((array)($waiting['claims'] ?? []) as $appId => $appClaims) {
			if (is_array($appClaims) === false || is_array($held[$appId] ?? null) === false) {
				continue;
			}

			foreach ($appClaims as $name => $value) {
				if (array_key_exists($name, $held[$appId]) === true && $held[$appId][$name] !== $value) {
					return true;
				}
			}
		}

		return false;
	}//end claimsConflict()

	/**
	 * What the join writes onto the signed-in account: the claims it lacks
	 * (a conflicting one never gets this far), and the invited address when
	 * it has none of its own.
	 *
	 * 🔑 THE ADDRESS IS WHY THE WAITING ACCOUNT EXISTS. Carrying only the
	 * claims withdrew the row the address lived on and left the person with
	 * none, so the portal asked a guardian who HAD been invited by e-mail to
	 * add an e-mail address, on every page, and notifications had nowhere to
	 * go. It is written only when the account holds no address, so a person
	 * who has since set their own keeps it. `verifiedEmail` goes with it only
	 * when the way in proved the address: a matched address or a mailed link
	 * did, a code from a paper letter did not (security review L2).
	 *
	 * @param array<string, mixed> $account The account.
	 * @param array<string, mixed> $waiting The waiting account.
	 * @param bool $addressProven Whether the way in proved the invited address.
	 *
	 * @return array<string, mixed> The fields to write, or [] when none.
	 */
	private function joinData(array $account, array $waiting, bool $addressProven): array {
		$data   = [];
		$held   = (array)($account['claims'] ?? []);
		$joined = self::claimsJoined(held: $held, added: (array)($waiting['claims'] ?? []));
		if ($joined !== $held) {
			$data['claims'] = $joined;
		}

		$invited = trim((string)($waiting['email'] ?? ''));
		if ($invited !== '' && trim((string)($account['email'] ?? '')) === '') {
			$data['email'] = $invited;
			$data['verifiedEmail'] = $addressProven;
		}

		return $data;
	}//end joinData()

	/**
	 * One internal, privileged update of a row this class itself located: an
	 * empty scope skips the writer's ownership re-check, as in
	 * PortalAccountService's own updates.
	 *
	 * @param string $id The row's identifier.
	 * @param array<string, mixed> $data The fields to write.
	 *
	 * @return bool True when the write landed.
	 */
	private function write(string $id, array $data): bool {
		$written = $this->writer->updateObject(
			register: self::REGISTER,
			schema: self::SCHEMA,
			scopeField: '',
			subjectRef: '',
			organisation: '',
			id: $id,
			data: $data
		);

		return $written !== null;
	}//end write()

	/**
	 * The claims an account holds, with the claims it lacks added.
	 *
	 * @param array<mixed> $held The claims the account holds, by app id.
	 * @param array<mixed> $added The claims to add, by app id.
	 *
	 * @return array<mixed>
	 */
	private static function claimsJoined(array $held, array $added): array {
		foreach ($added as $appId => $appClaims) {
			if (is_array($appClaims) === false) {
				continue;
			}

			$held[$appId] = ((array)($held[$appId] ?? []) + $appClaims);
		}

		return $held;
	}//end claimsJoined()
}//end class
