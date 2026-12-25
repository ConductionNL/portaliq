<?php

/**
 * Portaliq Sign In Return
 *
 * Where a sign-in sends the browser: the site page it started on, else the
 * serving portal's own address, and the broker start redirect that carries
 * them. Split out of the session controller (phpmd class size).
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
 * @spec openspec/changes/archive/2026-10-07-portal-signin-on-its-own-address/tasks.md#T3
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Kernel\AppIdentity;
use OCA\Portaliq\Kernel\Contracts\SiteReturnAddressInterface;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\IURLGenerator;

/**
 * Resolves the addresses a sign-in returns to.
 *
 * @spec openspec/changes/archive/2026-10-07-portal-signin-on-its-own-address/tasks.md#T3
 * @spec openspec/changes/archive/2026-11-12-portal-shared-runtime/specs/portal-shared-runtime/spec.md#requirement-the-portal-must-boot-the-shared-runtime-and-ship-no-react
 */
class SignInReturn {

	/**
	 * Constructor.
	 *
	 * @param IURLGenerator $urlGenerator The URL generator.
	 * @param SiteReturnAddressInterface $siteReturnAddress Accepts a site page as a return address.
	 */
	public function __construct(
		private readonly IURLGenerator $urlGenerator,
		private readonly SiteReturnAddressInterface $siteReturnAddress,
	) {
	}//end __construct()

	/**
	 * Where an OIDC callback lands when no `returnTo` was stored: the site's
	 * OWN route, resolved through the URL generator so it carries the app's
	 * web-root (`/apps/portaliq/site`). A bare literal resolved to the
	 * Nextcloud ROOT, which 404s.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-server-must-link-to-the-site-directly-req-srp-049
	 */
	public function portal(): string {
		return $this->urlGenerator->linkToRoute(AppIdentity::APP_ID . '.portalPage.site');
	}//end portal()

	/**
	 * The site page a login returns to, or '' when `$returnTo` is not a page
	 * on the site route.
	 *
	 * @param string $returnTo The address the site sent.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-10-07-portal-signin-on-its-own-address/tasks.md#T3
	 */
	public function site(string $returnTo): string {
		return $this->siteReturnAddress->accept(candidate: $returnTo, sitePath: $this->portal());
	}//end site()

	/**
	 * Where a login returns: the site page it started on, else the serving
	 * portal's own address so its title and branding survive the sign-in. Only
	 * a resolved portal's slug is echoed, never raw input.
	 *
	 * @param string                    $siteReturn The accepted site page, or ''.
	 * @param array<string, mixed>|null $site       The serving portal, or null.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-10-07-portal-signin-on-its-own-address/tasks.md#T3
	 */
	public function address(string $siteReturn, ?array $site): string {
		if ($siteReturn !== '') {
			return $siteReturn;
		}

		$slug = (string)($site['slug'] ?? '');
		if ($slug === '') {
			return $this->portal();
		}

		return $this->portal() . '?portal=' . rawurlencode($slug);
	}//end address()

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
	 */
	public function toBroker(string $org, string $provider, string $siteReturn, ?array $site): RedirectResponse {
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
	 * Where the callback sends the browser: the address the start stored, else
	 * the portal's own address.
	 *
	 * @param array<string, mixed> $pending The consumed state row.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-10-07-portal-signin-on-its-own-address/tasks.md#T3
	 */
	public function pending(array $pending): string {
		$returnTo = $this->portal();
		if ($pending['returnTo'] !== '') {
			$returnTo = $pending['returnTo'];
		}

		return $returnTo;
	}//end pending()

	/**
	 * The redirect_uri this RP presents to every broker; it MUST be identical
	 * at `start` and at `callback` (most brokers reject a mismatch).
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-10-07-portal-signin-on-its-own-address/tasks.md#T3
	 */
	public function oidcRedirectUri(): string {
		return $this->urlGenerator->linkToRouteAbsolute(AppIdentity::APP_ID . '.session.oidcCallback');
	}//end oidcRedirectUri()
}//end class
