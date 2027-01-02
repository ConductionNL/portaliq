<?php

/**
 * Portaliq OIDC Client Service
 *
 * A generic, broker-agnostic OIDC Relying Party (portal-oidc-broker-login,
 * design.md): OIDC discovery, PKCE (S256) generation, authorization-code
 * exchange, and FULL ID-token validation — issuer, audience, nonce, expiry,
 * and an RS256 signature verified against the broker's own JWKS (fetched from
 * the discovery document's `jwks_uri`, cached with a key-rotation retry).
 *
 * Self-contained on purpose (no JWT/JOSE composer dependency), mirroring
 * {@see PortalJwtService}'s rationale — the signature algorithm is fixed
 * (RS256 only; `alg: none` and every other algorithm is REJECTED, closing the
 * classic algorithm-confusion class of attack), and the JWK→PEM conversion is
 * the standard PKCS#1/X.509 SubjectPublicKeyInfo DER encoding for an RSA
 * public key, verified with PHP's own `openssl_verify()`.
 *
 * Fail-closed discipline (ADR-005, design.md): EVERY validation failure —
 * malformed token, wrong `alg`, unknown/ambiguous `kid`, bad signature, wrong
 * `iss`/`aud`/`nonce`, expired token, or an unreachable discovery/JWKS
 * endpoint — returns null from `validateIdTokenAgainstJwks()` /
 * `verifyIdToken()`. The caller (`SessionController::oidcCallback()`) maps
 * EVERY null to the SAME generic error, so no response ever reveals which
 * check failed (no oracle).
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
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T03
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T04
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- one dependency per
 * distinct responsibility (HTTP, distributed cache, logging) — see
 * PortalSessionService's identical rationale.
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use OCA\Portaliq\Kernel\Contracts\OidcClientServiceInterface;
use OCA\Portaliq\Service\Connection\ConnectionReporter;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\ICache;
use OCP\ICacheFactory;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Generic broker-agnostic OIDC Relying Party: discovery, PKCE, token exchange,
 * and fail-closed RS256 ID-token validation via cached JWKS.
 *
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T03
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T04
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- discovery, PKCE, token
 * exchange, JWKS fetch/cache, and the RS256/DER verification the JOSE-library-
 * free rationale (class docblock) requires all belong to ONE security
 * boundary (the OIDC RP); splitting them would scatter that boundary across
 * classes with no corresponding safety gain — see PortalObjectReader's
 * identical rationale.
 *
 * @SuppressWarnings(PHPMD.TooManyMethods) The total is the sum of small private steps; each method stays under the method thresholds.
 */
class OidcClientService implements OidcClientServiceInterface {
	/**
	 * The ONLY accepted ID-token signature algorithm. Rejects `alg: none`
	 * and every other algorithm — closes the classic algorithm-confusion
	 * attack (e.g. presenting an HS256 token HMAC-signed with the RSA
	 * public key's modulus as the "secret").
	 */
	private const ACCEPTED_ALG = 'RS256';

	/**
	 * Clock-skew tolerance for `exp`/`iat`, seconds.
	 */
	private const CLOCK_SKEW = 60;

	/**
	 * HTTP request timeout for discovery/token/JWKS calls, seconds.
	 */
	private const HTTP_TIMEOUT = 10;

	/**
	 * How long a fetched discovery document / JWKS is cached, seconds.
	 */
	private const CACHE_TTL = 3600;

	/**
	 * Distributed cache key prefix (namespacing this app's own entries).
	 */
	private const CACHE_PREFIX = 'portaliq_oidc';

