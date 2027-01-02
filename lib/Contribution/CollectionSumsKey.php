<?php

/**
 * Portaliq Collection Sums Key
 *
 * A collection MAY close its table with sums: each a label and the total of
 * one amount field over its rows, optionally only the rows whose field holds
 * one of a few values ("Betaald tot nu toe", board zuidwaard/PtInvoices).
 * Presentation only, and fail-closed: anything malformed is dropped.
 *
 * @category Contribution
 * @package  OCA\Portaliq\Contribution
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-its-table-with-sums
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a collection's well-formed `sums`, or nothing.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-its-table-with-sums
 */
class CollectionSumsKey {
	/**
	 * The manifest key on a collection.
	 */
	public const KEY = 'sums';

	/**
	 * The most sums kept (a `where` keeps CollectionDetailNotesKey's value bound).
	 */
	private const MAX_SUMS = 4;

	/**
	 * The longest label kept.
	 */
	private const MAX_LABEL_LENGTH = 200;

	/**
	 * Keep the well-formed sums: a non-empty label, a field the collection
	 * projects (any field, when it projects none) and, optionally, a `where`
	 * with such a field and a list of string values. The key goes when none
	 * is left.
	 *
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-close-its-table-with-sums
	 */
	public function normalise(array $collection): array {
		if (array_key_exists(self::KEY, $collection) === false) {
			return $collection;
		}

		$declared = $collection[self::KEY];
		unset($collection[self::KEY]);
		if (is_array($declared) === false || array_is_list($declared) === false) {
			return $collection;
		}

		$projected = ($collection['fields'] ?? null);
		$sums      = [];
		foreach (array_slice($declared, 0, self::MAX_SUMS) as $sum) {
			$entry = $this->sum(sum: $sum, projected: $projected);
			if ($entry !== []) {
				$sums[] = $entry;
			}
		}

		if ($sums !== []) {
			$collection[self::KEY] = $sums;
		}

		return $collection;
	}//end normalise()

	/**
	 * One well-formed sum, or [].
	 *
	 * @param mixed $sum       The declared sum.
	 * @param mixed $projected The collection's projected `fields`, or null.
	 *
	 * @return array<string, mixed>
	 */
	private function sum(mixed $sum, mixed $projected): array {
		if (is_array($sum) === false) {
			return [];
		}

		$label = ($sum['label'] ?? null);
		$field = ($sum['field'] ?? null);
		if ($this->isLabel(label: $label) === false
			|| (new CollectionDetailNotesKey())->isField(field: $field, projected: $projected) === false
		) {
			return [];
		}

		$entry = ['label' => trim($label), 'field' => $field];
		if (array_key_exists('where', $sum) === true) {
			$where = (new CollectionDetailNotesKey())->where(where: $sum['where'], projected: $projected);
			if ($where === []) {
				// A condition that does not hold would sum every row: drop the sum.
				return [];
			}

			$entry['where'] = $where;
		}

		return $entry;
	}//end sum()

	/**
	 * Whether a declared label is a non-empty string of at most the allowed length.
	 *
	 * @param mixed $label The declared label.
	 *
	 * @return bool
	 *
	 * @psalm-assert-if-true string $label
	 */
	private function isLabel(mixed $label): bool {
		return is_string($label) === true && trim($label) !== '' && mb_strlen($label) <= self::MAX_LABEL_LENGTH;
	}//end isLabel()
}//end class
