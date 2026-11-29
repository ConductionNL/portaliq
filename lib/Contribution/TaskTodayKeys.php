<?php

/**
 * Portaliq Task Today Keys (a-task-on-its-own-weekdays)
 *
 * A tasks block's `today: {weekdays, doneDates}`: a row is a task only on
 * the weekdays its `weekdays` field lists, and only until its `doneDates`
 * field lists today. The site decides per row on the visitor's own day; the
 * normaliser keeps the key only when both name a field the collection
 * projects, so a block that declares nothing renders as before.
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
 * @spec openspec/changes/a-task-on-its-own-weekdays/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */

declare(strict_types=1);

namespace OCA\Portaliq\Contribution;

/**
 * Keeps a tasks block's `today` key when it fits its collection.
 *
 * @spec openspec/changes/a-task-on-its-own-weekdays/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
 */
class TaskTodayKeys {

	/**
	 * A plain field name, as the other block keys take it.
	 */
	private const FIELD_NAME = '/^[A-Za-z_][A-Za-z0-9_]*$/';

	/**
	 * The block's `today` key, or [] when it does not fit.
	 *
	 * @param mixed                $declared   The declared `today` value.
	 * @param array<string, mixed> $collection The block's collection, with its looked-up fields.
	 *
	 * @return array<string, array{weekdays: string, doneDates: string}>
	 *
	 * @spec openspec/changes/a-task-on-its-own-weekdays/specs/portal-contribution-contract/spec.md#requirement-a-task-may-hold-only-on-its-own-weekdays-until-it-is-done-for-the-day
	 */
	public function keys(mixed $declared, array $collection): array {
		if (is_array($declared) === false) {
			return [];
		}

		$weekdays  = $this->field(value: ($declared['weekdays'] ?? null), collection: $collection);
		$doneDates = $this->field(value: ($declared['doneDates'] ?? null), collection: $collection);
		if ($weekdays === null || $doneDates === null) {
			return [];
		}

		return ['today' => ['weekdays' => $weekdays, 'doneDates' => $doneDates]];
	}//end keys()

	/**
	 * A field name the collection projects, or null.
	 *
	 * @param mixed                $value      The declared name.
	 * @param array<string, mixed> $collection The collection.
	 *
	 * @return string|null
	 */
	private function field(mixed $value, array $collection): ?string {
		if (is_string($value) === false || preg_match(self::FIELD_NAME, $value) !== 1) {
			return null;
		}

		if ((new CollectionProjection())->projects(collection: $collection, field: $value) === false) {
			return null;
		}

		return $value;
	}//end field()
}//end class
