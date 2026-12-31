<?php

/**
 * Portaliq ClientContactLink
 *
 * Links a client's portal account to the contact person the operator keeps
 * for that client, and stamps the client claims on the account from it
 * (client-organisation-users; keepiq REQ-COS-007). The portal names where the
 * contacts live in `clientLink`; nothing here knows a register or a schema.
 *
 * The match is the account's own e-mail address, and only when that address
 * was verified out of band: an address the person typed themselves never
 * links them to a client. A contact must carry the address and name a
 * client; otherwise the client claims are removed, so an account whose
 * contact left or moved never keeps reading the old client's data. A person
 * at several clients links through the one they chose
 * (client-organisation-switch).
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Kernel\Contracts\PortalAccountServiceInterface;
use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Stamps the client claims on a portal account from its contact person.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */
class ClientContactLink {

	/**
	 * The claims this link writes, all in the configured app's namespace.
	 */
	public const CLAIMS = ['contactId', 'clientId', 'clientOrganisation', 'organisationName', 'clientSince'];

	/**
	 * The claim that holds the client a person at several clients chose; the
	 * link writes it never, only the organisation switch does.
	 */
	public const CHOSEN_CLAIM = 'chosenClientId';

	/**
	 * The most contacts read for one address: a person is rarely the contact
	 * of more organisations than this.
	 */
	public const MAX_CONTACTS = 20;

