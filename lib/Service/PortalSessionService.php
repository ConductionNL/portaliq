<?php

/**
 * Portaliq Portal Session Service
 *
 * The auth-edge session logic: mints bearer sessions for authenticated external
 * subjects and resolves an incoming bearer back to a server-derived subject.
 * Resolution FAILS CLOSED — any malformed / forged / expired / missing bearer
 * yields null, never a partial identity, and the subject reference is only ever
 * taken from the validated token, never from a client parameter (IDOR / ADR-005).
 *
 * Sessions are recorded server-side as a `portalSession` OpenRegister object
 * for revocation (portal-auth-edge-session-hardening): every issued session is
 * written on mint and re-checked by jti on every resolve, so logout and an
 * admin's "revoke all for organisation X" action take effect immediately,
 * before the token's natural expiry.
 *
 * The HMAC signing secret MUST be a dedicated `jwt_signing_secret` configured
 * for this app (>= 16 chars) — it never falls back to Nextcloud's shared
 * instance secret. Until a dedicated secret is configured (the install-time
 * repair step, {@see \OCA\Portaliq\Repair\InitializeSettings}, generates one
 * automatically), the auth edge fails closed: no session is minted, no bearer
 * is accepted.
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
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T1
 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T7
 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#1.1
 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#1.3
 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#2.1
 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#2.2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

use DateInterval;
use DateTimeImmutable;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\Branch\BranchNumber;
use OCA\Portaliq\Kernel\Contracts\BearerSessionResolverInterface;
use OCA\Portaliq\Kernel\Support\SessionRecords;
use OCA\Portaliq\Kernel\Support\SessionSigningKey;
use OCA\Portaliq\Kernel\Support\SessionTrust;
use OCA\Portaliq\Service\Session\DeviceLabel;
use OCP\IConfig;
use OCP\IRequest;
use OCP\Security\ISecureRandom;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Mints and resolves Portaliq bearer sessions (fail-closed).
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
 *
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- the auth edge's session
 * lifecycle (mint/resolve/refresh/revoke), each a fail-closed guard chain
 * (ADR-005); collapsing them would trade auditability for a score.
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects)   -- one dependency per
 * distinct responsibility (signing secret, id generation, OR read/write,
 * audit recording) — see ContributionController's identical rationale.
 * @SuppressWarnings(PHPMD.ExcessiveClassLength)     -- see the complexity
 * rationale: the length is the lifecycle's guard chains.
 * @SuppressWarnings(PHPMD.TooManyPublicMethods)     -- one method per step of
 * a session's life, including revoking one session as an admin.
 * @SuppressWarnings(PHPMD.TooManyMethods)          -- The total is the sum of small private steps; each method stays under the method thresholds.
 */
class PortalSessionService implements PortalSessionServiceInterface {
	/**
	 * The OpenRegister register the `portalSession` schema lives in.
	 */
	public const SESSION_REGISTER = 'portaliq';

	/**
	 * The OpenRegister schema recording issued sessions for revocation.
	 */
	public const SESSION_SCHEMA = 'portalSession';

	/**
	 * The app config key for the absolute maximum session lifetime override
	 * (seconds), measured from the ORIGIN login — a sliding refresh can never
	 * stretch a session past this cap (portal-session-hardening-v2).
	 */
	private const MAX_LIFETIME_CONFIG_KEY = 'session_max_lifetime';

	/**
	 * Default absolute maximum session lifetime: 8 hours.
	 */
	private const DEFAULT_MAX_LIFETIME = 28800;

	/**
	 * The app config key for the idle window (seconds): a bearer lives this
	 * long after it was minted, and only activity refreshes it
	 * (signin-session-idle-warning-and-sso D1).
	 */
	private const IDLE_TIMEOUT_CONFIG_KEY = 'session_idle_timeout';

	/**
	 * The app flag that lets a test instance open the idle warning on request
	 * (idle-warning-preview). Off unless set to `yes`.
	 */
	private const IDLE_PREVIEW_CONFIG_KEY = 'session_idle_preview_enabled';

	/**
	 * Default idle window: 15 minutes.
	 */
	private const DEFAULT_IDLE_TIMEOUT = 900;

	/**
	 * The shortest idle window an administrator can set: 5 minutes.
	 */
	private const MIN_IDLE_TIMEOUT = 300;

	/**
	 * The longest idle window an administrator can set: 1 hour.
	 */
	private const MAX_IDLE_TIMEOUT = 3600;

	/**
	 * The subject prefix of a reference session: `reference:<hash of the link id>`.
	 */
	private const REFERENCE_SUBJECT_PREFIX = 'reference:';

	/**
	 * The token minter/validator, built from the configured signing secret, or
	 * null when no dedicated secret is configured yet (fail-closed window
	 * between install and the repair step generating one).
	 *
	 * @var PortalJwtService|null
	 */
	private readonly ?PortalJwtService $jwt;

