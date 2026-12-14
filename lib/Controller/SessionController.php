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
use OCA\Portaliq\Kernel\Contracts\EmailLinkSettingInterface;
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
use OCA\Portaliq\Service\Identity\ClientContactLink;
use OCA\Portaliq\Service\Identity\NextcloudSecondStep;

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
	 * Where an OIDC callback lands when no `returnTo` was stored: the site's
	 * OWN route, resolved through the URL generator so it carries the app's
	 * web-root (`/apps/portaliq/site`). A bare literal resolved to the
	 * Nextcloud ROOT, which 404s, so every OIDC login landed on "Page not
	 * found". It named the React portal (`portalPage.index`) until the site
	 * replaced it (site-reaches-portal-parity REQ-SRP-049).
	 *
	 * @return string
	 *
	 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-server-must-link-to-the-site-directly-req-srp-049
	 */
	private function portalReturnTo(): string {
		return $this->urlGenerator->linkToRoute(AppIdentity::APP_ID . '.portalPage.site');
	}//end portalReturnTo()

	/**
	 * Where a login returns: the serving portal's own address when the login
	 * was started from a portal that exists, so its title and branding
	 * survive the sign-in; else the plain portal address. Only a resolved
	 * portal's slug is echoed, never raw input (portal-signin-on-its-own-address).
	 *
	 * @param array<string, mixed>|null $site The resolved serving portal, or null.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-10-07-portal-signin-on-its-own-address/tasks.md#T3
	 */
	private function returnToPortal(?array $site): string {
		$slug = (string)($site['slug'] ?? '');
		if ($slug === '') {
			return $this->portalReturnTo();
		}

		return $this->portalReturnTo() . '?portal=' . rawurlencode($slug);
	}//end returnToPortal()

	/**
	 * The site page a login returns to, or '' when `$returnTo` is not a page
	 * on the site route.
	 *
	 * @param string $returnTo The address the site sent.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
	 */
	private function siteReturn(string $returnTo): string {
		return $this->siteReturnAddress->accept(
			candidate: $returnTo,
			sitePath: $this->urlGenerator->linkToRoute(AppIdentity::APP_ID . '.portalPage.site')
		);
	}//end siteReturn()

	/**
	 * Where a login returns: the site page it started on, else the portal.
	 *
	 * @param string                    $siteReturn The accepted site page, or ''.
	 * @param array<string, mixed>|null $site       The serving portal, or null.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
	 */
	private function returnAddress(string $siteReturn, ?array $site): string {
		if ($siteReturn !== '') {
			return $siteReturn;
		}

		return $this->returnToPortal(site: $site);
	}//end returnAddress()

	/**
	 * The redirect to integriq's broker start, carrying the resolved portal
	 * and the site page to return to when there are any.
	 *
	 * @param string                    $org        The organisation slug.
	 * @param string                    $provider   The provider.
	 * @param string                    $siteReturn The accepted site page, or ''.
	 * @param array<string, mixed>|null $site       The resolved serving portal, or null.
	 *
	 * @return RedirectResponse
	 *
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md#requirement-the-organisation-chooses-the-login-route-per-provider-req-bel-001
	 * @spec openspec/specs/portal-broker-envelope-login/spec.md
	 */
	private function toBroker(string $org, string $provider, string $siteReturn, ?array $site): RedirectResponse {
		$params = ['org' => $org, 'provider' => $provider];
		// Only a resolved portal's slug rides along, never raw input; the
		// broker start resolves it again before echoing it.
		$slug = (string)($site['slug'] ?? '');
		if ($slug !== '') {
			$params['portal'] = $slug;
		}

		if ($siteReturn !== '') {
			$params['returnTo'] = $siteReturn;
		}

		return new RedirectResponse(
			$this->urlGenerator->linkToRoute(AppIdentity::APP_ID . '.brokerSession.start', $params),
			Http::STATUS_FOUND
		);
	}//end toBroker()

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
	 * A resolved portal's organisation slug, or ''.
	 *
	 * @param array<string, mixed>|null $site The resolved portal, or null.
	 *
	 * @return string
	 */
	private function organisationOf(?array $site): string {
		$organisation = ($site['organisation'] ?? null);
		if (is_string($organisation) === false) {
			return '';
		}

		return trim($organisation);
	}//end organisationOf()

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

		$account = $this->accounts->findBySubjectRef(subjectRef: (string)$subject['subjectRef']);

		return new JSONResponse(
			[
				'authenticated' => true,
				'subjectRef' => $subject['subjectRef'],
				// Change site-header-names-the-person: the header greets the person by name, never by reference.
				'displayName' => $this->displayNameOf(account: $account, subjectRef: (string)$subject['subjectRef']),
				'audience' => $subject['audience'],
				'organisation' => $subject['organisation'],
				'trust' => $subject['trust'],
				// Change signin-eherkenning-branch: the header shows the branch in effect.
				'branch' => (string)($subject['branch'] ?? ''),
				'branchRestricted' => (($subject['branchRestricted'] ?? false) === true),
				// Change identity-profile-page T06: ask for an e-mail address when none is in use.
				'contactPrompt' => $this->contactAddressValues->needsContactPrompt(account: $account),
				// Change the-account-names-the-audience-and-the-company: the company the person acts for.
				'organisationName' => $this->organisationNameOf(account: $account),
				// Change greeting-line-names-the-account: what the company's claims say, for a line the portal words.
				'organisationFacts' => $this->organisationFactsOf(account: $account),
				// Board rijkshuisstijl/PtOverview: 'Laatst ingelogd op ...' and 'Welkom, mevrouw Van Dam'.
				'previousLoginAt' => $this->previousLoginOf(account: $account),
				'salutation' => $this->salutationOf(value: ($account['salutation'] ?? null)),
				'salutations' => $this->salutationsOf(account: $account),
			] + $this->session->sessionTimes(subject: $subject)
		);
	}//end index()

	/**
	 * The name the site greets a signed-in person by, or '' when none is known.
	 *
	 * The account's display name, which provisioning or the broker set. A
	 * value equal to the subject reference or the identity number, or made of
	 * digits only (a BSN, a KvK number), is not a name and is never served:
	 * the header must not show an internal reference.
	 *
	 * @param array<string, mixed>|null $account    The person's portal account, or null.
	 * @param string                    $subjectRef The session's subject reference.
	 *
	 * @return string The name, or ''.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-name-the-signed-in-person-never-their-reference
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-never-name-a-person-by-a-number
	 */
	private function displayNameOf(?array $account, string $subjectRef): string {
		$name = trim((string)($account['displayName'] ?? ''));
		$identity = trim((string)($account['identityRef'] ?? ''));
		if ($name === '' || $name === $subjectRef || $name === $identity || ctype_digit($name) === true) {
			return '';
		}

		return $name;
	}//end displayNameOf()

	/**
	 * When the person signed in before this sign-in, or '' when unknown.
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return string The ISO 8601 time, or ''.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-login-keeps-the-time-of-the-sign-in-before-it
	 */
	private function previousLoginOf(?array $account): string {
		$value = trim((string)($account['previousLoginAt'] ?? ''));
		if ($value === '' || strtotime($value) === false) {
			return '';
		}

		return $value;
	}//end previousLoginOf()

	/**
	 * A salutation as served: trimmed, at most 100 characters, '' for a value
	 * that is no text or only digits (a number is never a way to address someone).
	 *
	 * @param mixed $value The account's salutation.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-serves-the-persons-salutation
	 */
	private function salutationOf(mixed $value): string {
		if (is_string($value) === false) {
			return '';
		}

		$text = mb_substr(trim($value), 0, 100);

		if (ctype_digit($text) === true) {
			return '';
		}

		return $text;
	}//end salutationOf()

	/**
	 * The salutation per language (`en` => 'Ms Van Dam'), empty ones left out.
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-serves-the-persons-salutation
	 */
	private function salutationsOf(?array $account): array {
		$values = ($account['salutations'] ?? null);
		if (is_array($values) === false) {
			return [];
		}

		$served = [];
		foreach ($values as $language => $value) {
			$text = $this->salutationOf(value: $value);
			if (is_string($language) === true && preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})?$/', $language) === 1 && $text !== '') {
				$served[$language] = $text;
			}
		}

		return $served;
	}//end salutationsOf()

	/**
	 * The company the signed-in person acts for, or '' when none is known.
	 *
	 * An app that invites a person for a company writes the company's display
	 * name as an `organisationName` claim on the account, in its own claim
	 * namespace (`claims.<appId>.organisationName`), next to the claim its
	 * collections scope by. The first non-empty one is served, trimmed and at
	 * most 200 characters. The portal's own organisation slug is a tenant,
	 * not this company, and is never used here.
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return string The company's name, or ''.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-names-the-company-the-person-acts-for
	 */
	private function organisationNameOf(?array $account): string {
		$name = (string)($this->organisationClaimsOf(account: $account)['organisationName'] ?? '');

		return mb_substr(trim($name), 0, 200);
	}//end organisationNameOf()

	/**
	 * The claims of the app that names the company the person acts for: the
	 * first claim namespace with a non-empty `organisationName`, or [].
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-names-the-company-the-person-acts-for
	 */
	private function organisationClaimsOf(?array $account): array {
		$claims = ($account['claims'] ?? null);
		if (is_array($claims) === false) {
			return [];
		}

		foreach ($claims as $appClaims) {
			if (is_array($appClaims) === true
				&& is_string($appClaims['organisationName'] ?? null) === true
				&& trim($appClaims['organisationName']) !== ''
			) {
				return $appClaims;
			}
		}

		return [];
	}//end organisationClaimsOf()

	/**
	 * What the company's claims say, by claim name: every text or number
	 * claim of the namespace that names the company, trimmed and at most 200
	 * characters, an empty one left out. A portal words a line from them
	 * (`greetingLine`, "ingelogd voor {organisationName}, KVK-nummer
	 * {kvkNumber}"). They are the signed-in person's own account claims;
	 * nothing of another account is served.
	 *
	 * @param array<string, mixed>|null $account The person's portal account, or null.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-serves-the-companys-claims-req-pis-gl-001
	 */
	private function organisationFactsOf(?array $account): array {
		$facts = [];
		foreach ($this->organisationClaimsOf(account: $account) as $name => $value) {
			if (is_string($name) === false || preg_match('/^[A-Za-z][A-Za-z0-9_]{0,63}$/', $name) !== 1) {
				continue;
			}

			if (is_string($value) === false && is_int($value) === false) {
				continue;
			}

			$text = trim((string)$value);
			if ($text !== '') {
				$facts[$name] = mb_substr($text, 0, 200);
			}
		}

		return $facts;
	}//end organisationFactsOf()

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
	 * @param string $org The `?org=` slug to log in to.
	 * @param string $provider One of `digid|eherkenning|eidas|generic`.
	 * @param string $portal The `?portal=` slug the public site sends when it names no org.
	 * @param string $silent `1` asks the broker to sign in without a prompt
	 *                       (signin-session-idle-warning-and-sso D5).
	 * @param string $returnTo The site page to land on once signed in; only a page on the site route is kept.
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
	public function oidcStart(string $org = '', string $provider = '', string $portal = '', string $silent = '', string $returnTo = ''): Response {
		// The serving portal, resolved once: it names the organisation when
		// `?org=` is empty, and the login returns to it.
		$site = $this->siteFor(portal: $portal);
		if ($org === '') {
			$org = $this->organisationOf(site: $site);
		}

		// A provider the organisation routes to integriq's broker goes there
		// (signin-integriq-broker-login D2), so every sign-in link, the public
		// site's included, reaches the route the organisation chose.
		// A login started on the public site returns to the page it came
		// from, when that page is on the site route; anything else is dropped.
		$siteReturn = $this->siteReturn(returnTo: $returnTo);

		if ($this->loginConfig?->loginRouteFor(orgSlug: $org, provider: $provider) === 'broker') {
			return $this->toBroker(org: $org, provider: $provider, siteReturn: $siteReturn, site: $site);
		}

		$run = new OidcStartRun(org: $org, provider: $provider);
		$run->site       = $site;
		$run->siteReturn = $siteReturn;
		$run->prompt     = $this->brokerPrompt(silent: $silent);
		return $this->startOidcLogin(run: $run);
	}//end oidcStart()

	/**
	 * The broker prompt a start asks for: a silent start asks for no prompt
	 * (signin-session-idle-warning-and-sso D5).
	 *
	 * @param string $silent `1` for a silent start.
	 *
	 * @return string
	 */
	private function brokerPrompt(string $silent): string {
		if ($silent === '1') {
			return 'none';
		}

		return '';
	}//end brokerPrompt()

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
		if ($provider === null || $this->portalAcceptsProvider(site: $run->site, config: $provider['config']) === false) {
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

		return $this->stateStore->create(
			state: $run->state,
			nonce: $run->nonce,
			codeVerifier: $run->pkce['verifier'],
			org: $run->org,
			provider: $run->provider,
			returnTo: $this->returnAddress(siteReturn: $run->siteReturn, site: $run->site),
			silent: ($run->prompt === 'none'),
			// The session the callback mints is bound to this portal
			// (portal-scoping-and-auth Task 4); only a resolved portal's slug.
			portal: (string)($run->site['slug'] ?? '')
		);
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
			clientId: (string)$run->config['clientId'],
			redirectUri: $this->oidcRedirectUri(),
			scopes: (array)$run->config['scopes'],
			state: $run->state,
			nonce: $run->nonce,
			codeChallenge: $run->pkce['challenge'],
			prompt: $run->prompt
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

		return $this->tokenRedirect(target: $this->pendingReturnTo(pending: $run->pending), token: $issued['token']);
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
		if ($this->isOidcLoginState(pending: $pending) === false) {
			return null;
		}

		return $this->withOidcProvider(run: new OidcLoginRun(pending: $pending, code: $code));
	}//end oidcLoginRun()

	/**
	 * Whether a consumed state row can complete an OIDC login: it exists, was
	 * written for the OIDC route and carries a PKCE verifier.
	 *
	 * @param array<string, mixed>|null $pending The consumed state row.
	 *
	 * @return bool
	 */
	private function isOidcLoginState(?array $pending): bool {
		return $pending !== null && $pending['route'] === 'oidc' && $pending['codeVerifier'] !== '';
	}//end isOidcLoginState()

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
		if ($provider === null || $this->startPortalAcceptsProvider(pending: $run->pending, config: $provider['config']) === false) {
			return null;
		}

		$run->config    = $provider['config'];
		$run->endpoints = $provider['endpoints'];
		return $run;
	}//end withOidcProvider()

	/**
	 * Whether the serving portal accepts the organisation's resolved OIDC
	 * provider: a portal that names its provider accepts only a provider
	 * that matches it (portal-scoping-and-auth Task 4). No portal: the
	 * organisation's provider, as before.
	 *
	 * @param array<string, mixed>|null $site   The serving portal, or null.
	 * @param array<string, mixed>      $config The resolved provider settings.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	private function portalAcceptsProvider(?array $site, array $config): bool {
		if ($site === null) {
			return true;
		}

		return PortalAuthConfig::fromPortal(portal: $site)->acceptsOidcProvider(config: $config);
	}//end portalAcceptsProvider()

	/**
	 * Whether the portal the login started on still accepts the provider the
	 * callback completes with. The portal is looked up by the slug the state
	 * row kept; a portal that no longer resolves accepts nothing.
	 *
	 * @param array<string, mixed> $pending The consumed state row.
	 * @param array<string, mixed> $config  The resolved provider settings.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	private function startPortalAcceptsProvider(array $pending, array $config): bool {
		$slug = (string)($pending['portal'] ?? '');
		if ($slug === '') {
			return true;
		}

		$site = $this->portals->resolve(request: $this->request, portalSlug: $slug);
		if ($site === null) {
			return false;
		}

		return PortalAuthConfig::fromPortal(portal: $site)->acceptsOidcProvider(config: $config);
	}//end startPortalAcceptsProvider()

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
			code: $run->code,
			codeVerifier: $run->pending['codeVerifier'],
			clientId: (string)$run->config['clientId'],
			clientSecret: (string)$run->config['clientSecret'],
			redirectUri: $this->oidcRedirectUri()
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
			identityType: $run->mapped['identityType'],
			identityRef: $run->mapped['identityRef'],
			organisation: $run->pending['org'],
			audience: $run->mapped['audience'],
			subjectRefOverride: $run->mapped['subjectRef'],
			verifiedEmail: $this->verifiedEmailOf(claims: $run->claims)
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
	 * Where a consumed login returns: the address stored with its state, else
	 * the plain portal address.
	 *
	 * @param array<string, mixed> $pending The consumed OIDC state row.
	 *
	 * @return string
	 */
	private function pendingReturnTo(array $pending): string {
		$returnTo = $this->portalReturnTo();
		if ($pending['returnTo'] !== '') {
			$returnTo = $pending['returnTo'];
		}

		return $returnTo;
	}//end pendingReturnTo()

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

		return new RedirectResponse($this->urlGenerator->getAbsoluteURL($this->pendingReturnTo(pending: $pending)), Http::STATUS_FOUND);
	}//end brokerErrorAnswer()

	/**
	 * The address the broker itself says it verified, or ''.
	 *
	 * REQ-PIS-002 of portal-identity-space: an account provisioned before
	 * a login is matched on its identity reference first, and only then on
	 * an address the broker says it verified. An unverified address is not
	 * passed on at all, so it can never claim a waiting account.
	 *
	 * @param array<string, mixed> $claims The verified ID token claims.
	 *
	 * @return string
	 */
	private function verifiedEmailOf(array $claims): string {
		$emailIsVerified = (($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true');
		if ($emailIsVerified === true && is_string(($claims['email'] ?? null)) === true) {
			return (string)$claims['email'];
		}

		return '';
	}//end verifiedEmailOf()

	/**
	 * The redirect_uri this RP presents to every broker — MUST be identical
	 * at `start` and at `callback` (most brokers reject a mismatch).
	 *
	 * @return string
	 */
	private function oidcRedirectUri(): string {
		return $this->urlGenerator->linkToRouteAbsolute(AppIdentity::APP_ID . '.session.oidcCallback');
	}//end oidcRedirectUri()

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
	 */
	#[NoAdminRequired]
	#[NoCSRFRequired]
	public function nextcloud(string $portal = '', string $returnTo = ''): Response {
		$uid = $this->currentNextcloudUid();
		if ($uid === '') {
			return $this->toNextcloudLogin();
		}

		$site = $this->nextcloudPortal(portal: $portal);
		if ($site instanceof JSONResponse) {
			return $site;
		}

		$issued = $this->nextcloudSession(site: $site, uid: $uid);
		if ($issued instanceof JSONResponse) {
			return $issued;
		}

		// Same hand-off as the OIDC callback: the bearer travels in the URL
		// FRAGMENT, which is never sent to a server and never reaches a log.
		return $this->tokenRedirect(target: $this->nextcloudReturnTo(site: $site, returnTo: $returnTo), token: $issued['token']);
	}//end nextcloud()

	/**
	 * Not signed in to Nextcloud yet: hand the visitor to the platform's own
	 * login form and come back here. The password is Nextcloud's business,
	 * never ours.
	 *
	 * @return RedirectResponse
	 */
	private function toNextcloudLogin(): RedirectResponse {
		return new RedirectResponse(
			$this->urlGenerator->linkToRoute(
				'core.login.showLoginForm',
				['redirect_url' => $this->request->getRequestUri()]
			),
			Http::STATUS_FOUND
		);
	}//end toNextcloudLogin()

	/**
	 * The named portal when it offers the `nextcloud` mode, else the 404.
	 *
	 * @param string $portal The portal's slug.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function nextcloudPortal(string $portal): array|JSONResponse {
		$site = $this->portalFor(slug: $portal);
		if ($site === null) {
			return new JSONResponse(['error' => 'portal_not_found'], Http::STATUS_NOT_FOUND);
		}

		if (PortalAuthConfig::fromPortal(portal: $site)->offers(mode: 'nextcloud') === false) {
			// Refused with the same shape as an unknown portal: which modes a
			// portal offers is not something an anonymous prober should be able
			// to enumerate one 403 at a time.
			return new JSONResponse(['error' => 'mode_not_offered'], Http::STATUS_NOT_FOUND);
		}

		return $site;
	}//end nextcloudPortal()

	/**
	 * The portal session for a Nextcloud user with an active account on the
	 * portal: 403 without one, 503 when no session can be minted.
	 *
	 * @param array<string, mixed> $site The portal offering the mode.
	 * @param string               $uid  The signed-in Nextcloud user.
	 *
	 * @return array<string, mixed>|JSONResponse
	 */
	private function nextcloudSession(array $site, string $uid): array|JSONResponse {
		$account = $this->accountOf(site: $site, uid: $uid);
		if ($account === null || ($account['status'] ?? 'active') !== 'active') {
			return new JSONResponse(['error' => 'no_portal_account'], Http::STATUS_FORBIDDEN);
		}

		// A client's account reads its client claims from its contact person
		// before the session is minted (client-organisation-users).
		$account = ($this->clientLink?->refresh(portal: $site, account: $account) ?? $account);
		$trust   = ($this->secondStep?->trustFor(portal: $site, user: $this->userSession->getUser()) ?? NextcloudSecondStep::LOW);

		$issued = $this->issueNextcloudSession(uid: $uid, account: $account, portal: (string)($site['slug'] ?? ''), trust: $trust);
		if ($issued === null) {
			return new JSONResponse(['error' => 'not_configured'], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		// The Nextcloud way in is a sign-in too: stamp it, so the next one can name it.
		$this->accounts->stampLogin(account: $account);

		return $issued;
	}//end nextcloudSession()

	/**
	 * Mint the low-trust portal session for a Nextcloud user's account.
	 *
	 * @param string               $uid     The signed-in Nextcloud user.
	 * @param array<string, mixed> $account The user's active portal account.
	 * @param string               $portal  The portal the user signs in on; the session is bound to it.
	 * @param string               $trust   `low`, or `substantial` after a second step the portal accepts.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-a-session-must-be-scoped-to-the-portal-that-minted-it
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	private function issueNextcloudSession(string $uid, array $account, string $portal = '', string $trust = NextcloudSecondStep::LOW): ?array {
		$audience = (string)($account['audience'] ?? 'client');
		return $this->session->issueSession(
			subjectRef: $uid,
			audience: $audience,
			organisation: (string)($account['organisation'] ?? 'dev-org'),
			// A username and password on this instance is an eIDAS-'low'
			// assurance, the same as dev-login and deliberately BELOW DigiD:
			// a portal gating on trust must not be fooled by the fact that
			// this login felt more effortful. Only a passed second step on a
			// portal that accepts it raises it (NextcloudSecondStep).
			trust: $trust,
			roles: [$audience . ':read'],
			// The way in, so a media group can ask OpenRegister as this
			// account (documents-grouped-per-record task 3).
			provider: 'nextcloud',
			portal: $portal
		);
	}//end issueNextcloudSession()

	/**
	 * Where a Nextcloud sign-in returns: the given address, else the portal's
	 * own site page.
	 *
	 * @param array<string, mixed> $site     The portal signed in to.
	 * @param string               $returnTo The requested return address, or ''.
	 *
	 * @return string
	 */
	private function nextcloudReturnTo(array $site, string $returnTo): string {
		$target = $returnTo;
		if ($target === '') {
			$target = '/apps/portaliq/site?portal=' . rawurlencode((string)($site['slug'] ?? ''));
		}

		return $target;
	}//end nextcloudReturnTo()

	/**
	 * The user's portal account; for a resident without one, written first.
	 *
	 * @param array<string, mixed> $site The resolved portal.
	 * @param string               $uid  The signed-in Nextcloud user id.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-only-an-existing-active-portal-account-gets-a-session-req-ncl-003
	 */
	private function accountOf(array $site, string $uid): ?array {
		$account = $this->accounts->findBySubjectRef(subjectRef: $uid);
		$user = $this->userSession->getUser();
		if ($account === null && $user !== null && $this->residents?->admitResident(portal: $site, user: $user) === true) {
			return $this->accounts->findBySubjectRef(subjectRef: $uid);
		}

		return $account;
	}//end accountOf()

	/**
	 * The signed-in Nextcloud user id, or '' when there is none.
	 *
	 * @return string The uid.
	 *
	 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-must-offer-only-the-sign-in-routes-it-declares
	 */
	private function currentNextcloudUid(): string {
		$user = $this->userSession->getUser();

		if ($user === null) {
			return '';
		}

		return $user->getUID();
	}//end currentNextcloudUid()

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

		$logoutUrl = $this->brokerLogoutUrl(subject: $subject);
		if ($logoutUrl === '') {
			return new JSONResponse(['ok' => true]);
		}

		return new JSONResponse(['ok' => true, 'logoutUrl' => $logoutUrl]);
	}//end logout()

	/**
	 * The broker's sign-out address for a session minted through it, with
	 * `client_id` and `post_logout_redirect_uri` (OpenID Connect RP-Initiated
	 * Logout 1.0), or '' when the session has no provider, the provider has
	 * no config, or the broker announces no `end_session_endpoint`. Portaliq
	 * keeps no ID token, so it sends no `id_token_hint`.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#8
	 */
	private function brokerLogoutUrl(array $subject): string {
		$config = $this->brokerConfig(subject: $subject);
		if ($config === null) {
			return '';
		}

		$discovered = $this->oidc->discover(issuer: (string)$config['issuer'], discoveryUrl: (string)($config['discoveryUrl'] ?? ''));
		$endSession = (string)($discovered['end_session_endpoint'] ?? '');
		if ($endSession === '') {
			return '';
		}

		$separator = '?';
		if (str_contains($endSession, '?') === true) {
			$separator = '&';
		}

		return $endSession . $separator . $this->logoutQuery(config: $config);
	}//end brokerLogoutUrl()

	/**
	 * The OIDC config of the broker the session was minted through, or null.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#8
	 */
	private function brokerConfig(array $subject): array|null {
		$provider = (string)($subject['provider'] ?? '');
		// An e-mail link session has no broker to sign out of (REQ-IWI-011).
		if ($provider === '' || $provider === EmailLinkSettingInterface::MODE) {
			return null;
		}

		return $this->orgConfig->resolveOidcConfig(orgSlug: (string)($subject['organisation'] ?? ''), provider: $provider);
	}//end brokerConfig()

	/**
	 * The sign-out query: `client_id` and `post_logout_redirect_uri`.
	 *
	 * @param array<string, mixed> $config The broker's OIDC config.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
	 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#8
	 */
	private function logoutQuery(array $config): string {
		return http_build_query(
			[
				'client_id' => (string)$config['clientId'],
				'post_logout_redirect_uri' => $this->urlGenerator->getAbsoluteURL($this->portalReturnTo()),
			],
			'',
			'&',
			PHP_QUERY_RFC3986
		);
	}//end logoutQuery()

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
}//end class
