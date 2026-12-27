<?php

/**
 * Portaliq ObjectPathText
 *
 * Reads text off a nested array by dotted path: one value, or every item of a
 * list (`officers.*.name`) filtered on its fields and joined. Nothing here
 * knows what the array describes.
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
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-object-accounts-claims-can-be-composed-req-pis-obj-004
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Identity;

/**
 * Reads values and list text off a nested array by dotted path.
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-object-accounts-claims-can-be-composed-req-pis-obj-004
 */
class ObjectPathText {
	/**
	 * The values a list path reads, filtered and joined.
	 *
	 * @param array<string, mixed> $object The object.
	 * @param string               $path   The path, its list marked with `*` (`officers.*.name`).
	 * @param array<string, mixed> $where  Fields an item must equal to count.
	 * @param string               $join   What goes between the values.
	 *
	 * @return string The text, or ''.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-object-accounts-claims-can-be-composed-req-pis-obj-004
	 */
	public function listText(array $object, string $path, array $where, string $join): string {
		$parts = explode('.*', $path, 2);
		$list  = $this->readPath(object: $object, path: $parts[0]);
		$rest  = ltrim(($parts[1] ?? ''), '.');
		if (is_array($list) === false) {
			return '';
		}

		$values = [];
		foreach ($list as $item) {
			if ($this->matches(item: $item, where: $where) === false) {
				continue;
			}

			$value = $item;
			if ($rest !== '' && is_array($item) === true) {
				$value = $this->readPath(object: $item, path: $rest);
			} else if ($rest !== '') {
				$value = null;
			}

			$text = $this->scalarText(value: $value);
			if ($text !== '') {
				$values[] = $text;
			}
		}

		return implode($join, $values);
	}//end listText()

	/**
	 * Whether a list item has every field `where` names, with that value.
	 *
	 * @param mixed                $item  The item.
	 * @param array<string, mixed> $where The fields and values.
	 *
	 * @return bool True when it matches, or when `where` is empty.
	 */
	private function matches(mixed $item, array $where): bool {
		if ($where === []) {
			return true;
		}

		if (is_array($item) === false) {
			return false;
		}

		foreach ($where as $key => $expected) {
			if (is_string($key) === false || (string)($item[$key] ?? '') !== (string)$expected) {
				return false;
			}
		}

		return true;
	}//end matches()

	/**
	 * A scalar as trimmed text, anything else as ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-object-accounts-claims-can-be-composed-req-pis-obj-004
	 */
	public function scalarText(mixed $value): string {
		if (is_scalar($value) === false) {
			return '';
		}

		return trim((string)$value);
	}//end scalarText()

	/**
	 * Read a dotted path from an object.
	 *
	 * @param array<string, mixed> $object The object.
	 * @param string               $path   The path (`address.place`).
	 *
	 * @return mixed The value, or null.
	 *
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-object-accounts-claims-can-be-composed-req-pis-obj-004
	 */
	public function readPath(array $object, string $path): mixed {
		$value = $object;
		foreach (explode('.', $path) as $part) {
			if (is_array($value) === false || array_key_exists($part, $value) === false) {
				return null;
			}

			$value = $value[$part];
		}

		return $value;
	}//end readPath()
}//end class