	/**
	 * Constructor.
	 *
	 * The HMAC signing secret MUST come from a dedicated `jwt_signing_secret`
	 * app config value (>= 16 chars) — it NEVER falls back to Nextcloud's
	 * shared instance secret (portal-auth-edge-session-hardening). When unset
	 * or too short, `$jwt` stays null and every issue/resolve call fails
	 * closed until the install-time repair step generates one
	 * ({@see SessionSigningKey}).
	 *
	 * @param IConfig $config The configuration source for the secret + the
	 *                        absolute max session lifetime (portal-session-
	 *                        hardening-v2).
	 * @param ISecureRandom $random Cryptographically secure id generator (jti).
	 * @param LoggerInterface $logger The logger.
	 * @param PortalObjectWriter $writer Persists issued sessions for revocation.
	 * @param PortalObjectReader $reader Looks up sessions by jti / organisation.
	 * @param AuditTrailService $auditor Records login/logout/refresh session events
	 *                                   (portal-session-hardening-v2).
	 * @param SessionSigningKey $signingKey The signer built from the dedicated secret, or none.
	 * @param BearerSessionResolverInterface $bearers Resolves incoming bearers (fail-closed).
	 * @param IRequest|null $request The request a session is minted on, for the device it names.
	 *
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#1.1
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T01
	 */
	public function __construct(
		private readonly IConfig $config,
		private readonly ISecureRandom $random,
		private readonly LoggerInterface $logger,
		private readonly PortalObjectWriter $writer,
		private readonly PortalObjectReader $reader,
		private readonly AuditTrailService $auditor,
		SessionSigningKey $signingKey,
		private readonly BearerSessionResolverInterface $bearers,
		private readonly ?IRequest $request = null,
	) {
		$this->jwt = $signingKey->jwt();
	}//end __construct()

	/**
	 * Whether a dedicated signing secret is configured; kept for the callers
	 * of the contract not yet moved to {@see SessionSigningKey::isConfigured()}.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#1.4
	 */
	public function isConfigured(): bool {
		return $this->jwt !== null;
	}//end isConfigured()

	/**
	 * Normalise a subject trust value; kept for the callers not yet moved to
	 * {@see SessionTrust::normaliseTrust()}.
	 *
	 * @param mixed $trust The raw trust value (session claim or config).
	 *
	 * @return string One of `low`, `substantial`, `high`.
	 *
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T1
	 */
	public static function normaliseTrust(mixed $trust): string {
		return (new SessionTrust())->normaliseTrust(trust: $trust);
	}//end normaliseTrust()

	/**
	 * Whether a subject trust level satisfies an entry's `minTrust`; kept for
	 * the callers not yet moved to {@see SessionTrust::trustSatisfies()}.
	 *
	 * @param mixed $subjectTrust The subject's trust value (normalised there).
	 * @param mixed $minTrust The entry's declared minimum, or null/'' when absent.
	 *
	 * @return bool True when the subject meets the threshold.
	 *
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T1
	 */
	public static function trustSatisfies(mixed $subjectTrust, mixed $minTrust): bool {
		return (new SessionTrust())->trustSatisfies(subjectTrust: $subjectTrust, minTrust: $minTrust);
	}//end trustSatisfies()

	/**
	 * Mint a session for an authenticated subject. Records the `login` event.
	 *
	 * Fails closed when no dedicated signing secret is configured yet — never
	 * signs with a placeholder. Records a `portalSession` row on success so the
	 * session can be revoked (logout, admin) before its natural expiry.
	 *
	 * @param string $subjectRef Server-derived subject reference.
	 * @param string $audience External audience ("supplier"|"client").
	 * @param string $organisation Tenant the session is scoped to.
	 * @param string $trust Assurance level (e.g. "EH3").
	 * @param array<int, string> $roles Roles carried in the session.
	 * @param string $branch The vestigingsnummer the login was restricted to, or ''.
	 * @param string $provider The OIDC provider the login came through, or '' (dev-login, Nextcloud mode, integriq route).
	 * @param string $kvk The KVK number of the company an eHerkenning login signs in for, or ''.
	 * @param array<string, string> $attributes The attributes a Yivi login disclosed, or [].
	 * @param string $portal The slug of the portal the login happened on, binding the session to it; '' binds it to none.
	 *
	 * @return array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int}|null The minted
	 *         bearer token, its id and the session's times, or null when the edge is not yet configured.
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
	 * @spec openspec/changes/archive/2026-09-30-signin-eherkenning-branch/tasks.md#T02
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#1.3
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#2.1
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T09
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#11
	 */
	public function issueSession(
		string $subjectRef,
		string $audience,
		string $organisation,
		string $trust = '',
		array $roles = [],
		string $branch = '',
		string $provider = '',
		string $kvk = '',
		array $attributes = [],
		string $portal = '',
	): ?array {
		// A branch from the login restricts the session to it
		// (signin-eherkenning-branch D1); a malformed one is never signed.
		$branchNumber = (new BranchNumber())->normalise(value: $branch);
		return $this->issueWith(
			login: ['subjectRef' => $subjectRef, 'audience' => $audience, 'organisation' => $organisation, 'trust' => $trust, 'roles' => $roles],
			context: [
				'number' => $branchNumber,
				'restricted' => ($branchNumber !== ''),
				'provider' => $provider,
				'kvk' => $kvk,
				'attributes' => $attributes,
				'portal' => $portal,
			]
		);
	}//end issueSession()

	/**
	 * Mint a session for a broker login (DigiD, eHerkenning, eIDAS, Yivi).
	 *
	 * Like issueSession() without a branch, OIDC provider or KVK number, plus
	 * the way in the broker came through, which the Beveiliging card names.
	 * The way in is never signed as `nextcloud` (PortalJwtService).
	 *
	 * @param array<string, mixed> $login The account (subjectRef, audience, organisation), its trust,
	 *                                    roles, disclosed attributes and portal.
	 * @param string $wayIn The broker's identity type (digid, eherkenning, ...).
	 *
	 * @return array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int}|null
	 *
	 * @spec openspec/specs/portal-profile/spec.md#requirement-the-account-page-shows-how-the-own-sign-in-is-protected-req-ipp-007
	 */
	public function issueBrokerSession(array $login, string $wayIn): ?array {
		return $this->issueWith(
			login: $login,
			context: ['attributes' => $login['attributes'], 'portal' => $login['portal'], 'wayIn' => $wayIn]
		);
	}//end issueBrokerSession()

