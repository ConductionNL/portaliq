<?php

/**
 * Portaliq Example Site Fingerprint
 *
 * What an object of an example site held when the install wrote it.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\ExampleSite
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
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

/**
 * What an object of an example site held when the install wrote it, so a
 * reload can tell an object nobody changed from one staff edited.
 *
 * A fingerprint names the fields the install wrote and a hash of their
 * values; a stored row matches it when those fields still hold those values,
 * whatever else the row gained since.
 *
 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
 */
final class ExampleSiteFingerprint {
	/**
	 * The fingerprint of what was written.
	 *
	 * @param array<string, mixed> $written The data as written.
	 *
	 * @return array{fields: list<string>, hash: string}
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function fingerprintOf(array $written): array {
		$fields = array_keys($written);
		sort($fields);

		return ['fields' => $fields, 'hash' => $this->hash(values: $this->only(row: $written, fields: $fields))];
	}//end fingerprintOf()

	/**
	 * Whether a stored row still holds what its fingerprint recorded.
	 *
	 * @param array<string, mixed> $stored      The stored row.
	 * @param array<string, mixed> $fingerprint A fingerprint from of().
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	public function matches(array $stored, array $fingerprint): bool {
		$fields = array_values(array_filter((array) ($fingerprint['fields'] ?? []), 'is_string'));
		$hash   = $fingerprint['hash'] ?? null;
		if (is_string($hash) === false || $hash === '') {
			return false;
		}

		return hash_equals($hash, $this->hash(values: $this->only(row: $stored, fields: $fields)));
	}//end matches()

	/**
	 * The named fields of a row; a missing field counts as null.
	 *
	 * @param array<string, mixed> $row    The row.
	 * @param list<string>         $fields The fields.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	private function only(array $row, array $fields): array {
		$only = [];
		foreach ($fields as $field) {
			$only[$field] = ($row[$field] ?? null);
		}

		return $only;
	}//end only()

	/**
	 * A hash of values that does not depend on the order of object keys.
	 *
	 * @param array<string, mixed> $values The values.
	 *
	 * @return string
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 */
	private function hash(array $values): string {
		return sha1((string) json_encode($this->canonical(value: $values)));
	}//end hash()

	/**
	 * A value with the keys of every associative array sorted, so two values
	 * that differ only in key order compare the same.
	 *
	 * @param mixed $value The value.
	 *
	 * @return mixed
	 *
	 * @spec openspec/changes/example-site-reload/specs/example-site/spec.md#requirement-an-administrator-reloads-a-shipped-site-without-losing-edits
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function canonical(mixed $value): mixed {
		if (is_array($value) === false) {
			return $value;
		}

		$value = array_map(fn (mixed $item): mixed => $this->canonical(value: $item), $value);
		if (array_is_list($value) === false) {
			ksort($value);
		}

		return $value;
	}//end canonical()
}//end class
