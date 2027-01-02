<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\AccountProvisionRun;
use OCA\Portaliq\Service\Identity\ContactAddressValues;
use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\TestCase;

/**
 * portal-identity-space: an account exists before its owner ever logs in.
 * Provisioning refuses a call it could never match again, a pending account
 * is activated by the login that matches it and by no other, and an app's
 * claim is written under the dispatching app's own id.
 *
 * @spec openspec/specs/portal-identity-space/spec.md
 */
class PortalAccountProvisionTest extends TestCase {

	/**
	 * The rows the fake OpenRegister store holds, keyed by uuid.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private array $store = [];

	public function testProvisioningOnAnIdentityReferenceCreatesOnePendingAccount(): void {
		$service = $this->service();

		$account = $service->provision(run: new AccountProvisionRun(
			audience: 'client',
			organisation: 'gemeente-x',
			identityType: 'digid',
			identityRef: 'bsn-pseudonym-1',
			provisionedBy: 'clerk-anna'
		));

		$this->assertNotNull($account);
		$this->assertTrue($account['isNew']);
		$this->assertSame('pending', $account['status']);

		$row = $this->onlyRow();
		$this->assertSame('pending', $row['status']);
		$this->assertSame('clerk-anna', $row['provisionedBy']);
		$this->assertNotSame('', (string)$row['provisionedAt']);

	}//end testProvisioningOnAnIdentityReferenceCreatesOnePendingAccount()

	public function testProvisioningTwiceOnTheSameIdentityReturnsTheSameAccount(): void {
		$service = $this->service();

		$first = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-1'));
		$second = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-1'));

		$this->assertSame($first['subjectRef'], $second['subjectRef']);
		$this->assertFalse($second['isNew']);
		$this->assertCount(1, $this->store);

	}//end testProvisioningTwiceOnTheSameIdentityReturnsTheSameAccount()

	public function testProvisioningWithNeitherReferenceNorEmailIsRefused(): void {
		$service = $this->service();

		$this->assertNull($service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x')));
		$this->assertNull($service->provision(run: new AccountProvisionRun(audience: '', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-1')));
		$this->assertNull($service->provision(run: new AccountProvisionRun(audience: 'client', organisation: '', identityType: 'digid', identityRef: 'bsn-1')));
		$this->assertSame([], $this->store);

	}//end testProvisioningWithNeitherReferenceNorEmailIsRefused()

	/**
	 * The provisioned rows, field by field and in order: an identity account
	 * carries its identity first, an address-only account carries none.
	 */
	public function testAProvisionedRowHasItsFieldsInOrder(): void {
		$service = $this->service();

		$withIdentity = $service->provision(run: new AccountProvisionRun(
			audience: 'client',
			organisation: 'gemeente-x',
			identityType: 'digid',
			identityRef: 'bsn-1',
			email: 'ans@example.org',
			verifiedEmail: true,
			provisionedBy: 'clerk-anna',
			displayName: 'Ans'
		));
		$row = $this->rowBySubjectRef($withIdentity['subjectRef']);
		$this->assertSame(
			['identityType', 'identityRef', 'audience', 'subjectRef', 'organisation', 'displayName', 'email', 'verifiedEmail', 'status', 'provisionedBy', 'provisionedAt'],
			array_values(array_diff(array_keys($row), ['uuid']))
		);
		$this->assertSame(['subjectRef' => $withIdentity['subjectRef'], 'isNew' => true, 'status' => 'pending'], $withIdentity);
		$this->assertSame(['digid', 'bsn-1', 'client', 'gemeente-x', 'Ans', 'ans@example.org', true, 'pending', 'clerk-anna'], [$row['identityType'], $row['identityRef'], $row['audience'], $row['organisation'], $row['displayName'], $row['email'], $row['verifiedEmail'], $row['status'], $row['provisionedBy']]);

		$addressOnly = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', email: 'bob@example.org'));
		$row = $this->rowBySubjectRef($addressOnly['subjectRef']);
		$this->assertArrayNotHasKey('identityType', $row);
		$this->assertArrayNotHasKey('identityRef', $row);
		$this->assertFalse($row['verifiedEmail']);

		$again = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-1'));
		$this->assertSame(['subjectRef' => $withIdentity['subjectRef'], 'isNew' => false, 'status' => 'pending'], $again);

	}//end testAProvisionedRowHasItsFieldsInOrder()

