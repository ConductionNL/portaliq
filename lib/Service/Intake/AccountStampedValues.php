<?php

/**
 * Portaliq AccountStampedValues
 *
 * Values a form binding stamps on its destination from the signed-in account.
 *
 * @category Service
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
 * @spec openspec/changes/archive/2026-12-03-binding-stamps-values-from-the-account/specs/portal-intake-form/spec.md
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Intake;

/**
 * Reads `destination.fromAccount` of a binding against the signed-in account.
 *
 * `fromAccount` maps a destination property to a dotted path in the account
 * row, for instance `{"kvkNummer": "claims.portaliq.kvkNumber"}`. The value
 * is read on the server at submit time and written as a fixed value, so the
 * visitor cannot change it: a business can only file for its own registration.
 * A path the account does not hold stamps nothing.
 *
 * @spec openspec/changes/archive/2026-12-03-binding-stamps-values-from-the-account/specs/portal-intake-form/spec.md
 */
final class AccountStampedValues {

	/**
	 * The values to stamp, by destination property.
	 *
	 * @param array<string, mixed> $fromAccount The binding's `destination.fromAccount`.
	 * @param array<string, mixed> $account     The signed-in account row.
	 *
	 * @return array<string, mixed>
	 */
	public function values(array $fromAccount, array $account): array {
		$values = [];
		foreach ($fromAccount as $property => $path) {
			if (is_string($path) === false || trim($path) === '' || (string)$property === '') {
				continue;
			}

			$value = $this->read(row: $account, path: trim($path));
			if ($value !== null && $value !== '') {
				$values[(string)$property] = $value;
			}
		}

		return $values;
	}//end values()

	/**
	 * The binding with the account's values added to its destination's fixed values.
	 *
	 * @param array<string, mixed>      $binding The binding.
	 * @param array<string, mixed>|null $account The signed-in account, or null.
	 *
	 * @return array<string, mixed>
	 */
	public function stamped(array $binding, ?array $account): array {
		$fromAccount = ($binding['destination']['fromAccount'] ?? null);
		if ($account === null || is_array($fromAccount) === false || $fromAccount === []) {
			return $binding;
		}

		$values = $this->values(fromAccount: $fromAccount, account: $account);
		if ($values === []) {
			return $binding;
		}

		$fixed = ($binding['destination']['fixed'] ?? []);
		if (is_array($fixed) === false) {
			$fixed = [];
		}

		$binding['destination']['fixed'] = array_merge($fixed, $values);

		return $binding;
	}//end stamped()

	/**
	 * The value at a dotted path, decoding a JSON-encoded object on the way.
	 *
	 * @param array<string, mixed> $row  The account row.
	 * @param string               $path The dotted path.
	 *
	 * @return mixed
	 */
	private function read(array $row, string $path): mixed {
		$value = $row;
		foreach (explode('.', $path) as $key) {
			if (is_string($value) === true) {
				$value = json_decode($value, true);
			}

			if (is_array($value) === false || array_key_exists($key, $value) === false) {
				return null;
			}

			$value = $value[$key];
		}

		if (is_scalar($value) === false) {
			return null;
		}

		return $value;
	}//end read()
}//end class