	/**
	 * Constructor.
	 *
	 * @param IClientService $clientService HTTP client for discovery/token/JWKS calls.
	 * @param ICacheFactory $cacheFactory Distributed cache for the discovery
	 *                                    document and JWKS (best-effort — a
	 *                                    cache miss/unavailable backend simply
	 *                                    means every call re-fetches; never a
	 *                                    correctness issue).
	 * @param LoggerInterface $logger The logger — debug-level only, never
	 *                                leaks WHICH validation check failed.
	 * @param ConnectionReporter|null $connectionReporter Tells integriq, throttled,
	 *                                                    what a broker answered. The
	 *                                                    report reaches admins only,
	 *                                                    never the login response.
	 *
	 * @spec openspec/changes/adopt-connection-registry/specs/app-connections/spec.md#requirement-req-portaliq-conn-003-a-broker-call-reports-what-the-broker-answered-throttled
	 */
	public function __construct(
		private readonly IClientService $clientService,
		private readonly ICacheFactory $cacheFactory,
		private readonly LoggerInterface $logger,
		private readonly ?ConnectionReporter $connectionReporter = null,
	) {
	}//end __construct()

	/**
	 * Generate a fresh, cryptographically secure `state`/`nonce` token.
	 *
	 * @return string URL-safe, ~43 characters.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T03
	 */
	public function generateToken(): string {
		return $this->b64UrlEncode(bytes: random_bytes(32));
	}//end generateToken()

	/**
	 * Generate a PKCE (S256) code verifier + its code challenge (RFC 7636).
	 *
	 * @return array{verifier: string, challenge: string}
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T03
	 */
	public function generatePkce(): array {
		$verifier = $this->b64UrlEncode(bytes: random_bytes(32));
		$challenge = $this->b64UrlEncode(bytes: hash('sha256', $verifier, true));

		return ['verifier' => $verifier, 'challenge' => $challenge];
	}//end generatePkce()

	/**
	 * Resolve the broker's OIDC discovery document (`.well-known/openid-
	 * configuration`), cached. Fails closed to null on any HTTP/JSON error,
	 * or when the required endpoints are absent from the document.
	 *
	 * A failed request is reported to integriq's connection registry,
	 * throttled (adopt-connection-registry). A cache hit makes no call, so
	 * it reports nothing.
	 *
	 * @param string $issuer       The configured issuer base URL.
	 * @param string $discoveryUrl Where to fetch the document instead of
	 *                             `<issuer>/.well-known/openid-configuration`
	 *                             (a broker reached on an inside address), or ''.
	 *
	 * The broker's `end_session_endpoint` is kept too, '' when it announces
	 * none (signin-session-idle-warning-and-sso D6). A document cached before
	 * that may lack the key, so a reader uses `?? ''`.
	 *
	 * @return array{authorization_endpoint: string, token_endpoint: string, jwks_uri: string, end_session_endpoint: string}|null
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T03
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
	 * @spec openspec/changes/adopt-connection-registry/specs/app-connections/spec.md#requirement-req-portaliq-conn-003-a-broker-call-reports-what-the-broker-answered-throttled
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-a-brokers-discovery-document-can-be-fetched-from-a-separate-address
	 */
	public function discover(string $issuer, string $discoveryUrl = ''): ?array {
		if ($issuer === '') {
			return null;
		}

		$url = $discoveryUrl;
		if ($url === '') {
			$url = rtrim($issuer, '/') . '/.well-known/openid-configuration';
		}

		$cache = $this->cacheFactory->createDistributed(self::CACHE_PREFIX . '_discovery');
		$cached = $cache->get($url);
		if (is_array($cached) === true) {
			return $cached;
		}

		$endpoints = $this->fetchedEndpoints(issuer: $issuer, url: $url);
		if ($endpoints === null) {
			return null;
		}

		$cache->set($url, $endpoints, self::CACHE_TTL);

		return $endpoints;
	}//end discover()

