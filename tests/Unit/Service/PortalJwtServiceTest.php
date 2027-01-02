<?php

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use InvalidArgumentException;
use OCA\Portaliq\Service\PortalJwtService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Unit tests for the portal auth-edge JWT service. Proves the token round-trips
 * and, critically, that forged / tampered / expired tokens FAIL CLOSED. Also
 * pins the A6 `X-Portal-Subject` assertion WIRE FORMAT (header + exact claim
 * set, as literals) so receiver-side verifiers templated in domain apps can
 * rely on a frozen shape — any drift fails this suite loudly.
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
 * @spec openspec/changes/archive/2026-09-07-field-projection/tasks.md#T4
 */
class PortalJwtServiceTest extends TestCase {

	private const SECRET = 'unit-test-signing-secret-000000000';

	public function testRoundTripReturnsClaims(): void {
		$jwt = new PortalJwtService(self::SECRET);
		$token = $jwt->createSession(
			subject: ['subjectRef' => 'supplier-1', 'audience' => 'supplier', 'organisation' => 'gemeente-x', 'jti' => 'jti-1'],
			options: ['trust' => 'EH3', 'roles' => ['supplier:read']]
		);

		$claims = $jwt->validate($token);
		$this->assertSame('supplier-1', $claims['sub']);
		$this->assertSame('supplier', $claims['audience']);
		$this->assertSame('gemeente-x', $claims['organisation']);
		$this->assertSame('jti-1', $claims['jti']);
		$this->assertSame('EH3', $claims['trust']);
		$this->assertSame('portaliq', $claims['iss']);
		$this->assertContains('supplier:read', $claims['roles']);

	}//end testRoundTripReturnsClaims()

	/**
	 * A broker login's way in is signed, and `nextcloud` is never signed as one.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
	 */
	public function testTheWayInIsSignedButNeverAsNextcloud(): void {
		$jwt = new PortalJwtService(self::SECRET);

		$digid = $jwt->validate($jwt->createSession(subject: ['subjectRef' => 's', 'audience' => 'client', 'organisation' => 'o', 'jti' => 'j1'], options: ['context' => ['wayIn' => 'digid']]));
		$this->assertSame('digid', $digid['wayIn']);

		$forged = $jwt->validate($jwt->createSession(subject: ['subjectRef' => 's', 'audience' => 'client', 'organisation' => 'o', 'jti' => 'j2'], options: ['context' => ['wayIn' => 'nextcloud']]));
		$this->assertArrayNotHasKey('wayIn', $forged);

		$none = $jwt->validate($jwt->createSession(subject: ['subjectRef' => 's', 'audience' => 'client', 'organisation' => 'o', 'jti' => 'j3']));
		$this->assertArrayNotHasKey('wayIn', $none);
	}//end testTheWayInIsSignedButNeverAsNextcloud()

	public function testTamperedPayloadIsRejected(): void {
		$jwt = new PortalJwtService(self::SECRET);
		$token = $jwt->createSession(
			subject: ['subjectRef' => 'supplier-1', 'audience' => 'supplier', 'organisation' => 'gemeente-x', 'jti' => 'jti-1']
		);

		// Flip the middle (claims) segment.
		[$h, $c, $s] = explode('.', $token);
		$forged = $h . '.' . $c . 'x.' . $s;

		$this->expectException(RuntimeException::class);
		$jwt->validate($forged);

	}//end testTamperedPayloadIsRejected()

	public function testForeignSecretIsRejected(): void {
		$minter = new PortalJwtService(self::SECRET);
		$verifier = new PortalJwtService('a-completely-different-secret-000');
		$token = $minter->createSession(
			subject: ['subjectRef' => 'supplier-1', 'audience' => 'supplier', 'organisation' => 'gemeente-x', 'jti' => 'jti-1']
		);

		$this->expectException(RuntimeException::class);
		$verifier->validate($token);

	}//end testForeignSecretIsRejected()

	public function testExpiredTokenIsRejected(): void {
		$jwt = new PortalJwtService(self::SECRET);
		$token = $jwt->createSession(
			subject: ['subjectRef' => 'supplier-1', 'audience' => 'supplier', 'organisation' => 'gemeente-x', 'jti' => 'jti-1'],
			options: ['trust' => '', 'roles' => [], 'ttl' => -10]
		);

		$this->expectException(RuntimeException::class);
		$this->expectExceptionMessage('Expired');
		$jwt->validate($token);

	}//end testExpiredTokenIsRejected()