	public function testTheProvisionedCitizensFirstLoginActivatesTheirOwnAccount(): void {
		$service = $this->service();

		$provisioned = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-X'));
		$login = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-X', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client']);

		$this->assertSame($provisioned['subjectRef'], $login['subjectRef']);
		$this->assertFalse($login['isNew']);
		$this->assertCount(1, $this->store);
		$this->assertSame('active', $this->onlyRow()['status']);

	}//end testTheProvisionedCitizensFirstLoginActivatesTheirOwnAccount()

	public function testADifferentPersonDoesNotInheritThePendingAccount(): void {
		$service = $this->service();

		$provisioned = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-X'));
		$other = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-Y', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client']);

		$this->assertNotSame($provisioned['subjectRef'], $other['subjectRef']);
		$this->assertCount(2, $this->store);
		$this->assertSame('pending', $this->rowBySubjectRef($provisioned['subjectRef'])['status']);

	}//end testADifferentPersonDoesNotInheritThePendingAccount()

	public function testAVerifiedEmailMatchesAnEmailOnlyPendingAccount(): void {
		$service = $this->service();

		$provisioned = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', email: 'ans@example.org', verifiedEmail: true));
		$login = $service->findOrCreate(
			identity: ['identityType' => 'digid', 'identityRef' => 'bsn-Z', 'organisation' => 'gemeente-x'],
			proposal: ['audience' => 'client', 'verifiedEmail' => 'ans@example.org']
		);

		$this->assertSame($provisioned['subjectRef'], $login['subjectRef']);
		$this->assertCount(1, $this->store);
		$this->assertSame('active', $this->onlyRow()['status']);
		$this->assertSame('bsn-Z', $this->onlyRow()['identityRef']);

	}//end testAVerifiedEmailMatchesAnEmailOnlyPendingAccount()

	public function testAnUnverifiedAddressMatchesNothing(): void {
		$service = $this->service();

		$provisioned = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', email: 'ans@example.org', verifiedEmail: false));
		$login = $service->findOrCreate(
			identity: ['identityType' => 'digid', 'identityRef' => 'bsn-Z', 'organisation' => 'gemeente-x'],
			proposal: ['audience' => 'client', 'verifiedEmail' => 'ans@example.org']
		);

		$this->assertNotSame($provisioned['subjectRef'], $login['subjectRef']);
		$this->assertCount(2, $this->store);

	}//end testAnUnverifiedAddressMatchesNothing()

	public function testAnAddressNeverClaimsAnAccountProvisionedOnAnIdentityReference(): void {
		$service = $this->service();

		$provisioned = $service->provision(run: new AccountProvisionRun(
			audience: 'client',
			organisation: 'gemeente-x',
			identityType: 'digid',
			identityRef: 'bsn-X',
			email: 'ans@example.org',
			verifiedEmail: true
		));
		$login = $service->findOrCreate(
			identity: ['identityType' => 'digid', 'identityRef' => 'bsn-SOMEONE-ELSE', 'organisation' => 'gemeente-x'],
			proposal: ['audience' => 'client', 'verifiedEmail' => 'ans@example.org']
		);

		$this->assertNotSame($provisioned['subjectRef'], $login['subjectRef']);
		$this->assertSame('pending', $this->rowBySubjectRef($provisioned['subjectRef'])['status']);

	}//end testAnAddressNeverClaimsAnAccountProvisionedOnAnIdentityReference()

	/**
	 * portal-invitation-joins-the-signed-in-account: a guardian who signed in
	 * before the school invited her gets the invitation's claims on the
	 * account she already has, at her next sign-in with the same verified
	 * address, and the waiting account is withdrawn.
	 *
	 * @return void
	 */
	public function testAnInvitationAfterASignInJoinsTheAccountThatSignedIn(): void {
		$service = $this->service();

		$signedIn = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-G', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'parent']);
		$waiting  = $service->provision(run: new AccountProvisionRun(audience: 'parent', organisation: 'gemeente-x', email: 'g@example.org', verifiedEmail: true));
		$this->assertTrue($service->claim(subjectRef: $waiting['subjectRef'], appId: 'learniq', claimName: 'guardianRef', value: 'guardian-7'));

		$login = $service->findOrCreate(
			identity: ['identityType' => 'digid', 'identityRef' => 'bsn-G', 'organisation' => 'gemeente-x'],
			proposal: ['audience' => 'parent', 'verifiedEmail' => 'g@example.org']
		);

		$this->assertSame($signedIn['subjectRef'], $login['subjectRef']);
		$this->assertSame(['learniq' => ['guardianRef' => 'guardian-7']], $this->rowBySubjectRef($signedIn['subjectRef'])['claims']);
		$this->assertSame('void', $this->rowBySubjectRef($waiting['subjectRef'])['status']);
		$this->assertNotSame('', (string)$this->rowBySubjectRef($waiting['subjectRef'])['voidReason']);

	}//end testAnInvitationAfterASignInJoinsTheAccountThatSignedIn()

	/**
	 * Only the trust REQ-PIS-002 already gives is used: a waiting account
	 * whose address nobody verified, a sign-in without a verified address, a
	 * waiting account on an identity reference, and one in another
	 * organisation are all left alone.
	 *
	 * @return void
	 */
	public function testAJoinNeedsAVerifiedAddressOnBothSidesAndTheSameOrganisation(): void {
		$service = $this->service();

		$signedIn   = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-G', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'parent']);
		$unverified = $service->provision(run: new AccountProvisionRun(audience: 'parent', organisation: 'gemeente-x', email: 'u@example.org', verifiedEmail: false));
		$service->claim(subjectRef: $unverified['subjectRef'], appId: 'learniq', claimName: 'guardianRef', value: 'guardian-u');
		$onIdentity = $service->provision(run: new AccountProvisionRun(audience: 'parent', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-OTHER', email: 'i@example.org', verifiedEmail: true));
		$service->claim(subjectRef: $onIdentity['subjectRef'], appId: 'learniq', claimName: 'guardianRef', value: 'guardian-i');
		$elsewhere = $service->provision(run: new AccountProvisionRun(audience: 'parent', organisation: 'gemeente-y', email: 'e@example.org', verifiedEmail: true));
		$service->claim(subjectRef: $elsewhere['subjectRef'], appId: 'learniq', claimName: 'guardianRef', value: 'guardian-e');
		$noAddress = $service->provision(run: new AccountProvisionRun(audience: 'parent', organisation: 'gemeente-x', email: 'n@example.org', verifiedEmail: true));

		foreach (['u@example.org', 'i@example.org', 'e@example.org'] as $address) {
			$service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-G', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'parent', 'verifiedEmail' => $address]);
		}

		$service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-G', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'parent']);

		$this->assertArrayNotHasKey('claims', $this->rowBySubjectRef($signedIn['subjectRef']));
		foreach ([$unverified, $onIdentity, $elsewhere, $noAddress] as $account) {
			$this->assertSame('pending', $this->rowBySubjectRef($account['subjectRef'])['status']);
		}

	}//end testAJoinNeedsAVerifiedAddressOnBothSidesAndTheSameOrganisation()

	/**
	 * Security review M1: a waiting account that carries a claim the
	 * signed-in account holds with another value is not joined. The account
	 * keeps what it has and the waiting account stays pending for its real
	 * holder; nothing is dropped in silence.
	 *
	 * @return void
	 */
	public function testAJoinNeverOverwritesAClaimTheAccountAlreadyHolds(): void {
		$service = $this->service();

		$signedIn = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-G', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'parent']);
		$service->claim(subjectRef: $signedIn['subjectRef'], appId: 'learniq', claimName: 'guardianRef', value: 'guardian-1');
		$waiting = $service->provision(run: new AccountProvisionRun(audience: 'parent', organisation: 'gemeente-x', email: 'g@example.org', verifiedEmail: true));
		$service->claim(subjectRef: $waiting['subjectRef'], appId: 'learniq', claimName: 'guardianRef', value: 'guardian-2');
		$service->claim(subjectRef: $waiting['subjectRef'], appId: 'dossiq', claimName: 'linkedRequesterId', value: 'requester-9');

		$service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-G', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'parent', 'verifiedEmail' => 'g@example.org']);

		$this->assertSame(['learniq' => ['guardianRef' => 'guardian-1']], $this->rowBySubjectRef($signedIn['subjectRef'])['claims']);
		$this->assertSame('pending', $this->rowBySubjectRef($waiting['subjectRef'])['status']);

	}//end testAJoinNeverOverwritesAClaimTheAccountAlreadyHolds()

	/**
	 * Security review M3: a sign-in of another audience in the same
	 * organisation (a supplier) never takes over a parent's waiting account,
	 * even with the same verified address.
	 *
	 * @return void
	 */
	public function testASignInOfAnotherAudienceJoinsNothing(): void {
		$service = $this->service();

		// The supplier signed in before; the join (not the activation of
		// REQ-PIS-002, which is not this change's) is what is under test.
		$supplier = $service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'kvk-1', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'supplier']);
		$waiting  = $service->provision(run: new AccountProvisionRun(audience: 'parent', organisation: 'gemeente-x', email: 'g@example.org', verifiedEmail: true));
		$service->claim(subjectRef: $waiting['subjectRef'], appId: 'learniq', claimName: 'guardianRef', value: 'guardian-7');
		$service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'kvk-1', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'supplier', 'verifiedEmail' => 'g@example.org']);

		$this->assertArrayNotHasKey('learniq', (array)($this->rowBySubjectRef($supplier['subjectRef'])['claims'] ?? []));
		$this->assertSame('pending', $this->rowBySubjectRef($waiting['subjectRef'])['status']);

	}//end testASignInOfAnotherAudienceJoinsNothing()

	/**
	 * 🔴 The join carries the invited address, and the portal stops asking
	 * for one.
	 *
	 * Live finding: the banner "Add an e-mail address" stood on every page
	 * for a guardian who HAD been invited by e-mail. The join took the
	 * waiting account's claims and withdrew the row the address lived on, so
	 * her own account had none, `needsContactPrompt()` was true forever and
	 * notifications had nowhere to go either.
	 *
	 * @return void
	 */
	public function testTheJoinCarriesTheInvitedAddressSoThePortalStopsAskingForOne(): void {
		$service = $this->service();
		$values  = new ContactAddressValues();

		$signedIn = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-G', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'parent']);
		$this->assertTrue($values->needsContactPrompt(account: $this->rowBySubjectRef($signedIn['subjectRef'])), 'with no address the portal does ask');

		$waiting = $service->provision(run: new AccountProvisionRun(audience: 'parent', organisation: 'gemeente-x', email: 'guardian@example.org', verifiedEmail: true));
		$service->claim(subjectRef: $waiting['subjectRef'], appId: 'learniq', claimName: 'guardianRef', value: 'guardian-7');

		$service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-G', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'parent', 'verifiedEmail' => 'guardian@example.org']);

		$row = $this->rowBySubjectRef($signedIn['subjectRef']);
		$this->assertSame('guardian@example.org', $row['email'], 'the address the invitation carried is hers now');
		$this->assertTrue($row['verifiedEmail'], 'and it is verified, which is what matched it');
		$this->assertFalse($values->needsContactPrompt(account: $row), 'so the portal does not ask her for one');
		$this->assertSame('void', $this->rowBySubjectRef($waiting['subjectRef'])['status']);

	}//end testTheJoinCarriesTheInvitedAddressSoThePortalStopsAskingForOne()

	/**
	 * An address of her own is kept: the join never writes over it.
	 *
	 * @return void
	 */
	public function testTheJoinKeepsAnAddressTheAccountAlreadyHas(): void {
		$service = $this->service();

		$signedIn = $service->provision(run: new AccountProvisionRun(
			audience: 'parent',
			organisation: 'gemeente-x',
			identityType: 'digid',
			identityRef: 'bsn-H',
			email: 'hers@example.org'
		));
		$waiting = $service->provision(run: new AccountProvisionRun(audience: 'parent', organisation: 'gemeente-x', email: 'invited@example.org', verifiedEmail: true));
		$service->claim(subjectRef: $waiting['subjectRef'], appId: 'learniq', claimName: 'guardianRef', value: 'guardian-8');

		$service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-H', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'parent', 'verifiedEmail' => 'invited@example.org']);

		$row = $this->rowBySubjectRef($signedIn['subjectRef']);
		$this->assertSame('hers@example.org', $row['email']);
		$this->assertSame(['learniq' => ['guardianRef' => 'guardian-8']], $row['claims'], 'the claims still arrive');

	}//end testTheJoinKeepsAnAddressTheAccountAlreadyHas()

	public function testAClaimIsWrittenUnderTheDispatchingAppsOwnId(): void {
		$service = $this->service();

		$account = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-X'));
		$written = $service->claim(subjectRef: $account['subjectRef'], appId: 'dossiq', claimName: 'linkedRequesterId', value: 'requester-77');

		$this->assertTrue($written);
		$this->assertSame(['dossiq' => ['linkedRequesterId' => 'requester-77']], $this->onlyRow()['claims']);

	}//end testAClaimIsWrittenUnderTheDispatchingAppsOwnId()

	public function testAClaimOnAnUnknownAccountIsRefused(): void {
		$service = $this->service();

		$this->assertFalse($service->claim(subjectRef: 'no-such-subject', appId: 'dossiq', claimName: 'linkedRequesterId', value: 'x'));
		$this->assertFalse($service->claim(subjectRef: 'x', appId: '', claimName: 'linkedRequesterId', value: 'x'));

	}//end testAClaimOnAnUnknownAccountIsRefused()

	public function testAVoidedPendingAccountNeverMatchesALoginAgain(): void {
		$service = $this->service();

		$provisioned = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-X'));
		$this->assertTrue($service->voidPending(subjectRef: $provisioned['subjectRef'], reason: 'Provisioned on a mistyped BSN', voidedBy: 'clerk-anna'));

		$login = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-X', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client']);

		$this->assertNotSame($provisioned['subjectRef'], $login['subjectRef']);
		$this->assertSame('void', $this->rowBySubjectRef($provisioned['subjectRef'])['status']);
		$this->assertSame('Provisioned on a mistyped BSN', $this->rowBySubjectRef($provisioned['subjectRef'])['voidReason']);

	}//end testAVoidedPendingAccountNeverMatchesALoginAgain()

	public function testAnActiveAccountCannotBeVoided(): void {
		$service = $this->service();

		$account = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-live', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client']);

		$this->assertFalse($service->voidPending(subjectRef: $account['subjectRef'], reason: 'because'));
		$this->assertFalse($service->voidPending(subjectRef: $account['subjectRef'], reason: ''));

	}//end testAnActiveAccountCannotBeVoided()

	/**
	 * A clerk closes an active account: it becomes void with the reason on
	 * the row and never matches a login again. A pending, void or unknown
	 * account, or an empty reason, is refused.
	 *
	 * @return void
	 */
	public function testAnActiveAccountIsClosedWithItsReasonOnTheRow(): void {
		$service = $this->service();
		$closer  = new \OCA\Portaliq\Service\Identity\PortalAccountCloser(accounts: $service, sessions: $this->createMock(\OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface::class));

		$account = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-close', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client']);

		$this->assertNull($closer->closeActive(subjectRef: $account['subjectRef'], reason: '  '));
		$closed = $closer->closeActive(subjectRef: $account['subjectRef'], reason: 'Test account, cleaned up');

		$this->assertSame($account['subjectRef'], $closed['subjectRef']);
		$this->assertSame('gemeente-x', $closed['organisation']);
		$this->assertSame('void', $this->rowBySubjectRef($account['subjectRef'])['status']);
		$this->assertSame('Test account, cleaned up', $this->rowBySubjectRef($account['subjectRef'])['voidReason']);
		$this->assertNull($closer->closeActive(subjectRef: $account['subjectRef'], reason: 'again'));

		$login = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-close', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client']);
		$this->assertNotSame($account['subjectRef'], $login['subjectRef']);

		$pending = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-pending'));
		$this->assertNull($closer->closeActive(subjectRef: $pending['subjectRef'], reason: 'because'));
		$this->assertNull($closer->closeActive(subjectRef: 'no-such-subject', reason: 'because'));

	}//end testAnActiveAccountIsClosedWithItsReasonOnTheRow()

	/**
	 * identity-staff-account-screens T03 (REQ-ISA-004): a pending
	 * self-registration is approved into an active account; an account a
	 * clerk provisioned, or an active one, is not.
	 *
	 * @return void
	 */
	public function testAPendingSelfRegistrationIsApprovedAndNothingElseIs(): void {
		$service = $this->service();
		$registered = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', email: 'ans@example.org', provisionedBy: 'self-registration'));
		$byClerk = $service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-clerk', provisionedBy: 'clerk-anna'));

		$this->assertTrue($service->approvePending(subjectRef: $registered['subjectRef']));
		$this->assertSame('active', $this->rowBySubjectRef($registered['subjectRef'])['status']);
		$this->assertFalse($service->approvePending(subjectRef: $registered['subjectRef']), 'an active account is not pending');
		$this->assertFalse($service->approvePending(subjectRef: $byClerk['subjectRef']), 'a clerk-provisioned account activates on its own first sign-in');
		$this->assertSame('pending', $this->rowBySubjectRef($byClerk['subjectRef'])['status']);
		$this->assertFalse($service->approvePending(subjectRef: 'nobody'));

	}//end testAPendingSelfRegistrationIsApprovedAndNothingElseIs()

	/**
	 * No subject reference, or a write that does not land, creates no
	 * account: a sign-in and a provisioning both answer null.
	 *
	 * @return void
	 */
	public function testNoSubjectReferenceOrAFailedWriteCreatesNoAccount(): void {
		$this->assertNull($this->service()->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-1', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client', 'subjectRefOverride' => '']));
		$this->assertSame([], $this->store);

		$reader = $this->getMockBuilder(PortalObjectReader::class)->disableOriginalConstructor()->onlyMethods(['readCollection'])->getMock();
		$reader->method('readCollection')->willReturn([]);
		$writer = $this->getMockBuilder(PortalObjectWriter::class)->disableOriginalConstructor()->onlyMethods(['createObject'])->getMock();
		$writer->expects($this->once())->method('createObject')->willReturn(null);
		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturnOnConsecutiveCalls('', 'minted-ref');
		$service = new PortalAccountService($reader, $writer, $random);

		$this->assertNull($service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-1')), 'nothing minted');
		$this->assertNull($service->provision(run: new AccountProvisionRun(audience: 'client', organisation: 'gemeente-x', identityType: 'digid', identityRef: 'bsn-1')), 'write failed');

	}//end testNoSubjectReferenceOrAFailedWriteCreatesNoAccount()

	/**
	 * The row in the store, when there is exactly one.
	 *
	 * @return array<string, mixed>
	 */
	private function onlyRow(): array {
		$this->assertCount(1, $this->store);
		return array_values($this->store)[0];
	}//end onlyRow()

	/**
	 * The stored row carrying this subject reference.
	 *
	 * @param string $subjectRef The subject reference.
	 *
	 * @return array<string, mixed>
	 */
	private function rowBySubjectRef(string $subjectRef): array {
		foreach ($this->store as $row) {
			if (($row['subjectRef'] ?? '') === $subjectRef) {
				return $row;
			}
		}

		$this->fail('No row for subjectRef ' . $subjectRef);
	}//end rowBySubjectRef()

	/**
	 * The service over a fake OpenRegister store that answers reads and writes
	 * the way the real reader and writer do for this schema.
	 *
	 * @return PortalAccountService
	 */
	private function service(): PortalAccountService {
		$this->store = [];
		$counter = 0;
		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturnCallback(
			function () use (&$counter): string {
				$counter++;
				return 'generated-subject-ref-' . $counter;
			}
		);

		$writer = $this->getMockBuilder(PortalObjectWriter::class)
			->disableOriginalConstructor()
			->onlyMethods(['createObject', 'updateObject'])
			->getMock();
		$writer->method('createObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, array $data): array {
				$uuid = 'uuid-' . (count($this->store) + 1);
				$data['uuid'] = $uuid;
				$this->store[$uuid] = $data;
				return $data;
			}
		);
		$writer->method('updateObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, array $data): ?array {
				if (isset($this->store[$id]) === false) {
					return null;
				}

				$this->store[$id] = array_merge($this->store[$id], $data);
				return $this->store[$id];
			}
		);

		$reader = $this->getMockBuilder(PortalObjectReader::class)
			->disableOriginalConstructor()
			->onlyMethods(['readCollection'])
			->getMock();
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation = '', int $limit = 200, string $scopeClaim = '', string $contributingApp = '', mixed $via = null, string $audience = '', mixed $fields = null, array $filter = []): array {
				$matches = [];
				foreach ($this->store as $row) {
					if (($row[$scopeField] ?? null) !== $subjectRef) {
						continue;
					}

					if ($organisation !== '' && ($row['organisation'] ?? null) !== $organisation) {
						continue;
					}

					foreach ($filter as $key => $value) {
						if (($row[$key] ?? null) !== $value) {
							continue 2;
						}
					}

					$matches[] = $row;
				}

				return $matches;
			}
		);

		return new PortalAccountService($reader, $writer, $random);
	}//end service()

}//end class
