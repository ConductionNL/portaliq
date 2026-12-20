<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service\Identity;

use OCA\Portaliq\Service\Identity\PortalAccountLookup;
use OCA\Portaliq\Service\Identity\UnboundAccount;
use OCA\Portaliq\Service\Identity\WaitingAccountJoin;
use PHPUnit\Framework\TestCase;

/**
 * invitation-joins-an-unbound-account: a person's own account that nobody
 * provisioned and that holds no claims may take on the audience of the
 * invitation whose secret its session handed in. An address alone never
 * moves an audience: the join at sign-in stays within one audience.
 *
 * @spec openspec/changes/invitation-joins-an-unbound-account/specs/portal-identity-space/spec.md
 */
class WaitingAccountJoinTest extends TestCase {
	use PortalIdentityStoreTrait;

	protected function setUp(): void {
		$this->rows = [];
		$this->afterRead = null;
		$this->readerIgnoresOrganisation = false;

	}//end setUp()

	/**
	 * A verified address that matches an invitation of another audience
	 * joins nothing, however unbound the account is: never by email alone.
	 *
	 * @return void
	 */
	public function testAnAddressAloneNeverMovesAnAudience(): void {
		$waiting = $this->seedRow('portalAccount', $this->waiting());
		$account = $this->seedRow('portalAccount', $this->unbound(['email' => 'ouder@example.org', 'verifiedEmail' => true]));

		$joined = $this->join()->join(account: $this->rows[$account], verifiedEmail: 'ouder@example.org', organisation: 'gemeente-x');

		$this->assertNull($joined);
		$this->assertSame('client', $this->rows[$account]['audience']);
		$this->assertArrayNotHasKey('claims', $this->rows[$account]);
		$this->assertSame('pending', $this->rows[$waiting]['status']);

	}//end testAnAddressAloneNeverMovesAnAudience()

	/**
	 * Without a session's trust the join keeps refusing another audience;
	 * with it, the unbound account takes on the waiting account's audience.
	 *
	 * @return void
	 */
	public function testOnlyTheRedeemOfASecretMovesTheAudience(): void {
		$waiting = $this->seedRow('portalAccount', $this->waiting());
		$account = $this->seedRow('portalAccount', $this->unbound());
		$join    = $this->join();

		$this->assertNull($join->joinWaiting(account: $this->rows[$account], waiting: $this->rows[$waiting]));
		$this->assertSame('client', $this->rows[$account]['audience']);

		$this->assertSame($waiting, $join->joinWaiting(account: $this->rows[$account], waiting: $this->rows[$waiting], unbound: $this->rules()));
		$this->assertSame('parent', $this->rows[$account]['audience']);
		$this->assertSame(['learniq' => ['guardianRef' => 'guardian-7']], $this->rows[$account]['claims']);
		$this->assertSame('void', $this->rows[$waiting]['status']);

	}//end testOnlyTheRedeemOfASecretMovesTheAudience()

	/**
	 * Each condition of mayAdoptAudience() on its own: the one field that
	 * differs from the guardian's case is enough to refuse.
	 *
	 * @return void
	 */
	public function testEachConditionOfTakingOnAnAudienceRefusesOnItsOwn(): void {
		$join = $this->join();
		$this->assertTrue($join->mayAdoptAudience(account: $this->unbound(), waiting: $this->waiting(), unbound: $this->rules(trust: 'substantial')), 'the guardian');
		$this->assertTrue($join->mayAdoptAudience(account: $this->unbound(['identityType' => 'eidas']), waiting: $this->waiting(), unbound: $this->rules(trust: 'high')), 'eIDAS, high');
		$this->assertTrue($join->mayAdoptAudience(account: $this->unbound(['claims' => ['learniq' => []]]), waiting: $this->waiting(), unbound: $this->rules(trust: 'substantial')), 'an empty claim list holds nothing');

		$refusals = [
			'another person\'s identity on the invitation' => [[], ['identityType' => 'digid', 'identityRef' => 'bsn-somebody'], 'substantial'],
			'the same account' => [[], ['subjectRef' => 'subject-1'], 'substantial'],
			'another organisation' => [[], ['organisation' => 'gemeente-y'], 'substantial'],
			'no organisation' => [['organisation' => ''], ['organisation' => ''], 'substantial'],
			'low trust' => [[], [], 'low'],
			'an unknown trust' => [[], [], 'EH9'],
			'a company identity' => [['identityType' => 'eherkenning'], [], 'substantial'],
			'a generic identity provider' => [['identityType' => 'generic'], [], 'substantial'],
			'no identity reference' => [['identityRef' => ''], [], 'substantial'],
			'a provisioned account' => [['provisionedBy' => 'learniq'], [], 'substantial'],
			'a self-registered account' => [['provisionedBy' => 'self-registration'], [], 'substantial'],
			'an account with claims' => [['claims' => ['dossiq' => ['caseRef' => 'case-1']]], [], 'substantial'],
			'a company account' => [['audience' => 'supplier'], [], 'substantial'],
			'an invitation into the company audience' => [[], ['audience' => 'supplier'], 'substantial'],
			'an audience the organisation does not allow' => [[], ['audience' => 'participant'], 'substantial'],
			'an invitation without an audience' => [[], ['audience' => ''], 'substantial'],
			'an invitation that is no longer pending' => [[], ['status' => 'void'], 'substantial'],
		];
		foreach ($refusals as $case => [$accountFields, $waitingFields, $trust]) {
			$this->assertFalse($join->mayAdoptAudience(account: $this->unbound($accountFields), waiting: $this->waiting($waitingFields), unbound: $this->rules(trust: $trust)), $case);
		}

	}//end testEachConditionOfTakingOnAnAudienceRefusesOnItsOwn()

