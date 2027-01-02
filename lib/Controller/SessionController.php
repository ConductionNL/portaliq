<?php

/**
 * Portaliq Session Controller
 *
 * The public auth-edge HTTP surface for the portal SPA. `index()` resolves the
 * caller's bearer to a server-derived subject (fail-closed). `oidcStart()` and
 * `oidcCallback()` are the live, routed broker login: a generic OIDC Relying
 * Party that sends the caller to a DigiD / eHerkenning / eIDAS broker and mints
 * a portal session from the validated ID token (portal-oidc-broker-login; the
 * integriq broker route lives in BrokerSessionController). `nextcloud()` signs
 * in with an existing Nextcloud account for portals that declare that mode.
 * `devLogin()` mints a session WITHOUT a real IdP — it is gated behind
 * Nextcloud debug mode or an explicit app flag so it can never issue tokens in
 * production; it exists so the portal is exercisable without a configured
 * broker. `refresh()` rotates the bearer and `logout()` ends the client session.
 *
 * @category Controller
 * @package  OCA\Portaliq\Controller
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
 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T03
 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T05
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T06
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T07
 */

declare(strict_types=1);

namespace OCA\Portaliq\Controller;

use OCA\Portaliq\Auth\PortalAuthConfig;
use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\NextcloudRegistrationDoorInterface;
use OCA\Portaliq\Kernel\Contracts\OidcClaimMapperServiceInterface;
use OCA\Portaliq\Kernel\Contracts\OidcClientServiceInterface;
use OCA\Portaliq\Kernel\Contracts\OidcStateStoreServiceInterface;
use OCA\Portaliq\Kernel\Contracts\OrganisationLoginConfigInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalOrganisationConfigServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\AnonRateLimit;
use OCP\AppFramework\Http\Attribute\BruteForceProtection;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\Attribute\PublicPage;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\AppFramework\Http\Response;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IURLGenerator;
use OCP\IUserSession;
use OCA\Portaliq\Kernel\Contracts\ContactAddressValuesInterface;
use OCA\Portaliq\Kernel\Contracts\RequestedPortalInterface;
use OCA\Portaliq\Kernel\Contracts\SiteReturnAddressInterface;
use OCA\Portaliq\Service\Identity\SessionAccountFacts;
use OCA\Portaliq\Service\Identity\ClientContactLink;
use OCA\Portaliq\Service\Identity\BrokerLogout;
use OCA\Portaliq\Service\Identity\NextcloudSecondStep;
use OCA\Portaliq\Service\Identity\NextcloudSignIn;
use OCA\Portaliq\Service\Identity\OidcLoginRules;
use OCA\Portaliq\Service\Identity\SignInReturn;
use OCA\Portaliq\Service\PendingLogin;

/**
 * Public auth-edge endpoints for the portal SPA.
 *
 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T06
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T07
 *
 * @SuppressWarnings(PHPMD.CouplingBetweenObjects) -- one dependency per
 * distinct OIDC responsibility (config resolution, protocol mechanics, claim
 * mapping, state storage, account resolution) — see PortalSessionService's
 * identical rationale; collapsing them would hide the fail-closed seams this
 * edge depends on.
 * @SuppressWarnings(PHPMD.ExcessiveClassComplexity) -- every sign-in route
 * the portal offers (dev, OIDC start and callback, Nextcloud, refresh,
 * logout) is one public entry with its own fail-closed guards, and the site's
 * `?portal=` start (#802) added the last branch. Splitting the routes over
 * controllers would scatter one auth edge without removing a single guard.
 * @SuppressWarnings(PHPMD.ExcessiveParameterList) -- the constructor mirrors
 * that coupling 1:1; folding services into a facade would only relocate the
 * same count behind one more layer.
 */
class SessionController extends Controller {
	/**
	 * The identical, generic OIDC failure response (design.md, ADR-005): every
	 * validation/config/lookup failure in `oidcStart()`/`oidcCallback()`
	 * returns EXACTLY this — no response ever reveals WHICH check failed.
	 */
	private const OIDC_GENERIC_ERROR = 'oidc_failed';

	/**
	 * The broker errors that mean "the resident must interact" (OpenID Connect
	 * Core 3.1.2.6). A silent attempt answered with one of these is not a
	 * failure: the resident lands on the login screen with no message
	 * (signin-session-idle-warning-and-sso D5).
	 */
	private const SILENT_LOGIN_ERRORS = ['login_required', 'interaction_required', 'consent_required', 'account_selection_required'];

	/**
	 * The portal a login was started from, or null for none or an unknown one.
	 *
	 * @param string $portal The portal slug, or ''.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-10-07-portal-signin-on-its-own-address/tasks.md#T3
	 */
	private function siteFor(string $portal): ?array {
		if (($this->requestedPortal->slug(request: $this->request) ?? $portal) === '') {
			return null;
		}

		return $this->portalFor(slug: $portal);
	}//end siteFor()

