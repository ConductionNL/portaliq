<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\OidcClaimMapperService;
use PHPUnit\Framework\TestCase;

/**
 * portal-oidc-broker-login T05/T11: provider presets merge with a per-org
 * override; claims map to identityType/identityRef/subjectRef/audience with
 * subjectRef ALWAYS either the `derive` keyword or a validated-claim value —
 * NEVER a client-suppliable literal; and the LoA→trust mapping under-
 * privileges on ambiguity (an unmapped/missing LoA — or a malformed `loaMap`
 * VALUE — normalises to `low`, never higher).
 *
 * @spec openspec/changes/portal-oidc-broker-login/tasks.md#T05
 * @spec openspec/changes/portal-oidc-broker-login/tasks.md#T11
 * @spec openspec/specs/supplier-portal/spec.md#broker-loa-maps-to-portal-trust-under-privileging-on-ambiguity
 * @spec openspec/specs/supplier-portal/spec.md#scenario-the-subject-reference-is-server-derived-never-client-supplied
 */
class OidcClaimMapperServiceTest extends TestCase {

	private OidcClaimMapperService $mapper;

	protected function setUp(): void {
		parent::setUp();
		$this->mapper = new OidcClaimMapperService();

	}//end setUp()

	// -- applyPreset() --------------------------------------------------------

	public function testApplyPresetRejectsAnUnknownProvider(): void {
		$this->assertNull($this->mapper->applyPreset('not-a-real-provider', []));

	}//end testApplyPresetRejectsAnUnknownProvider()

	public function testApplyPresetFillsProviderDefaultsWhenTheOrgOmitsThem(): void {
		$merged = $this->mapper->applyPreset('digid', ['issuer' => 'https://broker.example', 'clientId' => 'c1', 'clientSecret' => 's1']);

		$this->assertNotNull($merged);
		$this->assertSame('digid', $merged['identityType']);
		$this->assertSame('DigiD', $merged['label']);
		$this->assertSame(['openid'], $merged['scopes']);
		$this->assertSame('client', $merged['audienceMap']);
		$this->assertSame('sub', $merged['identityRefClaim']);
		$this->assertSame('derive', $merged['subjectRefMap']);
		$this->assertSame('acr', $merged['loaClaim']);

	}//end testApplyPresetFillsProviderDefaultsWhenTheOrgOmitsThem()

