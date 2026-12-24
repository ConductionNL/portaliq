<?php

/**
 * Portaliq ClientContactChoice
 *
 * Picks the contact a client account links through when its verified address
 * is on the contact persons of several clients: the one of the organisation
 * the person chose, else the first by client id (client-organisation-switch).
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
 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-links-through-the-organisation-they-chose-req-csw-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

/**
 * Chooses among the contacts that carry one verified address.
 *
 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-links-through-the-organisation-they-chose-req-csw-001
 */
final class ClientContactChoice {

	/**
	 * Constructor.
	 *
	 * @param string $clientField The contact field that names the client.
	 */
	public function __construct(
		private readonly string $clientField,
	) {
	}//end __construct()

	/**
	 * The contacts that name a client, one per client, ordered by client id.
	 *
	 * @param array<int, array<string, mixed>> $matches The contacts carrying the address.
	 *
	 * @return array<string, array<string, mixed>> Per client id its contact.
	 *
	 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-links-through-the-organisation-they-chose-req-csw-001
	 */
	public function linked(array $matches): array {
		$linked = [];
		foreach ($matches as $contact) {
			$client = $this->clientOf(contact: $contact);
			if ($client !== '' && isset($linked[$client]) === false) {
				$linked[$client] = $contact;
			}
		}

		ksort($linked, SORT_STRING);
		return $linked;
	}//end linked()

	/**
	 * The contact to link through: that of the first preferred client the
	 * person is still a contact of, else the first that names a client, else
	 * the first match (which then links no client).
	 *
	 * @param array<int, array<string, mixed>> $matches   The contacts carrying the address.
	 * @param array<int, string>               $preferred Client ids in order of preference: the chosen one, then the one read now.
	 *
	 * @return array<string, mixed>|null The contact, or null without matches.
	 *
	 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-links-through-the-organisation-they-chose-req-csw-001
	 */
	public function pick(array $matches, array $preferred): ?array {
		$linked = $this->linked(matches: $matches);
		foreach ($preferred as $client) {
			if ($client !== '' && isset($linked[$client]) === true) {
				return $linked[$client];
			}
		}

		return (array_values($linked)[0] ?? $matches[0] ?? null);
	}//end pick()

	/**
	 * The client id a contact names: a plain id, or an object with one; ''
	 * when it names none.
	 *
	 * @param array<string, mixed> $contact The contact.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/client-organisation-switch/specs/client-organisation-users/spec.md#requirement-a-person-at-several-clients-links-through-the-organisation-they-chose-req-csw-001
	 */
	public function clientOf(array $contact): string {
		return self::reference(value: ($contact[$this->clientField] ?? null));
	}//end clientOf()

	/**
	 * The id a relation field holds: a plain id, or an object with one.
	 *
	 * @param mixed $value The field value.
	 *
	 * @return string
	 */
	private static function reference(mixed $value): string {
		if (is_array($value) === true) {
			$value = ($value['id'] ?? $value['uuid'] ?? '');
		}

		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end reference()
}//end class