	/**
	 * The endpoints the issuer's discovery document announces, or null when
	 * it cannot be fetched, is no JSON or lacks a required endpoint; each
	 * failure reported (adopt-connection-registry).
	 *
	 * @param string $issuer The configured issuer base URL, named in reports.
	 * @param string $url    The discovery document's address.
	 *
	 * @return array{authorization_endpoint: string, token_endpoint: string, jwks_uri: string, end_session_endpoint: string}|null
	 */
	private function fetchedEndpoints(string $issuer, string $url): ?array {

		try {
			$client = $this->clientService->newClient();
			$response = $client->get($url, ['timeout' => self::HTTP_TIMEOUT]);
		} catch (Throwable $e) {
			$this->logger->debug('Portaliq: OIDC discovery failed', ['reason' => $e->getMessage()]);
			$this->connectionReporter?->oidcDiscoveryFailed(issuer: $issuer, answered: false);
			return null;
		}

		$decoded = $this->decodeJsonBody(response: $response);
		if ($decoded === null) {
			$this->connectionReporter?->oidcDiscoveryFailed(issuer: $issuer, answered: true);
			return null;
		}

		return $this->announcedEndpoints(issuer: $issuer, decoded: $decoded);
	}//end fetchedEndpoints()

	/**
	 * The endpoints of a decoded discovery document, or null (reported) when
	 * the authorization, token or JWKS endpoint is missing.
	 *
	 * @param string               $issuer  The configured issuer base URL.
	 * @param array<string, mixed> $decoded The decoded discovery document.
	 *
	 * @return array{authorization_endpoint: string, token_endpoint: string, jwks_uri: string, end_session_endpoint: string}|null
	 */
	private function announcedEndpoints(string $issuer, array $decoded): ?array {
		$endpoints = [
			'authorization_endpoint' => (string)($decoded['authorization_endpoint'] ?? ''),
			'token_endpoint' => (string)($decoded['token_endpoint'] ?? ''),
			'jwks_uri' => (string)($decoded['jwks_uri'] ?? ''),
			'end_session_endpoint' => (string)($decoded['end_session_endpoint'] ?? ''),
		];

		if ($endpoints['authorization_endpoint'] === '' || $endpoints['token_endpoint'] === '' || $endpoints['jwks_uri'] === '') {
			$this->connectionReporter?->oidcDiscoveryFailed(issuer: $issuer, answered: true);
			return null;
		}

		return $endpoints;
	}//end announcedEndpoints()

	/**
	 * Build the authorization-request URL (RFC 6749 + PKCE).
	 *
	 * @param string $authorizeEndpoint The broker's authorization endpoint.
	 * @param array<string, mixed> $request The RP's `clientId`, the callback `redirectUri`, the requested `scopes`, the CSRF `state`,
	 *        the replay `nonce`, the PKCE S256 `codeChallenge`, and optionally the OIDC `prompt` (`none` for a silent sign-in).
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T03
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T07
	 */
	public function buildAuthorizationUrl(string $authorizeEndpoint, array $request): string {
		$params = [
			'response_type' => 'code',
			'client_id' => $request['clientId'],
			'redirect_uri' => $request['redirectUri'],
			'scope' => implode(' ', $request['scopes']),
			'state' => $request['state'],
			'nonce' => $request['nonce'],
			'code_challenge' => $request['codeChallenge'],
			'code_challenge_method' => 'S256',
		];
		$prompt = ($request['prompt'] ?? '');
		if ($prompt !== '') {
			$params['prompt'] = $prompt;
		}

		return $this->withQuery(url: $authorizeEndpoint, params: $params);
	}//end buildAuthorizationUrl()

	/**
	 * The URL with the parameters added to its query.
	 *
	 * @param string               $url    The URL, with or without a query.
	 * @param array<string, mixed> $params The parameters.
	 *
	 * @return string
	 */
	private function withQuery(string $url, array $params): string {
		$query = http_build_query($params);

		$separator = '?';
		if (str_contains($url, '?') === true) {
			$separator = '&';
		}

		return $url . $separator . $query;
	}//end withQuery()