	/**
	 * Mint the session and record the login.
	 *
	 * @param array<string, mixed> $login   The account (subjectRef, audience, organisation), its trust and roles.
	 * @param array<string, mixed> $context The login's context.
	 *
	 * @return array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int}|null
	 */
	private function issueWith(array $login, array $context): ?array {
		$identity = ['subjectRef' => $login['subjectRef'], 'audience' => $login['audience'], 'organisation' => $login['organisation']];
		$claims   = ['trust' => $login['trust'], 'roles' => $login['roles']];
		$issued   = $this->mintSession(identity: $identity, claims: $claims, authTime: null, context: $context);
		if ($issued === null) {
			return null;
		}

		$this->recordLogin(login: ['jti' => $issued['jti'], 'provider' => (string)($context['provider'] ?? '')] + $identity);

		return $issued;
	}//end issueWith()

	/**
	 * The OIDC provider and the broker way in a live session carries on.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 *
	 * @return array{provider: string, wayIn: string}
	 */
	private static function wayOf(array $subject): array {
		return ['provider' => (string)($subject['provider'] ?? ''), 'wayIn' => (string)($subject['wayIn'] ?? '')];
	}//end wayOf()

	/**
	 * Record the login entry; the way in rides with it, so an e-mail link
	 * sign-in is an audit entry with the account, the method and the moment
	 * (sign-in-with-an-email-link REQ-IWI-012).
	 *
	 * @param array{subjectRef: string, organisation: string, jti: string, provider: string} $login The account's subject
	 *        reference, the organisation, the new session's token id and the way in (or an empty string).
	 *
	 * @return void
	 *
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#11
	 */
	private function recordLogin(array $login): void {
		$this->auditor->record(
			verb: 'login',
			fact: [
				'subjectRef' => $login['subjectRef'],
				'organisation' => $login['organisation'],
				'register' => self::SESSION_REGISTER,
				'schema' => self::SESSION_SCHEMA,
				'id' => $login['jti'],
				'jti' => $login['jti'],
				'detail' => array_filter(['method' => $login['provider']], static fn (string $way): bool => $way !== ''),
			],
		);
	}//end recordLogin()

	/**
	 * Sign a new bearer + persist its `portalSession` row, WITHOUT recording
	 * any audit event — the single low-level mint primitive shared by
	 * `issueSession()` (records `login`) and `refreshSession()` (records
	 * `refresh` instead, so a rotation never ALSO logs a spurious login).
	 *
	 * Fails closed when no dedicated signing secret is configured yet — never
	 * signs with a placeholder.
	 *
	 * @param array{subjectRef: string, audience: string, organisation: string} $identity The server-derived subject
	 *        reference, the external audience ("supplier"|"client") and the tenant the session is scoped to.
	 * @param array{trust: string, roles: array<int, string>} $claims The assurance level (e.g. "EH3") and the roles carried.
	 * @param int|null $authTime The ORIGIN login's unix timestamp to carry
	 *                           forward unchanged (a refresh rotation); null
	 *                           mints a fresh origin (a genuine new login).
	 * @param array{number?: string, restricted?: bool, provider?: string, kvk?: string, attributes?: array<string,string>} $context The branch in effect
	 *                                                                             (signin-eherkenning-branch) and the
	 *                                                                             OIDC provider (signin-session-idle-
	 *                                                                             warning-and-sso).
	 *
	 * @return array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int}|null The minted
	 *         bearer token, its id and the session's times, or null when the edge is not yet configured.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T01
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T02
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T01
	 */
	private function mintSession(array $identity, array $claims, ?int $authTime, array $context = []): ?array {
		if ($this->jwt === null) {
			$this->logger->warning('Portaliq: session issuance refused — no dedicated jwt_signing_secret configured');
			return null;
		}

		$jti = $this->newJti();
		$now = new DateTimeImmutable();
		$originAuthTime = ($authTime ?? $now->getTimestamp());
		$bearer = $this->issueBearer(jwt: $this->jwt, identity: $identity, claims: $claims, jti: $jti, authTime: $originAuthTime, context: $context);

		$this->storeSession(
			identity: $identity + ['trust' => $claims['trust'], 'jti' => $jti, 'way' => (string)($context['provider'] ?? '')],
			times: ['issuedAt' => $now->format(DATE_ATOM), 'expiresAt' => $bearer['expiresAt'], 'authTime' => $originAuthTime]
		);

		return [
			'token' => $bearer['token'],
			'jti' => $jti,
			'expiresAt' => $bearer['expiresAt'],
			'hardExpiresAt' => ($originAuthTime + $this->maxLifetimeSeconds()),
			'idleTimeout' => $bearer['idleTimeout'],
		];
	}//end mintSession()

	/**
	 * A fresh session id.
	 *
	 * @return string
	 */
	private function newJti(): string {
		return $this->random->generate(32, (ISecureRandom::CHAR_LOWER . ISecureRandom::CHAR_DIGITS));
	}//end newJti()

