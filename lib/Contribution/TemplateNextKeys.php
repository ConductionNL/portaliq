<?php

/**
 * Portaliq Template Next Keys
 *
 * A text block filled from the open record may say what comes next today
 * (board wilgenboom/Detail: "Om 13:15 uur heeft ze gym."): `next` names
 * another collection of the same contribution, the field that holds when an
 * item starts and the field that names it, narrowed to the record by its
 * `recordField` or to the record's groups by its `recordGroupsField`. The
 * site writes the first item that starts later today as `{nextTime}` and
 * `{nextTitle}`; nothing is stored.
 *
 * The key is kept only whole and well formed; anything else drops it, so
 * the sentence that names it is left out rather than wrong.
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
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Sanitises the `next` lookup of a text block filled from the record.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
 */
class TemplateNextKeys {
	/**
	 * The block's `next`, or [] when it is absent, malformed or not on a text block.
	 *
	 * @param array<string, mixed>             $block         The declared block.
	 * @param array<int, string>               $collectionIds The collections of this contribution.
	 * @param array<int, array<string, mixed>> $collections   The sanitised collections.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
	 */
	public function keys(array $block, array $collectionIds, array $collections): array {
		$next = ($block['next'] ?? null);
		if (is_string($block['template'] ?? null) === false || is_array($next) === false) {
			return [];
		}

		$collection = $this->declaredCollection(next: $next, collectionIds: $collectionIds);
		if ($collection === null) {
			return [];
		}

		$out = $this->fieldKeys(next: $next, projected: $this->projected(collections: $collections, id: $collection));
		if ($out === null) {
			return [];
		}

		// Narrowed to the open record, or to its groups; one of the two is needed.
		$narrowing = $this->narrowing(next: $next);
		if ($narrowing === []) {
			return [];
		}

		return ['next' => array_merge(['collection' => $collection], $out, $narrowing)];
	}//end keys()

	/**
	 * The collection `next` names, or null when it is not one of this contribution's.
	 *
	 * @param array<string, mixed> $next          The declared `next`.
	 * @param array<int, string>   $collectionIds The collections of this contribution.
	 *
	 * @return string|null
	 */
	private function declaredCollection(array $next, array $collectionIds): ?string {
		$collection = ($next['collection'] ?? null);
		if (is_string($collection) === false || in_array($collection, $collectionIds, true) === false) {
			return null;
		}

		return $collection;
	}//end declaredCollection()

	/**
	 * The start and title fields of `next`, or null when either is not a projected field.
	 *
	 * @param array<string, mixed> $next      The declared `next`.
	 * @param mixed                $projected The projected fields of the collection.
	 *
	 * @return array<string, mixed>|null
	 */
	private function fieldKeys(array $next, mixed $projected): ?array {
		$out = [];
		foreach (['startField', 'titleField'] as $key) {
			if ($this->isField(field: ($next[$key] ?? null), projected: $projected) === false) {
				return null;
			}

			$out[$key] = $next[$key];
		}

		return $out;
	}//end fieldKeys()

	/**
	 * The keys that narrow `next` to the open record or to its groups, [] when
	 * neither is a field name.
	 *
	 * @param array<string, mixed> $next The declared `next`.
	 *
	 * @return array<string, string>
	 *
	 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
	 */
	private function narrowing(array $next): array {
		$out = [];
		foreach (['recordField', 'recordGroupsField'] as $key) {
			if ($this->isField(field: ($next[$key] ?? null), projected: null) === true) {
				$out[$key] = $next[$key];
			}
		}

		return $out;
	}//end narrowing()

	/**
	 * Whether a value names a field the collection projects.
	 *
	 * @param mixed                   $field     The declared name.
	 * @param array<int, string>|null $projected The projected fields, null when the collection names none.
	 *
	 * @return bool
	 */
	private function isField(mixed $field, ?array $projected): bool {
		if (is_string($field) === false || preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $field) !== 1) {
			return false;
		}

		return $projected === null || in_array($field, $projected, true) === true;
	}//end isField()

	/**
	 * The projected fields of one collection, or null when it names none.
	 *
	 * @param array<int, array<string, mixed>> $collections The sanitised collections.
	 * @param string                           $id          The collection's id.
	 *
	 * @return array<int, string>|null
	 */
	private function projected(array $collections, string $id): ?array {
		foreach ($collections as $candidate) {
			if (($candidate['id'] ?? null) === $id && is_array($candidate['fields'] ?? null) === true) {
				return array_values(array_filter($candidate['fields'], 'is_string'));
			}
		}

		return null;
	}//end projected()
}//end class