	/**
	 * Exchange an authorization code for tokens at the broker's token endpoint.
	 * Fails closed to null on any transport/HTTP/JSON error or a non-2xx
	 * response — never surfaces the broker's own error detail to the caller.
	 *
	 * What the broker answered is reported to integriq's connection registry,
	 * throttled, where only admins read it (adopt-connection-registry). An
	 * answer about one login, such as `invalid_grant`, is not reported.
	 *
	 * @param string $tokenEndpoint The broker's token endpoint.
	 * @param array{code: string, codeVerifier: string, clientId: string, clientSecret: string, redirectUri: string} $grant The callback's
	 *        authorization code, the matching PKCE code verifier, this RP's client id and secret (never logged/returned)
	 *        and the SAME redirect_uri used at `start`.
	 *
	 * @return array<string, mixed>|null The decoded token response, or null.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T03
	 * @spec openspec/changes/adopt-connection-registry/specs/app-connections/spec.md#requirement-req-portaliq-conn-003-a-broker-call-reports-what-the-broker-answered-throttled
	 */
	public function exchangeCode(string $tokenEndpoint, array $grant): ?array {
		$response = $this->tokenResponse(tokenEndpoint: $tokenEndpoint, form: $this->codeGrantForm(grant: $grant));
		if ($response === null) {
			return null;
		}

		$decoded = $this->decodeJsonBody(response: $response);
		$status  = $response->getStatusCode();
		$this->reportExchange(tokenEndpoint: $tokenEndpoint, httpStatus: $status, decoded: $decoded);

		if ($status < 200 || $status >= 300) {
			return null;
		}

		return $decoded;
	}//end exchangeCode()

	/**
	 * The token request form of an authorization code grant.
	 *
	 * @param array{code: string, codeVerifier: string, clientId: string, clientSecret: string, redirectUri: string} $grant The callback's grant.
	 *
	 * @return array<string, string>
	 */
	private function codeGrantForm(array $grant): array {
		return [
			'grant_type' => 'authorization_code',
			'code' => $grant['code'],
			'redirect_uri' => $grant['redirectUri'],
			'client_id' => $grant['clientId'],
			'client_secret' => $grant['clientSecret'],
			'code_verifier' => $grant['codeVerifier'],
		];
	}//end codeGrantForm()

	/**
	 * Post the token request; null (reported) on a transport failure.
	 *
	 * @param string               $tokenEndpoint The broker's token endpoint.
	 * @param array<string, mixed> $form          The token request's form fields.
	 *
	 * @return IResponse|null
	 */
	private function tokenResponse(string $tokenEndpoint, array $form): ?IResponse {
		try {
			$client = $this->clientService->newClient();
			return $client->post(
				$tokenEndpoint,
				[
					'timeout' => self::HTTP_TIMEOUT,
					'http_errors' => false,
					'body' => $form,
				]
			);
		} catch (Throwable $e) {
			$this->logger->debug('Portaliq: OIDC code exchange failed', ['reason' => $e->getMessage()]);
			$this->connectionReporter?->oidcExchangeAnswered(tokenEndpoint: $tokenEndpoint, httpStatus: null, oauthError: '', hasToken: false);
			return null;
		}//end try
	}//end tokenResponse()

	/**
	 * Tell integriq, throttled, what the broker answered to a code exchange.
	 *
	 * @param string                    $tokenEndpoint The token endpoint called.
	 * @param int                       $httpStatus    The answer's HTTP status.
	 * @param array<string, mixed>|null $decoded       The decoded answer, or null when it was not JSON.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/adopt-connection-registry/specs/app-connections/spec.md#requirement-req-portaliq-conn-003-a-broker-call-reports-what-the-broker-answered-throttled
	 */
	private function reportExchange(string $tokenEndpoint, int $httpStatus, ?array $decoded): void {
		if ($this->connectionReporter === null) {
			return;
		}

		$oauthError = '';
		if (is_string($decoded['error'] ?? null) === true) {
			$oauthError = $decoded['error'];
		}

		$this->connectionReporter->oidcExchangeAnswered(
			tokenEndpoint: $tokenEndpoint,
			httpStatus: $httpStatus,
			oauthError: $oauthError,
			hasToken: (is_string($decoded['id_token'] ?? null) === true && $decoded['id_token'] !== '')
		);
	}//end reportExchange()

