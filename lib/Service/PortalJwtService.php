<?php

/**
 * Portaliq Portal JWT Service
 *
 * Self-contained HMAC (HS256) JWT encode/decode for the portal auth edge. Mints
 * and validates the bearer sessions Portaliq issues to external subjects
 * (suppliers and clients), carrying `sub` (subjectRef), `audience`,
 * `organisation`, `trust`, `roles`, and `jti` claims.
 *
 * HS256 is deliberate — it mirrors procest's proven supplier-auth token shape
 * and the OpenRegister Consumer secret model. The signing secret comes from
 * Portaliq configuration (never from the request), so a forged signature cannot
 * pass verification. This class has no Nextcloud dependencies so it can be unit
 * tested in isolation.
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
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T7
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use InvalidArgumentException;
use OCA\Portaliq\Kernel\Contracts\PortalJwtServiceInterface;
use RuntimeException;
use OCA\Portaliq\Kernel\ScopeClaims;
use OCA\Portaliq\Service\Signin\YiviAttributes;

/**
 * HMAC-based JWT minting + validation for Portaliq's audience-agnostic auth edge.
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
 */
class PortalJwtService implements PortalJwtServiceInterface {
	/**
	 * HMAC algorithm — HS256.
	 */
	public const ALG = 'HS256';

	/**
	 * Hash function name passed to hash_hmac.
	 */
	private const HASH_FN = 'sha256';

	/**
	 * Token validity window in seconds (default 2 hours, matching procest's
	 * supplier session TTL).
	 */
	public const DEFAULT_TTL = 7200;

	/**
	 * Subject-assertion validity window in seconds (contract v2, A6). Short by
	 * design: the assertion only has to survive one server-to-server forward.
	 */
	public const ASSERTION_TTL = 60;

	/**
	 * The `use` claim value marking an X-Portal-Subject assertion. Tokens
	 * carrying it are REJECTED by PortalSessionService::resolveFromBearer().
	 */
	public const USE_ASSERTION = 'assertion';

	/**
	 * The nine frozen assertion claims. A declared scope claim may never take
	 * one of these names (case-actions-sign-a-document D3).
	 *
	 * @var string[]
	 */
	public const RESERVED_ASSERTION_CLAIMS = ScopeClaims::RESERVED_ASSERTION_CLAIMS;

	/**
	 * The optional assertion claim that names the company branch the session
	 * acts for (decision 173). Only the session fills it, so a declared scope
	 * claim may not take this name either.
	 */
	public const BRANCH_ASSERTION_CLAIM = ScopeClaims::BRANCH_ASSERTION_CLAIM;

	public const CLIENT_ROLE_ASSERTION_CLAIM = ScopeClaims::CLIENT_ROLE_ASSERTION_CLAIM;

	/**
	 * The `use` claim value marking a reference session (identity-ways-in-screens
	 * D2). `resolveFromBearer()` refuses it like every special-use token.
	 */
	public const USE_REFERENCE = 'reference';

	/**
	 * A reference session's lifetime in seconds: thirty minutes, never refreshed.
	 */
	public const REFERENCE_TTL = 1800;

	/**
	 * Token issuer claim.
	 */
	private const ISSUER = 'portaliq';

	/**
	 * Constructor.
	 *
	 * @param string $signingSecret Server-side HMAC signing secret (>= 16 chars).
	 *
	 * @throws InvalidArgumentException When the secret is too short.
	 */
	public function __construct(
		private readonly string $signingSecret,
	) {
		if (strlen($this->signingSecret) < 16) {
			throw new InvalidArgumentException('Portal JWT signing secret too short (<16 chars)');
		}
	}//end __construct()

