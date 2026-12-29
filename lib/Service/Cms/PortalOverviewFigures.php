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
	 * The longest text, in characters.
	 */
	private const TEXT_LENGTH = 120;

	/**
	 * The longest identifier (app, collection, field, key), in characters.
	 */
	private const ID_LENGTH = 64;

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

			$one = $this->figure(figure: $figure);
			if ($one === null) {
				continue;
			}

			$out[] = $one;
			if (count($out) >= self::MAX_FIGURES) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * One figure with its words, state rules, source and comparison, or null when it has no label.
	 *
	 * @param array<string, mixed> $figure The figure.
	 *
	 * @return array<string, mixed>|null
	 */
	private function figure(array $figure): ?array {
		$label = $this->wording(entry: $figure, field: 'label');
		if ($label === []) {
			return null;
		}

		return [
			...$this->keyed(figure: $figure),
			...$label,
			...$this->wordings(figure: $figure),
			...$this->rulesAndSource(figure: $figure),
			...(new PortalFigureMeasures())->project(figures: $this, figure: $figure),
		];
	}//end figure()

	/**
	 * A figure's `stateRules` and `source`, each only when it holds something.
	 *
	 * @param array<string, mixed> $figure The figure.
	 *
	 * @return array<string, mixed>
	 */
	private function rulesAndSource(array $figure): array {
		return array_filter(
			[
				'stateRules' => (new PortalFigureStateRules())->project(rules: ($figure['stateRules'] ?? null)),
				'source'     => $this->source(source: ($figure['source'] ?? null)),
			],
			fn (mixed $part): bool => $part !== [] && $part !== null
		);
	}//end rulesAndSource()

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
	 *
	 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
	 */
	private function wordings(array $figure): array {
		return [
			...$this->wording(entry: $figure, field: 'empty', plural: 'empties'),
			...$this->wording(entry: $figure, field: 'note'),
			...$this->wording(entry: $figure, field: 'emptyNote'),
			...$this->wording(entry: $figure, field: 'unavailable'),
			...$this->wording(entry: $figure, field: 'noteFrom'),
			...$this->wording(entry: $figure, field: 'noteCounted'),
			...$this->wording(entry: $figure, field: 'state'),
			...(new PortalSitePath())->field(value: ($figure['href'] ?? null)),
		];
	}//end wordings()

	/**
	 * A figure's source, `{app, collection, field?, aggregate?, decimals?,
	 * suffix?, format?, where?}`, or null without app or collection.
	 *
	 * @param mixed $source The figure's `source`.
	 *
	 * @return array<string, mixed>|null The source.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 */
	public function source(mixed $source): ?array {
		return (new PortalFigureSource(figures: $this))->project(source: $source);
	}//end source()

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

		$languages = $this->languages(per: $per);
		if ($languages !== []) {
			$out[$plural] = $languages;
		}

		return $out;
	}//end wording()

	/**
	 * The texts of a wording per language code, keeping only the well formed language codes and the non-empty texts.
	 *
	 * @param array<mixed> $per The wording per language as stored.
	 *
	 * @return array<string, string> The texts by language code.
	 */
	private function languages(array $per): array {
		$languages = [];
		foreach ($per as $locale => $value) {
			$value = $this->text(value: $value);
			if (is_string($locale) === true && preg_match('/^[a-z]{2}(-[A-Za-z]{2})?$/', $locale) === 1 && $value !== '') {
				$languages[$locale] = $value;
			}
		}

		return $languages;
	}//end languages()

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
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-shows-key-figures-and-a-calm-empty-value
	 */
	public function text(mixed $value): string {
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
	 * @spec openspec/changes/archive/2026-12-26-figure-state-first/specs/site-mijn-omgeving/spec.md#requirement-a-figures-block-may-open-each-figure-with-its-state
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