	/**
	 * Full network-integrated ID-token verification: fetches (cached) JWKS
	 * and validates the token against it, retrying ONCE with a forced cache
	 * refresh on failure (key-rotation tolerance) before giving up.
	 *
	 * @param string $idToken The ID token from the token response.
	 * @param string $jwksUri The broker's JWKS endpoint.
	 * @param string $issuer The configured issuer (MUST equal `iss`).
	 * @param string $clientId This RP's client id (MUST be in `aud`).
	 * @param string $expectedNonce The nonce stored at `start`.
	 *
	 * @return array<string, mixed>|null The validated claim set, or null on
	 *                                   ANY failure (fail-closed, no oracle).
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T04
	 * @spec openspec/specs/supplier-portal/spec.md#oidc-callback-validates-the-id-token-and-fails-closed-on-every-error
	 */
	public function verifyIdToken(string $idToken, string $jwksUri, string $issuer, string $clientId, string $expectedNonce): ?array {
		$jwks = $this->fetchJwks(jwksUri: $jwksUri, forceRefresh: false);
		$jwksSet = ($jwks ?? ['keys' => []]);
		$claims = $this->validateIdTokenAgainstJwks(
			idToken: $idToken,
			jwks: $jwksSet,
			issuer: $issuer,
			clientId: $clientId,
			expectedNonce: $expectedNonce
		);
		if ($claims !== null) {
			return $claims;
		}

		// Key-rotation tolerance: one forced refetch before failing closed.
		$refreshed = $this->fetchJwks(jwksUri: $jwksUri, forceRefresh: true);
		if ($refreshed === null) {
			return null;
		}

		return $this->validateIdTokenAgainstJwks(
			idToken: $idToken,
			jwks: $refreshed,
			issuer: $issuer,
			clientId: $clientId,
			expectedNonce: $expectedNonce
		);
	}//end verifyIdToken()

	/**
	 * Fetch the broker's JWKS document, cached.
	 *
	 * @param string $jwksUri The broker's JWKS endpoint.
	 * @param bool $forceRefresh Bypass the cache (key-rotation retry).
	 *
	 * @return array{keys: array<int, mixed>}|null
	 */
	private function fetchJwks(string $jwksUri, bool $forceRefresh): ?array {
		if ($jwksUri === '') {
			return null;
		}

		$cache  = $this->cacheFactory->createDistributed(self::CACHE_PREFIX . '_jwks');
		$cached = $this->cachedJwks(cache: $cache, jwksUri: $jwksUri, forceRefresh: $forceRefresh);
		if ($cached !== null) {
			return $cached;
		}

		return $this->downloadAndCache(cache: $cache, jwksUri: $jwksUri);
	}//end fetchJwks()

	/**
	 * The cached JWKS document, unless the cache is bypassed.
	 *
	 * @param ICache $cache        The JWKS cache.
	 * @param string $jwksUri      The broker's JWKS endpoint.
	 * @param bool   $forceRefresh Bypass the cache (key-rotation retry).
	 *
	 * @return array{keys: array<int, mixed>}|null
	 */
	private function cachedJwks(ICache $cache, string $jwksUri, bool $forceRefresh): array|null {
		if ($forceRefresh === false) {
			$cached = $cache->get($jwksUri);
			if (is_array($cached) === true) {
				return $cached;
			}
		}

		return null;
	}//end cachedJwks()