	/**
	 * A join within one audience carries the claims, skipping a malformed
	 * app entry, and withdraws the waiting account.
	 *
	 * @return void
	 */
	public function testAJoinWithinOneAudienceSkipsAMalformedClaimEntry(): void {
		$waiting = $this->seedRow('portalAccount', $this->waiting(['claims' => ['junk' => 'x', 'learniq' => ['guardianRef' => 'guardian-7']]]));
		$account = $this->seedRow('portalAccount', $this->unbound(['audience' => 'parent', 'email' => 'eigen@example.org']));

		$this->assertSame($waiting, $this->join()->joinWaiting(account: $this->rows[$account], waiting: $this->rows[$waiting]));
		$this->assertSame(['learniq' => ['guardianRef' => 'guardian-7']], $this->rows[$account]['claims']);
		$this->assertSame('eigen@example.org', $this->rows[$account]['email']);
		$this->assertSame('void', $this->rows[$waiting]['status']);

	}//end testAJoinWithinOneAudienceSkipsAMalformedClaimEntry()

	/**
	 * A sign-in on a verified address whose pending account names another
	 * value for a claim the account already holds joins nothing: the account
	 * keeps its own value only and the pending account stays pending.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#scenario-a-sign-in-with-a-conflicting-claim-joins-nothing
	 */
	public function testASignInWithAConflictingClaimJoinsNothing(): void {
		$waiting = $this->seedRow('portalAccount', $this->waiting(['claims' => ['learniq' => ['guardianRef' => 'guardian-2']]]));
		$account = $this->seedRow(
			'portalAccount',
			$this->unbound(['audience' => 'parent', 'email' => 'ouder@example.org', 'verifiedEmail' => true, 'claims' => ['learniq' => ['guardianRef' => 'guardian-1']]])
		);

		$joined = $this->join()->join(account: $this->rows[$account], verifiedEmail: 'ouder@example.org', organisation: 'gemeente-x');

		$this->assertNull($joined);
		$this->assertSame(['learniq' => ['guardianRef' => 'guardian-1']], $this->rows[$account]['claims']);
		$this->assertSame('pending', $this->rows[$waiting]['status']);
		$this->assertSame(['learniq' => ['guardianRef' => 'guardian-2']], $this->rows[$waiting]['claims']);
	}//end testASignInWithAConflictingClaimJoinsNothing()

	/**
	 * Without a conflict, a sign-in on the verified address brings the
	 * pending account's claims across within the same audience.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 */
	public function testASignInOnTheVerifiedAddressGainsTheClaimsItLacked(): void {
		$waiting = $this->seedRow('portalAccount', $this->waiting(['claims' => ['learniq' => ['guardianRef' => 'guardian-1'], 'dossiq' => ['caseRef' => 'case-3']]]));
		$account = $this->seedRow(
			'portalAccount',
			$this->unbound(['audience' => 'parent', 'email' => 'ouder@example.org', 'verifiedEmail' => true, 'claims' => ['learniq' => ['guardianRef' => 'guardian-1']]])
		);

		$this->assertSame($waiting, $this->join()->join(account: $this->rows[$account], verifiedEmail: 'ouder@example.org', organisation: 'gemeente-x'));
		$this->assertSame('guardian-1', $this->rows[$account]['claims']['learniq']['guardianRef']);
		$this->assertSame(['caseRef' => 'case-3'], $this->rows[$account]['claims']['dossiq']);
		$this->assertSame('void', $this->rows[$waiting]['status']);
	}//end testASignInOnTheVerifiedAddressGainsTheClaimsItLacked()

