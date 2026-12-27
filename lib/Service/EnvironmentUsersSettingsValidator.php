<?php

/**
 * Portaliq Environment Users Settings Validator
 *
 * Says which of the sent environment users settings are not acceptable: a broker
 * address that is not http(s), a timeout outside 1 to 60 seconds, a token that is
 * not text, or an environment or organisation name with characters a config key
 * should not carry.
 *
 * @category Service
 * @package  OCA\Portaliq\Service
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
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service;

/**
 * Validates the environment users settings before they are stored.
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
 */
class EnvironmentUsersSettingsValidator {
	/**
	 * What an environment or organisation name may look like.
	 */
	private const NAME_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,127}$/';

	/**
	 * The fields whose sent value is not acceptable.
	 *
	 * @param array<string, mixed> $data The fields to change.
	 *
	 * @return list<string>
	 *
	 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#requirement-environment-users-are-read-only-with-the-environments-consent-req-cou-011
	 */
	public function refusedFields(array $data): array {
		$errors = [];
		foreach (['brokerUrl', 'timeout', 'token', 'environments', 'clients'] as $field) {
			if (array_key_exists($field, $data) === true && $this->validField(field: $field, value: $data[$field]) === false) {
				$errors[] = $field;
			}
		}

		return $errors;
	}//end refusedFields()

	/**
	 * Whether one sent field holds an acceptable value.
	 *
	 * @param string $field The field's name.
	 * @param mixed  $value The sent value.
	 *
	 * @return bool
	 */
	private function validField(string $field, mixed $value): bool {
		return match ($field) {
			'brokerUrl' => $this->validUrl(value: $value),
			'timeout' => $this->validTimeout(value: $value),
			'environments' => $this->validRows(rows: $value, kind: 'consent'),
			'clients' => $this->validRows(rows: $value, kind: 'client'),
			default => is_string($value),
		};
	}//end validField()

	/**
	 * An empty address, or an absolute http(s) address with a host.
	 *
	 * @param mixed $value The sent address.
	 *
	 * @return bool
	 */
	private function validUrl(mixed $value): bool {
		if (is_string($value) === false) {
			return false;
		}

		$value = trim($value);
		if ($value === '') {
			return true;
		}

		$scheme = parse_url($value, PHP_URL_SCHEME);
		$host   = parse_url($value, PHP_URL_HOST);

		return in_array($scheme, ['http', 'https'], true) === true && is_string($host) === true && $host !== '';
	}//end validUrl()

	/**
	 * A whole number of seconds from 1 to the maximum.
	 *
	 * @param mixed $value The sent timeout.
	 *
	 * @return bool
	 */
	private function validTimeout(mixed $value): bool {
		if (is_int($value) === false && (is_string($value) === false || ctype_digit($value) === false)) {
			return false;
		}

		$seconds = (int) $value;

		return $seconds >= 1 && $seconds <= EnvironmentUsersSettings::MAX_TIMEOUT;
	}//end validTimeout()

	/**
	 * A list of rows that each pass the check.
	 *
	 * @param mixed  $rows The sent rows.
	 * @param string $kind `consent` for environment rows, `client` for client rows.
	 *
	 * @return bool
	 */
	private function validRows(mixed $rows, string $kind): bool {
		if (is_array($rows) === false) {
			return false;
		}

		foreach ($rows as $row) {
			if (is_array($row) === false) {
				return false;
			}

			$valid = $this->validClientRow(row: $row);
			if ($kind === 'consent') {
				$valid = $this->validConsentRow(row: $row);
			}

			if ($valid === false) {
				return false;
			}
		}

		return true;
	}//end validRows()

	/**
	 * A consent row: a valid environment name and a boolean.
	 *
	 * @param array<mixed> $row The row.
	 *
	 * @return bool
	 */
	private function validConsentRow(array $row): bool {
		return $this->validName(value: ($row['environment'] ?? null)) === true && is_bool($row['consent'] ?? null) === true;
	}//end validConsentRow()

	/**
	 * A client row: a valid organisation name, and a valid environment name or an empty string.
	 *
	 * @param array<mixed> $row The row.
	 *
	 * @return bool
	 */
	private function validClientRow(array $row): bool {
		$environment = ($row['environment'] ?? null);
		if ($this->validName(value: ($row['organisation'] ?? null)) === false || is_string($environment) === false) {
			return false;
		}

		return trim($environment) === '' || $this->validName(value: trim($environment)) === true;
	}//end validClientRow()

	/**
	 * A name of letters, digits, dots, dashes and underscores that starts with a letter or digit.
	 *
	 * @param mixed $value The sent name.
	 *
	 * @return bool
	 */
	private function validName(mixed $value): bool {
		return is_string($value) === true && preg_match(self::NAME_PATTERN, $value) === 1;
	}//end validName()
}//end class