	/**
	 * Fetch the JWKS document and cache it.
	 *
	 * @param ICache $cache   The JWKS cache.
	 * @param string $jwksUri The broker's JWKS endpoint.
	 *
	 * @return array{keys: array<int, mixed>}|null
	 */
	private function downloadAndCache(ICache $cache, string $jwksUri): array|null {
		$decoded = $this->downloadedJwks(jwksUri: $jwksUri);
		if ($decoded === null) {
			return null;
		}

		$cache->set($jwksUri, $decoded, self::CACHE_TTL);

		return $decoded;
	}//end downloadAndCache()

	/**
	 * Fetch the JWKS document, or null when it cannot be fetched or carries no key list.
	 *
	 * @param string $jwksUri The broker's JWKS endpoint.
	 *
	 * @return array{keys: array<int, mixed>}|null
	 */
	private function downloadedJwks(string $jwksUri): array|null {
		try {
			$client = $this->clientService->newClient();
			$response = $client->get($jwksUri, ['timeout' => self::HTTP_TIMEOUT]);
		} catch (Throwable $e) {
			$this->logger->debug('Portaliq: OIDC JWKS fetch failed', ['reason' => $e->getMessage()]);
			return null;
		}

		$decoded = $this->decodeJsonBody(response: $response);
		if ($decoded === null || is_array(($decoded['keys'] ?? null)) === false) {
			return null;
		}

		return $decoded;
	}//end downloadedJwks()

	/**
	 * Validate an ID token against an in-memory JWKS — the pure, network-free
	 * core so it can be exhaustively unit tested with crafted tokens/keys.
	 *
	 * ALL of the following are mandatory; ANY failure returns null:
	 *   - well-formed 3-part compact JWT;
	 *   - header `alg` is EXACTLY `RS256` (rejects `alg: none` and every
	 *     other algorithm — no algorithm confusion);
	 *   - the `kid` (or, absent one, the SOLE RSA key in the JWKS) resolves
	 *     to exactly one signing key — ambiguous/absent resolution fails closed;
	 *   - the RS256 signature verifies against that key;
	 *   - `iss` equals the configured issuer;
	 *   - `aud` contains (or equals) the configured clientId;
	 *   - `nonce` equals the expected nonce;
	 *   - `exp` is in the future (within clock skew) and `iat` is not in the
	 *     future beyond clock skew.
	 *
	 * @param string $idToken The compact JWT.
	 * @param array{keys: array<int, mixed>} $jwks The JWKS to verify against.
	 * @param string $issuer The configured issuer.
	 * @param string $clientId This RP's client id.
	 * @param string $expectedNonce The nonce stored at `start`.
	 *
	 * @return array<string, mixed>|null The validated claim set, or null.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T04
	 * @spec openspec/specs/supplier-portal/spec.md#every-validation-failure-is-an-identical-generic-error
	 */
	public function validateIdTokenAgainstJwks(string $idToken, array $jwks, string $issuer, string $clientId, string $expectedNonce): ?array {
		$parts = explode('.', $idToken);
		if (count($parts) !== 3) {
			return null;
		}

		$claims = $this->signedClaims(parts: $parts, jwks: $jwks);
		if ($claims === null) {
			return null;
		}

		if ($this->claimsMatch(claims: $claims, issuer: $issuer, clientId: $clientId, expectedNonce: $expectedNonce) === false) {
			return null;
		}

		return $claims;
	}//end validateIdTokenAgainstJwks()

	/**
	 * The token's claims when its header and signature hold, else null.
	 *
	 * @param array<int, string>             $parts The header, claims and signature segments.
	 * @param array{keys: array<int, mixed>} $jwks  The JWKS to verify against.
	 *
	 * @return array<string, mixed>|null
	 */
	private function signedClaims(array $parts, array $jwks): array|null {
		[$headerPart, $claimsPart] = $parts;

		$header = $this->decodeJsonSegment(segment: $headerPart);
		$claims = $this->decodeJsonSegment(segment: $claimsPart);
		if ($header === null || $claims === null) {
			return null;
		}

		if ($this->signatureHolds(header: $header, parts: $parts, jwks: $jwks) === false) {
			return null;
		}

		return $claims;
	}//end signedClaims()

