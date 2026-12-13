<?php

/**
 * Portaliq ClientLinkConfig
 *
 * A portal's `clientLink`: where the operator keeps the contact persons of
 * its clients, which field holds the address and which the client, and in
 * which app's claim namespace the client claims land. A malformed or partial
 * declaration is no declaration.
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

/**
 * The validated `clientLink` of a portal.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */
final class ClientLinkConfig {

	/**
	 * An app id, register, schema or field name.
	 */
	private const NAME = '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/';

	/**
	 * Constructor.
	 *
	 * @param string $app           The claim namespace.
	 * @param string $register      The register of contacts and clients.
	 * @param string $contactSchema The schema of a contact person.
	 * @param string $emailField    The contact's address field.
	 * @param string $clientField   The contact's client field.
	 * @param string $clientSchema  The schema of a client, or '' to leave the name out.
	 * @param string $nameField     The client's name field.
	 */
	public function __construct(
		public readonly string $app,
		public readonly string $register,
		public readonly string $contactSchema,
		public readonly string $emailField,
		public readonly string $clientField,
		public readonly string $clientSchema,
		public readonly string $nameField,
	) {
	}//end __construct()

	/**
	 * The portal's client link, or null when it declares none or a bad one.
	 *
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return self|null
	 */
	public static function fromPortal(array $portal): ?self {
		$link = ($portal['clientLink'] ?? null);
		if (is_array($link) === false) {
			return null;
		}

		$required = [];
		foreach (['app', 'register', 'contactSchema', 'emailField', 'clientField'] as $key) {
			$value = self::name(value: ($link[$key] ?? null));
			if ($value === null) {
				return null;
			}

			$required[$key] = $value;
		}

		return new self(
			app: $required['app'],
			register: $required['register'],
			contactSchema: $required['contactSchema'],
			emailField: $required['emailField'],
			clientField: $required['clientField'],
			clientSchema: (self::name(value: ($link['clientSchema'] ?? null)) ?? ''),
			nameField: (self::name(value: ($link['nameField'] ?? null)) ?? 'name')
		);
	}//end fromPortal()

	/**
	 * A well-formed name, or null.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return string|null
	 */
	private static function name(mixed $value): ?string {
		if (is_string($value) === false || preg_match(self::NAME, $value) !== 1) {
			return null;
		}

		return $value;
	}//end name()
}//end class