	/**
	 * Constructor.
	 *
	 * @param IRequest $request The request object.
	 * @param PortalSessionServiceInterface $session The session service.
	 * @param IConfig $config For the dev-login gate.
	 * @param PortalOrganisationConfigServiceInterface $orgConfig Resolves per-org OIDC
	 *                                                   broker config
	 *                                                   (portal-oidc-broker-login).
	 * @param OidcClientServiceInterface $oidc OIDC protocol mechanics
	 *                                (discovery, PKCE, token
	 *                                exchange, ID-token
	 *                                validation).
	 * @param OidcClaimMapperServiceInterface $claimMapper Claim → identity + LoA →
	 *                                            trust mapping.
	 * @param OidcStateStoreServiceInterface $stateStore Single-use state/nonce/PKCE storage.
	 * @param PortalAccountServiceInterface $accounts Find-or-create `portalAccount`.
	 * @param IURLGenerator $urlGenerator Builds the callback redirect_uri
	 *                                    + the final SPA redirect.
	 * @param IUserSession $userSession The Nextcloud session, which IS the
	 *                                  credential for the `nextcloud` mode.
	 * @param PortalResolverInterface $portals Resolves which portal is being signed
	 *                                into, so a mode it does not declare
	 *                                cannot be used against it.
	 * @param ContactAddressValuesInterface $contactAddressValues The ContactAddressValues helper.
	 * @param RequestedPortalInterface $requestedPortal The RequestedPortal helper.
	 * @param SiteReturnAddressInterface $siteReturnAddress The SiteReturnAddress helper.
	 * @param OrganisationLoginConfigInterface|null $loginConfig The route per provider
	 *                                                  (signin-integriq-broker-login).
	 * @param NextcloudRegistrationDoorInterface|null $residents Admits a resident's first account (REQ-NCL-003).
	 * @param ClientContactLink|null $clientLink Stamps the client claims from the contact person (client-organisation-users).
	 * @param NextcloudSecondStep|null $secondStep The trust a passed second step earns (client-organisation-users).
	 */
	public function __construct(
		IRequest $request,
		private readonly PortalSessionServiceInterface $session,
		private readonly IConfig $config,
		private readonly PortalOrganisationConfigServiceInterface $orgConfig,
		private readonly OidcClientServiceInterface $oidc,
		private readonly OidcClaimMapperServiceInterface $claimMapper,
		private readonly OidcStateStoreServiceInterface $stateStore,
		private readonly PortalAccountServiceInterface $accounts,
		private readonly IURLGenerator $urlGenerator,
		private readonly IUserSession $userSession,
		private readonly PortalResolverInterface $portals,
		private readonly ContactAddressValuesInterface $contactAddressValues,
		private readonly RequestedPortalInterface $requestedPortal,
		private readonly SiteReturnAddressInterface $siteReturnAddress,
		private readonly ?OrganisationLoginConfigInterface $loginConfig = null,
		private readonly ?NextcloudRegistrationDoorInterface $residents = null,
		private readonly ?ClientContactLink $clientLink = null,
		private readonly ?NextcloudSecondStep $secondStep = null,
	) {
		parent::__construct(appName: AppIdentity::APP_ID, request: $request);
	}//end __construct()

	/**
	 * Resolve the caller's bearer to a subject.
	 *
	 * Fails closed on a bearer it cannot resolve (401). Reports the absence of
	 * a bearer as the ordinary anonymous state (200, `authenticated: false`) —
	 * see the body for why the distinction is load-bearing.
	 *
	 * @return JSONResponse 200 with the subject, 200 `authenticated: false`
	 *                      when no credential was offered, or 401 when one was
	 *                      offered and rejected.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T05
	 * @spec openspec/changes/archive/2026-09-30-signin-eherkenning-branch/tasks.md#T02
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T02
	 * @spec openspec/changes/archive/2026-09-30-identity-profile-page/tasks.md#T06
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 60, period: 60)]
	public function index(): JSONResponse {
		$authorization = $this->request->getHeader('Authorization');

		// ABSENCE IS NOT A FAILURE. Every anonymous visitor to a public portal
		// loads this endpoint once, sends no Authorization header, and is told
		// 401 — which the browser records as a console error on a page that is
		// working exactly as designed. The site renderer already treats the
		// answer as `authenticated: false` either way (`fetchSession()` reads
		// the FLAG, not the status), so the 401 bought nothing and cost a red
		// line in the console of every public page load.
		//
		// The distinction that matters is kept: a bearer that is PRESENT and
		// does not resolve — expired, tampered, revoked — is a real
		// authentication failure and still answers 401. Only "no credential
		// offered" is reported as the ordinary state it is.
		if ($authorization === '') {
			return new JSONResponse(['authenticated' => false]);
		}

		$subject = $this->session->resolveFromBearer($authorization);
		if ($subject === null) {
			return new JSONResponse(['authenticated' => false], Http::STATUS_UNAUTHORIZED);
		}

		return new JSONResponse($this->signedIn(subject: $subject));
	}//end index()

	/**
	 * The answer for a session that resolved: who the person is, what the header shows, and the session times.
	 *
	 * @param array<string, mixed> $subject The resolved subject.
	 *
	 * @return array<string, mixed> The answer body.
	 */
	private function signedIn(array $subject): array {
		$facts   = new SessionAccountFacts();
		$account = $this->accounts->findBySubjectRef(subjectRef: (string)$subject['subjectRef']);

		return $this->identityOf(facts: $facts, subject: $subject, account: $account) + $this->profileOf(facts: $facts, account: $account) + $this->session->sessionTimes(subject: $subject);
	}//end signedIn()