	/**
	 * Mint a portal session token.
	 *
	 * @param array{subjectRef: string, audience: string, organisation: string, jti: string} $subject Who the session is for: the
	 *        server-derived subject reference, the external audience ("supplier"|"client"), the tenant the session is scoped to and
	 *        the unique token id (for revocation).
	 * @param array{trust?: string, roles?: array<int, string>, ttl?: int|null, authTime?: int|null, context?: array<string, mixed>} $options How:
	 *        the assurance level (e.g. "EH3", '' when not applicable); the roles carried inside the session; a TTL override in
	 *        seconds; the unix time of the ORIGINAL login this session chain descends from, carried forward unchanged across a
	 *        refresh rotation so the absolute lifetime is enforced from the true origin (portal-session-hardening-v2, defaults to
	 *        the issue time); and the login's context (the branch in effect, whether the login restricted the session to it, the
	 *        OIDC provider, the KvK number and the portal).
	 *
	 * @return string Compact JWT string.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T01
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
	 */
	public function createSession(array $subject, array $options=[]): string {
		$iat    = time();
		$claims = $this->identityClaims(subject: $subject, trust: ($options['trust'] ?? ''))
			+ ['roles' => array_values($options['roles'] ?? []), 'jti' => $subject['jti']]
			+ $this->lifetimeClaims(iat: $iat, ttl: ($options['ttl'] ?? self::DEFAULT_TTL))
			// The ORIGIN login's timestamp — unchanged by refresh — so the
			// absolute session lifetime cap is measured from the true start of
			// the session chain (portal-session-hardening-v2, design.md).
			+ ['authTime' => ($options['authTime'] ?? $iat)];

		return $this->signed(claims: array_replace($claims, $this->contextClaims(context: ($options['context'] ?? []))));
	}//end createSession()

	/**
	 * The claims that name the subject, in the order both a session and an
	 * assertion sign them: `sub`, `audience`, `organisation`, `trust`.
	 *
	 * @param array<string, mixed> $subject The `subjectRef`, `audience` and `organisation` of the subject.
	 * @param mixed                $trust   The trust level to sign.
	 *
	 * @return array<string, mixed>
	 */
	private function identityClaims(array $subject, mixed $trust): array {
		return [
			'sub'          => $subject['subjectRef'],
			'audience'     => $subject['audience'],
			'organisation' => $subject['organisation'],
			'trust'        => $trust,
		];
	}//end identityClaims()

	/**
	 * The lifetime claims, in signing order: `iat`, `exp` (iat plus the ttl)
	 * and `iss`.
	 *
	 * @param int $iat The issue time.
	 * @param int $ttl The lifetime in seconds.
	 *
	 * @return array<string, mixed>
	 */
	private function lifetimeClaims(int $iat, int $ttl): array {
		return ['iat' => $iat, 'exp' => ($iat + $ttl), 'iss' => self::ISSUER];
	}//end lifetimeClaims()

	/**
	 * The claims a login's context adds to a session: branch, provider and
	 * way in, KvK number, attributes and portal, each only when set. Later
	 * ones win on a shared key, as they did in one array_replace().
	 *
	 * @param array<string, mixed> $context The login's context.
	 *
	 * @return array<string, mixed>
	 */
	private function contextClaims(array $context): array {
		return array_replace(
			$this->branchClaims(context: $context),
			$this->providerClaim(context: $context) + $this->wayInClaim(context: $context),
			$this->kvkClaim(context: $context),
			$this->attributesClaim(context: $context),
			$this->portalClaim(context: $context)
		);
	}//end contextClaims()

	/**
	 * Change signin-eherkenning-branch: the branch in effect, and whether the
	 * login restricted the session to it. Signed only when set, so a session
	 * without a branch carries exactly the claims it did before.
	 *
	 * @param array{number?: string, restricted?: bool, provider?: string, kvk?: string} $context The login's context.
	 *
	 * @return array<string, mixed>
	 */
	private function branchClaims(array $context): array {
		if ((string)($context['number'] ?? '') === '') {
			return [];
		}

		return [
			'branch' => (string)$context['number'],
			'branchRestricted' => (($context['restricted'] ?? false) === true),
		];
	}//end branchClaims()

	/**
	 * Change signin-session-idle-warning-and-sso D6: the OIDC provider the
	 * session came through, so signing out can reach that broker. Signed only
	 * when set: dev-login and the Nextcloud mode carry none.
	 *
	 * @param array{number?: string, restricted?: bool, provider?: string, kvk?: string} $context The login's context.
	 *
	 * @return array<string, string>
	 */
	private function providerClaim(array $context): array {
		if ((string)($context['provider'] ?? '') === '') {
			return [];
		}

		return ['provider' => (string)$context['provider']];
	}//end providerClaim()

