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
 * into, so a path reads `residentMenu.onlyDeclared`; a list is one setting,
 * and so is an object keyed by free text (tokens by CSS variable, page heads
 * by route, the texts of one language). Only what the declaration names is
 * ever read or written: a field the shipped file does not declare is never
 * touched. The portal's own words (`texts`) merge per language: the shipped
 * words win and words only the stored portal has stay.
 *
 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
 */
final class ExampleSiteShippedSettings {
	/**
	 * A field name a dotted path can follow into.
	 */
	private const SETTING_NAME = '/^[A-Za-z][A-Za-z0-9_-]*$/';

	/**
	 * The setting whose languages merge rather than replace.
	 */
	private const MERGED = 'texts';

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
	 * The declared settings whose stored value differs from the shipped one:
	 * taking the shipped value would change what is stored.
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
			$path = (string) $path;
			$now  = $this->located(row: $stored, path: $path)['value'];
			if ($this->same(left: $this->takenValue(path: $path, shipped: $value, stored: $now), right: $now) === false) {
				$paths[] = $path;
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

			$value = $this->takenValue(path: $path, shipped: $shipped['value'], stored: $this->located(row: $outcome['row'], path: $path)['value']);
			$outcome['row']       = $this->taken(row: $outcome['row'], setting: ['path' => $path, 'value' => $value]);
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
			if ($this->followed(path: $path, value: $value) === true) {
				$flat += $this->flattened(node: $value, prefix: $path . '.');
				continue;
			}

			$flat[$path] = $value;
		}

		return $flat;
	}//end flattened()

	/**
	 * Every declared setting, as dotted paths in declaration order.
	 *
	 * @return array<int, string>
	 *
	 * @spec openspec/changes/example-site-reload-portal-settings/specs/example-site/spec.md#requirement-a-reload-names-and-on-request-applies-the-portals-own-settings
	 */
	public function paths(): array {
		return array_map('strval', array_keys($this->flattened(node: $this->shipped, prefix: '')));
	}//end paths()

	/**
	 * Whether a value is an object a path follows into: not a list, not empty,
	 * keyed only by field names, and not the words of one language.
	 *
	 * @param string $path  The value's path.
	 * @param mixed  $value The value.
	 *
	 * @return bool
	 */
	private function followed(string $path, mixed $value): bool {
		if (is_array($value) === false || $value === [] || array_is_list($value) === true
			|| str_starts_with($path, self::MERGED . '.') === true
		) {
			return false;
		}

		foreach (array_keys($value) as $field) {
			if (preg_match(self::SETTING_NAME, (string) $field) !== 1) {
				return false;
			}
		}

		return true;
	}//end followed()

	/**
	 * The value a path takes: the shipped one, or for the portal's own words
	 * the stored words with the shipped ones laid over them per language.
	 *
	 * @param string $path    The dotted path.
	 * @param mixed  $shipped The shipped value.
	 * @param mixed  $stored  The stored value.
	 *
	 * @return mixed
	 */
	private function takenValue(string $path, mixed $shipped, mixed $stored): mixed {
		if (is_array($shipped) === false || is_array($stored) === false) {
			return $shipped;
		}

		if ($path === self::MERGED) {
			foreach ($shipped as $language => $words) {
				$shipped[$language] = $this->takenValue(path: self::MERGED . '.' . $language, shipped: $words, stored: ($stored[$language] ?? null));
			}

			return array_replace($stored, $shipped);
		}

		if (str_starts_with($path, self::MERGED . '.') === true && substr_count($path, '.') === 1) {
			return array_replace($stored, $shipped);
		}

		return $shipped;
	}//end takenValue()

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