	/**
	 * Who the person is: the reference, the name the header greets them by, the audience, the organisation, the trust and the branch.
	 *
	 * @param SessionAccountFacts       $facts   The account facts reader.
	 * @param array<string, mixed>      $subject The resolved subject.
	 * @param array<string, mixed>|null $account The portal account, or null.
	 *
	 * @return array<string, mixed> The identity part of the answer.
	 */
	private function identityOf(SessionAccountFacts $facts, array $subject, ?array $account): array {
		return [
			'authenticated' => true,
			'subjectRef' => $subject['subjectRef'],
			// Change site-header-names-the-person: the header greets the person by name, never by reference.
			'displayName' => $facts->displayName(account: $account, subjectRef: (string)$subject['subjectRef']),
			'audience' => $subject['audience'],
			'organisation' => $subject['organisation'],
			'trust' => $subject['trust'],
			// Change signin-eherkenning-branch: the header shows the branch in effect.
			...$facts->branch(subject: $subject),
		];
	}//end identityOf()

	/**
	 * What the account says about the person: the contact prompt, the address, the company, the last login and the salutation.
	 *
	 * @param SessionAccountFacts       $facts   The account facts reader.
	 * @param array<string, mixed>|null $account The portal account, or null.
	 *
	 * @return array<string, mixed> The profile part of the answer.
	 */
	private function profileOf(SessionAccountFacts $facts, ?array $account): array {
		return [
			// Change identity-profile-page T06: ask for an e-mail address when none is in use.
			'contactPrompt' => $this->contactAddressValues->needsContactPrompt(account: $account),
			// Change mijn-conduction-one-phone-menu: the person's own address under their name in the phone menu (board conduction/PtChromePhone).
			'email' => trim((string)($account['email'] ?? '')),
			// Change the-account-names-the-audience-and-the-company: the company the person acts for.
			'organisationName' => $facts->organisationName(account: $account),
			// Change greeting-line-names-the-account: what the company's claims say, for a line the portal words.
			'organisationFacts' => $facts->organisationFacts(account: $account),
			// Board rijkshuisstijl/PtOverview: 'Laatst ingelogd op ...' and 'Welkom, mevrouw Van Dam'.
			'previousLoginAt' => $facts->previousLogin(account: $account),
			'salutation' => $facts->salutation(value: ($account['salutation'] ?? null)),
			'salutations' => $facts->salutations(account: $account),
		];
	}//end profileOf()