	/**
	 * The way in a broker login came through, for the Beveiliging card.
	 * Signed only when set, and never as `nextcloud`: that value would let a
	 * broker session pass for a Nextcloud sign-in.
	 *
	 * @param array<string, mixed> $context The login's context.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
	 */
	private function wayInClaim(array $context): array {
		$wayIn = (string)($context['wayIn'] ?? '');
		if ($wayIn === '' || $wayIn === 'nextcloud') {
			return [];
		}

		return ['wayIn' => $wayIn];
	}//end wayInClaim()

	/**
	 * Change site-mandates-the-represented-manage D8: the KVK number of the
	 * company the session signs in for. Signed only when it is eight digits,
	 * so a session without a company carries exactly the claims it did before.
	 *
	 * @param array<string, mixed> $context The login's context.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/archive/2026-12-02-site-mandates-the-represented-manage/tasks.md#t0
	 */
	private function kvkClaim(array $context): array {
		$kvk = (string)($context['kvk'] ?? '');
		if (preg_match('/^\d{8}$/D', $kvk) !== 1) {
			return [];
		}

		return ['kvk' => $kvk];
	}//end kvkClaim()

	/**
	 * Change portal-scoping-and-auth Task 4: the slug of the portal the
	 * session was minted on, so another portal refuses it. Signed only when
	 * it is a well-formed slug, so a session minted without a portal carries
	 * exactly the claims it did before.
	 *
	 * @param array<string, mixed> $context The login's context.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 */
	private function portalClaim(array $context): array {
		$portal = ($context['portal'] ?? '');
		if (is_string($portal) === false || preg_match(SessionClaims::PORTAL_SLUG, $portal) !== 1) {
			return [];
		}

		return ['portal' => $portal];
	}//end portalClaim()

	/**
	 * Change resident-identity-in-forms T05: the attributes a resident
	 * disclosed in Yivi, so a form can prefill from them. Signed only when
	 * set: every other way in carries none.
	 *
	 * @param array{attributes?: array<string, string>} $context The login's context.
	 *
	 * @return array<string, array<string, string>>
	 *
	 * @spec openspec/changes/archive/2026-12-03-resident-identity-in-forms/tasks.md#T05
	 */
	private function attributesClaim(array $context): array {
		$attributes = (new YiviAttributes())->disclosed(claim: ($context['attributes'] ?? null));
		if ($attributes === []) {
			return [];
		}

		return ['attributes' => $attributes];
	}//end attributesClaim()

	/**
	 * Mint a short-lived `X-Portal-Subject` assertion (contract v2, A6).
	 *
	 * Distinct from a session token: it carries `use: "assertion"` (rejected by
	 * the session resolver — token-confusion guard) and the ORIGINATING
	 * session's `jti`, so the receiving app can correlate the action to the
	 * revocable session for audit. Same HS256 signing + secret as sessions.
	 *
	 * @param array<string, string> $subject The `subjectRef`, `audience`, `organisation`, `trust` and `jti` of the subject.
	 * @param array<string, mixed> $options Optional `ttl` (seconds), `scopeClaim`, `scopeValue` and `optional` claims by name.
	 *
	 * @return string Compact JWT string.
	 *
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T7
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-frozen-assertion-wire-format
	 */
	public function createAssertion(array $subject, array $options = []): string {
		$claims = $this->identityClaims(subject: $subject, trust: $subject['trust'])
			+ ['jti' => $subject['jti'], 'use' => self::USE_ASSERTION]
			+ $this->lifetimeClaims(iat: time(), ttl: ($options['ttl'] ?? self::ASSERTION_TTL));

		$scope = $this->scopeClaim(scopeClaim: ($options['scopeClaim'] ?? ''), scopeValue: ($options['scopeValue'] ?? ''));

		return $this->signed(claims: array_replace($claims, $this->optionalClaims(optional: ($options['optional'] ?? [])), $scope));
	}//end createAssertion()

