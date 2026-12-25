<?php

/**
 * Portaliq Broker Logout
 *
 * The sign-out address of the OIDC broker a session was minted through
 * (OpenID Connect RP-Initiated Logout 1.0). Split out of the session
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
 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\EmailLinkSettingInterface;
use OCA\Portaliq\Kernel\Contracts\OidcClientServiceInterface;
use OCA\Portaliq\Kernel\Contracts\PortalOrganisationConfigServiceInterface;
use OCP\IURLGenerator;

/**
 * Builds the broker's sign-out address for a session.
 *
 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/tasks.md#8
 */
class BrokerLogout {

	/**
	 * Constructor.
	 *
	 * @param PortalOrganisationConfigServiceInterface $orgConfig Resolves per-org OIDC broker config.
	 * @param OidcClientServiceInterface $oidc OIDC discovery.
	 * @param IURLGenerator $urlGenerator The URL generator.
	 */
	public function __construct(
		private readonly PortalOrganisationConfigServiceInterface $orgConfig,
		private readonly OidcClientServiceInterface $oidc,
		private readonly IURLGenerator $urlGenerator,
	) {
	}//end __construct()

	/**
	 * The broker's sign-out address for a session minted through it, with
	 * `client_id` and `post_logout_redirect_uri`, or '' when the session has no
	 * provider, the provider has no config, or the broker announces no
	 * `end_session_endpoint`. Portaliq keeps no ID token, so it sends no
	 * `id_token_hint`.
	 *
	 * @param array<string, mixed> $subject  The resolved session.
	 * @param string               $returnTo The portal address to come back to.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-09-30-signin-session-idle-warning-and-sso/tasks.md#T10
	 */
	public function url(array $subject, string $returnTo): string {
		$config = $this->config(subject: $subject);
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

		$query = http_build_query(
			[
				'client_id' => (string)$config['clientId'],
				'post_logout_redirect_uri' => $this->urlGenerator->getAbsoluteURL($returnTo),
			],
			'',
			'&',
			PHP_QUERY_RFC3986
		);

		return $endSession . $separator . $query;
	}//end url()

	/**
	 * The OIDC config of the broker the session was minted through, or null.
	 *
	 * @param array<string, mixed> $subject The resolved session.
	 *
	 * @return array<string, mixed>|null
	 */
	private function config(array $subject): array|null {
		$provider = (string)($subject['provider'] ?? '');
		// An e-mail link session has no broker to sign out of (REQ-IWI-011).
		if ($provider === '' || $provider === EmailLinkSettingInterface::MODE) {
			return null;
		}

		return $this->orgConfig->resolveOidcConfig(orgSlug: (string)($subject['organisation'] ?? ''), provider: $provider);
	}//end config()
}//end class