	/**
	 * Whether the header names RS256 and the signature verifies against the resolved key.
	 *
	 * @param array<string, mixed>           $header The decoded header.
	 * @param array<int, string>             $parts  The header, claims and signature segments.
	 * @param array{keys: array<int, mixed>} $jwks   The JWKS to verify against.
	 *
	 * @return bool
	 */
	private function signatureHolds(array $header, array $parts, array $jwks): bool {
		[$headerPart, $claimsPart, $signaturePart] = $parts;

		// Strict allow-list — rejects `alg: none` and every non-RS256 value,
		// including a same-length HS256 confusion attempt.
		if (($header['alg'] ?? '') !== self::ACCEPTED_ALG) {
			return false;
		}

		$publicKeyPem = $this->resolveSigningKeyPem(jwks: $jwks, kid: (string)($header['kid'] ?? ''));
		if ($publicKeyPem === null) {
			return false;
		}

		$signature = $this->b64UrlDecode(encoded: $signaturePart);
		$verified = openssl_verify($headerPart . '.' . $claimsPart, $signature, $publicKeyPem, OPENSSL_ALGO_SHA256);

		return $verified === 1;
	}//end signatureHolds()

	/**
	 * Whether the verified claims carry the configured issuer, client id and nonce, and are current.
	 *
	 * @param array<string, mixed> $claims        The decoded ID token claims.
	 * @param string               $issuer        The configured issuer.
	 * @param string               $clientId      This RP's client id.
	 * @param string               $expectedNonce The nonce stored at `start`.
	 *
	 * @return bool
	 */
	private function claimsMatch(array $claims, string $issuer, string $clientId, string $expectedNonce): bool {
		$expected = new IdTokenExpectation(issuer: $issuer, clientId: $clientId);
		$expected->nonce = $expectedNonce;

		return $this->claimsAreValid(claims: $claims, expected: $expected);
	}//end claimsMatch()

	/**
	 * The claim-level checks (iss/aud/nonce/exp/iat) once the signature has
	 * already verified. Split out purely for readability; every branch still
	 * collapses to the SAME boolean the caller treats identically.
	 *
	 * @param array<string, mixed> $claims   The decoded ID token claims.
	 * @param IdTokenExpectation   $expected The issuer, client id and nonce the token must carry.
	 *
	 * @return bool
	 */
	private function claimsAreValid(array $claims, IdTokenExpectation $expected): bool {
		return $this->identifiesTheLogin(claims: $claims, expected: $expected) === true && $this->isCurrent(claims: $claims) === true;
	}//end claimsAreValid()

	/**
	 * Whether the claims name the configured issuer, this client among
	 * their audience, and the nonce stored at `start`.
	 *
	 * @param array<string, mixed> $claims   The decoded ID token claims.
	 * @param IdTokenExpectation   $expected The issuer, client id and nonce the token must carry.
	 *
	 * @return bool
	 */
	private function identifiesTheLogin(array $claims, IdTokenExpectation $expected): bool {
		if (($claims['iss'] ?? null) !== $expected->issuer) {
			return false;
		}

		if ($this->namesTheClient(aud: ($claims['aud'] ?? null), clientId: $expected->clientId) === false) {
			return false;
		}

		return ($claims['nonce'] ?? null) === $expected->nonce;
	}//end identifiesTheLogin()

	/**
	 * Whether the audience is this client, or a list that holds it.
	 *
	 * @param mixed  $aud      The token's `aud` claim.
	 * @param string $clientId This RP's client id.
	 *
	 * @return bool
	 */
	private function namesTheClient(mixed $aud, string $clientId): bool {
		return ($aud === $clientId) || (is_array($aud) === true && in_array($clientId, $aud, true) === true);
	}//end namesTheClient()