	/**
	 * Mint a dev session (no real IdP). Gated — 404 unless dev-login is enabled.
	 *
	 * @param string $subjectRef The subject reference to embed.
	 * @param string $audience "supplier" or "client".
	 * @param string $organisation The tenant to scope to.
	 *
	 * @return JSONResponse 200 with a bearer token, or 404 when the gate is closed.
	 *
	 * The tightest anon rate limit of any session endpoint (design.md): a
	 * password-less mint must not become a brute-force oracle if a debug
	 * instance is ever exposed. `BruteForceProtection`'s delay is registered
	 * whenever the response is marked `throttle()`d below (the gate-closed
	 * 404 path).
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 * @spec openspec/changes/archive/2026-09-07-contract-v2/tasks.md#T1
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T05
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 10, period: 60)]
	#[BruteForceProtection(action: 'portaliq_dev_login')]
	public function devLogin(string $subjectRef = 'dev-supplier', string $audience = 'supplier', string $organisation = 'dev-org'): JSONResponse {
		if ($this->isDevLoginEnabled() === false) {
			$response = new JSONResponse(['error' => 'not_found'], Http::STATUS_NOT_FOUND);
			// Mark the attempt for Nextcloud's bruteforce throttler — probing
			// for a debug-only endpoint on a production instance is exactly
			// the abuse pattern BruteForceProtection exists to slow down.
			$response->throttle(['reason' => 'dev_login_disabled']);
			return $response;
		}

		// Dev-login is a password-less mint, so it carries the LOWEST assurance
		// level explicitly (contract v2, A3 — eIDAS-aligned trust vocabulary).
		$issued = $this->session->issueSession(
			subjectRef: $subjectRef,
			audience: $audience,
			organisation: $organisation,
			trust: 'low',
			roles: [$audience . ':read']
		);

		if ($issued === null) {
			// The auth edge fails closed when no dedicated jwt_signing_secret is
			// configured yet (portal-auth-edge-session-hardening) — never signs
			// with a placeholder.
			return new JSONResponse(['error' => 'not_configured'], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		return new JSONResponse(
			[
				'token' => $issued['token'],
				'tokenType' => 'Bearer',
				'subjectRef' => $subjectRef,
				'audience' => $audience,
				'organisation' => $organisation,
			]
		);
	}//end devLogin()

	/**
	 * Start an OIDC broker login: resolves the org+provider config (fail
	 * closed if absent), generates `state`+`nonce`+PKCE, stores them
	 * single-use/TTL-bounded, and 302-redirects to the broker's authorization
	 * endpoint. Every failure — unknown org/provider, discovery unreachable,
	 * state-store write failure — returns the SAME generic error, never a
	 * redirect (design.md).
	 *
	 * The public site names the PORTAL, not the organisation: its sign-in
	 * links carry `?portal=<slug>` (`src/site/lib/authApi.js`). Without an
	 * `org` the organisation is the named portal's own `organisation` field,
	 * the tenant the portal belongs to (#802). An explicit `org` still wins,
	 * so the portal SPA's `?org=` links are unchanged.
	 *
	 * The query carries `org` (the slug to log in to), `provider` (one of
	 * `digid|eherkenning|eidas|generic`), `portal` (the slug the public site sends
	 * when it names no org), `silent` (`1` asks the broker to sign in without a
	 * prompt, signin-session-idle-warning-and-sso D5) and `returnTo` (the site page
	 * to land on once signed in; only a page on the site route is kept).
	 *
	 * @return Response 302 to the broker, or the generic OIDC error.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T06
	 * @spec openspec/specs/supplier-portal/spec.md#oidc-start-builds-a-state-nonce-pkce-authorization-request
	 * @spec openspec/changes/archive/2026-09-29-signin-integriq-broker-login/design.md#d2-two-new-routes-and-the-spas-follow-the-route-field
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T07
	 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
	 *
	 * @no-admin-idor-exempt the lookup is unscoped because it MUST be: this is
	 * the anonymous entry point to a portal's login, so a caller with no
	 * session has to be able to name the org and provider it wants. Nothing
	 * about the resolved config reaches the caller — the response is either a
	 * 302 to the broker carrying only the public clientId, PKCE challenge,
	 * state and nonce, or oidcGenericError(). `clientSecret` is read only in
	 * the callback's server-to-server token exchange, never here.
	 *
	 * Enumeration is closed off by design rather than by scoping: an unknown
	 * org, an unknown provider, unreachable discovery and a failed state-store
	 * write all return the SAME generic error and never a redirect, so a caller
	 * cannot learn which orgs exist by trying them. AnonRateLimit(30/60) bounds
	 * the attempt rate on top of that.
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function oidcStart(): Response {
		['org' => $org, 'provider' => $provider, 'portal' => $portal, 'silent' => $silent, 'returnTo' => $returnTo] = $this->oidcStartQuery();

		// The serving portal, resolved once: it names the organisation when
		// `?org=` is empty, and the login returns to it.
		$site = $this->siteFor(portal: $portal);
		if ($org === '') {
			$org = $this->rules()->organisationOf(site: $site);
		}

		// A provider the organisation routes to integriq's broker goes there
		// (signin-integriq-broker-login D2), so every sign-in link, the public
		// site's included, reaches the route the organisation chose.
		// A login started on the public site returns to the page it came
		// from, when that page is on the site route; anything else is dropped.
		$siteReturn = $this->signInReturn()->site(returnTo: $returnTo);

		if ($this->loginConfig?->loginRouteFor(orgSlug: $org, provider: $provider) === 'broker') {
			return $this->signInReturn()->toBroker(org: $org, provider: $provider, siteReturn: $siteReturn, site: $site);
		}

		$run = new OidcStartRun(org: $org, provider: $provider);
		$run->site       = $site;
		$run->siteReturn = $siteReturn;
		$run->prompt     = $this->rules()->brokerPrompt(silent: $silent);
		return $this->startOidcLogin(run: $run);
	}//end oidcStart()

	/**
	 * The query of an OIDC start: `org`, `provider`, `portal`, `silent` and `returnTo`.
	 *
	 * A missing or non-string field reads as an empty string, as the route's old
	 * parameter defaults did.
	 *
	 * @return array{org: string, provider: string, portal: string, silent: string, returnTo: string}
	 */
	private function oidcStartQuery(): array {
		$query = ['org' => '', 'provider' => '', 'portal' => '', 'silent' => '', 'returnTo' => ''];
		foreach (array_keys($query) as $key) {
			$value = $this->request->getParam($key, '');
			if (is_string($value) === true) {
				$query[$key] = $value;
			}
		}

		return $query;
	}//end oidcStartQuery()

	/**
	 * Start the OIDC login once the organisation's policy allows the
	 * provider: resolve and discover it, store the single-use state and
	 * redirect to the broker; the generic error on any failure.
	 *
	 * @param OidcStartRun $run The start, with its organisation and provider.
	 *
	 * @return Response
	 */
	private function startOidcLogin(OidcStartRun $run): Response {
		// THE AUTHORISATION DECISION, MADE EXPLICITLY AND BEFORE ANY SECRET IS
		// TOUCHED. `resolveOidcConfig()` answers two different questions at
		// once — "may this org+provider start a login" and "give me the client
		// secret to do it" — and returns null for both. Splitting them means
		// the public entry point states its policy in one named predicate that
		// can be tested on its own, and the secret-bearing resolver is only
		// reached once that policy has said yes.
		if ($this->orgConfig->isLoginProviderAllowed(orgSlug: $run->org, provider: $run->provider) === false) {
			return $this->oidcGenericError();
		}

		$provider = $this->discoveredProvider(org: $run->org, provider: $run->provider);
		if ($provider === null || $this->rules()->portalAccepts(site: $run->site, config: $provider['config']) === false) {
			return $this->oidcGenericError();
		}

		$run->config    = $provider['config'];
		$run->endpoints = $provider['endpoints'];
		if ($this->storeStartState(run: $run) === false) {
			return $this->oidcGenericError();
		}

		// Explicit 302 (design.md) — RedirectResponse's own default is 303.
		return new RedirectResponse($this->authorizationUrl(run: $run), Http::STATUS_FOUND);
	}//end startOidcLogin()

