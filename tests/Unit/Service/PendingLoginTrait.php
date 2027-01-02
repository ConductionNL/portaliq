<?php

/**
 * Stores a pending login from loose arguments.
 *
 * @category Test
 * @package  OCA\Portaliq\Tests\Unit\Service
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2026 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @link https://conduction.nl
 */

declare(strict_types=1);

namespace OCA\Portaliq\Tests\Unit\Service;

use OCA\Portaliq\Service\OidcStateStoreService;
use OCA\Portaliq\Service\PendingLogin;

trait PendingLoginTrait {

	/**
	 * Store one pending login.
	 *
	 * @param OidcStateStoreService $service      The store under test.
	 * @param string                $state        The single-use key.
	 * @param string                $nonce        The OIDC nonce.
	 * @param string                $codeVerifier The PKCE verifier.
	 * @param string                $org          The organisation slug.
	 * @param string                $provider     The provider preset.
	 * @param string                $returnTo     The SPA path to return to.
	 * @param bool                  $silent       Whether the start asked for no prompt.
	 * @param string                $portal       The portal slug, or ''.
	 *
	 * @return bool Whether the row was written.
	 */
	private function startLogin(
		OidcStateStoreService $service,
		string $state,
		string $nonce,
		string $codeVerifier,
		string $org,
		string $provider,
		string $returnTo,
		bool $silent = false,
		string $portal = '',
	): bool {
		$login = new PendingLogin();
		$login->state = $state;
		$login->nonce = $nonce;
		$login->codeVerifier = $codeVerifier;
		$login->org = $org;
		$login->provider = $provider;
		$login->returnTo = $returnTo;
		$login->silent = $silent;
		$login->portal = $portal;

		return $service->create(login: $login);
	}//end startLogin()
}//end trait