	public function testMalformedTokenIsRejected(): void {
		$jwt = new PortalJwtService(self::SECRET);
		$this->expectException(RuntimeException::class);
		$jwt->validate('not-a-jwt');

	}//end testMalformedTokenIsRejected()

	public function testShortSecretIsRejected(): void {
		$this->expectException(InvalidArgumentException::class);
		new PortalJwtService('too-short');

	}//end testShortSecretIsRejected()

	public function testAssertionWireFormatIsPinnedForReceiverVerifiers(): void {
		$jwt = new PortalJwtService(self::SECRET);
		$assertion = $jwt->createAssertion(subject: ['subjectRef' => 's1', 'audience' => 'supplier', 'organisation' => 'org-1', 'trust' => 'low', 'jti' => 'session-jti-1']);

		// COMPATIBILITY PIN — deliberately asserts LITERALS, not the class
		// constants: receiver-side X-Portal-Subject verifiers in domain apps
		// are templated against exactly this shape. If this test fails, the
		// assertion wire format changed and every receiver breaks — treat it
		// as a breaking contract change, never "fix" the literals casually.
		$parts = explode('.', $assertion);
		$this->assertCount(3, $parts);

		// Header: exactly HS256 / JWT, nothing else.
		$header = json_decode($this->b64UrlDecode($parts[0]), true);
		$this->assertSame(['alg' => 'HS256', 'typ' => 'JWT'], $header);

		// Claims: the exact key set, in the exact serialisation order.
		$claims = json_decode($this->b64UrlDecode($parts[1]), true);
		$this->assertIsArray($claims);
		$this->assertSame(
			['sub', 'audience', 'organisation', 'trust', 'jti', 'use', 'iat', 'exp', 'iss'],
			array_keys($claims)
		);

		// Every claim value, explicitly.
		$this->assertSame('s1', $claims['sub']);
		$this->assertSame('supplier', $claims['audience']);
		$this->assertSame('org-1', $claims['organisation']);
		$this->assertSame('low', $claims['trust']);
		$this->assertSame('session-jti-1', $claims['jti']);
		$this->assertSame('assertion', $claims['use']);
		$this->assertIsInt($claims['iat']);
		$this->assertIsInt($claims['exp']);
		$this->assertSame(60, ($claims['exp'] - $claims['iat']));
		$this->assertSame('portaliq', $claims['iss']);

		// And the mint validates against its own signature (HS256 intact).
		$this->assertSame($claims, $jwt->validate($assertion));

	}//end testAssertionWireFormatIsPinnedForReceiverVerifiers()


	/**
	 * #804, case-actions-sign-a-document D3: an action that declares a
	 * `scopeClaim` puts its server-resolved value inside the signed assertion
	 * as exactly ONE extra claim, named after the claim (the part after the
	 * app prefix). Filinq's signing receiver reads `signerEmail` from here and
	 * refuses every act without it.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-frozen-assertion-wire-format
	 */
	public function testAssertionWithScopeClaimHasExactlyTenClaims(): void {
		$jwt = new PortalJwtService(self::SECRET);
		foreach (['signerEmail', 'filinq.signerEmail'] as $declared) {
			$assertion = $jwt->createAssertion(subject: ['subjectRef' => 's1', 'audience' => 'signer', 'organisation' => 'org-1', 'trust' => 'substantial', 'jti' => 'session-jti-1'], options: ['scopeClaim' => $declared, 'scopeValue' => 'signer@example.org']);

			$claims = json_decode($this->b64UrlDecode(explode('.', $assertion)[1]), true);
			$this->assertSame(
				['sub', 'audience', 'organisation', 'trust', 'jti', 'use', 'iat', 'exp', 'iss', 'signerEmail'],
				array_keys($claims),
				$declared
			);
			$this->assertSame('signer@example.org', $claims['signerEmail']);
		}

	}//end testAssertionWithScopeClaimHasExactlyTenClaims()

