<?php

/**
 * Portaliq Nextcloud Sign In
 *
 * The steps of signing a Nextcloud user in to a portal: the portal must offer
 * the mode, the user must hold an active portal account, and the session is
 * minted at the trust a passed second step earns. Split out of the session
 * controller (phpmd class size).
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Identity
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
 * @spec openspec/specs/portal-nextcloud-account-login/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Auth\PortalAuthConfig;
use OCA\Portaliq\Kernel\Contracts\NextcloudRegistrationDoorInterface;
use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalSessionServiceInterface;
use OCA\Portaliq\Service\RetiredBundleAddress;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\AppFramework\Http\Response;
use OCP\IURLGenerator;
use OCP\IUserSession;

/**
 * Signs a Nextcloud user in to a portal.
 *
 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-only-an-existing-active-portal-account-gets-a-session-req-ncl-003
 */
class NextcloudSignIn {

	/**
	 * Constructor.
	 *
	 * @param PortalSessionServiceInterface $session The session service.
	 * @param PortalAccountServiceInterface $accounts The portal accounts.
	 * @param IUserSession $userSession The Nextcloud user session.
	 * @param IURLGenerator $urlGenerator The URL generator.
	 * @param NextcloudRegistrationDoorInterface|null $residents Admits a resident's first account (REQ-NCL-003).
	 * @param ClientContactLink|null $clientLink Stamps the client claims from the contact person.
	 * @param NextcloudSecondStep|null $secondStep The trust a passed second step earns.
	 */
	public function __construct(
		private readonly PortalSessionServiceInterface $session,
		private readonly PortalAccountServiceInterface $accounts,
		private readonly IUserSession $userSession,
		private readonly IURLGenerator $urlGenerator,
		private readonly ?NextcloudRegistrationDoorInterface $residents = null,
		private readonly ?ClientContactLink $clientLink = null,
		private readonly ?NextcloudSecondStep $secondStep = null,
	) {
	}//end __construct()

	/**
	 * The signed-in Nextcloud user id, or '' when there is none.
	 *
	 * @return string The uid.
	 *
	 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-only-an-existing-active-portal-account-gets-a-session-req-ncl-003
	 */
	public function uid(): string {
		$user = $this->userSession->getUser();

		if ($user === null) {
			return '';
		}

		return $user->getUID();
	}//end uid()

	/**
	 * Not signed in to Nextcloud yet: hand the visitor to the portal's own
	 * sign-in page, on the portal host. The platform's staff login is never shown
	 * to a resident; this route is only the return step after the card on the
	 * sign-in page signed the visitor in.
	 *
	 * @param string $returnTo The portal address to come back to, or ''.
	 *
	 * @return RedirectResponse
	 *
	 * @spec openspec/changes/portal-own-sign-in-page/specs/portal-nextcloud-account-login/spec.md#requirement-a-signed-out-resident-always-reaches-the-portals-own-sign-in-page
	 */
	public function signInPageRedirect(string $returnTo=''): RedirectResponse {
		$target = RetiredBundleAddress::OWN_AREA;
		// Only a path on this host is carried along; anything else is dropped.
		$isLocalPath = str_starts_with($returnTo, '/') === true && str_starts_with($returnTo, '//') === false;
		if ($returnTo !== '' && $isLocalPath === true && preg_match('/[\\\\\x00-\x1f]/', $returnTo) !== 1) {
			$target .= '?returnTo='.rawurlencode($returnTo);
		}

		return new RedirectResponse($target, Http::STATUS_FOUND);
	}//end signInPageRedirect()

	/**
	 * The resolved portal when it offers the `nextcloud` mode, else the 404.
	 *
	 * @param array<string, mixed>|null $site The resolved portal, or null.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-only-an-existing-active-portal-account-gets-a-session-req-ncl-003
	 */
	public function portalOffering(?array $site): array|JSONResponse {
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
	}//end portalOffering()

