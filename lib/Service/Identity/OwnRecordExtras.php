<?php

/**
 * Portaliq Own Record Extras
 *
 * What My details adds to a resident's own BRP record when they read it
 * themselves (board frankendesk/PtMyData): their current partner and
 * children as OpenRegister's family lookup minimises them (name, relation,
 * birth year; never a BSN, a full birth date or an address), and the contact
 * details of their own portal account (e-mail address, message language).
 * An employee filling a form in for a resident (forBsn) never gets these.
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
 * @spec openspec/specs/registered-details/spec.md#requirement-a-residents-own-record-may-be-drawn-as-the-record-page-req-ird-007
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

use Psr\Container\ContainerInterface;
use Throwable;

/**
 * The family and contact parts of a resident's own details.
 *
 * @spec openspec/specs/registered-details/spec.md#requirement-a-residents-own-record-may-be-drawn-as-the-record-page-req-ird-007
 */
class OwnRecordExtras {

	/**
	 * OpenRegister's person lookup (integration-brp-haalcentraal).
	 */
	private const PERSON_PROVIDER = 'OCA\\OpenRegister\\Service\\Integration\\Providers\\BrpPersonProvider';

	/**
	 * The relations My details lists.
	 */
	private const RELATIONS = ['partner', 'child'];

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface $container Resolves OpenRegister's person provider when installed.
	 */
	public function __construct(
		private readonly ContainerInterface $container,
	) {
	}//end __construct()

	/**
	 * The resident's current partner and living children, each as name,
	 * relation (`partner` or `child`) and birth year; [] when the source has
	 * none or cannot answer.
	 *
	 * @param string $bsn The resident's own BSN, from their account.
	 *
	 * @return array<int, array{name: string, relation: string, birthYear: int|null}>
	 *
	 * @spec openspec/specs/registered-details/spec.md#requirement-a-residents-own-record-may-be-drawn-as-the-record-page-req-ird-007
	 */
	public function family(string $bsn): array {
		try {
			$provider = $this->container->get(self::PERSON_PROVIDER);
			if (is_object($provider) === false || method_exists($provider, 'lookupFamily') === false) {
				return [];
			}

			$answer = (array)$provider->lookupFamily($bsn, self::RELATIONS, false);
		} catch (Throwable $failure) {
			return [];
		}

		if (($answer['unavailable'] ?? false) === true) {
			return [];
		}

		$family = [];
		foreach ((array)($answer['results'] ?? []) as $row) {
			$member = self::member(row: $row);
			if ($member !== null) {
				$family[] = $member;
			}
		}

		return $family;
	}//end family()

	/**
	 * One relation of the provider's answer: its name, relation and birth year;
	 * null for a row without a name.
	 *
	 * @param mixed $row One row of the provider's results.
	 *
	 * @return array{name: string, relation: string, birthYear: int|null}|null
	 */
	private static function member(mixed $row): ?array {
		if (is_array($row) === false || trim((string)($row['name'] ?? '')) === '') {
			return null;
		}

		$year = null;
		if (is_int($row['birthYear'] ?? null) === true) {
			$year = $row['birthYear'];
		}

		return [
			'name'      => trim((string)$row['name']),
			'relation'  => (string)($row['relation'] ?? ''),
			'birthYear' => $year,
		];
	}//end member()

	/**
	 * The contact details of the resident's own account: the e-mail address
	 * and telephone number the portal writes to (the preferred confirmed
	 * contact address of each kind, else the account's own e-mail address)
	 * and the language of its messages.
	 *
	 * @param array<string, mixed> $account The caller's own portal account.
	 *
	 * @return array{email: string, phone: string, language: string}
	 *
	 * @spec openspec/specs/registered-details/spec.md#requirement-a-residents-own-record-may-be-drawn-as-the-record-page-req-ird-007
	 */
	public function contact(array $account): array {
		$email = $this->addressOf(account: $account, kind: 'email');
		if ($email === '') {
			$email = trim((string)($account['email'] ?? ($account['signInAddress'] ?? '')));
		}

		return [
			'email'    => $email,
			'phone'    => $this->addressOf(account: $account, kind: 'phone'),
			'language' => trim((string)($account['messageLanguage'] ?? '')),
		];
	}//end contact()

	/**
	 * The account's contact address of one kind: the preferred one, else the
	 * first confirmed one, else ''.
	 *
	 * @param array<string, mixed> $account The portal account.
	 * @param string               $kind    `email` or `phone`.
	 *
	 * @return string
	 */
	private function addressOf(array $account, string $kind): string {
		$found = '';
		foreach ((array)($account['contactAddresses'] ?? []) as $address) {
			if (is_array($address) === false || ($address['kind'] ?? '') !== $kind || ($address['confirmed'] ?? false) !== true) {
				continue;
			}

			$value = trim((string)($address['value'] ?? ''));
			if (($address['preferred'] ?? false) === true && $value !== '') {
				return $value;
			}

			if ($found === '') {
				$found = $value;
			}
		}

		return $found;
	}//end addressOf()
}//end class