	/**
	 * An action scoped by the session's company forwards that company as the
	 * one extra claim `kvk`, and nothing else extra.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-29-scope-by-the-session-company/tasks.md#3
	 */
	public function testASessionCompanyScopeAddsExactlyTheKvkClaim(): void {
		$assertion = (new PortalJwtService(signingSecret: self::SECRET))->createAssertion(subject: ['subjectRef' => 'emp-1', 'audience' => 'employer', 'organisation' => 'org-1', 'trust' => 'substantial', 'jti' => 'session-jti-1'], options: ['scopeClaim' => 'session.kvk', 'scopeValue' => '12345678']);

		$claims = json_decode(json: $this->b64UrlDecode(encoded: explode(separator: '.', string: $assertion)[1]), associative: true);
		$this->assertSame(
			expected: ['sub', 'audience', 'organisation', 'trust', 'jti', 'use', 'iat', 'exp', 'iss', 'kvk'],
			actual: array_keys(array: $claims)
		);
		$this->assertSame(expected: '12345678', actual: $claims['kvk']);

	}//end testASessionCompanyScopeAddsExactlyTheKvkClaim()


	/**
	 * A scope claim can never overwrite a frozen claim, and an empty value or
	 * a malformed name adds nothing: the assertion keeps its nine claims.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-frozen-assertion-wire-format
	 */
	public function testAReservedOrEmptyScopeClaimLeavesTheNineClaims(): void {
		$jwt = new PortalJwtService(self::SECRET);
		foreach ([['sub', 'someone-else'], ['filinq.iss', 'evil'], ['signerEmail', ''], ['', 'x'], ['bad name', 'x']] as [$declared, $value]) {
			$assertion = $jwt->createAssertion(subject: ['subjectRef' => 's1', 'audience' => 'signer', 'organisation' => 'org-1', 'trust' => 'low', 'jti' => 'session-jti-1'], options: ['scopeClaim' => $declared, 'scopeValue' => $value]);

			$claims = json_decode($this->b64UrlDecode(explode('.', $assertion)[1]), true);
			$this->assertSame(['sub', 'audience', 'organisation', 'trust', 'jti', 'use', 'iat', 'exp', 'iss'], array_keys($claims), $declared);
			$this->assertSame('s1', $claims['sub']);
			$this->assertSame('portaliq', $claims['iss']);
		}

	}//end testAReservedOrEmptyScopeClaimLeavesTheNineClaims()

	/**
	 * Decision 173 (Q-dossiq-L2-5): a session acting for a company branch puts
	 * that branch on the assertion as ONE optional `branch` claim, after the
	 * nine frozen ones and before a declared scope claim. A session without a
	 * branch keeps exactly the nine (the pin above).
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-frozen-assertion-wire-format
	 */
	public function testABranchSessionAddsExactlyTheOptionalBranchClaim(): void {
		$jwt = new PortalJwtService(self::SECRET);
		$assertion = $jwt->createAssertion(subject: ['subjectRef' => 's1', 'audience' => 'business', 'organisation' => 'org-1', 'trust' => 'substantial', 'jti' => 'session-jti-1'], options: ['optional' => ['branch' => '000012345678']]);

		$claims = json_decode($this->b64UrlDecode(explode('.', $assertion)[1]), true);
		$this->assertSame(
			['sub', 'audience', 'organisation', 'trust', 'jti', 'use', 'iat', 'exp', 'iss', 'branch'],
			array_keys($claims)
		);
		$this->assertSame('000012345678', $claims['branch']);

		// With a scope claim too: the nine, then branch, then the scope claim.
		$assertion = $jwt->createAssertion(subject: ['subjectRef' => 's1', 'audience' => 'business', 'organisation' => 'org-1', 'trust' => 'substantial', 'jti' => 'session-jti-1'], options: ['scopeClaim' => 'signerEmail', 'scopeValue' => 'signer@example.org', 'optional' => ['branch' => '000012345678']]);
		$claims = json_decode($this->b64UrlDecode(explode('.', $assertion)[1]), true);
		$this->assertSame(
			['sub', 'audience', 'organisation', 'trust', 'jti', 'use', 'iat', 'exp', 'iss', 'branch', 'signerEmail'],
			array_keys($claims)
		);

	}//end testABranchSessionAddsExactlyTheOptionalBranchClaim()


	/**
	 * A declared client role adds exactly one claim, after the branch and before a scope claim; an empty one adds none.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/signing-role-in-assertion/specs/portal-contribution-contract/spec.md
	 */
	public function testAClientRoleAddsExactlyTheOptionalRoleClaim(): void {
		$jwt = new PortalJwtService(self::SECRET);
		$assertion = $jwt->createAssertion(subject: ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'trust' => 'substantial', 'jti' => 'session-jti-1'], options: ['scopeClaim' => 'clientId', 'scopeValue' => 'client-1', 'optional' => ['branch' => '000012345678', 'clientRole' => 'administrator']]);
		$claims = json_decode($this->b64UrlDecode(explode('.', $assertion)[1]), true);
		$this->assertSame(
			['sub', 'audience', 'organisation', 'trust', 'jti', 'use', 'iat', 'exp', 'iss', 'branch', 'clientRole', 'clientId'],
			array_keys($claims)
		);
		$this->assertSame('administrator', $claims['clientRole']);