	/**
	 * The organisation's provider configuration and its discovered
	 * endpoints, or null when either cannot be resolved.
	 *
	 * @param string $org      The organisation slug.
	 * @param string $provider The login provider.
	 *
	 * @return array{config: array<string, mixed>, endpoints: array<string, string>}|null
	 */
	private function discoveredProvider(string $org, string $provider): ?array {
		$config = $this->orgConfig->resolveOidcConfig(orgSlug: $org, provider: $provider);
		if ($config === null) {
			return null;
		}

		$endpoints = $this->oidc->discover(issuer: (string)$config['issuer'], discoveryUrl: (string)($config['discoveryUrl'] ?? ''));
		if ($endpoints === null) {
			return null;
		}

		return ['config' => $config, 'endpoints' => $endpoints];
	}//end discoveredProvider()

	/**
	 * Mint the state, nonce and PKCE pair and store them single-use and
	 * TTL-bounded with where the login returns.
	 *
	 * @param OidcStartRun $run The start, with its provider resolved.
	 *
	 * @return bool Whether the state was stored.
	 */
	private function storeStartState(OidcStartRun $run): bool {
		$run->state = $this->oidc->generateToken();
		$run->nonce = $this->oidc->generateToken();
		$run->pkce  = $this->oidc->generatePkce();

		$login = new PendingLogin();
		$login->state = $run->state;
		$login->nonce = $run->nonce;
		$login->codeVerifier = $run->pkce['verifier'];
		$login->org = $run->org;
		$login->provider = $run->provider;
		$login->returnTo = $this->signInReturn()->address(siteReturn: $run->siteReturn, site: $run->site);
		$login->silent = ($run->prompt === 'none');
		// The session the callback mints is bound to this portal
		// (portal-scoping-and-auth Task 4); only a resolved portal's slug.
		$login->portal = (string)($run->site['slug'] ?? '');

		return $this->stateStore->create(login: $login);
	}//end storeStartState()

	/**
	 * The broker's authorization URL for a stored start.
	 *
	 * @param OidcStartRun $run The start, with its state stored.
	 *
	 * @return string
	 */
	private function authorizationUrl(OidcStartRun $run): string {
		return $this->oidc->buildAuthorizationUrl(
			authorizeEndpoint: $run->endpoints['authorization_endpoint'],
			request: [
				'clientId' => (string)$run->config['clientId'],
				'redirectUri' => $this->signInReturn()->oidcRedirectUri(),
				'scopes' => (array)$run->config['scopes'],
				'state' => $run->state,
				'nonce' => $run->nonce,
				'codeChallenge' => $run->pkce['challenge'],
				'prompt' => $run->prompt,
			]
		);
	}//end authorizationUrl()


	/**
	 * OIDC broker callback: consumes the single-use `state` (CSRF/replay
	 * guard), exchanges the code, FULLY validates the ID token (issuer,
	 * audience, nonce, expiry, RS256 signature via cached JWKS — {@see
	 * OidcClientService::verifyIdToken()}), maps claims + LoA, finds-or-
	 * creates the `portalAccount`, and mints the EXISTING HS256 portal
	 * session via `PortalSessionService::issueSession()`.
	 *
	 * ANY failure at ANY step returns the IDENTICAL generic error and mints
	 * NO session (design.md, ADR-005) — no response distinguishes which
	 * check failed.
	 *
	 * @param string $state The OIDC `state` returned by the broker.
	 * @param string $code The authorization code.
	 * @param string $error An error the broker itself reported (e.g. `access_denied`).
	 *
	 * @return Response 302 to the SPA with the minted bearer, or the generic OIDC error.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T07
	 * @spec openspec/specs/supplier-portal/spec.md#oidc-callback-validates-the-id-token-and-fails-closed-on-every-error
	 * @spec openspec/specs/supplier-portal/spec.md#every-validation-failure-is-an-identical-generic-error
	 * @spec openspec/specs/supplier-portal/spec.md#the-subject-reference-is-server-derived-never-client-supplied
	 * @spec openspec/changes/archive/2026-09-30-signin-eherkenning-branch/tasks.md#T02
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T08
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
	 *
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function oidcCallback(string $state = '', string $code = '', string $error = ''): Response {
		if ($error !== '') {
			return $this->brokerErrorAnswer(state: $state, error: $error);
		}

		$run = $this->oidcLoginRun(state: $state, code: $code);
		if ($run === null) {
			return $this->oidcGenericError();
		}

		$issued = $this->oidcLoginSession(run: $run);
		if ($issued === null) {
			return $this->oidcGenericError();
		}

		return $this->tokenRedirect(target: $this->signInReturn()->pending(pending: $run->pending), token: $issued['token']);
	}//end oidcCallback()

	/**
	 * The callback's run: the consumed state row when it was written for an
	 * OIDC login, with the organisation's provider resolved and discovered;
	 * null on any failure. The state is consumed only when a state and a
	 * code were both returned.
	 *
	 * @param string $state The OIDC `state` returned by the broker.
	 * @param string $code  The authorization code.
	 *
	 * @return OidcLoginRun|null
	 */
	private function oidcLoginRun(string $state, string $code): ?OidcLoginRun {
		if ($state === '' || $code === '') {
			return null;
		}

		$pending = $this->stateStore->consume(state: $state);
		// A row written for the integriq broker route cannot complete an OIDC
		// login (signin-integriq-broker-login, design D3).
		if ($this->rules()->isLoginState(pending: $pending) === false) {
			return null;
		}

		return $this->withOidcProvider(run: new OidcLoginRun(pending: $pending, code: $code));
	}//end oidcLoginRun()