	/**
	 * Sign the bearer for one session. It lives one idle window
	 * (signin-session-idle-warning-and-sso D1): a bearer nobody refreshes
	 * expires on the server.
	 *
	 * @param PortalJwtService     $jwt      The signer.
	 * @param array<string, mixed> $identity The subject, audience and organisation.
	 * @param array<string, mixed> $claims   The trust and roles.
	 * @param string               $jti      The session id.
	 * @param int                  $authTime When the sign-in happened.
	 * @param array<string, mixed> $context  The sign-in context.
	 *
	 * @return array{token: string, expiresAt: int, idleTimeout: int}
	 */
	private function issueBearer(PortalJwtService $jwt, array $identity, array $claims, string $jti, int $authTime, array $context): array {
		$idleTimeout = $this->idleTimeoutSeconds();
		$token = $jwt->createSession(
			subjectRef: $identity['subjectRef'],
			audience: $identity['audience'],
			organisation: $identity['organisation'],
			jti: $jti,
			trust: $claims['trust'],
			roles: $claims['roles'],
			ttl: $idleTimeout,
			authTime: $authTime,
			context: $context
		);

		return ['token' => $token, 'expiresAt' => (int)($jwt->validate($token)['exp'] ?? 0), 'idleTimeout' => $idleTimeout];
	}//end issueBearer()

	/**
	 * Persist the row of a freshly minted session.
	 *
	 * @param array{subjectRef: string, audience: string, organisation: string, trust: string, jti: string, way: string} $identity The subject,
	 *        tenant, token id and the way in (an OIDC provider, `email-link`, `nextcloud`, or '').
	 * @param array{issuedAt: string, expiresAt: int, authTime: int} $times The issue time (ATOM) and the unix expiry and origin login times.
	 *
	 * @return void
	 */
	private function storeSession(array $identity, array $times): void {
		$this->writer->createObject(
			register: self::SESSION_REGISTER,
			schema: self::SESSION_SCHEMA,
			scopeField: '',
			subjectRef: $identity['subjectRef'],
			organisation: $identity['organisation'],
			data: $this->sessionRow(identity: $identity, times: $times)
		);
	}//end storeSession()

	/**
	 * The stored row of a freshly minted session.
	 *
	 * @param array{subjectRef: string, audience: string, organisation: string, trust: string, jti: string, way: string} $identity The subject,
	 *        tenant, token id and the way in (an OIDC provider, `email-link`, `nextcloud`, or '').
	 * @param array{issuedAt: string, expiresAt: int, authTime: int} $times The issue time (ATOM) and the unix expiry and origin login times.
	 *
	 * @return array<string, mixed>
	 */
	private function sessionRow(array $identity, array $times): array {
		$iso = static fn (int $timestamp): string => (new DateTimeImmutable('@' . $timestamp))->format(DATE_ATOM);

		$who = array_intersect_key($identity, array_flip(['subjectRef', 'audience', 'organisation', 'jti']));

		return $who + [
			'trustLevel' => $identity['trust'],
			'issuedAt' => $times['issuedAt'],
			'expiresAt' => $iso($times['expiresAt']),
			'revoked' => false,
			'authTime' => $iso($times['authTime']),
			// The device it runs on, so the resident can tell her sessions
			// apart on Mijn gegevens (sign-out-on-a-device).
			'device' => (new DeviceLabel())->forUserAgent(userAgent: (string)($this->request?->getHeader('User-Agent') ?? '')),
			// The way in (an OIDC provider, `email-link`, `nextcloud`, or '').
			'way' => $identity['way'],
		];
	}//end sessionRow()

	/**
	 * Whether this instance may open the idle warning on request: app flag
	 * `session_idle_preview_enabled` set to `yes`, for a test instance only.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-10-30-idle-warning-preview/tasks.md#T01
	 */
	private function idlePreviewEnabled(): bool {
		return $this->config->getAppValue(AppIdentity::APP_ID, self::IDLE_PREVIEW_CONFIG_KEY, 'no') === 'yes';
	}//end idlePreviewEnabled()

	/**
	 * The idle window in seconds: config `session_idle_timeout`, default 900,
	 * clamped to 300 through 3600. A value that is not a positive number falls
	 * back to the default rather than to a clamp.
	 *
	 * @return int
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T01
	 */
	private function idleTimeoutSeconds(): int {
		$configured = (int)$this->config->getAppValue(AppIdentity::APP_ID, self::IDLE_TIMEOUT_CONFIG_KEY, (string)self::DEFAULT_IDLE_TIMEOUT);
		if ($configured <= 0) {
			return self::DEFAULT_IDLE_TIMEOUT;
		}

		return max(self::MIN_IDLE_TIMEOUT, min(self::MAX_IDLE_TIMEOUT, $configured));
	}//end idleTimeoutSeconds()

	/**
	 * When a resolved session ends: its bearer's expiry, the absolute cap
	 * measured from the origin login, and the idle window. The portal SPAs
	 * schedule their refresh and the warning from these.
	 *
	 * @param array<string, mixed> $subject A subject from resolveFromBearer().
	 *
	 * @return array{expiresAt: int, hardExpiresAt: int, idleTimeout: int, idlePreview: bool}
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T02
	 * @spec openspec/changes/archive/2026-10-30-idle-warning-preview/tasks.md#T01
	 */
	public function sessionTimes(array $subject): array {
		return [
			'expiresAt' => (int)($subject['expiresAt'] ?? 0),
			'hardExpiresAt' => ((int)($subject['authTime'] ?? 0) + $this->maxLifetimeSeconds()),
			'idleTimeout' => $this->idleTimeoutSeconds(),
			'idlePreview' => $this->idlePreviewEnabled(),
		];
	}//end sessionTimes()

	/**
	 * The absolute maximum session lifetime in seconds — config `session_max_lifetime`
	 * (default 8h). A non-positive / unparseable override falls back to the default
	 * rather than disabling the cap.
	 *
	 * @return int
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T01
	 */
	private function maxLifetimeSeconds(): int {
		$configured = (int)$this->config->getAppValue(AppIdentity::APP_ID, self::MAX_LIFETIME_CONFIG_KEY, (string)self::DEFAULT_MAX_LIFETIME);
		if ($configured <= 0) {
			return self::DEFAULT_MAX_LIFETIME;
		}

		return $configured;
	}//end maxLifetimeSeconds()