	/**
	 * The optional claims that carry a value, in order: `branch` (decision 173) then `clientRole`.
	 *
	 * @param array<string, string> $optional The optional claims by name.
	 *
	 * @return array<string, string>
	 */
	private function optionalClaims(array $optional): array {
		$claims = [];
		foreach ([self::BRANCH_ASSERTION_CLAIM, self::CLIENT_ROLE_ASSERTION_CLAIM] as $name) {
			if ((string)($optional[$name] ?? '') !== '') {
				$claims[$name] = (string)$optional[$name];
			}
		}

		return $claims;
	}//end optionalClaims()

	/**
	 * The action's declared scope claim with its server-resolved value, when
	 * the name may be added and the value is set; none otherwise.
	 *
	 * @param string $scopeClaim The action's declared scope claim, or ''.
	 * @param string $scopeValue The server-resolved value of that claim, or ''.
	 *
	 * @return array<string, string>
	 */
	private function scopeClaim(string $scopeClaim, string $scopeValue): array {
		$claimName = self::scopeClaimName(scopeClaim: $scopeClaim);
		if ($claimName === null || $scopeValue === '') {
			return [];
		}

		return [$claimName => $scopeValue];
	}//end scopeClaim()

	/**
	 * The compact HS256 JWT of a claim set.
	 *
	 * @param array<string, mixed> $claims The claims.
	 *
	 * @return string Compact JWT string.
	 */
	private function signed(array $claims): string {
		$header = ['alg' => self::ALG, 'typ' => 'JWT'];
		$hPart  = $this->b64UrlEncode(bytes: (string)json_encode($header, JSON_UNESCAPED_SLASHES));
		$cPart  = $this->b64UrlEncode(bytes: (string)json_encode($claims, JSON_UNESCAPED_SLASHES));
		$sig    = $this->b64UrlEncode(bytes: $this->signRaw(input: $hPart . '.' . $cPart));
		return $hPart . '.' . $cPart . '.' . $sig;
	}//end signed()

	/**
	 * The assertion claim name a declared scope claim maps to.
	 *
	 * The part after the first `.` (the app prefix) is the name. It is null
	 * when the name is malformed or is one of the nine frozen claims, so a
	 * scope claim can never overwrite `sub`, `iss` or any other of them.
	 *
	 * @param string $scopeClaim The declared scope claim.
	 *
	 * @return string|null The claim name, or null when none may be added.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-frozen-assertion-wire-format
	 */
	public static function scopeClaimName(string $scopeClaim): ?string {
		$name = self::bareClaimName(scopeClaim: $scopeClaim);
		if (preg_match('/^[a-z][a-zA-Z0-9_]*$/', $name) !== 1) {
			return null;
		}

		if (self::isReservedScopeClaim(scopeClaim: $name) === true) {
			return null;
		}

		return $name;
	}//end scopeClaimName()

	/**
	 * Whether a declared scope claim names one of the nine frozen assertion
	 * claims (case-actions-sign-a-document T03) or the optional `branch`
	 * claim only the session fills (decision 173). Anything that is not a
	 * non-empty string is not a declared claim and so not reserved.
	 *
	 * @param mixed $scopeClaim The declared `scopeClaim` value.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-09-28-case-actions-sign-a-document/tasks.md#T03
	 */
	public static function isReservedScopeClaim(mixed $scopeClaim): bool {
		return (new ScopeClaims())->isReserved(scopeClaim: $scopeClaim);
	}//end isReservedScopeClaim()

	/**
	 * A scope claim without its app prefix: the part after the first `.`.
	 *
	 * @param string $scopeClaim The declared scope claim.
	 *
	 * @return string
	 */
	private static function bareClaimName(string $scopeClaim): string {
		$dot = strpos($scopeClaim, '.');
		if ($dot === false) {
			return $scopeClaim;
		}

		return substr($scopeClaim, ($dot + 1));
	}//end bareClaimName()

