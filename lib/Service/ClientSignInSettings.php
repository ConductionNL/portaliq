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
 * Finds a portal by slug, and reads and writes the sign-in links of its
 * operator organisation's client organisations. Who may call it is decided
 * by the controller.
 *
 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
 */
class ClientSignInSettings {

	/**
	 * Constructor.
	 *
	 * @param PortalOrganisationConfigService $orgConfig Reads and writes the operator organisation's override.
	 * @param ScopedCollectionReaderInterface $reader    Finds the portal by slug.
	 *
	 * @return void
	 */
	public function __construct(
		private readonly PortalOrganisationConfigService $orgConfig,
		private readonly ScopedCollectionReaderInterface $reader,
	) {
	}//end __construct()

	/**
	 * The portal with this slug, or null.
	 *
	 * @param string $slug The portal slug.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	public function portalBySlug(string $slug): ?array {
		return (new PortalSlugLookup(reader: $this->reader))->find(slug: $slug);
	}//end portalBySlug()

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
		$found = $this->presentationOf(portal: $portal);
		if ($found === null) {
			return null;
		}

		return ['organisation' => $found['organisation'], 'links' => $this->linksOf(overrides: $found['overrides'])];
	}//end view()

	/**
	 * Set or remove one client organisation's link, keeping the rest of the
	 * override. Answers the new view, or an `error`: `no_organisation` or
	 * `save_failed`.
	 *
	 * @param array<string, mixed> $portal The portal.
	 * @param ClientSignInEntry    $entry  The validated link.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#requirement-an-operator-administrator-sets-each-client-organisations-sign-in-link-req-cou-007
	 */
	public function save(array $portal, ClientSignInEntry $entry): array {
		$found = $this->presentationOf(portal: $portal);
		if ($found === null) {
			return ['error' => 'no_organisation'];
		}

		$overrides = $found['overrides'];
		$overrides[ClientSignInLink::OVERRIDE_KEY] = $this->withEntry(overrides: $overrides, entry: $entry);
		// Nextcloud's app config answers false for a value it already holds,
		// so an unchanged override is not written and is not a failure.
		if ($overrides !== $found['overrides']
			&& $this->orgConfig->writePresentation(organisationUuid: $found['uuid'], overrides: $overrides) === false
		) {
			return ['error' => 'save_failed'];
		}

		return (array)$this->view(portal: $portal);
	}//end save()

	/**
	 * The portal's operator organisation, its uuid and its override, or null.
	 *
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return array{organisation: string, uuid: string, overrides: array<string, mixed>}|null
	 */
	private function presentationOf(array $portal): ?array {
		$organisation = trim((string)($portal['organisation'] ?? ''));
		$presentation = $this->orgConfig->presentationFor(orgSlug: $organisation);
		if ($presentation === null) {
			return null;
		}

		return ['organisation' => $organisation, 'uuid' => $presentation['uuid'], 'overrides' => $presentation['overrides']];
	}//end presentationOf()

	/**
	 * The stored links with the entry set, or without it when it removes.
	 *
	 * @param array<string, mixed> $overrides The operator organisation's override.
	 * @param ClientSignInEntry    $entry     The validated link.
	 *
	 * @return array<string, mixed>
	 */
	private function withEntry(array $overrides, ClientSignInEntry $entry): array {
		$links = $this->storedLinks(overrides: $overrides);
		unset($links[$entry->clientOrganisation]);
		if ($entry->removes() === false) {
			$links[$entry->clientOrganisation] = $entry->link;
		}

		return $links;
	}//end withEntry()

	/**
	 * The stored links map, empty when the override holds none.
	 *
	 * @param array<string, mixed> $overrides The operator organisation's override.
	 *
	 * @return array<string, mixed>
	 */
	private function storedLinks(array $overrides): array {
		$stored = ($overrides[ClientSignInLink::OVERRIDE_KEY] ?? []);
		if (is_array($stored) === false) {
			return [];
		}

		return $stored;
	}//end storedLinks()

	/**
	 * The stored links, each read the way the team page reads it, sorted by
	 * client organisation; an entry without a provider is left out.
	 *
	 * @param array<string, mixed> $overrides The operator organisation's override.
	 *
	 * @return list<array{clientOrganisation: string, provider: string, domain: string, since: string}>
	 */
	private function linksOf(array $overrides): array {
		$clients = array_map('strval', array_keys($this->storedLinks(overrides: $overrides)));
		sort($clients);
		$reader = new ClientSignInLink();
		$links  = [];
		foreach ($clients as $client) {
			$link = $reader->for(overrides: $overrides, clientOrganisation: $client);
			if ($link['configured'] === true) {
				unset($link['configured']);
				$links[] = ['clientOrganisation' => $client] + $link;
			}
		}

		return $links;
	}//end linksOf()
}//end class
