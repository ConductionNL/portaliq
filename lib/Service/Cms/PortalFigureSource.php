<?php

/**
 * Portaliq Portal Figure Source
 *
 * Where a key figure reads its value: an app's collection, optionally one
 * field folded by an aggregate, and an optional `where.in` filter. Anything
 * outside that shape is dropped.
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
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a figure's source to a fixed shape.
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */
class PortalFigureSource {

	/**
	 * At most this many values in a figure's `where.in`.
	 */
	private const MAX_WHERE_VALUES = 20;

	/**
	 * How a field figure folds the rows: `mean` averages a number field,
	 * `sum` adds it up, `soonest` takes the earliest date still to come.
	 */
	private const AGGREGATES = ['mean', 'sum', 'soonest'];

	/**
	 * How a field figure writes its value: `bytes` as kB, MB, GB or TB.
	 */
	private const FORMATS = ['bytes'];

	/**
	 * The most decimals a `mean` or `sum` figure shows.
	 */
	private const MAX_DECIMALS = 3;

	/**
	 * The longest prefix ('€ ') or suffix ('%') around a `mean` or `sum` figure, in characters.
	 */
	private const SUFFIX_LENGTH = 8;

	/**
	 * Constructor.
	 *
	 * @param PortalOverviewFigures $figures The figures block, which shapes identifiers and text.
	 */
	public function __construct(
		private readonly PortalOverviewFigures $figures,
	) {
	}//end __construct()

	/**
	 * A figure's source, `{app, collection, field?, aggregate?, decimals?,
	 * suffix?, format?, where?}`, or null without app or collection.
	 * `aggregate` (mean, soonest) and `format` (bytes) only stand beside a
	 * field.
	 *
	 * @param mixed $source The figure's `source`.
	 *
	 * @return array<string, mixed>|null The source.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 */
	public function project(mixed $source): ?array {
		if (is_array($source) === false) {
			return null;
		}

		$target = $this->target(source: $source);
		if ($target === []) {
			return null;
		}

		$out = [...$target, ...$this->fieldPart(source: $source), 'where' => $this->where(source: $source)];
		if ($out['where'] === []) {
			unset($out['where']);
		}

		return $out;
	}//end project()

	/**
	 * A source's app and collection, or [] when either is missing.
	 *
	 * @param array<mixed> $source The figure's `source`.
	 *
	 * @return array<string, string>
	 */
	private function target(array $source): array {
		$app        = $this->figures->identifier(value: ($source['app'] ?? ''));
		$collection = $this->figures->identifier(value: ($source['collection'] ?? ''));

		if ($app === '' || $collection === '') {
			return [];
		}

		return ['app' => $app, 'collection' => $collection];
	}//end target()

	/**
	 * A source's field, with its fold and format, or [] without a field.
	 *
	 * @param array<mixed> $source The figure's `source`.
	 *
	 * @return array<string, mixed> The field part.
	 */
	private function fieldPart(array $source): array {
		$field = $this->figures->identifier(value: ($source['field'] ?? ''));
		if ($field === '') {
			return [];
		}

		$out    = ['field' => $field, ...$this->aggregate(source: $source)];
		$format = $this->figures->identifier(value: ($source['format'] ?? ''));
		if (in_array($format, self::FORMATS, true) === true) {
			$out['format'] = $format;
		}

		return $out;
	}//end fieldPart()

	/**
	 * A source's `where`, `{field, in: [...]}`, or [] when it is not one.
	 *
	 * @param array<mixed> $source The figure's `source`.
	 *
	 * @return array<string, mixed> The filter.
	 */
	private function where(array $source): array {
		$where = ($source['where'] ?? null);
		if (is_array($where) === false || is_array(($where['in'] ?? null)) === false) {
			return [];
		}

		$field  = $this->figures->identifier(value: ($where['field'] ?? ''));
		$values = $this->whereValues(values: $where['in']);
		if ($field === '' || $values === []) {
			return [];
		}

		return ['field' => $field, 'in' => $values];
	}//end where()

	/**
	 * A `where`'s `in` values as non-empty texts, capped at the most a filter takes.
	 *
	 * @param array<mixed> $values The `in` values.
	 *
	 * @return list<string> The values.
	 */
	private function whereValues(array $values): array {
		$texts = array_map(fn (mixed $value): string => $this->figures->text(value: $value), $values);
		$texts = array_values(array_filter($texts, static fn (string $value): bool => $value !== ''));

		return array_slice($texts, 0, self::MAX_WHERE_VALUES);
	}//end whereValues()

	/**
	 * A field figure's fold: `{aggregate, decimals?, prefix?, suffix?}`, or
	 * [] when it names none the portal knows. `decimals`, `prefix` and
	 * `suffix` only go with a number fold (`mean`, `sum`).
	 *
	 * @param array<mixed> $source The figure's `source`.
	 *
	 * @return array<string, mixed> The fold.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 */
	private function aggregate(array $source): array {
		$aggregate = $this->figures->identifier(value: ($source['aggregate'] ?? ''));
		if (in_array($aggregate, self::AGGREGATES, true) === false) {
			return [];
		}

		$out = ['aggregate' => $aggregate];
		if ($aggregate === 'soonest') {
			return $out;
		}

		$decimals = ($source['decimals'] ?? null);
		if (is_int($decimals) === true) {
			$out['decimals'] = max(0, min(self::MAX_DECIMALS, $decimals));
		}

		return [...$out, ...$this->affixes(source: $source)];
	}//end aggregate()

	/**
	 * A number fold's `prefix` and `suffix`, each only when it is a text,
	 * with the spacing as authored ('€ ' keeps its space before the number).
	 *
	 * @param array<mixed> $source The figure's `source`.
	 *
	 * @return array<string, string> The affixes.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 */
	private function affixes(array $source): array {
		$out = [];
		foreach (['prefix', 'suffix'] as $key) {
			$value = ($source[$key] ?? '');
			if ($this->figures->text(value: $value) !== '') {
				$out[$key] = mb_substr((string)$value, 0, self::SUFFIX_LENGTH);
			}
		}

		return $out;
	}//end affixes()
}//end class
