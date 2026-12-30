<?php

/**
 * Client Sign-In Settings
 *
 * The screen an operator administrator uses to set how each client
 * organisation signs in: its identity provider, e-mail domain and since
 * when. The links live in the operator organisation's presentation override
 * under `clientSignIn.<client organisation>`, the place ClientSignInReader
 * reads them from for the client's team page.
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
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Reads and writes the sign-in links of the client organisations of one
 * operator organisation. Who may call it is decided by the controller.
 *
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
class ClientSignInSettings {

	/**
	 * A client organisation key: letters, digits, dot, dash and underscore.
	 */
	private const CLIENT_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,127}$/';

	/**
	 * An e-mail domain: labels of letters, digits and dashes, at least one dot.
	 */
	private const DOMAIN_PATTERN = '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/';

	/**
	 * The longest provider name kept.
	 */
	private const PROVIDER_MAX = 64;

	/**
	 * Constructor.
	 *
	 * @param PortalOrganisationConfigService $orgConfig Reads and writes the operator organisation's override.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly PortalOrganisationConfigService $orgConfig,
	) {
	}//end __construct()

	/**
	 * Every client organisation's link for the portal's operator organisation,
	 * or null when the portal names no organisation.
	 *
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return array{organisation: string, links: list<array{clientOrganisation: string, provider: string, domain: string, since: string}>}|null
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	public function view(array $portal): ?array {
		$organisation = trim((string)($portal['organisation'] ?? ''));
		$presentation = $this->orgConfig->presentationFor(orgSlug: $organisation);
		if ($presentation === null) {
			return null;
		}

		return ['organisation' => $organisation, 'links' => $this->linksOf(overrides: $presentation['overrides'])];
	}//end view()

	/**
	 * Set or remove one client organisation's link. An empty provider removes
	 * it, so the team page says the organisation signs in with portal
	 * accounts. Answers the new view, or an `error`: `no_organisation`,
	 * `invalid_client`, `invalid_provider`, `invalid_domain`, `invalid_since`
	 * or `save_failed`; on an error nothing is written.
	 *
	 * @param array<string, mixed> $portal             The portal.
	 * @param string               $clientOrganisation The client organisation.
	 * @param string               $provider           The identity provider, '' to remove the link.
	 * @param string               $domain             The e-mail domain, or ''.
	 * @param string               $since              The date it applies from (YYYY-MM-DD), or ''.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	public function save(array $portal, string $clientOrganisation, string $provider, string $domain, string $since): array {
		$presentation = $this->orgConfig->presentationFor(orgSlug: trim((string)($portal['organisation'] ?? '')));
		if ($presentation === null) {
			return ['error' => 'no_organisation'];
		}

		$client = trim($clientOrganisation);
		if (preg_match(self::CLIENT_PATTERN, $client) !== 1) {
			return ['error' => 'invalid_client'];
		}

		$link = $this->linkFrom(provider: $provider, domain: $domain, since: $since);
		if (isset($link['error']) === true) {
			return $link;
		}

		$overrides = $presentation['overrides'];
		$links     = $overrides[ClientSignInLink::OVERRIDE_KEY] ?? [];
		if (is_array($links) === false) {
			$links = [];
		}

		unset($links[$client]);
		if ($link !== []) {
			$links[$client] = $link;
		}

		$overrides[ClientSignInLink::OVERRIDE_KEY] = $links;
		if ($this->orgConfig->writePresentation(organisationUuid: $presentation['uuid'], overrides: $overrides) === false) {
			return ['error' => 'save_failed'];
		}

		return (array)$this->view(portal: $portal);
	}//end save()

	/**
	 * The link to store, `[]` to remove it, or an `error`.
	 *
	 * @param string $provider The identity provider, '' to remove the link.
	 * @param string $domain   The e-mail domain, or ''.
	 * @param string $since    The date it applies from, or ''.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	private function linkFrom(string $provider, string $domain, string $since): array {
		$name = trim($provider);
		if ($name === '') {
			return [];
		}

		if (mb_strlen($name) > self::PROVIDER_MAX || preg_match('/[\x00-\x1F\x7F<>]/u', $name) === 1) {
			return ['error' => 'invalid_provider'];
		}

		$host = strtolower(trim($domain));
		if ($host !== '' && preg_match(self::DOMAIN_PATTERN, $host) !== 1) {
			return ['error' => 'invalid_domain'];
		}

		$from = trim($since);
		if ($from !== '' && $this->isDate(value: $from) === false) {
			return ['error' => 'invalid_since'];
		}

		return ['provider' => $name, 'domain' => $host, 'since' => $from];
	}//end linkFrom()

	/**
	 * Whether the value is a real calendar date written YYYY-MM-DD.
	 *
	 * @param string $value The value.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	private function isDate(string $value): bool {
		if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1) {
			return false;
		}

		return checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]);
	}//end isDate()

	/**
	 * The stored links, each read the way the team page reads it, sorted by
	 * client organisation.
	 *
	 * @param array<string, mixed> $overrides The operator organisation's override.
	 *
	 * @return list<array{clientOrganisation: string, provider: string, domain: string, since: string}>
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	private function linksOf(array $overrides): array {
		$stored = $overrides[ClientSignInLink::OVERRIDE_KEY] ?? [];
		if (is_array($stored) === false) {
			return [];
		}

		$reader = new ClientSignInLink();
		$links  = [];
		foreach (array_keys($stored) as $client) {
			$link = $reader->for(overrides: $overrides, clientOrganisation: (string)$client);
			if ($link['configured'] === false) {
				continue;
			}

			$links[] = [
				'clientOrganisation' => (string)$client,
				'provider' => $link['provider'],
				'domain' => $link['domain'],
				'since' => $link['since'],
			];
		}

		usort($links, static fn (array $one, array $two): int => strcmp($one['clientOrganisation'], $two['clientOrganisation']));
		return $links;
	}//end linksOf()
}//end class
