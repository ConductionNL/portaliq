<?php

/**
 * Portaliq ClientOrganisationSwitch
 *
 * Lists the organisations a person is a contact of, and makes one of them the
 * organisation their client account reads (client-organisation-switch). The
 * list is exactly the clients whose contact persons carry the account's
 * verified address, so a person can never choose a client they are not a
 * contact of.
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
 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;

/**
 * Lists and chooses the client a person at several clients reads.
 *
 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
 */
class ClientOrganisationSwitch {

	/**
	 * Constructor.
	 *
	 * @param ClientContactLink             $link     Finds the person's contacts and stamps the claims.
	 * @param PortalAccountServiceInterface $accounts Stores the choice.
	 */
	public function __construct(
		private readonly ClientContactLink $link,
		private readonly PortalAccountServiceInterface $accounts,
	) {
	}//end __construct()

	/**
	 * The organisations the person is a contact of, by client id, each with
	 * its name and whether the account reads it now.
	 *
	 * @param array<string, mixed> $portal  The portal signed in to.
	 * @param array<string, mixed> $account The signed-in account.
	 *
	 * @return array<int, array{clientId: string, organisationName: string, active: bool}>
	 *
	 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
	 */
	public function organisations(array $portal, array $account): array {
		$config = (new ClientLinkConfigReader())->read(portal: $portal);
		if ($config === null) {
			return [];
		}

		$current = (string)(((array)($account['claims'] ?? []))[$config->app]['clientId'] ?? '');
		$list    = [];
		foreach (array_keys($this->linked(config: $config, account: $account)) as $client) {
			$name = (string)($this->link->clientClaims(config: $config, client: (string)$client)['organisationName'] ?? '');
			if ($name === '') {
				$name = (string)$client;
			}

			$list[] = [
				'clientId'         => (string)$client,
				'organisationName' => $name,
				'active'           => ((string)$client === $current),
			];
		}

		return $list;
	}//end organisations()

	/**
	 * Make one of the person's organisations the one the account reads, and
	 * restamp the client claims from it.
	 *
	 * @param array<string, mixed> $portal   The portal signed in to.
	 * @param array<string, mixed> $account  The signed-in account.
	 * @param string               $clientId The client to read.
	 *
	 * @return array<string, mixed>|null The account as it now reads, or null
	 *                                   when the person is no contact of that
	 *                                   client or the choice cannot be stored.
	 *
	 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
	 */
	public function choose(array $portal, array $account, string $clientId): ?array {
		$config = (new ClientLinkConfigReader())->read(portal: $portal);
		if ($config === null || $clientId === ''
			|| isset($this->linked(config: $config, account: $account)[$clientId]) === false
		) {
			return null;
		}

		$choice = [ClientContactLink::CHOSEN_CLAIM => $clientId];
		if ($this->accounts->setClaims(account: $account, appId: $config->app, values: $choice) === false) {
			return null;
		}

		$claims = (array)($account['claims'] ?? []);
		$claims[$config->app] = array_replace((array)($claims[$config->app] ?? []), $choice);
		$account['claims']    = $claims;

		return $this->link->refresh(portal: $portal, account: $account);
	}//end choose()

	/**
	 * The person's contacts that name a client, per client id.
	 *
	 * @param ClientLinkConfig     $config  Where the contacts live.
	 * @param array<string, mixed> $account The account.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function linked(ClientLinkConfig $config, array $account): array {
		$matches = $this->link->matchingContacts(config: $config, account: $account);

		return (new ClientContactChoice(clientField: $config->clientField))->linked(matches: $matches);
	}//end linked()
}//end class