	/**
	 * Resolve an Authorization header to a server-derived subject. FAILS
	 * CLOSED; kept for the callers not yet moved to
	 * {@see BearerSessionResolverInterface::resolveFromBearer()}, and used by the
	 * refresh and rebranch paths.
	 *
	 * @param string|null $authorizationHeader The raw Authorization header value.
	 *
	 * @return array<string, mixed>|null The subject claim set, or null when the
	 *                                   bearer is absent, malformed, forged,
	 *                                   expired, or revoked.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 */
	public function resolveFromBearer(?string $authorizationHeader): ?array {
		return $this->bearers->resolveFromBearer(authorizationHeader: $authorizationHeader);
	}//end resolveFromBearer()

	/**
	 * Mint the short, read-only session a redeemed reference link opens
	 * (identity-ways-in-screens D2). It carries `use: reference`, so
	 * `resolveFromBearer()` refuses it like any special-use token and no
	 * route that takes a portal session accepts it; only the reference read
	 * does, through `resolveReferenceFromBearer()`. It is recorded for
	 * revocation and never refreshed.
	 *
	 * @param string $linkId The spent link's id; the subject is its hash.
	 * @param string $caseReference The case number the session may read.
	 * @param string $organisation The tenant.
	 * @param string $register The case collection's register.
	 * @param string $schema The case collection's schema.
	 *
	 * @return array{token: string, jti: string, expiresAt: string}|null Null
	 *         when the auth edge is not configured or a field is empty.
	 *
	 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/design.md
	 */
	public function issueReferenceSession(string $linkId, string $caseReference, string $organisation, string $register, string $schema): ?array {
		if ($this->jwt === null || in_array('', [$linkId, $caseReference, $organisation, $register, $schema], true) === true) {
			return null;
		}

		$subjectRef = self::REFERENCE_SUBJECT_PREFIX . hash('sha256', $linkId);
		$identity   = ['subjectRef' => $subjectRef, 'organisation' => $organisation, 'jti' => $this->newJti()];
		$now        = new DateTimeImmutable();
		$expiresAt  = $now->add(new DateInterval('PT' . PortalJwtService::REFERENCE_TTL . 'S'));

		$token = $this->referenceToken(jwt: $this->jwt, identity: $identity, case: [$caseReference, $register, $schema]);
		$this->storeReferenceSession(identity: $identity, times: [$now, $expiresAt]);

		return ['token' => $token, 'jti' => $identity['jti'], 'expiresAt' => $expiresAt->format(DATE_ATOM)];
	}//end issueReferenceSession()

	/**
	 * The signed token of a reference session.
	 *
	 * @param PortalJwtService                                            $jwt      The token signer.
	 * @param array{subjectRef: string, organisation: string, jti: string} $identity The session's subject, organisation and id.
	 * @param array{0: string, 1: string, 2: string}                      $case     The case reference, its register and schema.
	 *
	 * @return string
	 */
	private function referenceToken(PortalJwtService $jwt, array $identity, array $case): string {
		return $jwt->createReferenceSession(
			subjectRef: $identity['subjectRef'],
			organisation: $identity['organisation'],
			caseReference: $case[0],
			register: $case[1],
			schema: $case[2],
			jti: $identity['jti']
		);
	}//end referenceToken()

	/**
	 * Store a reference session's row and record its login.
	 *
	 * @param array{subjectRef: string, organisation: string, jti: string} $identity The session's subject, organisation and id.
	 * @param array{0: DateTimeImmutable, 1: DateTimeImmutable}            $times    Issued at, expires at.
	 *
	 * @return void
	 */
	private function storeReferenceSession(array $identity, array $times): void {
		$this->writer->createObject(
			register: self::SESSION_REGISTER,
			schema: self::SESSION_SCHEMA,
			scopeField: '',
			subjectRef: $identity['subjectRef'],
			organisation: $identity['organisation'],
			data: $this->referenceRow(identity: $identity, times: $times)
		);

		$this->auditor->record(
			verb: 'login',
			fact: [
				'subjectRef' => $identity['subjectRef'],
				'organisation' => $identity['organisation'],
				'register' => self::SESSION_REGISTER,
				'schema' => self::SESSION_SCHEMA,
				'id' => $identity['jti'],
				'jti' => $identity['jti'],
			],
		);
	}//end storeReferenceSession()

	/**
	 * The stored row of a freshly minted reference session (low trust, client audience).
	 *
	 * @param array{subjectRef: string, organisation: string, jti: string} $identity The subject reference of the spent
	 *        link, the tenant and the new session's token id.
	 * @param array{0: DateTimeImmutable, 1: DateTimeImmutable} $times The issue and expiry moments.
	 *
	 * @return array<string, mixed>
	 */
	private function referenceRow(array $identity, array $times): array {
		return [
			'subjectRef' => $identity['subjectRef'],
			'audience' => 'client',
			'organisation' => $identity['organisation'],
			'jti' => $identity['jti'],
			'trustLevel' => 'low',
			'issuedAt' => $times[0]->format(DATE_ATOM),
			'expiresAt' => $times[1]->format(DATE_ATOM),
			'revoked' => false,
			'authTime' => $times[0]->format(DATE_ATOM),
		];
	}//end referenceRow()