	/**
	 * The portal session for a Nextcloud user with an active account on the
	 * portal: 403 without one, 503 when no session can be minted.
	 *
	 * @param array<string, mixed> $site The portal offering the mode.
	 * @param string               $uid  The signed-in Nextcloud user.
	 *
	 * @return array<string, mixed>|JSONResponse
	 *
	 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-only-an-existing-active-portal-account-gets-a-session-req-ncl-003
	 */
	public function session(array $site, string $uid): array|JSONResponse {
		$account = $this->accountOf(site: $site, uid: $uid);
		if ($account === null || ($account['status'] ?? 'active') !== 'active') {
			return new JSONResponse(['error' => 'no_portal_account'], Http::STATUS_FORBIDDEN);
		}

		// A client's account reads its client claims from its contact person
		// before the session is minted (client-organisation-users).
		$account = ($this->clientLink?->refresh(portal: $site, account: $account) ?? $account);
		$trust   = ($this->secondStep?->trustFor(portal: $site, user: $this->userSession->getUser()) ?? NextcloudSecondStep::LOW);

		$issued = $this->issue(uid: $uid, account: $account, portal: (string)($site['slug'] ?? ''), trust: $trust);
		if ($issued === null) {
			return new JSONResponse(['error' => 'not_configured'], Http::STATUS_SERVICE_UNAVAILABLE);
		}

		// The Nextcloud way in is a sign-in too: stamp it, so the next one can name it.
		$this->accounts->stampLogin(account: $account);

		return $issued;
	}//end session()

	/**
	 * The portal a refused browser is sent to, or null for a caller that asks
	 * for JSON: it keeps the JSON answer (REQ-PIS-OBJ-007).
	 *
	 * @param string               $accept The request's Accept header.
	 * @param array<string, mixed> $site   The portal signed in to.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-nextcloud-user-without-portal-access-gets-a-page-not-json-req-pis-obj-007
	 */
	public function forBrowser(string $accept, array $site): ?array {
		if (str_contains($accept, 'application/json') === true) {
			return null;
		}

		return $site;
	}//end forBrowser()

	/**
	 * The answer to a refused session. A browser whose Nextcloud user has no
	 * account on the portal goes to the portal's own page, whose sign-in
	 * header says it has no access yet (client-account-invitation
	 * REQ-PIS-OBJ-007); the fragment carries no name or reason the page
	 * would echo. Every other refusal, and a caller that asks for JSON (no
	 * site), keeps the JSON answer.
	 *
	 * @param JSONResponse              $refusal The refusal from session().
	 * @param array<string, mixed>|null $site    The portal signed in to, or null to keep the JSON.
	 *
	 * @return Response
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-nextcloud-user-without-portal-access-gets-a-page-not-json-req-pis-obj-007
	 */
	public function refusal(JSONResponse $refusal, ?array $site): Response {
		if ($site === null || ($refusal->getData()['error'] ?? '') !== 'no_portal_account') {
			return $refusal;
		}

		return new RedirectResponse(
			$this->urlGenerator->getAbsoluteURL($this->returnTo(site: $site, returnTo: '')).'#signin=no-access',
			Http::STATUS_FOUND
		);
	}//end refusal()

	/**
	 * Where a Nextcloud sign-in returns: the given address, else the portal's
	 * own site page.
	 *
	 * @param array<string, mixed> $site     The portal signed in to.
	 * @param string               $returnTo The requested return address, or ''.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-nextcloud-account-login/spec.md#requirement-only-an-existing-active-portal-account-gets-a-session-req-ncl-003
	 */
	public function returnTo(array $site, string $returnTo): string {
		$target = $returnTo;
		if ($target === '') {
			$target = '/apps/portaliq/site?portal=' . rawurlencode((string)($site['slug'] ?? ''));
		}

		return $target;
	}//end returnTo()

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
	 */
	private function issue(string $uid, array $account, string $portal, string $trust): ?array {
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
	}//end issue()

	/**
	 * The user's portal account; for a resident without one, written first.
	 *
	 * @param array<string, mixed> $site The resolved portal.
	 * @param string               $uid  The signed-in Nextcloud user id.
	 *
	 * @return array<string, mixed>|null
	 */
	private function accountOf(array $site, string $uid): ?array {
		$account = $this->accounts->findBySubjectRef(subjectRef: $uid);
		$user = $this->userSession->getUser();
		if ($account === null && $user !== null && $this->residents?->admitResident(portal: $site, user: $user) === true) {
			return $this->accounts->findBySubjectRef(subjectRef: $uid);
		}

		return $account;
	}//end accountOf()
}//end class