		$bare = $jwt->createAssertion(subject: ['subjectRef' => 's1', 'audience' => 'client', 'organisation' => 'org-1', 'trust' => 'substantial', 'jti' => 'j'], options: ['optional' => ['clientRole' => '']]);
		$claims = json_decode($this->b64UrlDecode(explode('.', $bare)[1]), true);
		$this->assertArrayNotHasKey('clientRole', $claims);
		$this->assertNull(PortalJwtService::scopeClaimName(scopeClaim: 'clientRole'));
		$this->assertTrue(PortalJwtService::isReservedScopeClaim(scopeClaim: 'clientRole'));
	}//end testAClientRoleAddsExactlyTheOptionalRoleClaim()

	/**
	 * An empty branch adds nothing, and an action can never declare `branch`
	 * as its scope claim: only the session's own branch may fill it.
	 *
	 * @return void
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-frozen-assertion-wire-format
	 */
	public function testAnEmptyBranchAddsNothingAndBranchIsNoScopeClaim(): void {
		$jwt = new PortalJwtService(self::SECRET);
		$assertion = $jwt->createAssertion(subject: ['subjectRef' => 's1', 'audience' => 'business', 'organisation' => 'org-1', 'trust' => 'low', 'jti' => 'session-jti-1'], options: ['optional' => ['branch' => '']]);
		$claims = json_decode($this->b64UrlDecode(explode('.', $assertion)[1]), true);
		$this->assertSame(
			['sub', 'audience', 'organisation', 'trust', 'jti', 'use', 'iat', 'exp', 'iss'],
			array_keys($claims)
		);

		foreach (['branch', 'dossiq.branch'] as $declared) {
			$this->assertNull(PortalJwtService::scopeClaimName(scopeClaim: $declared), $declared);
			$this->assertTrue(PortalJwtService::isReservedScopeClaim(scopeClaim: $declared), $declared);
			$assertion = $jwt->createAssertion(subject: ['subjectRef' => 's1', 'audience' => 'business', 'organisation' => 'org-1', 'trust' => 'low', 'jti' => 'session-jti-1'], options: ['scopeClaim' => $declared, 'scopeValue' => 'forged-branch']);
			$claims = json_decode($this->b64UrlDecode(explode('.', $assertion)[1]), true);
			$this->assertArrayNotHasKey('branch', $claims, $declared);
		}

	}//end testAnEmptyBranchAddsNothingAndBranchIsNoScopeClaim()

	/**
	 * Base64-url decode (test-local twin of the service's private helper, so
	 * the pin decodes the wire bytes independently of the implementation).
	 */
	private function b64UrlDecode(string $encoded): string {
		$pad = (4 - (strlen($encoded) % 4));
		if ($pad < 4) {
			$encoded .= str_repeat('=', $pad);
		}

		return (string)base64_decode(strtr($encoded, '-_', '+/'));
	}//end b64UrlDecode()

	/**
	 * Sign a hand-made claims segment with the test secret.
	 *
	 * @param string $claimsJson The raw claims.
	 *
	 * @return string The token.
	 */
	private function signed(string $claimsJson): string {
		$enc = static fn (string $bytes): string => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
		$h   = $enc('{"alg":"HS256","typ":"JWT"}');
		$c   = $enc($claimsJson);
		return $h . '.' . $c . '.' . $enc(hash_hmac('sha256', $h . '.' . $c, self::SECRET, true));
	}//end signed()

	public function testSignedClaimsThatAreNotAnObjectAreRejected(): void {
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('Malformed portal JWT claims');
		(new PortalJwtService(self::SECRET))->validate($this->signed('"just a string"'));
	}//end testSignedClaimsThatAreNotAnObjectAreRejected()

	public function testAForeignIssuerIsRejected(): void {
		$this->expectException(\RuntimeException::class);
		$this->expectExceptionMessage('Unexpected portal JWT issuer');
		(new PortalJwtService(self::SECRET))->validate($this->signed('{"iss":"someone-else","sub":"x"}'));
	}//end testAForeignIssuerIsRejected()

}//end class
