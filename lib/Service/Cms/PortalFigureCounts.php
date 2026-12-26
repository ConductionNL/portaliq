<?php

/**
 * Portaliq Portal Figure Counts
 *
 * How many of a key figure's own rows hold one of some values in a field,
 * such as the open tickets that wait on the client (board commonground/PtStart
 * "4 open tickets, 1 wacht op jou"). Each count is set under its name `as`,
 * which a figure's `noteCounted` names as `{as}`. Same shape as a page head's
 * `counts`.
 *
 * @category Service
 * @package  OCA\Portaliq\Service\Cms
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
 * @spec openspec/changes/figure-subset-counts/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-note-may-name-counts-of-its-own-rows
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a figure's `counts` to a fixed shape.
 *
 * @spec openspec/changes/figure-subset-counts/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-note-may-name-counts-of-its-own-rows
 */
class PortalFigureCounts {

	/**
	 * At most this many counts per figure.
	 */
	public const MAX_COUNTS = 3;

	/**
	 * At most this many values per count.
	 */
	private const MAX_VALUES = 10;

	/**
	 * The longest value, in characters.
	 */
	private const VALUE_LENGTH = 64;

	/**
	 * A figure's counts as `['counts' => [{field, values, as}, ...]]`, or []
	 * when none is whole. A count needs a field, a name and at least one value.
	 *
	 * @param PortalOverviewFigures $figures The figures block, which checks identifiers.
	 * @param array<string, mixed>  $figure  The declared figure.
	 *
	 * @return array<string, mixed> The counts.
	 *
	 * @spec openspec/changes/figure-subset-counts/specs/site-mijn-omgeving/spec.md#requirement-a-figure-s-note-may-name-counts-of-its-own-rows
	 */
	public function project(PortalOverviewFigures $figures, array $figure): array {
		$given = ($figure['counts'] ?? null);
		if (is_array($given) === false || array_is_list($given) === false) {
			return [];
		}

		$out = array_slice($this->whole(figures: $figures, given: $given), 0, self::MAX_COUNTS);
		if ($out === []) {
			return [];
		}

		return ['counts' => $out];
	}//end project()

	/**
	 * The whole counts of a list, in order.
	 *
	 * @param PortalOverviewFigures $figures The figures block, which checks identifiers.
	 * @param list<mixed>           $given   The declared counts.
	 *
	 * @return list<array{field: string, values: list<string>, as: string}> The counts.
	 */
	private function whole(PortalOverviewFigures $figures, array $given): array {
		$out = [];
		foreach ($given as $count) {
			$one = $this->count(figures: $figures, count: $count);
			if ($one !== null) {
				$out[] = $one;
			}
		}

		return $out;
	}//end whole()

	/**
	 * One count, or null when it is not whole.
	 *
	 * @param PortalOverviewFigures $figures The figures block, which checks identifiers.
	 * @param mixed                 $count   The declared count.
	 *
	 * @return array{field: string, values: list<string>, as: string}|null The count.
	 */
	private function count(PortalOverviewFigures $figures, mixed $count): ?array {
		if (is_array($count) === false) {
			return null;
		}

		$field  = $figures->identifier(value: ($count['field'] ?? ''));
		$name   = $figures->identifier(value: ($count['as'] ?? ''));
		$values = $this->values(given: ($count['values'] ?? null));
		if ($field === '' || $name === '' || $values === []) {
			return null;
		}

		return ['field' => $field, 'values' => $values, 'as' => $name];
	}//end count()

	/**
	 * A count's values as non-empty texts, at most MAX_VALUES.
	 *
	 * @param mixed $given The declared values.
	 *
	 * @return list<string> The values.
	 */
	private function values(mixed $given): array {
		if (is_array($given) === false) {
			return [];
		}

		$texts = [];
		foreach ($given as $value) {
			if (is_string($value) === true && trim($value) !== '') {
				$texts[] = mb_substr(trim($value), 0, self::VALUE_LENGTH);
			}
		}

		return array_slice($texts, 0, self::MAX_VALUES);
	}//end values()
}//end class