	/**
	 * An eHerkenning sign-in is a business sign-in: identity type
	 * `eherkenning`, audience `supplier` (REQ-SEE-001).
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-an-eherkenning-sign-in-is-a-business-sign-in-req-see-001
	 */
	public function testTheEherkenningPresetIsABusinessSignin(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'https://broker.example', 'clientId' => 'c1', 'clientSecret' => 's1']);

		$this->assertSame('eherkenning', $config['identityType']);
		$this->assertSame('eHerkenning', $config['label']);
		$this->assertSame('supplier', $config['audienceMap']);
		$this->assertSame('acr', $config['loaClaim']);

		$mapped = $this->mapper->mapClaims(['sub' => 'kvk-12345678', 'acr' => 'eh3'], $config);
		$this->assertSame('eherkenning', $mapped['identityType']);
		$this->assertSame('supplier', $mapped['audience']);

	}//end testTheEherkenningPresetIsABusinessSignin()

	/**
	 * An eIDAS sign-in is a visitor from another EU country: identity type
	 * `eidas`, audience `client`, and a subject reference portaliq derives,
	 * never one taken from a citizen service number claim (REQ-SEE-002).
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-an-eidas-sign-in-is-a-visitor-from-another-eu-country-req-see-002
	 */
	public function testTheEidasPresetIsAClientWithADerivedSubject(): void {
		$config = $this->mapper->applyPreset('eidas', ['issuer' => 'https://broker.example', 'clientId' => 'c1', 'clientSecret' => 's1']);

		$this->assertSame('eidas', $config['identityType']);
		$this->assertSame('eIDAS', $config['label']);
		$this->assertSame('client', $config['audienceMap']);
		$this->assertSame('derive', $config['subjectRefMap']);

		$mapped = $this->mapper->mapClaims(['sub' => 'DE/NL/0123456789', 'bsn' => '999993653', 'acr' => 'substantial'], $config);
		$this->assertSame('eidas', $mapped['identityType']);
		$this->assertSame('client', $mapped['audience']);
		$this->assertSame('DE/NL/0123456789', $mapped['identityRef']);
		$this->assertNull($mapped['subjectRef']);
		$this->assertSame('substantial', $this->mapper->mapLoaToTrust(['acr' => 'substantial'], array_merge($config, ['loaMap' => ['substantial' => 'substantial']])));

	}//end testTheEidasPresetIsAClientWithADerivedSubject()

	public function testApplyPresetHonoursAnOrgScopesOverride(): void {
		$merged = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'scopes' => ['openid', 'kvk']]);

		$this->assertSame(['openid', 'kvk'], $merged['scopes']);

	}//end testApplyPresetHonoursAnOrgScopesOverride()

	public function testApplyPresetGenericAllowsAnIdentityTypeOverride(): void {
		$merged = $this->mapper->applyPreset('generic', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'identityType' => 'eidas']);

		$this->assertSame('eidas', $merged['identityType']);

	}//end testApplyPresetGenericAllowsAnIdentityTypeOverride()

	public function testApplyPresetRejectsAnInvalidIdentityTypeOverride(): void {
		// `portalAccount.identityType` is a closed register enum — an
		// override outside it must fail closed, never silently pass through.
		$this->assertNull($this->mapper->applyPreset('generic', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'identityType' => 'not-a-valid-enum-value']));

	}//end testApplyPresetRejectsAnInvalidIdentityTypeOverride()

	// -- mapClaims() ------------------------------------------------------------

	public function testMapClaimsDerivesSubjectRefByDefault(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's']);
		$mapped = $this->mapper->mapClaims(['sub' => 'kvk-12345678'], $config);

		$this->assertSame('eherkenning', $mapped['identityType']);
		$this->assertSame('kvk-12345678', $mapped['identityRef']);
		// 'derive' means the CALLER (PortalAccountService) mints/reuses —
		// never a claim value, and NEVER a request parameter.
		$this->assertNull($mapped['subjectRef']);
		$this->assertSame('supplier', $mapped['audience']);

	}//end testMapClaimsDerivesSubjectRefByDefault()

	public function testMapClaimsReadsAConfiguredSubjectRefClaim(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['subjectRef' => 'claim:pairwise_id']]);
		$mapped = $this->mapper->mapClaims(['sub' => 'kvk-1', 'pairwise_id' => 'stable-ref-1'], $config);

		$this->assertSame('stable-ref-1', $mapped['subjectRef']);

	}//end testMapClaimsReadsAConfiguredSubjectRefClaim()

	public function testMapClaimsFailsClosedWhenAConfiguredSubjectRefClaimIsAbsent(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['subjectRef' => 'claim:missing_claim']]);

		$this->assertNull($this->mapper->mapClaims(['sub' => 'kvk-1'], $config));

	}//end testMapClaimsFailsClosedWhenAConfiguredSubjectRefClaimIsAbsent()

	public function testMapClaimsTreatsAnyOtherLiteralSubjectRefMappingAsDeriveNeverAStaticValue(): void {
		// A bare literal (not `derive`, not `claim:...`) can never be a safe
		// per-user subjectRef (it would collide across every user) — it must
		// be treated as `derive`, never as a dangerous shared literal.
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['subjectRef' => 'some-literal-typo']]);
		$mapped = $this->mapper->mapClaims(['sub' => 'kvk-1'], $config);

		$this->assertNull($mapped['subjectRef']);

	}//end testMapClaimsTreatsAnyOtherLiteralSubjectRefMappingAsDeriveNeverAStaticValue()

	public function testMapClaimsFailsClosedWhenIdentityRefClaimIsAbsent(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's']);

		$this->assertNull($this->mapper->mapClaims([], $config));

	}//end testMapClaimsFailsClosedWhenIdentityRefClaimIsAbsent()

	public function testMapClaimsSupportsAFixedAudienceLiteral(): void {
		$config = $this->mapper->applyPreset('generic', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['audience' => 'citizen']]);
		$mapped = $this->mapper->mapClaims(['sub' => 'x'], $config);

		$this->assertSame('citizen', $mapped['audience']);

	}//end testMapClaimsSupportsAFixedAudienceLiteral()

	public function testMapClaimsSupportsAClaimReferencedAudience(): void {
		$config = $this->mapper->applyPreset('generic', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['audience' => 'claim:role']]);
		$mapped = $this->mapper->mapClaims(['sub' => 'x', 'role' => 'client'], $config);

		$this->assertSame('client', $mapped['audience']);

	}//end testMapClaimsSupportsAClaimReferencedAudience()

	public function testMapClaimsFailsClosedWhenAClaimReferencedAudienceIsAbsent(): void {
		$config = $this->mapper->applyPreset('generic', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['audience' => 'claim:role']]);

		$this->assertNull($this->mapper->mapClaims(['sub' => 'x'], $config));

	}//end testMapClaimsFailsClosedWhenAClaimReferencedAudienceIsAbsent()

	// -- mapLoaToTrust() --------------------------------------------------------

	public function testARecognisedLoaMapsToItsConfiguredTrust(): void {
		$config = $this->mapper->applyPreset('digid', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'loaMap' => ['urn:broker:loa:high' => 'high', 'urn:broker:loa:mid' => 'substantial']]);

		$this->assertSame('high', $this->mapper->mapLoaToTrust(['acr' => 'urn:broker:loa:high'], $config));
		$this->assertSame('substantial', $this->mapper->mapLoaToTrust(['acr' => 'urn:broker:loa:mid'], $config));

	}//end testARecognisedLoaMapsToItsConfiguredTrust()

	public function testAnUnmappedLoaMapsToLowNeverHigher(): void {
		$config = $this->mapper->applyPreset('digid', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'loaMap' => ['urn:broker:loa:high' => 'high']]);

		$this->assertSame('low', $this->mapper->mapLoaToTrust(['acr' => 'urn:broker:loa:unknown-value'], $config));

	}//end testAnUnmappedLoaMapsToLowNeverHigher()

	public function testAMissingLoaClaimMapsToLow(): void {
		$config = $this->mapper->applyPreset('digid', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'loaMap' => ['urn:broker:loa:high' => 'high']]);

		$this->assertSame('low', $this->mapper->mapLoaToTrust([], $config));

	}//end testAMissingLoaClaimMapsToLow()

	public function testAMalformedLoaMapValueNormalisesToLowNotAFatalError(): void {
		// A typo'd loaMap VALUE (not one of low|substantial|high) must still
		// fail closed to `low` via the shared trust normaliser — never throw,
		// never widen.
		$config = $this->mapper->applyPreset('digid', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'loaMap' => ['urn:broker:loa:high' => 'SUPER-ADMIN-TRUST-TYPO']]);

		$this->assertSame('low', $this->mapper->mapLoaToTrust(['acr' => 'urn:broker:loa:high'], $config));

	}//end testAMalformedLoaMapValueNormalisesToLowNotAFatalError()

	public function testACustomLoaClaimNameIsHonoured(): void {
		$config = $this->mapper->applyPreset('generic', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'loaClaim' => 'assurance_level', 'loaMap' => ['high-assurance' => 'high']]);

		$this->assertSame('high', $this->mapper->mapLoaToTrust(['assurance_level' => 'high-assurance'], $config));

	}//end testACustomLoaClaimNameIsHonoured()

	public function testProviderLabelsListsAllPresets(): void {
		$labels = $this->mapper->providerLabels();

		$this->assertSame(
			['digid' => 'DigiD', 'eherkenning' => 'eHerkenning', 'eidas' => 'eIDAS', 'yivi' => 'Yivi', 'generic' => 'Inloggen'],
			$labels
		);

	}//end testProviderLabelsListsAllPresets()

	/**
	 * The Yivi preset signs in a `yivi` account for the client audience.
	 *
	 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T05
	 */
	public function testTheYiviPresetIsAClientIdentityOfItsOwnType(): void {
		$config = $this->mapper->applyPreset('yivi', []);

		$this->assertSame('yivi', $config['identityType']);
		$this->assertSame('client', $config['audienceMap']);
		$this->assertSame('Yivi', $config['label']);

	}//end testTheYiviPresetIsAClientIdentityOfItsOwnType()

	// -- branch (signin-eherkenning-branch REQ-SEB-001) -------------------------

	public function testABranchClaimOfTwelveDigitsIsMapped(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['branch' => 'urn:etoegang:1.9:ServiceRestriction:Vestigingsnr']]);
		$mapped = $this->mapper->mapClaims(['sub' => 'kvk-1', 'urn:etoegang:1.9:ServiceRestriction:Vestigingsnr' => '000012345678'], $config);

		$this->assertSame('000012345678', $mapped['branch']);

	}//end testABranchClaimOfTwelveDigitsIsMapped()

	public function testAMalformedBranchIsDroppedAndTheLoginGoesOn(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['branch' => 'vestiging']]);

		foreach (['12345', '00001234567X', '0000123456789', ['000012345678']] as $bad) {
			$mapped = $this->mapper->mapClaims(['sub' => 'kvk-1', 'vestiging' => $bad], $config);
			$this->assertNotNull($mapped, 'a bad branch never refuses the login');
			$this->assertSame('', $mapped['branch']);
		}

	}//end testAMalformedBranchIsDroppedAndTheLoginGoesOn()

	public function testNoBranchClaimConfiguredMapsNone(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's']);
		$mapped = $this->mapper->mapClaims(['sub' => 'kvk-1', 'branch' => '000012345678'], $config);

		$this->assertSame('', $mapped['branch'], 'the preset names no branch claim, so none is read');

	}//end testNoBranchClaimConfiguredMapsNone()

	// -- kvk (site-mandates-the-represented-manage D8, T0) ---------------------

	/**
	 * The company's KVK number travels beside the person: `identityRef` stays
	 * the per-person reference and `kvk` carries the company.
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/tasks.md#t0
	 */
	public function testTheKvkClaimTravelsBesideThePerson(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['identityRef' => 'sub', 'kvk' => 'urn:etoegang:kvk']]);
		$mapped = $this->mapper->mapClaims(['sub' => 'person-7f3', 'urn:etoegang:kvk' => ' 87654321 '], $config);

		$this->assertSame('person-7f3', $mapped['identityRef']);
		$this->assertSame('87654321', $mapped['kvk']);
		$this->assertSame('87654321', $this->mapper->mapClaims(['sub' => 'person-7f3', 'urn:etoegang:kvk' => 87654321], $config)['kvk']);

	}//end testTheKvkClaimTravelsBesideThePerson()

	/**
	 * A missing, malformed or unconfigured KVK claim gives no company, and the
	 * login goes on as the person alone.
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/tasks.md#t0
	 */
	public function testAMissingKvkClaimGivesNoCompany(): void {
		$config = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's', 'claimMap' => ['kvk' => 'kvkNummer']]);

		foreach ([null, '', '1234567', '123456789', '8765432X', ['87654321'], 87654321.0] as $bad) {
			$claims = ['sub' => 'person-7f3'];
			if ($bad !== null) {
				$claims['kvkNummer'] = $bad;
			}

			$mapped = $this->mapper->mapClaims($claims, $config);
			$this->assertNotNull($mapped, 'a bad KVK claim never refuses the login');
			$this->assertSame('', $mapped['kvk']);
		}

		$preset = $this->mapper->applyPreset('eherkenning', ['issuer' => 'i', 'clientId' => 'c', 'clientSecret' => 's']);
		$this->assertSame('', $preset['kvkClaim'], 'no preset names a KVK claim');
		$this->assertSame('', $this->mapper->mapClaims(['sub' => '87654321', 'kvk' => '87654321'], $preset)['kvk']);

	}//end testAMissingKvkClaimGivesNoCompany()


	public function testMapClaimsFailsClosedWithoutAnAudienceMapping(): void {
		$this->assertNull($this->mapper->mapClaims(['sub' => 'x'], ['identityType' => 'person', 'audienceMap' => '']));
	}//end testMapClaimsFailsClosedWithoutAnAudienceMapping()

	public function testANonArrayLoaMapMapsToLow(): void {
		$this->assertSame('low', $this->mapper->mapLoaToTrust(['acr' => 'high'], ['loaMap' => 'high']));
	}//end testANonArrayLoaMapMapsToLow()
}//end class
