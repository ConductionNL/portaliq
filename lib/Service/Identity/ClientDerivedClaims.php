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
	 * The derived claims per app namespace, for an account whose link claims
	 * are already written: each the record's id, or null when there is no
	 * client, no single record carries it or the read fails, so a claim never
	 * outlives the link it came from.
	 *
	 * @param ClientLinkConfig     $config  The portal's client link.
	 * @param array<string, mixed> $account The account, its link claims written.
	 *
	 * @return array<int, array{app: string, values: array<string, string|null>}>
	 *
	 * @spec openspec/changes/client-link-derived-claims/specs/client-organisation-users/spec.md
	 */
	public function valuesFor(ClientLinkConfig $config, array $account): array {
		$scope  = self::scopeOf(config: $config, account: $account);
		$values = [];
		foreach ($config->derivedClaims as $derived) {
			// The link's own claims are written by the link; a derived entry never overwrites one.
			if ($derived['app'] === $config->app && in_array($derived['claim'], ClientContactLink::CLAIMS, true) === true) {
				continue;
			}

			$values[$derived['app']][$derived['claim']] = $this->recordId(derived: $derived, scope: $scope);
		}

		return self::namespaces(values: $values);
	}//end valuesFor()

	/**
	 * The linked client and the organisation to read in.
	 *
	 * @param ClientLinkConfig     $config  The portal's client link.
	 * @param array<string, mixed> $account The account, its link claims written.
	 *
	 * @return array{client: string, organisation: string}
	 */
	private static function scopeOf(ClientLinkConfig $config, array $account): array {
		$claims = (array)(((array)($account['claims'] ?? []))[$config->app] ?? []);

		return [
			'client'       => (string)($claims['clientId'] ?? ''),
			'organisation' => (string)($account['organisation'] ?? ''),
		];
	}//end scopeOf()

	/**
	 * The values per app as a list of namespaces.
	 *
	 * @param array<string, array<string, string|null>> $values The values per app.
	 *
	 * @return array<int, array{app: string, values: array<string, string|null>}>
	 */
	private static function namespaces(array $values): array {
		$namespaces = [];
		foreach ($values as $app => $claims) {
			$namespaces[] = ['app' => (string)$app, 'values' => $claims];
		}

		return $namespaces;
	}//end namespaces()

	/**
	 * The id of the single record whose field holds the client, or null.
	 *
	 * @param array<string, string>                        $derived The entry.
	 * @param array{client: string, organisation: string} $scope   The client and the organisation.
	 *
	 * @return string|null
	 */
	private function recordId(array $derived, array $scope): ?string {
		if ($scope['client'] === '') {
			return null;
		}

		$rows = $this->rowsCarrying(derived: $derived, scope: $scope);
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
	 * The records whose field holds the client (at most two), or [] when the read fails.
	 *
	 * @param array<string, string>                        $derived The entry.
	 * @param array{client: string, organisation: string} $scope   The client and the organisation.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function rowsCarrying(array $derived, array $scope): array {
		try {
			$rows = $this->reader->readCollection(register: $derived['register'], schema: $derived['schema'], scopeField: $derived['field'],
				subjectRef: $scope['client'], organisation: $scope['organisation'], limit: 2);
		} catch (Throwable $failure) {
			$this->logger->warning('Portaliq could not read a derived client claim', ['exception' => $failure, 'claim' => $derived['claim']]);
			return [];
		}

		return array_values(array_filter($rows, static fn (mixed $row): bool => is_array($row) === true));
	}//end rowsCarrying()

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
