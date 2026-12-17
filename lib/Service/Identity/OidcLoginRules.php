<?php

/**
 * Portaliq OIDC Login Rules
 *
 * The small decisions around an OIDC sign-in: which portal accepts which
 * provider, what a stored state row may complete, which e-mail address counts
 * as verified. Split out of the session controller (phpmd class size).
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
 * @spec openspec/specs/portal-scoping-and-auth/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Auth\PortalAuthConfig;
use OCA\Portaliq\Kernel\Contracts\PortalResolverInterface;
use OCP\IRequest;

/**
 * The decisions of an OIDC sign-in that need no I/O of their own.
 *
 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
 */
class OidcLoginRules {

	/**
	 * Constructor.
	 *
	 * @param PortalResolverInterface $portals Resolves the portal a login started on.
	 */
	public function __construct(
		private readonly PortalResolverInterface $portals,
	) {
	}//end __construct()

	/**
	 * Whether the serving portal accepts the resolved provider: a portal that
	 * names its provider accepts only a provider that matches it. No portal:
	 * the organisation's provider, as before.
	 *
	 * @param array<string, mixed>|null $site   The serving portal, or null.
	 * @param array<string, mixed>      $config The resolved provider settings.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	public function portalAccepts(?array $site, array $config): bool {
		if ($site === null) {
			return true;
		}

		return PortalAuthConfig::fromPortal(portal: $site)->acceptsOidcProvider(config: $config);
	}//end portalAccepts()

	/**
	 * Whether the portal the login started on still accepts the provider the
	 * callback completes with. The portal is looked up by the slug the state
	 * row kept; a portal that no longer resolves accepts nothing.
	 *
	 * @param IRequest             $request The request.
	 * @param array<string, mixed> $pending The consumed state row.
	 * @param array<string, mixed> $config  The resolved provider settings.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	public function startPortalAccepts(IRequest $request, array $pending, array $config): bool {
		$slug = (string)($pending['portal'] ?? '');
		if ($slug === '') {
			return true;
		}

		$site = $this->portals->resolve(request: $request, portalSlug: $slug);
		if ($site === null) {
			return false;
		}

		return $this->portalAccepts(site: $site, config: $config);
	}//end startPortalAccepts()

	/**
	 * Whether a consumed state row can complete an OIDC login: it exists, was
	 * written for the OIDC route and carries a PKCE verifier.
	 *
	 * @param array<string, mixed>|null $pending The consumed state row.
	 *
	 * @return bool
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	public function isLoginState(?array $pending): bool {
		return $pending !== null && $pending['route'] === 'oidc' && $pending['codeVerifier'] !== '';
	}//end isLoginState()

	/**
	 * The e-mail address the broker says it verified, or ''. An unverified
	 * address is not passed on at all, so it can never claim a waiting account
	 * (REQ-PIS-002 of portal-identity-space).
	 *
	 * @param array<string, mixed> $claims The verified ID token claims.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	public function verifiedEmail(array $claims): string {
		$emailIsVerified = (($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true');
		if ($emailIsVerified === true && is_string(($claims['email'] ?? null)) === true) {
			return (string)$claims['email'];
		}

		return '';
	}//end verifiedEmail()

	/**
	 * The broker prompt a start asks for: a silent start asks for no prompt.
	 *
	 * @param string $silent `1` for a silent start.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	public function brokerPrompt(string $silent): string {
		if ($silent === '1') {
			return 'none';
		}

		return '';
	}//end brokerPrompt()

	/**
	 * A resolved portal's organisation slug, or ''.
	 *
	 * @param array<string, mixed>|null $site The resolved portal, or null.
	 *
	 * @return string
	 *
	 * @spec openspec/specs/portal-scoping-and-auth/spec.md#requirement-each-portal-must-declare-its-authentication-failing-closed
	 */
	public function organisationOf(?array $site): string {
		$organisation = ($site['organisation'] ?? null);
		if (is_string($organisation) === false) {
			return '';
		}

		return trim($organisation);
	}//end organisationOf()
}//end class
