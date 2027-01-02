<?php

/**
 * A collection key that holds a short list of entries, each cleaned on its own.
 *
 * SPDX-FileCopyrightText: 2027 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
 *
 * @author    Conduction Development Team <info@conduction.nl>
 * @copyright 2027 Conduction B.V.
 * @license   EUPL-1.2 https://joinup.ec.europa.eu/collection/eupl/eupl-text-eupl-12
 *
 * @link https://conduction.nl
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-its-table-with-sums
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

use Closure;

/**
 * Cleans one list-valued key of a collection declaration.
 *
 * The key is dropped when it is not a list or nothing in its first entries survives; the
 * entries are cleaned one by one against the collection's projected fields.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-its-table-with-sums
 */
class BoundedListKey {

	/**
	 * The collection with its `$key` list cleaned, or without the key when nothing is left.
	 *
	 * @param array<string, mixed> $collection The collection as declared.
	 * @param string               $key         The key that holds the list.
	 * @param int                  $max         How many entries are read; the rest are ignored.
	 * @param Closure(mixed, mixed): array<string, mixed> $entry Cleans one entry against the projected fields; empty drops it.
	 *
	 * @return array<string, mixed> The collection.
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-its-table-with-sums
	 */
	public function keep(array $collection, string $key, int $max, Closure $entry): array {
		if (array_key_exists($key, $collection) === false) {
			return $collection;
		}

		$declared = $collection[$key];
		unset($collection[$key]);
		if (is_array($declared) === false || array_is_list($declared) === false) {
			return $collection;
		}

		$projected = ($collection['fields'] ?? null);
		$kept      = [];
		foreach (array_slice($declared, 0, $max) as $item) {
			$clean = $entry($item, $projected);
			if ($clean !== []) {
				$kept[] = $clean;
			}
		}

		if ($kept !== []) {
			$collection[$key] = $kept;
		}

		return $collection;
	}//end keep()
}//end class
