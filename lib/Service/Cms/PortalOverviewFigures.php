<?php

/**
 * Portaliq Portal Overview Figures
 *
 * The key figures of a `figures` block in a portal-declared overview, held to
 * a fixed shape: each a label, a calm empty value, a note and a state (each
 * optionally per language), an optional `href` (a path in the site the figure
 * opens) and an optional source, the collection of an app
 * it reads: a count, a filtered count (`where`) or one field of the first
 * row. A figure without a label is left out; a source without app or
 * collection is dropped, so the figure shows its empty value. Also holds the
 * text and identifier rules the overview's blocks share.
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
 * Holds a figures block's figures to a fixed shape.
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
 */
class PortalOverviewFigures {

	/**
	 * At most this many figures in one figures block.
	 */
	public const MAX_FIGURES = 6;

	/**
	 * At most this many values in a figure's `where.in`.
	 */
	private const MAX_WHERE_VALUES = 20;

	/**
	 * The longest text, in characters.
	 */
	private const TEXT_LENGTH = 120;

	/**
	 * The longest path a figure may open, in characters.
	 */
	private const PATH_LENGTH = 200;

	/**
	 * The longest identifier (app, collection, field, key), in characters.
	 */
	private const ID_LENGTH = 64;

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
	 * A figures block's figures, well formed: a figure without a label is
	 * left out.
	 *
	 * @param mixed $figures The block's `figures`.
	 *
	 * @return array<int, array<string, mixed>> The figures.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 */
	public function project(mixed $figures): array {
		if (is_array($figures) === false || array_is_list($figures) === false) {
			return [];
		}

		$out = [];
		foreach ($figures as $figure) {
			if (is_array($figure) === false) {
				continue;
			}

			$label = $this->wording(entry: $figure, field: 'label');
			if ($label === []) {
				continue;
			}

			$one = [
				...$this->keyed(figure: $figure),
				...$label,
				...$this->wordings(figure: $figure),
			];

			$rules = (new PortalFigureStateRules())->project(rules: ($figure['stateRules'] ?? null));
			if ($rules !== []) {
				$one['stateRules'] = $rules;
			}

			$source = $this->source(source: ($figure['source'] ?? null));
			if ($source !== null) {
				$one['source'] = $source;
			}

			$href = $this->path(value: ($figure['href'] ?? null));
			if ($href !== '') {
				$one['href'] = $href;
			}

			$out[] = [...$one, ...(new PortalFigureMeasures())->project(figures: $this, figure: $figure)];
			if (count($out) >= self::MAX_FIGURES) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * A path in the site a figure opens: one `/` then the path, with no
	 * whitespace, control character or backslash, so `javascript:` and
	 * `https://elsewhere.example` and `//elsewhere.example` are all dropped.
	 *
	 * @param mixed $value The figure's `href`.
	 *
	 * @return string The path, or '' when it is not a path in the site.
	 *
	 * @spec openspec/changes/figure-link/specs/site-mijn-omgeving/spec.md#requirement-a-key-figure-may-open-the-page-it-summarises
	 */
	private function path(mixed $value): string {
		if (is_string($value) === false || strlen($value) > self::PATH_LENGTH) {
			return '';
		}

		if (preg_match(pattern: '~^/(?!/)[^\s\\\\\x00-\x1f\x7f]*$~D', subject: $value) !== 1) {
			return '';
		}

		return $value;
	}//end path()

	/**
	 * A figure's `key`, when it has a valid one.
	 *
	 * @param array<string, mixed> $figure The figure.
	 *
	 * @return array<string, string> `['key' => ...]`, or an empty array.
	 */
	private function keyed(array $figure): array {
		$key = $this->identifier(value: ($figure['key'] ?? ''));
		if ($key === '') {
			return [];
		}

		return ['key' => $key];
	}//end keyed()

	/**
	 * A figure's wordings besides its label, per language.
	 *
	 * @param array<string, mixed> $figure The figure.
	 *
	 * @return array<string, string> The wordings.
	 */
	private function wordings(array $figure): array {
		return [
			...$this->wording(entry: $figure, field: 'empty', plural: 'empties'),
			...$this->wording(entry: $figure, field: 'note'),
			...$this->wording(entry: $figure, field: 'emptyNote'),
			...$this->wording(entry: $figure, field: 'noteFrom'),
			...$this->wording(entry: $figure, field: 'noteCounted'),
			...$this->wording(entry: $figure, field: 'state'),
		];
	}//end wordings()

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
	public function source(mixed $source): ?array {
		if (is_array($source) === false) {
			return null;
		}

		$app        = $this->identifier(value: ($source['app'] ?? ''));
		$collection = $this->identifier(value: ($source['collection'] ?? ''));
		if ($app === '' || $collection === '') {
			return null;
		}

		$out   = ['app' => $app, 'collection' => $collection, ...$this->fieldPart(source: $source)];
		$where = $this->where(source: $source);
		if ($where !== []) {
			$out['where'] = $where;
		}

		return $out;
	}//end source()

	/**
	 * A source's field, with its fold and format, or [] without a field.
	 *
	 * @param array<mixed> $source The figure's `source`.
	 *
	 * @return array<string, mixed> The field part.
	 */
	private function fieldPart(array $source): array {
		$field = $this->identifier(value: ($source['field'] ?? ''));
		if ($field === '') {
			return [];
		}

		$out    = ['field' => $field, ...$this->aggregate(source: $source)];
		$format = $this->identifier(value: ($source['format'] ?? ''));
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

		$field  = $this->identifier(value: ($where['field'] ?? ''));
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
		$texts = array_map(fn (mixed $value): string => $this->text(value: $value), $values);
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
		$aggregate = $this->identifier(value: ($source['aggregate'] ?? ''));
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
			if ($this->text(value: $value) !== '') {
				$out[$key] = mb_substr((string)$value, 0, self::SUFFIX_LENGTH);
			}
		}

		return $out;
	}//end affixes()

	/**
	 * A text and its wording per language: `{<field>, <field>s}`, the plural
	 * key mapping a language code to a text. [] when neither is given.
	 *
	 * @param array<mixed> $entry  The entry.
	 * @param string       $field  The text's key.
	 * @param string|null  $plural The key of the wording per language (default `<field>s`).
	 *
	 * @return array<string, mixed> The wording.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 */
	public function wording(array $entry, string $field, ?string $plural=null): array {
		$plural = ($plural ?? $field.'s');
		$out    = [];
		$text   = $this->text(value: ($entry[$field] ?? ''));
		if ($text !== '') {
			$out[$field] = $text;
		}

		$per = ($entry[$plural] ?? null);
		if (is_array($per) === false) {
			return $out;
		}

		$languages = [];
		foreach ($per as $locale => $value) {
			$value = $this->text(value: $value);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $value !== '') {
				$languages[$locale] = $value;
			}
		}

		if ($languages !== []) {
			$out[$plural] = $languages;
		}

		return $out;
	}//end wording()