	/**
	 * Resolve a reference session, and only a reference session. FAILS
	 * CLOSED; kept for the callers not yet moved to
	 * {@see BearerSessionResolverInterface::resolveReferenceFromBearer()}.
	 *
	 * @param string|null $authorizationHeader The raw Authorization header value.
	 *
	 * @return array{subjectRef: string, organisation: string, caseReference: string, register: string, schema: string, jti: string}|null
	 *
	 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/design.md
	 */
	public function resolveReferenceFromBearer(?string $authorizationHeader): ?array {
		return $this->bearers->resolveReferenceFromBearer(authorizationHeader: $authorizationHeader);
	}//end resolveReferenceFromBearer()

	/**
	 * Rotate a valid, unexpired, not-yet-revoked bearer into a NEW session with
	 * a NEW `jti`, revoking the old one — a sliding renewal capped by the
	 * ABSOLUTE maximum session lifetime measured from the original login
	 * (portal-session-hardening-v2). Fails closed (returns null, mints
	 * nothing) on every rejection: unconfigured signing secret, revoked bearer,
	 * expired bearer, malformed bearer, or past the absolute cap — all
	 * indistinguishable to the caller, exactly like `resolveFromBearer()`.
	 *
	 * With an audience (read from the account, never the request), the new
	 * session carries it instead (invitation-joins-an-unbound-account); the
	 * session's own audience and `supplier` are refused.
	 *
	 * @param string|null $authorizationHeader The raw Authorization header value.
	 * @param string      $audience            The audience the account holds now, or '' to keep the session's.
	 *
	 * @return array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int}|null The NEW
	 *         bearer token, its id and when the rotated session ends, or null on any rejection.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T02
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T02
	 * @spec openspec/specs/supplier-portal/spec.md#session-refresh-rotates-the-token-within-an-absolute-cap
	 */
	public function refreshSession(?string $authorizationHeader, string $audience = ''): ?array {
		// Resolving the bearer already fails closed on: unconfigured secret,
		// absent/malformed/forged bearer, expired bearer, and revoked/unknown
		// jti — refresh inherits every one of those rejections for free.
		$subject = $this->resolveFromBearer(authorizationHeader: $authorizationHeader);
		if ($subject === null || ($audience !== '' && in_array($audience, ['supplier', (string)($subject['audience'] ?? '')], true) === true)) {
			return null;
		}

		// A new audience brings that audience's role, never the old one's.
		if ($audience !== '') {
			$subject['audience'] = $audience;
			$subject['roles']    = [$audience . ':read'];
		}

		// A refresh carries the branch and its restriction unchanged: it
		// can never widen a branch login to the whole company.
		return $this->rotate(
			subject: $subject,
			context: [
				'number' => (string)($subject['branch'] ?? ''),
				'restricted' => (($subject['branchRestricted'] ?? false) === true),
				...self::wayOf(subject: $subject),
				'kvk' => (string)($subject['kvk'] ?? ''),
				// The disclosed Yivi attributes stay with the session chain,
				// as they were disclosed (resident-identity-in-forms T05).
				'attributes' => (array)($subject['attributes'] ?? []),
				// A rotation stays on the portal the session was minted on.
				'portal' => (string)($subject['portal'] ?? ''),
			]
		);
	}//end refreshSession()

	/**
	 * Re-issue a whole-company session for one branch, or for the whole
	 * company again with '' (signin-eherkenning-branch T05, REQ-SEB-003).
	 *
	 * Rotates like a refresh, within the same absolute cap. Refused (null)
	 * for a session the login restricted to a branch, for a malformed branch
	 * number and on every rejection refresh has. Whether the branch belongs
	 * to the company is the caller's check (SessionBranchController).
	 *
	 * @param string|null $authorizationHeader The raw Authorization header value.
	 * @param string      $branch              A 12-digit branch number, or '' for the whole company.
	 *
	 * @return array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int}|null
	 *
	 * @spec openspec/specs/portal-branch-scope/spec.md#requirement-a-whole-company-user-can-narrow-to-a-branch-req-seb-003
	 */
	public function rebranchSession(?string $authorizationHeader, string $branch): ?array {
		$subject = $this->resolveFromBearer(authorizationHeader: $authorizationHeader);
		if ($subject === null || ($subject['branchRestricted'] ?? false) === true) {
			return null;
		}

		$number = (new BranchNumber())->normalise(value: $branch);
		if ($branch !== '' && $number === '') {
			return null;
		}

		return $this->rotate(
			subject: $subject,
			context: [
				'number' => $number,
				'restricted' => false,
				...self::wayOf(subject: $subject),
				'kvk' => (string)($subject['kvk'] ?? ''),
				'attributes' => (array)($subject['attributes'] ?? []),
				// A rotation stays on the portal the session was minted on.
				'portal' => (string)($subject['portal'] ?? ''),
			]
		);
	}//end rebranchSession()

	/**
	 * Rotate a resolved session: mint a new bearer with the given context,
	 * revoke the old one quietly and record one `refresh`.
	 *
	 * @param array<string, mixed>                                          $subject The resolved subject.
	 * @param array{number?: string, restricted?: bool, provider?: string, kvk?: string, attributes?: array<string,string>} $context The new context.
	 *
	 * @return array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int}|null
	 */
	private function rotate(array $subject, array $context): ?array {
		if ($this->rotatable(subject: $subject) === false) {
			return null;
		}

		$issued = $this->mintFor(subject: $subject, context: $context);
		if ($issued === null) {
			return null;
		}

		if ($this->revokedWhileRotating(subject: $subject, issued: $issued) === true) {
			return null;
		}

		$this->recordRotation(subject: $subject, issued: $issued);

		return $issued;
	}//end rotate()