	/**
	 * The run with the organisation's provider configuration and discovered
	 * endpoints filled in, or null when either cannot be resolved.
	 *
	 * @param OidcLoginRun $run The callback's run.
	 *
	 * @return OidcLoginRun|null
	 */
	private function withOidcProvider(OidcLoginRun $run): ?OidcLoginRun {
		$provider = $this->discoveredProvider(org: $run->pending['org'], provider: $run->pending['provider']);
		if ($provider === null
			|| $this->rules()->startPortalAccepts(request: $this->request, pending: $run->pending, config: $provider['config']) === false
		) {
			return null;
		}

		$run->config    = $provider['config'];
		$run->endpoints = $provider['endpoints'];
		return $run;
	}//end withOidcProvider()

	/**
	 * The portal session the callback mints: the verified claims, mapped onto
	 * an account found or created for them; null on any failure.
	 *
	 * @param OidcLoginRun $run The callback's run.
	 *
	 * @return array<string, mixed>|null
	 */
	private function oidcLoginSession(OidcLoginRun $run): ?array {
		$claims = $this->verifiedIdTokenClaims(run: $run);
		if ($claims === null) {
			return null;
		}

		$mapped = $this->claimMapper->mapClaims(claims: $claims, config: $run->config);
		if ($mapped === null) {
			return null;
		}

		$run->claims = $claims;
		$run->mapped = $mapped;
		$account     = $this->oidcLoginAccount(run: $run);
		if ($account === null) {
			return null;
		}

		return $this->issueOidcSession(run: $run, account: $account);
	}//end oidcLoginSession()

	/**
	 * The ID token's claims after exchanging the code and FULLY validating
	 * the token ({@see OidcClientService::verifyIdToken()}), or null.
	 *
	 * @param OidcLoginRun $run The callback's run.
	 *
	 * @return array<string, mixed>|null
	 */
	private function verifiedIdTokenClaims(OidcLoginRun $run): ?array {
		$idToken = $this->exchangedIdToken(run: $run);
		if ($idToken === '') {
			return null;
		}

		return $this->oidc->verifyIdToken(
			idToken: $idToken,
			jwksUri: $run->endpoints['jwks_uri'],
			issuer: (string)$run->config['issuer'],
			clientId: (string)$run->config['clientId'],
			expectedNonce: $run->pending['nonce']
		);
	}//end verifiedIdTokenClaims()

	/**
	 * The ID token the token endpoint returns for the code, or '' when the
	 * exchange failed or returned none.
	 *
	 * @param OidcLoginRun $run The callback's run.
	 *
	 * @return string
	 */
	private function exchangedIdToken(OidcLoginRun $run): string {
		$tokenResponse = $this->oidc->exchangeCode(
			tokenEndpoint: $run->endpoints['token_endpoint'],
			grant: [
				'code' => $run->code,
				'codeVerifier' => $run->pending['codeVerifier'],
				'clientId' => (string)$run->config['clientId'],
				'clientSecret' => (string)$run->config['clientSecret'],
				'redirectUri' => $this->signInReturn()->oidcRedirectUri(),
			]
		);
		return (string)($tokenResponse['id_token'] ?? '');
	}//end exchangedIdToken()

	/**
	 * The portal account for the mapped identity, found or created, or null.
	 *
	 * @param OidcLoginRun $run The callback's run, with its claims mapped.
	 *
	 * @return array<string, mixed>|null
	 */
	private function oidcLoginAccount(OidcLoginRun $run): ?array {
		return $this->accounts->findOrCreate(
			identity: ['identityType' => $run->mapped['identityType'], 'identityRef' => $run->mapped['identityRef'], 'organisation' => $run->pending['org']],
			proposal: [
				'audience' => $run->mapped['audience'],
				'subjectRefOverride' => $run->mapped['subjectRef'],
				'verifiedEmail' => $this->rules()->verifiedEmail(claims: $run->claims),
			]
		);
	}//end oidcLoginAccount()

	/**
	 * Mints the EXISTING HS256 portal session for the account, with the trust
	 * the LoA maps to; null when issuance fails.
	 *
	 * @param OidcLoginRun         $run     The callback's run, with its claims mapped.
	 * @param array<string, mixed> $account The resolved portal account.
	 *
	 * @return array<string, mixed>|null
	 */
	private function issueOidcSession(OidcLoginRun $run, array $account): ?array {
		$trust = $this->claimMapper->mapLoaToTrust(claims: $run->claims, config: $run->config);
		// The account's own audience wins over the claim map's (the-account-names-the-audience-and-the-company).
		$audience = (string)($account['audience'] ?? $run->mapped['audience']);
		return $this->session->issueSession(
			subjectRef: $account['subjectRef'],
			audience: $audience,
			organisation: $run->pending['org'],
			trust: $trust,
			roles: [$audience . ':read'],
			branch: (string)($run->mapped['branch'] ?? ''),
			provider: $run->pending['provider'],
			kvk: (string)($run->mapped['kvk'] ?? ''),
			// Bound to the portal the login started on (portal-scoping-and-auth Task 4).
			portal: (string)($run->pending['portal'] ?? '')
		);
	}//end issueOidcSession()