	/**
	 * An identifier: letters, digits, dot, dash or underscore, else ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The identifier.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 */
	public function identifier(mixed $value): string {
		if (is_string($value) === false || preg_match('/^[A-Za-z0-9._-]{1,'.self::ID_LENGTH.'}$/', $value) !== 1) {
			return '';
		}

		return $value;
	}//end identifier()

	/**
	 * A scalar as trimmed text of at most TEXT_LENGTH characters, else ''.
	 *
	 * @param mixed $value The value.
	 *
	 * @return string The text.
	 */
	private function text(mixed $value): string {
		if (is_scalar($value) === false || is_bool($value) === true) {
			return '';
		}

		return mb_substr(trim((string)$value), 0, self::TEXT_LENGTH);
	}//end text()

	/**
	 * A figures block with its projected figures, or null when none is left.
	 *
	 * @param array<string, mixed> $one   The block so far.
	 * @param array<mixed>         $block The declared block.
	 *
	 * @return array<string, mixed>|null The block.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 * @spec openspec/changes/figure-state-first/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-may-open-each-figure-with-its-state
	 */
	public function onBlock(array $one, array $block): ?array {
		$one['figures'] = $this->project(figures: ($block['figures'] ?? null));
		if ($one['figures'] === []) {
			return null;
		}

		// Each figure opens with its state and keeps its label for screen readers only (board commonground/PtStart).
		if (($block['stateFirst'] ?? false) === true) {
			$one['stateFirst'] = true;
		}

		return $one;
	}//end onBlock()
}//end class