	/**
	 * A pending account whose address nobody verified is not found by a
	 * sign-in that reports that address as verified: both stay as they were.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#scenario-an-address-nobody-verified-joins-nothing
	 */
	public function testAnAddressNobodyVerifiedJoinsNothing(): void {
		$waiting = $this->seedRow('portalAccount', $this->waiting(['verifiedEmail' => false]));
		$account = $this->seedRow('portalAccount', $this->unbound(['audience' => 'parent']));
		$before  = $this->rows;

		$this->assertNull($this->join()->join(account: $this->rows[$account], verifiedEmail: 'ouder@example.org', organisation: 'gemeente-x'));
		$this->assertSame($before[$account], $this->rows[$account]);
		$this->assertSame($before[$waiting], $this->rows[$waiting]);
	}//end testAnAddressNobodyVerifiedJoinsNothing()

	/**
	 * A sign-in whose broker reports the pending account's verified address
	 * brings its claims, and the account keeps its own e-mail address.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#scenario-an-address-of-her-own-is-kept
	 */
	public function testAnAddressOfHerOwnIsKeptAndTheClaimsArrive(): void {
		$waiting = $this->seedRow('portalAccount', $this->waiting());
		$account = $this->seedRow('portalAccount', $this->unbound(['audience' => 'parent', 'email' => 'eigen@example.org', 'verifiedEmail' => true]));

		$this->assertSame($waiting, $this->join()->join(account: $this->rows[$account], verifiedEmail: 'ouder@example.org', organisation: 'gemeente-x'));
		$this->assertSame('eigen@example.org', $this->rows[$account]['email']);
		$this->assertSame(['learniq' => ['guardianRef' => 'guardian-7']], $this->rows[$account]['claims']);
		$this->assertSame('void', $this->rows[$waiting]['status']);
	}//end testAnAddressOfHerOwnIsKeptAndTheClaimsArrive()

	/**
	 * An account without an id joins nothing, and a receiving write that
	 * does not land leaves the waiting account pending.
	 *
	 * @return void
	 */
	public function testAJoinWithoutAnIdOrAWriteThatFailsJoinsNothing(): void {
		$waiting = $this->seedRow('portalAccount', $this->waiting());
		$join    = $this->join();

		$this->assertNull($join->joinWaiting(account: $this->unbound(['audience' => 'parent']), waiting: $this->rows[$waiting]));
		$this->assertNull($join->joinWaiting(account: $this->unbound(['audience' => 'parent', 'uuid' => 'not-stored']), waiting: $this->rows[$waiting]));
		$this->assertSame('pending', $this->rows[$waiting]['status']);

	}//end testAJoinWithoutAnIdOrAWriteThatFailsJoinsNothing()

	/**
	 * The guardian's own account after a first DigiD sign-in: the sign-in
	 * route's audience, an identity reference, nothing else.
	 *
	 * @param array<string, mixed> $overrides Fields that differ.
	 *
	 * @return array<string, mixed>
	 */
	private function unbound(array $overrides = []): array {
		return array_merge([
			'subjectRef' => 'subject-1',
			'organisation' => 'gemeente-x',
			'audience' => 'client',
			'identityType' => 'digid',
			'identityRef' => 'digid-pseudonym-1',
			'status' => 'active',
		], $overrides);
	}//end unbound()

	/**
	 * The school's invitation: a pending parent account learniq provisioned.
	 *
	 * @param array<string, mixed> $overrides Fields that differ.
	 *
	 * @return array<string, mixed>
	 */
	private function waiting(array $overrides = []): array {
		return array_merge([
			'subjectRef' => 'waiting-1',
			'organisation' => 'gemeente-x',
			'audience' => 'parent',
			'email' => 'ouder@example.org',
			'verifiedEmail' => true,
			'status' => 'pending',
			'provisionedBy' => 'learniq',
			'claims' => ['learniq' => ['guardianRef' => 'guardian-7']],
		], $overrides);
	}//end waiting()

	/**
	 * The rules of an organisation that lets an unbound account take on the
	 * parent audience, for a session of this trust.
	 *
	 * @param string $trust The session's trust level.
	 *
	 * @return UnboundAccount
	 */
	private function rules(string $trust = 'substantial'): UnboundAccount {
		return new UnboundAccount(trust: $trust, audiences: ['parent']);
	}//end rules()

	/**
	 * The join over the fake store.
	 *
	 * @return WaitingAccountJoin
	 */
	private function join(): WaitingAccountJoin {
		return new WaitingAccountJoin(lookup: new PortalAccountLookup(reader: $this->fakeReader()), writer: $this->fakeWriter());
	}//end join()
}//end class