	/**
	 * Whether the token has not expired and was not issued in the future,
	 * both within the clock skew.
	 *
	 * @param array<string, mixed> $claims The decoded ID token claims.
	 *
	 * @return bool
	 */
	private function isCurrent(array $claims): bool {
		$now = time();
		$exp = (int)($claims['exp'] ?? 0);
		if ($exp === 0 || $now > ($exp + self::CLOCK_SKEW)) {
			return false;
		}

		$iat = (int)($claims['iat'] ?? 0);
		return ($iat === 0 || $iat <= ($now + self::CLOCK_SKEW));
	}//end isCurrent()

	/**
	 * Resolve the RSA public key PEM for a `kid` from a JWKS. When the token
	 * carries no `kid`, this only succeeds if the JWKS holds EXACTLY ONE
	 * RSA signing key — an ambiguous match fails closed rather than guessing.
	 *
	 * @param array{keys: array<int, mixed>} $jwks The JWKS.
	 * @param string $kid The token's `kid` header (may be empty).
	 *
	 * @return string|null PEM-encoded RSA public key, or null when unresolvable.
	 */
	private function resolveSigningKeyPem(array $jwks, string $kid): ?string {
		$candidates = $this->signingCandidates(keys: $jwks['keys'], kid: $kid);
		if (count($candidates) !== 1) {
			return null;
		}

		$n = (string)($candidates[0]['n'] ?? '');
		$e = (string)($candidates[0]['e'] ?? '');
		if ($n === '' || $e === '') {
			return null;
		}

		return (new RsaPublicKeyPem())->encode(modulus: $this->b64UrlDecode(encoded: $n), exponent: $this->b64UrlDecode(encoded: $e));
	}//end resolveSigningKeyPem()

	/**
	 * The RSA keys of a JWKS the token's `kid` can name: every RSA key when
	 * it names none.
	 *
	 * @param array<int, mixed> $keys The JWKS keys.
	 * @param string            $kid  The token's `kid` header (may be empty).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function signingCandidates(array $keys, string $kid): array {
		$candidates = [];
		foreach ($keys as $key) {
			if ($this->isSigningCandidate(key: $key, kid: $kid) === true) {
				$candidates[] = $key;
			}
		}

		return $candidates;
	}//end signingCandidates()

	/**
	 * Whether a JWKS entry is an RSA key the token's `kid` names (any RSA
	 * key when the token names none).
	 *
	 * @param mixed  $key The JWKS entry.
	 * @param string $kid The token's `kid` header (may be empty).
	 *
	 * @return bool
	 */
	private function isSigningCandidate(mixed $key, string $kid): bool {
		return is_array($key) === true && ($key['kty'] ?? '') === 'RSA' && ($kid === '' || ($key['kid'] ?? '') === $kid);
	}//end isSigningCandidate()

	/**
	 * Decode + json_decode an HTTP response body, or null on any failure.
	 *
	 * @param mixed $response The HTTP response (duck-typed `getBody()`).
	 *
	 * @return array<string, mixed>|null
	 */
	private function decodeJsonBody(mixed $response): ?array {
		try {
			$body = $response->getBody();
		} catch (Throwable) {
			return null;
		}

		if (is_string($body) === false || $body === '') {
			return null;
		}

		$decoded = json_decode($body, true);
		if (is_array($decoded) === false) {
			return null;
		}

		return $decoded;
	}//end decodeJsonBody()

	/**
	 * Base64url-decode one JWT segment and json_decode it, or null on failure.
	 *
	 * @param string $segment The base64url-encoded segment.
	 *
	 * @return array<string, mixed>|null
	 */
	private function decodeJsonSegment(string $segment): ?array {
		$decoded = json_decode($this->b64UrlDecode(encoded: $segment), true);
		if (is_array($decoded) === false) {
			return null;
		}

		return $decoded;
	}//end decodeJsonSegment()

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