	/**
	 * The 302 back to the portal with the minted bearer.
	 *
	 * @param string $target The address to land on.
	 * @param string $token  The minted bearer.
	 *
	 * @return RedirectResponse
	 */
	private function tokenRedirect(string $target, string $token): RedirectResponse {
		// The bearer travels in the URL FRAGMENT, never a query string — a
		// fragment is never sent to the server (no access/Referer-header
		// leak) and never appears in server logs.
		$redirectUrl = $this->urlGenerator->getAbsoluteURL($target) . '#token=' . rawurlencode($token);

		// Explicit 302 (design.md) — RedirectResponse's own default is 303.
		return new RedirectResponse($redirectUrl, Http::STATUS_FOUND);
	}//end tokenRedirect()

	/**
	 * The answer to a broker that returned an error instead of a code. A silent
	 * attempt answered with "the resident must interact" lands on the portal's
	 * login screen with no message and no token; every other error, and any
	 * error on a row that was not silent, keeps the one generic failure. The
	 * state is consumed either way, so it can never be replayed.
	 *
	 * @param string $state The OIDC `state` returned by the broker.
	 * @param string $error The error the broker reported.
	 *
	 * @return Response
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T08
	 */
	private function brokerErrorAnswer(string $state, string $error): Response {
		$pending = $this->stateStore->consume(state: $state);
		if ($pending === null || ($pending['silent'] ?? false) !== true || in_array($error, self::SILENT_LOGIN_ERRORS, true) === false) {
			return $this->oidcGenericError();
		}

		return new RedirectResponse($this->urlGenerator->getAbsoluteURL($this->signInReturn()->pending(pending: $pending)), Http::STATUS_FOUND);
	}//end brokerErrorAnswer()

	/**
	 * The ONE generic OIDC failure response — reused by every failure branch
	 * of `oidcStart()`/`oidcCallback()` so no response can ever distinguish
	 * which check failed (design.md, ADR-005 — no oracle).
	 *
	 * @return JSONResponse 400 with a generic error code.
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#every-validation-failure-is-an-identical-generic-error
	 */
	private function oidcGenericError(): JSONResponse {
		return new JSONResponse(['error' => self::OIDC_GENERIC_ERROR], Http::STATUS_BAD_REQUEST);
	}//end oidcGenericError()

	/**
	 * Sign in with a Nextcloud account — the `nextcloud` authentication mode.
	 *
	 * THE MODE WAS ALREADY OFFERED AND LED NOWHERE. `signInRoutes()` has always
	 * rendered "Inloggen met uw account" for a portal declaring `nextcloud`,
	 * pointing at `/portal/api/session/nextcloud`. No such route existed, so the
	 * button 404'd: a sign-in option that looks identical to a working one right
	 * up to the moment somebody uses it.
	 *
	 * WHY THIS IS NOT `#[PublicPage]`. It is the one endpoint here that WANTS a
	 * Nextcloud session — that session is the credential. An anonymous caller is
	 * sent to Nextcloud's own login form and comes back; this app never sees a
	 * password, and there is no password field of ours to attack.
	 *
	 * THE PORTAL MUST DECLARE THE MODE. A portal that does not offer
	 * `nextcloud` cannot be entered through it, even by a logged-in user who
	 * types the URL. A mode that is enforced only by which buttons are drawn is
	 * not enforced at all.
	 *
	 * THE ACCOUNT MUST ALREADY EXIST. This mints a session for an existing
	 * `portalAccount` whose `subjectRef` is the Nextcloud user id — it does not
	 * create one. Auto-creating would make every account on the instance a
	 * citizen of every portal that enables this mode (but see REQ-NCL-003).
	 *
	 * @param string $portal   The portal slug to sign in to.
	 * @param string $returnTo Where to send the browser afterwards.
	 *
	 * @return Response A redirect carrying the bearer in the URL fragment.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-must-offer-only-the-sign-in-routes-it-declares
	 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-only-an-existing-active-portal-account-gets-a-session-req-ncl-003
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-nextcloud-user-without-portal-access-gets-a-page-not-json-req-pis-obj-007
	 *
	 * @no-admin-idor-exempt the route takes no caller-supplied object id: the
	 *   portal slug names a public portal, and the account is looked up by the
	 *   signed-in user's own uid (NextcloudSignIn::session), so a caller can only
	 *   ever mint a session for their own portal account.
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function nextcloud(string $portal = '', string $returnTo = ''): Response {
		$signIn = $this->nextcloudSignIn();
		$uid = $signIn->uid();
		if ($uid === '') {
			return $signIn->loginRedirect(requestUri: $this->request->getRequestUri());
		}

		$site = $signIn->portalOffering(site: $this->portalFor(slug: $portal));
		if ($site instanceof JSONResponse) {
			return $site;
		}

		$issued = $signIn->session(site: $site, uid: $uid);
		if ($issued instanceof JSONResponse) {
			return $signIn->refusal(refusal: $issued, site: $signIn->forBrowser(accept: $this->request->getHeader('Accept'), site: $site));
		}

		// Same hand-off as the OIDC callback: the bearer travels in the URL
		// FRAGMENT, which is never sent to a server and never reaches a log.
		return $this->tokenRedirect(target: $signIn->returnTo(site: $site, returnTo: $returnTo), token: $issued['token']);
	}//end nextcloud()

	/**
	 * Resolve the portal being signed in to, by slug or by host. The site's
	 * X-Portaliq-Portal header names it first, as for every other portal read.
	 *
	 * @param string $slug The requested slug, or ''.
	 *
	 * @return array<string, mixed>|null The portal record, or null.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-must-offer-only-the-sign-in-routes-it-declares
	 */
	private function portalFor(string $slug): ?array {
		return $this->portals->resolve(request: $this->request, portalSlug: $this->requestedPortal->slug(request: $this->request) ?? $slug);
	}//end portalFor()

