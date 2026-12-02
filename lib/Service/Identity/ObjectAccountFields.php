<?php

/**
 * Portaliq ObjectAccountFields
 *
 * What an account for a register object reads off that object: its name and
 * the claims that tie the account to it. Nothing here knows which register
 * the object lives in.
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
 * @spec openspec/changes/account-for-a-register-object/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

/**
 * Reads an object's name and the account's claims off a register object.
 *
 * @spec openspec/changes/account-for-a-register-object/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */
class ObjectAccountFields {
	/**
	 * The fields an object's name is read from, in order, when the caller names none.
	 */
	public const NAME_FIELDS = ['tradeName', 'naam', 'name', 'title', 'displayName'];

	/**
	 * The object's name: the named field, else the first filled name field.
	 *
	 * @param array<string, mixed> $object    The object.
	 * @param string               $nameField The field the caller names, or ''.
	 *
	 * @return string The name, or ''.
	 *
	 * @spec openspec/changes/account-for-a-register-object/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	public function objectName(array $object, string $nameField = ''): string {
		$fields = self::NAME_FIELDS;
		if ($nameField !== '') {
			$fields = [$nameField];
		}

		foreach ($fields as $field) {
			$value = $this->readPath(object: $object, path: $field);
			if (is_string($value) === true && trim($value) !== '') {
				return mb_substr(trim($value), 0, 200);
			}
		}

		return '';
	}//end objectName()

	/**
	 * The claims that tie the account to its object.
	 *
	 * @param array<string, mixed> $ask    The ask (`claimFields`).
	 * @param array<string, mixed> $object The object.
	 * @param string               $name   The object's name.
	 *
	 * @return array<string, string> Claim name to value.
	 *
	 * @spec openspec/changes/account-for-a-register-object/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	public function claims(array $ask, array $object, string $name): array {
		$claims = [
			'organisationName' => $name,
			'objectRegister'   => $this->text(ask: $ask, key: 'register'),
			'objectSchema'     => $this->text(ask: $ask, key: 'schema'),
			'objectId'         => (string)($object['id'] ?? $object['uuid'] ?? $this->text(ask: $ask, key: 'objectId')),
		];

		$mapped = $ask['claimFields'] ?? [];
		if (is_array($mapped) === false) {
			return $claims;
		}

		foreach ($mapped as $claimName => $path) {
			if (is_string($claimName) === false || $claimName === '' || is_string($path) === false) {
				continue;
			}

			$value = $this->readPath(object: $object, path: $path);
			if (is_scalar($value) === true && (string)$value !== '') {
				$claims[$claimName] = (string)$value;
			}
		}

		return $claims;
	}//end claims()

	/**
	 * Read a dotted path from an object.
	 *
	 * @param array<string, mixed> $object The object.
	 * @param string               $path   The path (`address.place`).
	 *
	 * @return mixed The value, or null.
	 */
	private function readPath(array $object, string $path): mixed {
		$value = $object;
		foreach (explode('.', $path) as $part) {
			if (is_array($value) === false || array_key_exists($part, $value) === false) {
				return null;
			}

			$value = $value[$part];
		}

		return $value;
	}//end readPath()

	/**
	 * A trimmed string value of the ask.
	 *
	 * @param array<string, mixed> $ask The ask.
	 * @param string               $key The key.
	 *
	 * @return string The value, or ''.
	 */
	private function text(array $ask, string $key): string {
		$value = $ask[$key] ?? '';
		if (is_string($value) === false) {
			return '';
		}

		return trim($value);
	}//end text()
}//end class