	/**
	 * Whether a resolved session may rotate: it carries a jti and an origin
	 * timestamp, and is not past the absolute session lifetime.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return bool True when the session may rotate.
	 */
	private function rotatable(array $subject): bool {
		$oldJti = (string)($subject['jti'] ?? '');
		$authTime = (int)($subject['authTime'] ?? 0);
		if ($oldJti === '' || $authTime <= 0) {
			// No origin timestamp to measure the cap from (a pre-upgrade token,
			// or a malformed claim) — fail closed rather than assume "fresh".
			return false;
		}

		return $this->withinLifetime(authTime: $authTime, oldJti: $oldJti);
	}//end rotatable()

	/**
	 * Whether the origin login is still within the absolute session lifetime.
	 *
	 * @param int    $authTime The origin login's unix timestamp.
	 * @param string $oldJti   The rotating session's token id.
	 *
	 * @return bool True when within the lifetime.
	 */
	private function withinLifetime(int $authTime, string $oldJti): bool {
		if ((time() - $authTime) >= $this->maxLifetimeSeconds()) {
			$this->logger->debug('Portaliq: refresh refused — past the absolute session lifetime', ['jti' => $oldJti]);
			return false;
		}

		return true;
	}//end withinLifetime()

	/**
	 * Mint the rotated bearer for a resolved subject, carrying its origin login forward.
	 *
	 * @param array<string, mixed>                                          $subject The resolved subject.
	 * @param array{number?: string, restricted?: bool, provider?: string, kvk?: string} $context The new bearer's context.
	 *
	 * @return array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int}|null
	 */
	private function mintFor(array $subject, array $context): array|null {
		$identity = $this->identityOf(subject: $subject);

		return $this->mintSession(
			identity: $identity,
			claims: ['trust' => (string)($subject['trust'] ?? ''), 'roles' => (array)($subject['roles'] ?? [])],
			authTime: (int)($subject['authTime'] ?? 0),
			context: $context
		);
	}//end mintFor()

	/**
	 * The subject reference, audience and organisation of a resolved subject.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return array{subjectRef: string, audience: string, organisation: string}
	 */
	private function identityOf(array $subject): array {
		return [
			'subjectRef' => (string)($subject['subjectRef'] ?? ''),
			'audience' => (string)($subject['audience'] ?? ''),
			'organisation' => (string)($subject['organisation'] ?? ''),
		];
	}//end identityOf()

	/**
	 * Whether the old session was revoked between the resolve and the mint.
	 * A revoke-all (or a logout) can land there: the new bearer must not
	 * outlive it (security review S1), so it is revoked again at once.
	 *
	 * @param array<string, mixed>                                           $subject The resolved subject.
	 * @param array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int} $issued  The minted bearer.
	 *
	 * @return bool True when the rotation must be refused.
	 */
	private function revokedWhileRotating(array $subject, array $issued): bool {
		$oldJti = (string)($subject['jti'] ?? '');
		if ($this->isJtiActive(jti: $oldJti) === false) {
			$this->revokeQuietly(jti: $issued['jti']);
			$this->logger->info('Portaliq: refresh refused, the session was revoked while it rotated', ['jti' => $oldJti]);
			return true;
		}

		return false;
	}//end revokedWhileRotating()

	/**
	 * Record one `refresh`, then revoke the old bearer quietly; a failed
	 * revoke never signs the person out.
	 *
	 * @param array<string, mixed>                                           $subject The resolved subject.
	 * @param array{token: string, jti: string, expiresAt: int, hardExpiresAt: int, idleTimeout: int} $issued  The minted bearer.
	 *
	 * @return void
	 */
	private function recordRotation(array $subject, array $issued): void {
		$oldJti = (string)($subject['jti'] ?? '');

		// `refresh` is recorded before the old bearer is revoked.
		$this->auditor->record(
			verb: 'refresh',
			fact: [
				'subjectRef' => (string)($subject['subjectRef'] ?? ''),
				'organisation' => (string)($subject['organisation'] ?? ''),
				'register' => self::SESSION_REGISTER,
				'schema' => self::SESSION_SCHEMA,
				'id' => $issued['jti'],
				'jti' => $oldJti,
			],
		);

		// A quiet revoke; a failed one never signs the person out.
		try {
			$this->revokeQuietly(jti: $oldJti);
		} catch (Throwable $exception) {
			$this->logger->warning('Portaliq: the old bearer was not revoked after a rotation', ['exception' => get_class($exception)]);
		}
	}//end recordRotation()

	/**
	 * Whether a `jti` has a corresponding, not-revoked `portalSession` row
	 * (fail closed, see {@see SessionRecords::isJtiActive()}).
	 *
	 * @param string $jti The session's token id.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#2.2
	 */
	private function isJtiActive(string $jti): bool {
		return $this->records()->isJtiActive(jti: $jti);
	}//end isJtiActive()

	/**
	 * Find the `portalSession` row for a `jti`, or null when absent/unreachable.
	 *
	 * @param string $jti The session's token id.
	 *
	 * @return array<string, mixed>|null
	 */
	private function findSessionByJti(string $jti): ?array {
		return $this->records()->findSessionByJti(jti: $jti);
	}//end findSessionByJti()

