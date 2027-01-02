<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\PortalAccountService;
use OCA\Portaliq\Service\PortalObjectReader;
use OCA\Portaliq\Service\PortalObjectWriter;
use OCP\Security\ISecureRandom;
use PHPUnit\Framework\TestCase;

/**
 * portal-oidc-broker-login T08: find-or-create `portalAccount` keyed on
 * `(identityType, identityRef, organisation)`. A brand-new identity mints a
 * fresh, cryptographically random subjectRef (or reuses a validated-claim
 * override, never a request parameter); an EXISTING account's OWN subjectRef
 * always wins on a later login, regardless of any override — a stable
 * identity never gets a second, colliding subjectRef.
 *
 * @spec openspec/changes/portal-oidc-broker-login/tasks.md#T08
 * @spec openspec/specs/supplier-portal/spec.md#the-subject-reference-is-server-derived-never-client-supplied
 */
class PortalAccountServiceTest extends TestCase {

	public function testANewIdentityMintsAFreshSubjectRefWhenNoOverrideIsGiven(): void {
		[$service] = $this->serviceWithStore();

		$account = $service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'kvk-1', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'supplier']);

		$this->assertNotNull($account);
		$this->assertTrue($account['isNew']);
		$this->assertNotSame('', $account['subjectRef']);

	}//end testANewIdentityMintsAFreshSubjectRefWhenNoOverrideIsGiven()

	/**
	 * A new account's row, field by field and in order, and the answer.
	 */
	public function testANewAccountRowHasItsFieldsInOrder(): void {
		$written = [];
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->expects($this->once())->method('createObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, array $data) use (&$written) {
				$written = [$register, $schema, $scopeField, $subjectRef, $organisation, $data];
				return $data;
			}
		);
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturn([]);
		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturn('minted-1');

		$account = (new PortalAccountService($reader, $writer, $random))->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-1', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client']);

		$this->assertSame(['subjectRef' => 'minted-1', 'isNew' => true, 'audience' => 'client'], $account);
		$this->assertSame(['portaliq', 'portalAccount', '', '', 'gemeente-x'], array_slice($written, 0, 5));
		$this->assertSame(['audience', 'identityType', 'identityRef', 'subjectRef', 'organisation', 'status', 'lastLoginAt'], array_keys($written[5]));
		$this->assertSame(['client', 'digid', 'bsn-1', 'minted-1', 'gemeente-x', 'active'], array_slice(array_values($written[5]), 0, 6));

	}//end testANewAccountRowHasItsFieldsInOrder()

	/**
	 * A sign-in keeps the time it replaces as `previousLoginAt`; the first
	 * sign-in writes only `lastLoginAt`.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-login-keeps-the-time-of-the-sign-in-before-it
	 */
	public function testASignInKeepsTheTimeOfTheSignInBeforeIt(): void {
		$writes = [];
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('updateObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, array|\Closure $data) use (&$writes) {
				$writes[] = [$id, $data];
				return $data;
			}
		);
		$service = new PortalAccountService($this->createMock(PortalObjectReader::class), $writer, $this->createMock(ISecureRandom::class));

		$service->stampLogin(account: ['id' => 'acc-1', 'lastLoginAt' => '2026-11-28T19:12:00+01:00']);
		$service->stampLogin(account: ['id' => 'acc-2']);
		$service->stampLogin(account: ['id' => 'acc-3', 'lastLoginAt' => ' ']);

		$this->assertSame('acc-1', $writes[0][0]);
		$this->assertSame(['lastLoginAt', 'previousLoginAt'], array_keys($writes[0][1]));
		$this->assertSame('2026-11-28T19:12:00+01:00', $writes[0][1]['previousLoginAt']);
		$this->assertNotFalse(strtotime($writes[0][1]['lastLoginAt']));
		$this->assertSame(['lastLoginAt'], array_keys($writes[1][1]));
		$this->assertSame(['lastLoginAt'], array_keys($writes[2][1]));

	}//end testASignInKeepsTheTimeOfTheSignInBeforeIt()

	/**
	 * The client claims carry the client organisation onto the account itself,
	 * because the client team is read by that field; an account that already
	 * holds both is not written again.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-client-administrator-sees-the-portal-team-against-the-seats-req-cou-002
	 */
	public function testClientClaimsCarryTheClientOrganisationOntoTheAccount(): void {
		$writes = [];
		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('updateObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, array|\Closure $data) use (&$writes) {
				$writes[] = [$id, $data];
				return $data;
			}
		);
		$service = new PortalAccountService($this->createMock(PortalObjectReader::class), $writer, $this->createMock(ISecureRandom::class));
		$claims  = ['pipelinq' => ['clientOrganisation' => 'client-1', 'contactId' => 'contact-1']];
		$values  = ['clientOrganisation' => 'client-1', 'contactId' => 'contact-1'];

		// Claims already held, the account's own field still missing (an account linked before the field existed).
		$this->assertTrue($service->setClaims(account: ['id' => 'acc-1', 'claims' => $claims], appId: 'pipelinq', values: $values));
		// Both held: nothing to write.
		$this->assertTrue($service->setClaims(account: ['id' => 'acc-2', 'claims' => $claims, 'clientOrganisation' => 'client-1'], appId: 'pipelinq', values: $values));
		// The link is gone: the field empties with the claim.
		$this->assertTrue($service->setClaims(account: ['id' => 'acc-3', 'claims' => $claims, 'clientOrganisation' => 'client-1'], appId: 'pipelinq', values: ['clientOrganisation' => null, 'contactId' => null]));
		// Claims that do not name a client organisation leave the field alone.
		$this->assertTrue($service->setClaims(account: ['id' => 'acc-4', 'clientOrganisation' => 'client-1'], appId: 'other', values: ['seat' => '2']));
		// An invited person has no contact behind them: a sign-in without a link keeps their organisation.
		$this->assertTrue($service->setClaims(account: ['id' => 'acc-5', 'clientOrganisation' => 'client-1'], appId: 'pipelinq', values: ['clientOrganisation' => null, 'contactId' => null]));
		// A link to another client moves the person there.
		$this->assertTrue($service->setClaims(account: ['id' => 'acc-6', 'claims' => $claims, 'clientOrganisation' => 'client-1'], appId: 'pipelinq', values: ['clientOrganisation' => 'client-2', 'contactId' => 'contact-2']));

		$this->assertSame(['acc-1', 'acc-3', 'acc-4', 'acc-6'], array_column($writes, 0));
		$this->assertSame('client-1', $writes[0][1]['clientOrganisation']);
		$this->assertSame($claims, $writes[0][1]['claims']);
		$this->assertSame('', $writes[1][1]['clientOrganisation']);
		$this->assertArrayNotHasKey('pipelinq', $writes[1][1]['claims']);
		$this->assertArrayNotHasKey('clientOrganisation', $writes[2][1]);
		$this->assertSame('client-2', $writes[3][1]['clientOrganisation']);

	}//end testClientClaimsCarryTheClientOrganisationOntoTheAccount()

	public function testANewIdentityUsesAValidatedClaimOverrideWhenGiven(): void {
		[$service] = $this->serviceWithStore();

		$account = $service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'kvk-1', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'supplier', 'subjectRefOverride' => 'claim-derived-ref-1']);

		$this->assertSame('claim-derived-ref-1', $account['subjectRef']);
		$this->assertTrue($account['isNew']);

	}//end testANewIdentityUsesAValidatedClaimOverrideWhenGiven()

	public function testAReturningIdentityReusesItsOwnExistingSubjectRefRegardlessOfAnyOverride(): void {
		[$service] = $this->serviceWithStore();

		$first = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-pseudonym-1', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client']);
		$second = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'bsn-pseudonym-1', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client', 'subjectRefOverride' => 'a-different-claim-value']);

		$this->assertSame($first['subjectRef'], $second['subjectRef']);
		$this->assertFalse($second['isNew']);

	}//end testAReturningIdentityReusesItsOwnExistingSubjectRefRegardlessOfAnyOverride()

	/**
	 * An account an app invited as `employer` stays an employer when the
	 * person signs in through eHerkenning, whose preset proposes `supplier`.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-existing-accounts-audience-wins-over-the-sign-in-routes
	 */
	public function testAReturningIdentityKeepsItsOwnAudience(): void {
		[$service] = $this->serviceWithStore();

		$first  = $service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'kvk-7', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'employer']);
		$second = $service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'kvk-7', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'supplier']);

		$this->assertSame('employer', $first['audience']);
		$this->assertSame('employer', $second['audience']);
		$this->assertSame($first['subjectRef'], $second['subjectRef']);

	}//end testAReturningIdentityKeepsItsOwnAudience()

	/**
	 * A new account takes the audience the sign-in route proposes.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-existing-accounts-audience-wins-over-the-sign-in-routes
	 */
	public function testANewIdentityTakesTheProposedAudience(): void {
		[$service] = $this->serviceWithStore();

		$account = $service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'kvk-8', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'supplier']);

		$this->assertSame('supplier', $account['audience']);

	}//end testANewIdentityTakesTheProposedAudience()

	public function testDifferentOrganisationsGetDistinctAccountsForTheSameIdentityRef(): void {
		[$service] = $this->serviceWithStore();

		$orgA = $service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'kvk-shared', 'organisation' => 'gemeente-a'], proposal: ['audience' => 'supplier']);
		$orgB = $service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'kvk-shared', 'organisation' => 'gemeente-b'], proposal: ['audience' => 'supplier']);

		$this->assertNotSame($orgA['subjectRef'], $orgB['subjectRef']);

	}//end testDifferentOrganisationsGetDistinctAccountsForTheSameIdentityRef()

	public function testDifferentIdentityTypesGetDistinctAccountsForTheSameIdentityRefValue(): void {
		[$service] = $this->serviceWithStore();

		$digid = $service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'shared-value', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'client']);
		$eherkenning = $service->findOrCreate(identity: ['identityType' => 'eherkenning', 'identityRef' => 'shared-value', 'organisation' => 'gemeente-x'], proposal: ['audience' => 'supplier']);

		$this->assertNotSame($digid['subjectRef'], $eherkenning['subjectRef']);

	}//end testDifferentIdentityTypesGetDistinctAccountsForTheSameIdentityRefValue()

	public function testMissingRequiredFieldsFailsClosed(): void {
		[$service] = $this->serviceWithStore();

		$this->assertNull($service->findOrCreate(identity: ['identityType' => '', 'identityRef' => 'x', 'organisation' => 'o'], proposal: ['audience' => 'supplier']));
		$this->assertNull($service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => '', 'organisation' => 'o'], proposal: ['audience' => 'supplier']));
		$this->assertNull($service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'x', 'organisation' => ''], proposal: ['audience' => 'supplier']));

	}//end testMissingRequiredFieldsFailsClosed()

	public function testAnOpenRegisterWriteFailureFailsClosed(): void {
		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturn([]);

		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('createObject')->willReturn(null);

		$random = $this->createMock(ISecureRandom::class);
		$random->method('generate')->willReturn('generated-subject-ref');

		$service = new PortalAccountService($reader, $writer, $random);

		$this->assertNull($service->findOrCreate(identity: ['identityType' => 'digid', 'identityRef' => 'x', 'organisation' => 'o'], proposal: ['audience' => 'client']));

	}//end testAnOpenRegisterWriteFailureFailsClosed()

	/**
	 * @return array{0: PortalAccountService}
	 */
	private function serviceWithStore(): array {
		$store = [];
		$random = $this->createMock(ISecureRandom::class);
		$counter = 0;
		$random->method('generate')->willReturnCallback(function () use (&$counter) {
			$counter++;
			return 'generated-subject-ref-' . $counter;
		});

		$writer = $this->createMock(PortalObjectWriter::class);
		$writer->method('createObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, array $data) use (&$store) {
				$uuid = 'uuid-' . (count($store) + 1);
				$data['uuid'] = $uuid;
				$store[$uuid] = $data;
				return $data;
			}
		);
		$writer->method('updateObject')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation, string $id, array $data) use (&$store) {
				if (isset($store[$id]) === false) {
					return null;
				}

				$store[$id] = array_merge($store[$id], $data);
				return $store[$id];
			}
		);

		$reader = $this->createMock(PortalObjectReader::class);
		$reader->method('readCollection')->willReturnCallback(
			function (string $register, string $schema, string $scopeField, string $subjectRef, string $organisation = '', int $limit = 200, string $scopeClaim = '', string $contributingApp = '', mixed $via = null, string $audience = '', mixed $fields = null, array $filter = []) use (&$store) {
				$matches = [];
				foreach ($store as $row) {
					if (($row[$scopeField] ?? null) !== $subjectRef) {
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

		return [new PortalAccountService($reader, $writer, $random)];
	}//end serviceWithStore()

}//end class
