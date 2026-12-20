<?php

/**
 * Portaliq Example Site Setting Paths
 *
 * Which declared settings of an object differ from what is stored, by dotted path.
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
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\ExampleSite;

/**
 * Compares a shipped declaration with a stored object field by field. A
 * nested object is followed into, so a path reads `residentMenu.onlyDeclared`;
 * a list is compared whole. Only what the declaration names is ever read or
 * written: a field the shipped file does not declare is never touched.
 *
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
 */
final class ExampleSiteSettingPaths {
	/**
	 * The declared paths whose stored value differs from the shipped one.
	 *
	 * @param array<string, mixed> $shipped The declaration.
	 * @param array<string, mixed> $stored  The stored object.
	 * @param string               $prefix  The path so far.
	 *
	 * @return array<int, string> The dotted paths, in declaration order.
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function differing(array $shipped, array $stored, string $prefix=''): array {
		$paths = [];
		foreach ($shipped as $field => $value) {
			$path = $prefix . (string) $field;
			$held = ($stored[$field] ?? null);
			if ($this->isObject(value: $value) === true && $this->isObject(value: $held) === true) {
				$paths = array_merge($paths, $this->differing(shipped: $value, stored: $held, prefix: $path . '.'));
				continue;
			}

			if ($this->same(left: $value, right: $held) === false) {
				$paths[] = $path;
			}
		}

		return $paths;
	}//end differing()

	/**
	 * Whether the declaration names this path.
	 *
	 * @param array<string, mixed> $shipped The declaration.
	 * @param string               $path    A dotted path.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function declares(array $shipped, string $path): bool {
		$node = $shipped;
		foreach (explode('.', $path) as $field) {
			if (is_array($node) === false || array_key_exists($field, $node) === false) {
				return false;
			}

			$node = $node[$field];
		}

		return true;
	}//end declares()

	/**
	 * The stored object with the shipped value at one declared path.
	 *
	 * @param array<string, mixed> $stored  The stored object.
	 * @param array<string, mixed> $shipped The declaration; the caller checked it declares the path.
	 * @param string               $path    A dotted path.
	 *
	 * @return array<string, mixed> The object with that one value taken.
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function taken(array $stored, array $shipped, string $path): array {
		$fields = explode('.', $path);
		$field  = array_shift($fields);
		if ($fields === []) {
			$stored[$field] = $shipped[$field];
			return $stored;
		}

		$held = ($stored[$field] ?? []);
		if (is_array($held) === false) {
			$held = [];
		}

		$stored[$field] = $this->taken(stored: $held, shipped: $shipped[$field], path: implode('.', $fields));

		return $stored;
	}//end taken()

	/**
	 * Whether a value is an object (a keyed array), not a list or a scalar.
	 *
	 * @param mixed $value The value.
	 *
	 * @return bool
	 */
	private function isObject(mixed $value): bool {
		return is_array($value) === true && $value !== [] && array_is_list($value) === false;
	}//end isObject()

	/**
	 * Whether two values are the same, regardless of key order in objects.
	 *
	 * @param mixed $left  One value.
	 * @param mixed $right The other.
	 *
	 * @return bool
	 */
	private function same(mixed $left, mixed $right): bool {
		return json_encode($this->canonical(value: $left)) === json_encode($this->canonical(value: $right));
	}//end same()

	/**
	 * A value with the keys of every object sorted.
	 *
	 * @param mixed $value The value.
	 *
	 * @return mixed
	 */
	private function canonical(mixed $value): mixed {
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
