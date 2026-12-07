<?php

/**
 * Portaliq BRP Person Record (data-lookups-and-checks-in-forms)
 *
 * One person as OpenRegister's BrpPersonProvider answers for a BSN, and the
 * street and house number of where that person lives. The family list and
 * the line FormFamilyMembers draws above it both read through here.
 *
 * @category Intake
 * @package  OCA\Portaliq\Service\Intake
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
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Reads one person from the BRP and says where they live.
 *
 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
 */
class BrpPersonRecord {
	/**
	 * OpenRegister's person lookup.
	 */
	private const PERSON_PROVIDER = 'OCA\\OpenRegister\\Service\\Integration\\Providers\\BrpPersonProvider';

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Resolves the BRP provider.
	 * @param LoggerInterface    $logger    Logs a lookup that failed.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
		private readonly LoggerInterface $logger,
	) {
	}//end __construct()

	/**
	 * OpenRegister's person lookup, or null when it is not there.
	 *
	 * @return object|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	public function provider(): ?object {
		try {
			$provider = $this->container->get(self::PERSON_PROVIDER);
		} catch (\Throwable $failure) {
			$provider = null;
		}

		if (is_object($provider) === false) {
			$this->logger->warning('Portaliq: family members cannot be read', ['cause' => 'provider_missing']);

			return null;
		}

		return $provider;
	}//end provider()

	/**
	 * The BRP record of a BSN, or null when the register cannot be asked or
	 * holds nobody for it.
	 *
	 * @param string $bsn The BSN, already checked.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	public function ofBsn(string $bsn): ?array {
		$provider = $this->provider();
		if ($provider === null) {
			return null;
		}

		try {
			$answer = (array)$provider->lookupByBsn($bsn);
		} catch (\Throwable $failure) {
			$this->logger->warning('Portaliq: family members cannot be read', ['cause' => 'upstream_service_down']);

			return null;
		}

		if (($answer['unavailable'] ?? false) === true || is_array($answer['results'][0] ?? null) === false) {
			$this->logger->warning('Portaliq: family members cannot be read', ['cause' => (string)($answer['cause'] ?? 'unavailable')]);

			return null;
		}

		return $this->personWithBsn(rows: (array)$answer['results'], bsn: $bsn);
	}//end ofBsn()

	/**
	 * The row of the asked BSN. A source may answer more than the one person
	 * asked for (a mock register answers every person it holds), so the row
	 * must carry that BSN; another person's record is never taken for the
	 * resident's. A lone row without any BSN is the answer itself.
	 *
	 * @param array<int|string, mixed> $rows The lookup's results.
	 * @param string                   $bsn  The BSN asked for.
	 *
	 * @return array<string, mixed>|null
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	private function personWithBsn(array $rows, string $bsn): ?array {
		foreach ($rows as $row) {
			if (is_array($row) === true && (string)($row['burgerservicenummer'] ?? '') === $bsn) {
				return $row;
			}
		}

		$only = array_values($rows);
		if (count($only) === 1 && is_array($only[0]) === true && isset($only[0]['burgerservicenummer']) === false) {
			return $only[0];
		}

		return null;
	}//end personWithBsn()

	/**
	 * Where a person lives as one line, street and house number with its
	 * letter or addition ("Lindelaan 14", "Kerkstraat 3a", "Dorpsweg 7-2");
	 * '' when the record holds no street or no number.
	 *
	 * @param array<string, mixed> $person A BRP person.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/archive/2026-12-02-data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	public function streetAndNumber(array $person): string {
		// Haal Centraal BRP 2 nests the address in `verblijfadres`; BRP 1 and
		// the mock register put `straat` and `huisnummer` on `verblijfplaats`.
		$place   = (array)($person['verblijfplaats'] ?? []);
		$address = (array)($place['verblijfadres'] ?? $place);
		$street  = trim((string)($address['officieleStraatnaam'] ?? $address['straat'] ?? $address['korteStraatnaam'] ?? ''));
		$number  = trim((string)($address['huisnummer'] ?? ''));
		if ($street === '' || $number === '') {
			return '';
		}

		$suffix = trim((string)($address['huisletter'] ?? '') . (string)($address['huisnummertoevoeging'] ?? ''));
		if ($suffix !== '' && ctype_alpha($suffix) === false) {
			$suffix = '-' . $suffix;
		}

		return $street . ' ' . $number . $suffix;
	}//end streetAndNumber()
}//end class
