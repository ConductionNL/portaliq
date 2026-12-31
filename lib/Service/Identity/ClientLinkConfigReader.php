<?php

/**
 * Portaliq ClientLinkConfigReader
 *
 * Reads a portal's `clientLink` into a {@see ClientLinkConfig}. A malformed
 * or partial declaration is no declaration.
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
 * Reads the `clientLink` of a portal.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */
class ClientLinkConfigReader {

	/**
	 * An app id, register, schema or field name.
	 */
	private const NAME = '/^[A-Za-z][A-Za-z0-9_-]{0,63}$/';

	/**
	 * The portal's client link, or null when it declares none or a bad one.
	 *
	 * @param array<string, mixed> $portal The portal.
	 *
	 * @return ClientLinkConfig|null
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
	 */
	public function read(array $portal): ?ClientLinkConfig {
		$link = ($portal['clientLink'] ?? null);
		if (is_array($link) === false) {
			return null;
		}

		$required = [];
		foreach (['app', 'register', 'contactSchema', 'emailField', 'clientField'] as $key) {
			$value = $this->name(value: ($link[$key] ?? null));
			if ($value === null) {
				return null;
			}

			$required[$key] = $value;
		}

		return $this->config(required: $required, link: $link);
	}//end read()

	/**
	 * The config from the required names and the link's optional ones.
	 *
	 * @param array<string, string> $required The required names, validated.
	 * @param array<mixed>          $link     The declared client link.
	 *
	 * @return ClientLinkConfig
	 */
	private function config(array $required, array $link): ClientLinkConfig {
		return new ClientLinkConfig(
			app: $required['app'],
			register: $required['register'],
			contactSchema: $required['contactSchema'],
			emailField: $required['emailField'],
			clientField: $required['clientField'],
			clientSchema: ($this->name(value: ($link['clientSchema'] ?? null)) ?? ''),
			nameField: ($this->name(value: ($link['nameField'] ?? null)) ?? 'name'),
			sinceField: ($this->name(value: ($link['sinceField'] ?? null)) ?? ''),
			derivedClaims: $this->derivedClaims(declared: ($link['derivedClaims'] ?? null))
		);
	}//end config()

	/**
	 * The well-formed derived claims; an entry with a missing or malformed name,
	 * or a claim the link itself writes, is left out.
	 *
	 * @param mixed $declared The declared `derivedClaims`.
	 *
	 * @return array<int, array{app: string, claim: string, register: string, schema: string, field: string}>
	 *
	 * @spec openspec/changes/client-link-derived-claims/specs/client-organisation-users/spec.md
	 */
	private function derivedClaims(mixed $declared): array {
		if (is_array($declared) === false) {
			return [];
		}

		$claims = [];
		foreach ($declared as $entry) {
			$claim = $this->derivedClaim(entry: $entry);
			if ($claim !== null) {
				$claims[] = $claim;
			}
		}

		return $claims;
	}//end derivedClaims()

	/**
	 * One derived claim, or null when it is malformed.
	 *
	 * @param mixed $entry The declared entry.
	 *
	 * @return array{app: string, claim: string, register: string, schema: string, field: string}|null
	 */
	private function derivedClaim(mixed $entry): ?array {
		if (is_array($entry) === false) {
			return null;
		}

		$claim = [];
		foreach (['app', 'claim', 'register', 'schema', 'field'] as $key) {
			$value = $this->name(value: ($entry[$key] ?? null));
			if ($value === null) {
				return null;
			}

			$claim[$key] = $value;
		}

		return $claim;
	}//end derivedClaim()

	/**
	 * A well-formed name, or null.
	 *
	 * @param mixed $value The declared value.
	 *
	 * @return string|null
	 */
	private function name(mixed $value): ?string {
		if (is_string($value) === false || preg_match(self::NAME, $value) !== 1) {
			return null;
		}

		return $value;
	}//end name()
}//end class
