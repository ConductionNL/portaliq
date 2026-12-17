<?php

/**
 * Portaliq ClientOwnCard
 *
 * The own card of a client's portal team member (client-organisation-users
 * REQ-COU-005): name and e-mail from the organisation's account, job and the
 * phone for outages from the contact person the operator keeps for the
 * client. Every field is read-only on the portal: name and e-mail change at
 * the organisation's account, job and phone at the operator, so the
 * operator's support sees the same phone (coordinator decision on Q4,
 * 16 Dec 2026). Which contact fields hold the job and the phone is portal
 * configuration (`clientLink.jobField`, `clientLink.phoneField`).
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

/**
 * Builds the read-only own card from the account and its contact person.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
 */
final class ClientOwnCard {

	/**
	 * The field comes from the organisation's account.
	 */
	public const SOURCE_ORGANISATION = 'organisation';

	/**
	 * The field comes from the contact person the operator keeps.
	 */
	public const SOURCE_CONTACT = 'contact';

	/**
	 * A configured field name: a plain identifier.
	 */
	private const NAME = '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/';

	/**
	 * The contact fields that hold the job and the outage phone, from the
	 * portal's `clientLink`, else `role` and `phone`.
	 *
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return array{job: string, outagePhone: string}
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
	 */
	public static function contactFields(array $portal): array {
		$link = ($portal['clientLink'] ?? []);
		if (is_array($link) === false) {
			$link = [];
		}

		return [
			'job'         => self::fieldName(value: ($link['jobField'] ?? null), fallback: 'role'),
			'outagePhone' => self::fieldName(value: ($link['phoneField'] ?? null), fallback: 'phone'),
		];
	}//end contactFields()

	/**
	 * The card: each field with its value, where it comes from and that it
	 * cannot be changed here. A missing contact leaves job and phone empty.
	 *
	 * @param array<string, mixed>                    $account The signed-in account.
	 * @param array{contact: array<string, mixed>|null, fields: array{job: string, outagePhone: string}} $source The contact person and its field names.
	 *
	 * @return array{fields: list<array{key: string, value: string, source: string, readOnly: true}>}
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
	 */
	public static function view(array $account, array $source): array {
		$contact = ($source['contact'] ?? null);
		if (is_array($contact) === false) {
			$contact = [];
		}

		return [
			'fields' => [
				self::field(key: 'name', value: ($account['displayName'] ?? '')),
				self::field(key: 'email', value: ($account['email'] ?? '')),
				self::field(key: 'job', value: ($contact[$source['fields']['job']] ?? '')),
				self::field(key: 'outagePhone', value: ($contact[$source['fields']['outagePhone']] ?? '')),
			],
		];
	}//end view()

	/**
	 * The contact id the account's client claims name, '' for none.
	 *
	 * @param array<string, mixed> $account The account.
	 * @param string               $app     The claim namespace of the client link.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-each-person-keeps-their-own-details-and-second-step-req-cou-005
	 */
	public static function contactIdOf(array $account, string $app): string {
		$claims = ($account['claims'][$app] ?? null);
		if (is_array($claims) === false) {
			return '';
		}

		$id = ($claims['contactId'] ?? '');
		if (is_string($id) === false) {
			return '';
		}

		return trim($id);
	}//end contactIdOf()

	/**
	 * One read-only field; name and e-mail come from the organisation, the rest from the contact.
	 *
	 * @param string $key   The field.
	 * @param mixed  $value Its value; anything but a string reads as empty.
	 *
	 * @return array{key: string, value: string, source: string, readOnly: true}
	 */
	private static function field(string $key, mixed $value): array {
		$source = self::SOURCE_CONTACT;
		if ($key === 'name' || $key === 'email') {
			$source = self::SOURCE_ORGANISATION;
		}

		if (is_string($value) === false) {
			$value = '';
		}

		return ['key' => $key, 'value' => trim($value), 'source' => $source, 'readOnly' => true];
	}//end field()

	/**
	 * A configured field name, or the fallback when it is not a plain identifier.
	 *
	 * @param mixed  $value    The configured name.
	 * @param string $fallback The default.
	 *
	 * @return string
	 */
	private static function fieldName(mixed $value, string $fallback): string {
		if (is_string($value) === false || preg_match(self::NAME, $value) !== 1) {
			return $fallback;
		}

		return $value;
	}//end fieldName()
}//end class