	/**
	 * Mint a reference session: read-only access to one case, for thirty
	 * minutes (identity-ways-in-screens D2). It carries `use: reference`, so
	 * the portal session resolver refuses it on every other route.
	 *
	 * @param array{subjectRef: string, organisation: string, jti: string} $identity The subject, the tenant and the unique token id.
	 * @param array{reference: string, register: string, schema: string} $case The case number it may read, its register and schema.
	 *
	 * @return string Compact JWT string.
	 *
	 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/design.md
	 */
	public function createReferenceSession(array $identity, array $case): string {
		$iat = time();

		$claims = [
			'sub' => $identity['subjectRef'],
			'audience' => 'client',
			'organisation' => $identity['organisation'],
			'trust' => 'low',
			'roles' => [],
			'jti' => $identity['jti'],
			'use' => self::USE_REFERENCE,
			'caseReference' => $case['reference'],
			'register' => $case['register'],
			'schema' => $case['schema'],
			'iat' => $iat,
			'exp' => ($iat + self::REFERENCE_TTL),
			'iss' => self::ISSUER,
		];

		return $this->signed(claims: $claims);
	}//end createReferenceSession()

	/**
	 * Validate a JWT and return its claims.
	 *
	 * @param string $token Compact JWT.
	 *
	 * @return array<string, mixed> Claim set.
	 *
	 * @throws RuntimeException When the token is malformed, the signature does
	 *                          not match, the issuer is wrong, or it is expired.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 */
	public function validate(string $token): array {
		$parts = explode('.', $token);
		if (count($parts) !== 3) {
			throw new RuntimeException('Malformed portal JWT');
		}

		[$hPart, $cPart, $sPart] = $parts;

		$this->assertSigned(header: $hPart, claims: $cPart, signature: $sPart);

		$claims = json_decode($this->b64UrlDecode(encoded: $cPart), true);
		if (is_array($claims) === false) {
			throw new RuntimeException('Malformed portal JWT claims');
		}

		$this->assertCurrent(claims: $claims);

		return $claims;
	}//end validate()

	/**
	 * Throw unless the signature is this service's over the header and claims.
	 *
	 * @param string $header    The encoded header.
	 * @param string $claims    The encoded claims.
	 * @param string $signature The encoded signature.
	 *
	 * @return void
	 *
	 * @throws RuntimeException When the signature does not match.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 */
	private function assertSigned(string $header, string $claims, string $signature): void {
		$expected = $this->b64UrlEncode(bytes: $this->signRaw(input: $header . '.' . $claims));
		if (hash_equals($expected, $signature) === false) {
			throw new RuntimeException('Invalid portal JWT signature');
		}
	}//end assertSigned()

	/**
	 * Throw unless the claims name this issuer and have not expired.
	 *
	 * @param array<string, mixed> $claims The decoded claims.
	 *
	 * @return void
	 *
	 * @throws RuntimeException When the issuer is wrong or the token expired.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 */
	private function assertCurrent(array $claims): void {
		if (($claims['iss'] ?? '') !== self::ISSUER) {
			throw new RuntimeException('Unexpected portal JWT issuer');
		}

		if (isset($claims['exp']) === true && (int)$claims['exp'] < time()) {
			throw new RuntimeException('Expired portal JWT');
		}
	}//end assertCurrent()

	/**
	 * Raw HMAC of the signing input.
	 *
	 * @param string $input Signing input (header.payload).
	 *
	 * @return string Raw HMAC bytes.
	 */
	private function signRaw(string $input): string {
		return hash_hmac(self::HASH_FN, $input, $this->signingSecret, true);
	}//end signRaw()

	/**
	 * Base64-url encode (no padding).
	 *
	 * @param string $bytes Raw bytes.
	 *
	 * @return string
	 */
	private function b64UrlEncode(string $bytes): string {
		return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
	}//end b64UrlEncode()

	/**
	 * Base64-url decode.
	 *
	 * @param string $encoded Encoded string.
	 *
	 * @return string Raw bytes.
	 */
	private function b64UrlDecode(string $encoded): string {
		$pad = (4 - (strlen($encoded) % 4));
		if ($pad < 4) {
			$encoded .= str_repeat('=', $pad);
		}

		return (string)base64_decode(strtr($encoded, '-_', '+/'));
	}//end b64UrlDecode()
}//end class