	/**
	 * End the client session: resolves the caller's own bearer and marks its
	 * `portalSession` record revoked, so `resolveFromBearer()` rejects it on
	 * any subsequent request, even before its natural expiry. Always responds
	 * `{ok: true}` — an already-invalid or unknown bearer is not itself an
	 * error (the client's local token is dropped regardless per App.jsx).
	 *
	 * A session minted through an OIDC broker that announces an
	 * `end_session_endpoint` also gets `logoutUrl`, the broker's sign-out
	 * address, which the SPA follows (signin-session-idle-warning-and-sso D6).
	 *
	 * @return JSONResponse 200.
	 *
	 * @spec openspec/changes/archive/2026-12-02-supplier-portal/tasks.md#T02
	 * @spec openspec/changes/archive/2026-10-09-portal-auth-edge-session-hardening/tasks.md#3.1
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T05
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function logout(): JSONResponse {
		$subject = $this->session->resolveFromBearer($this->request->getHeader('Authorization'));
		if ($subject === null) {
			return new JSONResponse(['ok' => true]);
		}

		$this->session->revoke((string)($subject['jti'] ?? ''));

		$broker    = new BrokerLogout(orgConfig: $this->orgConfig, oidc: $this->oidc, urlGenerator: $this->urlGenerator);
		$logoutUrl = $broker->url(subject: $subject, returnTo: $this->signInReturn()->portal());
		if ($logoutUrl === '') {
			return new JSONResponse(['ok' => true]);
		}

		return new JSONResponse(['ok' => true, 'logoutUrl' => $logoutUrl]);
	}//end logout()

	/**
	 * Rotate the caller's bearer within the absolute session lifetime cap
	 * (portal-session-hardening-v2). A valid, unexpired, not-yet-revoked
	 * bearer gets a NEW bearer with a NEW `jti`; the OLD bearer is revoked
	 * (rotation, not a second live token). Fails closed with the SAME generic
	 * 401 on every rejection — revoked, expired, malformed, past the absolute
	 * cap, or the edge not yet configured — never distinguishing why.
	 *
	 * @return JSONResponse 200 with the new bearer, or 401 on any rejection.
	 *
	 * @spec openspec/changes/archive/2026-07-24-portal-session-hardening-v2/tasks.md#T03
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T02
	 * @spec openspec/specs/supplier-portal/spec.md#session-refresh-rotates-the-token-within-an-absolute-cap
	 */
	#[PublicPage]
	#[NoCSRFRequired]
	#[AnonRateLimit(limit: 30, period: 60)]
	public function refresh(): JSONResponse {
		$issued = $this->session->refreshSession($this->request->getHeader('Authorization'));
		if ($issued === null) {
			return new JSONResponse(['error' => 'unauthorized'], Http::STATUS_UNAUTHORIZED);
		}

		return new JSONResponse(
			[
				'token' => $issued['token'],
				'tokenType' => 'Bearer',
				'expiresAt' => (int)($issued['expiresAt'] ?? 0),
				'hardExpiresAt' => (int)($issued['hardExpiresAt'] ?? 0),
				'idleTimeout' => (int)($issued['idleTimeout'] ?? 0),
			]
		);
	}//end refresh()

	/**
	 * Whether the dev-login gate is open: only app flag `dev_login_enabled` = `yes`, never system `debug`.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/supplier-portal/spec.md#requirement-the-test-sign-in-opens-only-on-its-own-switch
	 */
	private function isDevLoginEnabled(): bool {
		return $this->config->getAppValue(AppIdentity::APP_ID, 'dev_login_enabled', 'no') === 'yes';
	}//end isDevLoginEnabled()

	/**
	 * The Nextcloud sign-in steps, over this controller's own services.
	 *
	 * @return NextcloudSignIn
	 */
	private function nextcloudSignIn(): NextcloudSignIn {
		return new NextcloudSignIn(
			session: $this->session,
			accounts: $this->accounts,
			userSession: $this->userSession,
			urlGenerator: $this->urlGenerator,
			residents: $this->residents,
			clientLink: $this->clientLink,
			secondStep: $this->secondStep
		);
	}//end nextcloudSignIn()

	/**
	 * The sign-in return addresses, over this controller's own services.
	 *
	 * @return SignInReturn
	 */
	private function signInReturn(): SignInReturn {
		return new SignInReturn(urlGenerator: $this->urlGenerator, siteReturnAddress: $this->siteReturnAddress);
	}//end signInReturn()

	/**
	 * The OIDC sign-in decisions, over this controller's portal resolver.
	 *
	 * @return OidcLoginRules
	 */
	private function rules(): OidcLoginRules {
		return new OidcLoginRules(portals: $this->portals);
	}//end rules()
}//end class