	/**
	 * Revoke the session identified by `jti` (logout). Records the `logout`
	 * event. A no-op (returns false, no error, no audit entry) when the jti is
	 * empty or the row cannot be found — logging out an already-invalid
	 * session is not itself an error.
	 *
	 * @param string $jti The session's token id to revoke.
	 *
	 * @return bool True when a matching session was found and marked revoked.
	 *
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#3.1
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T09
	 */
	public function revoke(string $jti): bool {
		$row = $this->revokeQuietly(jti: $jti);
		if ($row === null) {
			return false;
		}

		$this->auditor->record(
			verb: 'logout',
			fact: [
				'subjectRef' => (string)($row['subjectRef'] ?? ''),
				'organisation' => (string)($row['organisation'] ?? ''),
				'register' => self::SESSION_REGISTER,
				'schema' => self::SESSION_SCHEMA,
				'id' => $jti,
				'jti' => $jti,
			],
		);

		return true;
	}//end revoke()

	/**
	 * Revoke one session on an administrator's word, found by its `jti`.
	 * Recorded as `admin-revoke` naming the admin, so the history tells a
	 * staff revocation from the resident's own logout.
	 *
	 * @param string $jti   The session's token id.
	 * @param string $admin The Nextcloud user id of the acting admin.
	 *
	 * @return bool True when a live session was found and marked revoked.
	 *
	 * @spec openspec/specs/portal-account-administration/spec.md#requirement-staff-revoke-one-portal-session-req-isa-010
	 */
	public function revokeByAdmin(string $jti, string $admin): bool {
		$row = $this->revokeQuietly(jti: $jti);
		if ($row === null) {
			return false;
		}

		$this->auditor->record(
			verb: 'admin-revoke',
			fact: [
				'subjectRef' => (string)($row['subjectRef'] ?? ''),
				'organisation' => (string)($row['organisation'] ?? ''),
				'register' => self::SESSION_REGISTER,
				'schema' => self::SESSION_SCHEMA,
				'id' => $jti,
				'jti' => $jti,
				'detail' => ['admin' => $admin],
			],
		);

		return true;
	}//end revokeByAdmin()

	/**
	 * Mark a session revoked WITHOUT recording any audit event — the shared
	 * primitive behind `revoke()` (records `logout`) and `refreshSession()`'s
	 * old-jti rotation (recorded once, as `refresh`, not also as a `logout`).
	 *
	 * Calls `PortalObjectWriter::updateObject()` with an EMPTY `scopeField` /
	 * `subjectRef` / `organisation` — this is a privileged, internal
	 * revocation of a row Portaliq itself already located by `jti`
	 * (`findSessionByJti()`), not a subject-scoped write, so there is no
	 * ownership re-check to satisfy (an empty `scopeField` skips it, exactly
	 * like `issueSession()`'s own `portalSession` write).
	 *
	 * @param string $jti The session's token id to revoke.
	 *
	 * @return array<string, mixed>|null The row that was revoked (for the
	 *                                   caller's own audit fields), or null
	 *                                   when the jti is empty, unknown, or
	 *                                   the OR write failed.
	 *
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#3.1
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T02
	 */
	private function revokeQuietly(string $jti): ?array {
		if ($jti === '') {
			return null;
		}

		$row = $this->findSessionByJti(jti: $jti);
		$uuid = $this->revoker()->rowId(row: $row);
		if ($row === null || $uuid === null) {
			return null;
		}

		return $this->revokedRow(row: $row, uuid: $uuid);
	}//end revokeQuietly()

	/**
	 * Mark a located session row revoked; the row, or null when the OR write failed.
	 *
	 * @param array<string, mixed> $row  The located `portalSession` row.
	 * @param string               $uuid The row's id.
	 *
	 * @return array<string, mixed>|null The revoked row, or null.
	 *
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#3.1
	 */
	private function revokedRow(array $row, string $uuid): array|null {
		$updated = $this->writer->updateObject(
			register: self::SESSION_REGISTER,
			schema: self::SESSION_SCHEMA,
			scopeField: '',
			subjectRef: '',
			organisation: '',
			id: $uuid,
			data: ['revoked' => true]
		);

		if ($updated === null) {
			return null;
		}

		return $row;
	}//end revokedRow()

	/**
	 * Revoke every active `portalSession` for an organisation (admin incident
	 * response, e.g. a supplier reports device theft).
	 *
	 * Reads only the rows not yet revoked, page by page until OpenRegister
	 * runs out, BEFORE revoking any (revoking while paging would shift the
	 * pages under the offset), so a live session past the first page is
	 * never missed (security review B1). An unreachable OpenRegister or a
	 * failed write makes the result `complete: false`, so the admin never
	 * reads "0 revoked" for "did not run" (S5). Every revocation is audited
	 * as `admin-revoke` naming the admin, plus one entry for the call (S6).
	 *
	 * @param string $organisation The tenant to revoke every session for.
	 * @param string $admin The Nextcloud user id of the acting admin.
	 * @param string $subjectRef One account only (sign-in-with-an-email-link), or ''.
	 *
	 * @return array{revoked: int, failed: int, complete: bool}
	 *
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#3.2
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T09
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#12
	 */
	public function revokeAllForOrganisation(string $organisation, string $admin, string $subjectRef = ''): array {
		return $this->revoker()->revokeAll(organisation: $organisation, admin: $admin, subjectRef: $subjectRef);
	}//end revokeAllForOrganisation()

	/**
	 * The revoker over this service's OpenRegister and audit collaborators.
	 *
	 * @return PortalSessionRevoker
	 */
	private function revoker(): PortalSessionRevoker {
		return new PortalSessionRevoker(
			reader: $this->reader,
			writer: $this->writer,
			auditor: $this->auditor,
			logger: $this->logger
		);
	}//end revoker()

	/**
	 * The session records over this service's OpenRegister reader.
	 *
	 * @return SessionRecords
	 */
	private function records(): SessionRecords {
		return new SessionRecords(reader: $this->reader, revoker: $this->revoker());
	}//end records()
}//end class
