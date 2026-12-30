<?php

/**
 * Portaliq ClientDerivedClaims
 *
 * The claims a portal's client link derives in other apps' namespaces: for each
 * declared `derivedClaims` entry, the id of the one record in that register and
 * schema whose `field` holds the client's id. A client's debtor in another app is
 * the usual case, so that app's own-record collections read the client's rows.
 * Nothing here names an app, a register or a schema.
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
 * @spec openspec/changes/client-link-derived-claims/specs/client-organisation-users/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use OCA\Portaliq\Service\ScopedCollectionReaderInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Derives claims in other apps' namespaces from the linked client.
 *
 * @spec openspec/changes/client-link-derived-claims/specs/client-organisation-users/spec.md
 */
class ClientDerivedClaims {

	/**
	 * Constructor.
	 *
	 * @param ScopedCollectionReaderInterface $reader Finds the record by the client's id.
	 * @param LoggerInterface                 $logger Records a read that failed.
	 */
	public function __construct(
		private readonly ScopedCollectionReaderInterface $reader,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * The derived claim values per app namespace: the record's id, or null when
	 * there is no client, no single record carries it or the read fails, so a
	 * claim never outlives the link it came from.
	 *
	 * @param ClientLinkConfig $config       The portal's client link.
	 * @param string           $client       The linked client's id, or '' for none.
	 * @param string           $organisation The account's organisation, for the read.
	 *
	 * @return array<string, array<string, string|null>>
	 *
	 * @spec openspec/changes/client-link-derived-claims/specs/client-organisation-users/spec.md
	 */
	public function valuesFor(ClientLinkConfig $config, string $client, string $organisation): array {
		$values = [];
		foreach ($config->derivedClaims as $derived) {
			// The link's own claims are written by the link; a derived entry never overwrites one.
			if ($derived['app'] === $config->app && in_array($derived['claim'], ClientContactLink::CLAIMS, true) === true) {
				continue;
			}

			$value = null;
			if ($client !== '') {
				$value = $this->recordId(derived: $derived, client: $client, organisation: $organisation);
			}

			$values[$derived['app']][$derived['claim']] = $value;
		}

		return $values;
	}//end valuesFor()

	/**
	 * The id of the single record whose field holds the client, or null.
	 *
	 * @param array{app: string, claim: string, register: string, schema: string, field: string} $derived      The entry.
	 * @param string                                                                              $client       The client's id.
	 * @param string                                                                              $organisation The organisation.
	 *
	 * @return string|null
	 */
	private function recordId(array $derived, string $client, string $organisation): ?string {
		try {
			$rows = $this->reader->readCollection(
				register: $derived['register'],
				schema: $derived['schema'],
				scopeField: $derived['field'],
				subjectRef: $client,
				organisation: $organisation,
				limit: 2
			);
		} catch (Throwable $failure) {
			$this->logger->warning(
				'Portaliq could not read the record for a derived client claim',
				['exception' => $failure, 'claim' => $derived['claim']]
			);
			return null;
		}

		$rows = array_values(array_filter($rows, static fn (mixed $row): bool => is_array($row) === true));
		if (count($rows) !== 1) {
			// None, or two records claim the same client: guessing would show one client another's rows.
			$this->logger->info(
				'Portaliq derives no client claim: '.count($rows).' records carry the client',
				['claim' => $derived['claim'], 'schema' => $derived['schema']]
			);
			return null;
		}

		return self::idOf(row: $rows[0]);
	}//end recordId()

	/**
	 * A row's own id, or null.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return string|null
	 */
	private static function idOf(array $row): ?string {
		$self = (array)($row['@self'] ?? []);
		foreach ([($row['uuid'] ?? null), ($row['id'] ?? null), ($self['uuid'] ?? null), ($self['id'] ?? null)] as $candidate) {
			if ((is_string($candidate) === true || is_int($candidate) === true) && (string)$candidate !== '') {
				return (string)$candidate;
			}
		}

		return null;
	}//end idOf()
}//end class
