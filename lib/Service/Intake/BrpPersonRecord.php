<?php

/**
 * Portaliq BRP Person Record (data-lookups-and-checks-in-forms)
 *
 * One person as OpenRegister's BrpPersonProvider answers for a BSN, and the
 * street and house number of where that person lives. The family list and
 * the line FormulierGezinsleden draws above it both read through here.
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
 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t08
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * Reads one person from the BRP and says where they live.
 *
 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t08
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
	 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	public function provider(): ?object {
		try {
			$provider = $this->container->get(self::PERSON_PROVIDER);
		} catch (Throwable $failure) {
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
	 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	public function ofBsn(string $bsn): ?array {
		$provider = $this->provider();
		if ($provider === null) {
			return null;
		}

		try {
			$answer = (array)$provider->lookupByBsn($bsn);
		} catch (Throwable $failure) {
			$this->logger->warning('Portaliq: family members cannot be read', ['cause' => 'upstream_service_down']);

			return null;
		}

		if (($answer['unavailable'] ?? false) === true || is_array($answer['results'][0] ?? null) === false) {
			$this->logger->warning('Portaliq: family members cannot be read', ['cause' => (string)($answer['cause'] ?? 'unavailable')]);

			return null;
		}

		return $answer['results'][0];
	}//end ofBsn()

	/**
	 * Where a person lives as one line, street and house number with its
	 * letter or addition ("Lindelaan 14", "Kerkstraat 3a", "Dorpsweg 7-2");
	 * '' when the record holds no street or no number.
	 *
	 * @param array<string, mixed> $person A BRP person.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/data-lookups-and-checks-in-forms/tasks.md#t08
	 */
	public function streetAndNumber(array $person): string {
		$address = (array)(($person['verblijfplaats'] ?? [])['verblijfadres'] ?? []);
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