	/**
	 * Constructor.
	 *
	 * @param ScopedCollectionReaderInterface $reader   Finds the contact by address.
	 * @param PortalAccountServiceInterface   $accounts Writes the claims.
	 * @param LinkedRecord                    $records  Reads the client for its name.
	 * @param LoggerInterface                 $logger   Records why a link failed.
	 */
	public function __construct(
		private readonly ScopedCollectionReaderInterface $reader,
		private readonly PortalAccountServiceInterface $accounts,
		private readonly LinkedRecord $records,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * Bring the account's client claims in line with its contact person.
	 *
	 * @param array<string, mixed> $portal  The portal signed in to.
	 * @param array<string, mixed> $account The signed-in account.
	 *
	 * @return array<string, mixed> The account as it now reads.
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	public function refresh(array $portal, array $account): array {
		$config = (new ClientLinkConfigReader())->read(portal: $portal);
		if ($config === null) {
			return $account;
		}

		$values = $this->claimsFor(config: $config, account: $account);
		try {
			$written = $this->accounts->setClaims(account: $account, appId: $config->app, values: $values);
		} catch (Throwable $failure) {
			$this->logger->warning('Portaliq could not write the client claims', ['exception' => $failure]);
			return $account;
		}

		if ($written === false) {
			// The claims stayed as they were: say so, or a client whose data
			// never reaches the portal leaves no trace of why (env-portal-data-r5).
			$this->logger->warning('Portaliq could not store the client claims on the account', ['portal' => (string)($portal['slug'] ?? '')]);
			return $account;
		}

		$claims = (array)($account['claims'] ?? []);
		$claims[$config->app] = array_filter(
			array_replace((array)($claims[$config->app] ?? []), $values),
			static fn (mixed $value): bool => $value !== null && $value !== ''
		);
		$account['claims'] = $claims;

		return $this->writeDerived(config: $config, account: $account);
	}//end refresh()

	/**
	 * Write the claims the link derives in other apps' namespaces and put
	 * them on the account as it now reads.
	 *
	 * @param ClientLinkConfig     $config  The portal's client link.
	 * @param array<string, mixed> $account The account, its link claims written.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/client-link-derived-claims/specs/client-organisation-users/spec.md
	 */
	private function writeDerived(ClientLinkConfig $config, array $account): array {
		$derived = new ClientDerivedClaims(reader: $this->reader, logger: $this->logger);
		foreach ($derived->valuesFor(config: $config, account: $account) as $namespace) {
			$account = $this->writeNamespace(account: $account, namespace: $namespace);
		}

		return $account;
	}//end writeDerived()

	/**
	 * Write one namespace of derived claims; a namespace that cannot be
	 * written keeps its old claims and is logged, as the link's own claims are.
	 *
	 * @param array<string, mixed>                                      $account   The account.
	 * @param array{app: string, values: array<string, string|null>} $namespace The claims to write.
	 *
	 * @return array<string, mixed>
	 */
	private function writeNamespace(array $account, array $namespace): array {
		$app = $namespace['app'];
		try {
			$written = $this->accounts->setClaims(account: $account, appId: $app, values: $namespace['values']);
		} catch (Throwable $failure) {
			$this->logger->warning('Portaliq could not write a derived client claim', ['exception' => $failure, 'app' => $app]);
			return $account;
		}

		if ($written === false) {
			$this->logger->warning('Portaliq could not store a derived client claim on the account', ['app' => $app]);
			return $account;
		}

		return self::withClaims(account: $account, namespace: $namespace);
	}//end writeNamespace()

	/**
	 * The account with one namespace's claims replaced; a null or empty value removes its claim.
	 *
	 * @param array<string, mixed>                                      $account   The account.
	 * @param array{app: string, values: array<string, string|null>} $namespace The claims written.
	 *
	 * @return array<string, mixed>
	 */
	private static function withClaims(array $account, array $namespace): array {
		$app          = $namespace['app'];
		$claims       = (array)($account['claims'] ?? []);
		$claims[$app] = array_filter(
			array_replace((array)($claims[$app] ?? []), $namespace['values']),
			static fn (mixed $value): bool => $value !== null && $value !== ''
		);
		$account['claims'] = $claims;

		return $account;
	}//end withClaims()

	/**
	 * The claim values for the account: the contact's and its client's, or
	 * all null when no single contact with a client matches.
	 *
	 * @param ClientLinkConfig     $config  Where the contacts live.
	 * @param array<string, mixed> $account The account.
	 *
	 * @return array<string, string|null>
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	public function claimsFor(ClientLinkConfig $config, array $account): array {
		$none    = array_fill_keys(self::CLAIMS, null);
		$contact = $this->contactOf(config: $config, account: $account);
		if ($contact === null) {
			return $none;
		}

		$client = (new ClientContactChoice(clientField: $config->clientField))->clientOf(contact: $contact);
		$id     = $this->idOf(row: $contact);
		if ($client === '' || $id === '') {
			$reason = 'the contact has no id';
			if ($client === '') {
				$reason = 'the contact names no client';
			}

			$this->noLink(reason: $reason, config: $config);
			return $none;
		}

		return [
			'contactId'          => $id,
			'clientId'           => $client,
			'clientOrganisation' => $client,
			...$this->clientClaims(config: $config, client: $client),
		];
	}//end claimsFor()

	/**
	 * The contact to link through: of the contacts whose address is the
	 * account's verified address, the one of the client the person chose,
	 * else of the client the account reads now, else the first by client id;
	 * null when none carries it.
	 *
	 * @param ClientLinkConfig     $config  Where the contacts live.
	 * @param array<string, mixed> $account The account.
	 *
	 * @return array<string, mixed>|null
	 */
	private function contactOf(ClientLinkConfig $config, array $account): ?array {
		$matches = $this->matchingContacts(config: $config, account: $account);
		if ($matches === []) {
			return null;
		}

		// The chosen client first, then the one the account reads now, so a
		// second client adding the person's address never moves them.
		$claims = (array)(((array)($account['claims'] ?? []))[$config->app] ?? []);

		return (new ClientContactChoice(clientField: $config->clientField))->pick(
			matches: $matches,
			preferred: [(string)($claims[self::CHOSEN_CLAIM] ?? ''), (string)($claims['clientId'] ?? '')]
		);
	}//end contactOf()

	/**
	 * Every contact whose address is the account's verified address; [] when
	 * the address is not verified, none carries it or the read fails.
	 *
	 * @param ClientLinkConfig     $config  Where the contacts live.
	 * @param array<string, mixed> $account The account.
	 *
	 * @return array<int, array<string, mixed>>
	 *
	 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-links-through-the-organisation-they-chose-req-csw-001
	 */
	public function matchingContacts(ClientLinkConfig $config, array $account): array {
		if ($this->verifiedEmail(config: $config, account: $account) === '') {
			return [];
		}

		$matches = $this->contactsCarrying(config: $config, account: $account);
		if ($matches === []) {
			$this->noLink(reason: 'no contact carries the address', config: $config);
		}

		if (count($matches) >= self::MAX_CONTACTS) {
			$this->logger->info('Portaliq read the most contacts for one address; more organisations may exist', ['max' => self::MAX_CONTACTS]);
		}

		return $matches;
	}//end matchingContacts()

	/**
	 * The account's address when it is verified, else '' (and the step logged).
	 *
	 * @param ClientLinkConfig     $config  Where the contacts live, for the log.
	 * @param array<string, mixed> $account The account.
	 *
	 * @return string
	 */
	private function verifiedEmail(ClientLinkConfig $config, array $account): string {
		$email = trim((string)($account['email'] ?? ''));
		if ($email !== '' && ($account['verifiedEmail'] ?? false) === true) {
			return $email;
		}

		$reason = 'the account address is not verified';
		if ($email === '') {
			$reason = 'the account has no address';
		}

		$this->noLink(reason: $reason, config: $config);
		return '';
	}//end verifiedEmail()

	/**
	 * The contacts whose address equals the account's, case-insensitively.
	 *
	 * @param ClientLinkConfig     $config  Where the contacts live.
	 * @param array<string, mixed> $account The account.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function contactsCarrying(ClientLinkConfig $config, array $account): array {
		$email = trim((string)($account['email'] ?? ''));

		return array_values(array_filter(
			$this->contactRows(config: $config, account: $account),
			static fn (mixed $row): bool => is_array($row) === true
				&& strcasecmp(trim((string)($row[$config->emailField] ?? '')), $email) === 0
		));
	}//end contactsCarrying()

	/**
	 * The contact rows scoped to the account's address, or [] when the read fails.
	 *
	 * @param ClientLinkConfig     $config  Where the contacts live.
	 * @param array<string, mixed> $account The account.
	 *
	 * @return array<int, mixed>
	 */
	private function contactRows(ClientLinkConfig $config, array $account): array {
		try {
			return $this->reader->readCollection(
				register: $config->register,
				schema: $config->contactSchema,
				scopeField: $config->emailField,
				subjectRef: trim((string)($account['email'] ?? '')),
				organisation: (string)($account['organisation'] ?? ''),
				limit: self::MAX_CONTACTS
			);
		} catch (Throwable $failure) {
			$this->logger->warning('Portaliq could not read the contact persons', ['exception' => $failure]);
			return [];
		}
	}//end contactRows()

	/**
	 * Record why an account links to no client. Every step of the link fails
	 * closed to "no client", which on the portal reads as an empty overview;
	 * this line names the step, without the address itself.
	 *
	 * @param string           $reason Which step found no link.
	 * @param ClientLinkConfig $config Where the contacts live.
	 *
	 * @return void
	 */
	private function noLink(string $reason, ClientLinkConfig $config): void {
		$this->logger->info(
			'Portaliq links the account to no client: '.$reason,
			['register' => $config->register, 'schema' => $config->contactSchema, 'emailField' => $config->emailField]
		);
	}//end noLink()

	/**
	 * The claims read from the client record: its name and since when it is a client.
	 *
	 * @param ClientLinkConfig $config Where the clients live.
	 * @param string           $client The client's id.
	 *
	 * @return array{organisationName: string|null, clientSince: string|null}
	 *
	 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-switches-the-organisation-they-read-req-csw-002
	 */
	public function clientClaims(ClientLinkConfig $config, string $client): array {
		$row = $this->clientRow(config: $config, client: $client);

		return [
			'organisationName' => self::clientName(config: $config, row: $row),
			'clientSince'      => self::clientSince(config: $config, row: $row),
		];
	}//end clientClaims()

	/**
	 * The client record, or [] when no client schema is named or it cannot be read.
	 *
	 * @param ClientLinkConfig $config Where the clients live.
	 * @param string           $client The client's id.
	 *
	 * @return array<string, mixed>
	 */
	private function clientRow(ClientLinkConfig $config, string $client): array {
		if ($config->clientSchema === '') {
			return [];
		}

		return ($this->records->read(link: ['register' => $config->register, 'schema' => $config->clientSchema, 'id' => $client]) ?? []);
	}//end clientRow()

	/**
	 * The client's display name, or null when it cannot be read.
	 *
	 * @param ClientLinkConfig     $config Where the clients live.
	 * @param array<string, mixed> $row    The client record.
	 *
	 * @return string|null
	 */
	private static function clientName(ClientLinkConfig $config, array $row): ?string {
		$name = trim((string)($row[$config->nameField] ?? ''));
		if ($name === '') {
			return null;
		}

		return mb_substr($name, 0, 200);
	}//end clientName()

	/**
	 * The year the client became a client ("klant sinds 2024"), read from the
	 * portal's `sinceField` on the client record: a year, or a date starting
	 * with one. Null when no field is named or it holds no year.
	 *
	 * @param ClientLinkConfig     $config Where the clients live.
	 * @param array<string, mixed> $row    The client record.
	 *
	 * @return string|null
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	private static function clientSince(ClientLinkConfig $config, array $row): ?string {
		// No sinceField reads $row[''], which a record never holds: no claim.
		$value = ($row[$config->sinceField] ?? null);
		$text  = '';
		if (is_string($value) === true || is_int($value) === true) {
			$text = (string)$value;
		}

		if (preg_match('/^\s*((?:19|2\d)\d{2})(?:$|[-\/T ])/', $text, $match) !== 1) {
			return null;
		}

		return $match[1];
	}//end clientSince()

	/**
	 * A row's own id.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string
	 */
	private function idOf(array $row): string {
		$self = (array)($row['@self'] ?? []);
		foreach ([($row['uuid'] ?? null), ($row['id'] ?? null), ($self['uuid'] ?? null), ($self['id'] ?? null)] as $candidate) {
			if ((is_string($candidate) === true || is_int($candidate) === true) && (string)$candidate !== '') {
				return (string)$candidate;
			}
		}

		return '';
	}//end idOf()
}//end class
