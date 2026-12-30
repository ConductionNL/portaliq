<?php

/**
 * Client Sign-In Link
 *
 * Reads, from an operator organisation's presentation override, how one client
 * organisation signs in: the identity provider, the e-mail domain it is picked
 * by and since when. A client organisation with no entry signs in with portal
 * accounts. Pure rules over plain arrays; the caller reads the override.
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * The sign-in link of a client organisation.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
 */
class ClientSignInLink {

	/**
	 * The override key that holds the links, keyed by client organisation.
	 */
	public const OVERRIDE_KEY = 'clientSignIn';

	/**
	 * The answer for an organisation that signs in with portal accounts.
	 */
	private const NONE = ['configured' => false, 'provider' => '', 'domain' => '', 'since' => ''];

	/**
	 * The link of one client organisation.
	 *
	 * Answers `configured: false` with empty fields when the override names no
	 * provider for the organisation, so the page can say it signs in with portal
	 * accounts.
	 *
	 * @param array<string, mixed> $overrides          The operator organisation's presentation override.
	 * @param string               $clientOrganisation The client organisation.
	 *
	 * @return array{configured: bool, provider: string, domain: string, since: string}
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
	 */
	public function for(array $overrides, string $clientOrganisation): array {
		$link     = $this->entryOf(overrides: $overrides, clientOrganisation: $clientOrganisation);
		$provider = trim((string)($link['provider'] ?? ''));
		if ($provider === '') {
			return self::NONE;
		}

		return [
			'configured' => true,
			'provider' => $provider,
			'domain' => strtolower(trim((string)($link['domain'] ?? ''))),
			'since' => trim((string)($link['since'] ?? '')),
		];
	}//end for()

	/**
	 * The override's entry for the organisation, or an empty one.
	 *
	 * @param array<string, mixed> $overrides          The operator organisation's presentation override.
	 * @param string               $clientOrganisation The client organisation.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-the-team-page-shows-how-the-organisation-signs-in-req-cou-006
	 */
	private function entryOf(array $overrides, string $clientOrganisation): array {
		$links = ($overrides[self::OVERRIDE_KEY] ?? null);
		if (is_array($links) === false || $clientOrganisation === '') {
			return [];
		}

		$link = ($links[$clientOrganisation] ?? null);
		if (is_array($link) === false) {
			return [];
		}

		return $link;
	}//end entryOf()
}//end class
