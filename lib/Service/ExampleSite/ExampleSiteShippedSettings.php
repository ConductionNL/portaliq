<?php

/**
 * Portaliq Example Site Shipped Settings
 *
 * A shipped declaration read setting by setting, by dotted path.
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
 * A shipped declaration read setting by setting. A nested object is followed
 * into, so a path reads `residentMenu.onlyDeclared`; a list is one setting.
 * Only what the declaration names is ever read or written: a field the
 * shipped file does not declare is never touched.
 *
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
 */
final class ExampleSiteShippedSettings {
	/**
	 * Constructor.
	 *
	 * @param array<string, mixed>   $shipped     The declaration.
	 * @param ExampleSiteFingerprint $fingerprint Compares values regardless of key order.
	 *
	 * @return void
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function __construct(
		private readonly array $shipped,
		private readonly ExampleSiteFingerprint $fingerprint,
	) {
	}//end __construct()

	/**
	 * The declared settings whose stored value differs from the shipped one.
	 *
	 * @param array<string, mixed> $stored The stored object.
	 *
	 * @return array<int, string> Dotted paths, in declaration order.
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function differing(array $stored): array {
		$paths = [];
		foreach ($this->flattened(node: $this->shipped, prefix: '') as $path => $value) {
			if ($this->same(left: $value, right: $this->located(row: $stored, path: $path)['value']) === false) {
				$paths[] = (string) $path;
			}
		}

		return $paths;
	}//end differing()

	/**
	 * The stored object with the shipped value taken for each declared path;
	 * a path the declaration does not name is skipped.
	 *
	 * @param array<string, mixed> $stored The stored object.
	 * @param array<int, string>   $paths  Dotted paths.
	 *
	 * @return array{row: array<string, mixed>, applied: array<int, string>, skipped: array<int, string>}
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function applied(array $stored, array $paths): array {
		$outcome = ['row' => $stored, 'applied' => [], 'skipped' => []];
		foreach ($paths as $path) {
			$shipped = $this->located(row: $this->shipped, path: $path);
			if ($shipped['found'] === false) {
				$outcome['skipped'][] = $path;
				continue;
			}

			$outcome['row']       = $this->taken(row: $outcome['row'], setting: ['path' => $path, 'value' => $shipped['value']]);
			$outcome['applied'][] = $path;
		}

		return $outcome;
	}//end applied()

	/**
	 * Every declared setting by path; objects are followed into, lists are one setting.
	 *
	 * @param array<string, mixed> $node   An object of the declaration.
	 * @param string               $prefix The path so far.
	 *
	 * @return array<string, mixed>
	 */
	private function flattened(array $node, string $prefix): array {
		$flat = [];
		foreach ($node as $field => $value) {
			$path = $prefix . (string) $field;
			if (is_array($value) === true && $value !== [] && array_is_list($value) === false) {
				$flat += $this->flattened(node: $value, prefix: $path . '.');
				continue;
			}

			$flat[$path] = $value;
		}

		return $flat;
	}//end flattened()

	/**
	 * The value at a dotted path, and whether the row has it.
	 *
	 * @param array<string, mixed> $row  A row.
	 * @param string               $path A dotted path.
	 *
	 * @return array{found: bool, value: mixed}
	 */
	private function located(array $row, string $path): array {
		$node = $row;
		foreach (explode('.', $path) as $field) {
			if (is_array($node) === false || array_key_exists($field, $node) === false) {
				return ['found' => false, 'value' => null];
			}

			$node = $node[$field];
		}

		return ['found' => true, 'value' => $node];
	}//end located()

	/**
	 * A row with one value set at a dotted path; a step that is no object becomes one.
	 *
	 * @param array<string, mixed>              $row     The row.
	 * @param array{path: string, value: mixed} $setting The path and the value.
	 *
	 * @return array<string, mixed>
	 */
	private function taken(array $row, array $setting): array {
		$node = &$row;
		foreach (explode('.', $setting['path']) as $field) {
			if (is_array($node) === false) {
				$node = [];
			}

			$node = &$node[$field];
		}

		$node = $setting['value'];
		unset($node);

		return $row;
	}//end taken()

	/**
	 * Whether two values are the same, regardless of key order in objects.
	 *
	 * @param mixed $left  One value.
	 * @param mixed $right The other.
	 *
	 * @return bool
	 */
	private function same(mixed $left, mixed $right): bool {
		return json_encode($this->fingerprint->canonical(value: $left)) === json_encode($this->fingerprint->canonical(value: $right));
	}//end same()
}//end class
