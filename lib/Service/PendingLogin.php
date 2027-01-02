<?php

/**
 * Portaliq Pending Login
 *
 * One OIDC login that has started and waits for its callback.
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
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T02
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * The state, nonce, PKCE verifier, organisation, provider, return path, prompt mode and portal of a started login.
 *
 * @spec openspec/changes/archive/2026-07-24-portal-oidc-broker-login/tasks.md#T02
 */
final class PendingLogin {
	/**
	 * The OIDC `state` parameter (single-use key).
	 *
	 * @var string
	 */
	public string $state = '';

	/**
	 * The OIDC `nonce` this request carries.
	 *
	 * @var string
	 */
	public string $nonce = '';

	/**
	 * The PKCE code verifier.
	 *
	 * @var string
	 */
	public string $codeVerifier = '';

	/**
	 * The `?org=` slug the login was started for.
	 *
	 * @var string
	 */
	public string $org = '';

	/**
	 * The provider preset.
	 *
	 * @var string
	 */
	public string $provider = '';

	/**
	 * The SPA path to redirect to once minted.
	 *
	 * @var string
	 */
	public string $returnTo = '';

	/**
	 * Whether the start asked the broker for no prompt (signin-session-idle-warning-and-sso D5).
	 *
	 * @var bool
	 */
	public bool $silent = false;

	/**
	 * The slug of the portal the login was started on, or ''.
	 *
	 * @var string
	 */
	public string $portal = '';
}//end class
