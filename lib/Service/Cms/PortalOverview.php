<?php

/**
 * Portaliq Portal Overview
 *
 * A portal's own overview (`portal.overview`): an ordered list of blocks the
 * signed-in start page `/mijn` draws instead of the overview composed from
 * contributed home pages. A block the portal draws itself (greeting band,
 * figures, tasks, inbox) needs no app; any other block names the app and the
 * collection it reads, and stands only when that app contributes. A `figures`
 * block carries its key figures, each with a label, a calm empty value and an
 * optional source (a collection count, a filtered count or one field). Which
 * figures a portal shows is the portal's choice, not the app's, so this lives
 * in the site definition. An entry of an unknown type, or of an app block
 * without app or collection, is left out; an unknown display or place is
 * dropped.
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
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

/**
 * Holds a portal's declared overview to a fixed shape.
 *
 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
 */
class PortalOverview {

	/**
	 * At most this many blocks reach the site.
	 */
	public const MAX = 16;

	/**
	 * At most this many figures in one figures block.
	 */
	public const MAX_FIGURES = 6;

	/**
	 * The blocks the portal draws itself, without an app.
	 */
	public const OWN_BLOCKS = ['greeting', 'figures', 'tasks', 'inbox'];

	/**
	 * The blocks that read an app's collection.
	 */
	public const APP_BLOCKS = ['collection', 'detail', 'tasks', 'inbox'];

	/**
	 * Where a block may stand.
	 */
	public const PLACES = ['top', 'main', 'aside'];

	/**
	 * The displays a block may take, per block type.
	 */
	public const DISPLAYS = [
		'figures'    => ['row', 'overEdge'],
		'collection' => ['list', 'table', 'tiles'],
		'detail'     => ['pairs'],
		'tasks'      => ['checklist'],
	];

	/**
	 * The highest `limit` a block may give.
	 */
	public const MAX_LIMIT = 50;

	/**
	 * At most this many values in a figure's `where.in`.
	 */
	private const MAX_WHERE_VALUES = 20;

	/**
	 * The longest label, in characters.
	 */
	private const TEXT_LENGTH = 120;

	/**
	 * The longest identifier (app, collection, field, key), in characters.
	 */
	private const ID_LENGTH = 64;

	/**
	 * The blocks, well formed, in the portal's order.
	 *
	 * @param mixed $overview The portal's `overview`.
	 *
	 * @return array<int, array<string, mixed>> The blocks.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-portal-may-declare-its-own-overview
	 */
	public function project(mixed $overview): array {
		if (is_array($overview) === false || array_is_list($overview) === false) {
			return [];
		}

		$out = [];
		foreach ($overview as $block) {
			$one = $this->block(block: $block);
			if ($one === null) {
				continue;
			}

			$out[] = $one;
			if (count($out) >= self::MAX) {
				break;
			}
		}

		return $out;
	}//end project()

	/**
	 * One block in a fixed shape, or null when it cannot stand.
	 *
	 * @param mixed $block The entry.
	 *
	 * @return array<string, mixed>|null The block.
	 */
	private function block(mixed $block): ?array {
		if (is_array($block) === false) {
			return null;
		}

		$type       = $this->identifier(value: ($block['type'] ?? ''));
		$app        = $this->identifier(value: ($block['app'] ?? ''));
		$collection = $this->identifier(value: ($block['collection'] ?? ''));
		if ($app === '' && in_array($type, self::OWN_BLOCKS, true) === false) {
			return null;
		}

		if ($app !== '' && (in_array($type, self::APP_BLOCKS, true) === false || $collection === '')) {
			return null;
		}

		$one = ['type' => $type];
		if ($app !== '') {
			$one['app']        = $app;
			$one['collection'] = $collection;
		}

		$one = [...$one, ...$this->wording(entry: $block, field: 'label')];

		$display = ($block['display'] ?? '');
		if (in_array($display, (self::DISPLAYS[$type] ?? []), true) === true) {
			$one['display'] = $display;
		}

		$place = ($block['place'] ?? '');
		if (in_array($place, self::PLACES, true) === true) {
			$one['place'] = $place;
		}

		$limit = ($block['limit'] ?? null);
		if (is_int($limit) === true && $limit >= 1) {
			$one['limit'] = min($limit, self::MAX_LIMIT);
		}

		if ($type === 'figures') {
			$one['figures'] = $this->figures(figures: ($block['figures'] ?? null));
			if ($one['figures'] === []) {
				return null;
			}
		}

		return $one;
	}//end block()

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
	private function figures(mixed $figures): array {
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

			$one = [];
			$key = $this->identifier(value: ($figure['key'] ?? ''));
			if ($key !== '') {
				$one['key'] = $key;
			}

			$one = [
				...$one,
				...$label,
				...$this->wording(entry: $figure, field: 'empty', plural: 'empties'),
				...$this->wording(entry: $figure, field: 'note'),
				...$this->wording(entry: $figure, field: 'state'),
			];

			$source = $this->source(source: ($figure['source'] ?? null));
			if ($source !== null) {
				$one['source'] = $source;
			}

			$out[] = $one;
			if (count($out) >= self::MAX_FIGURES) {
				break;
			}
		}

		return $out;
	}//end figures()

	/**
	 * A figure's source, `{app, collection, field?, where?}`, or null
	 * without app or collection.
	 *
	 * @param mixed $source The figure's `source`.
	 *
	 * @return array<string, mixed>|null The source.
	 */
	private function source(mixed $source): ?array {
		if (is_array($source) === false) {
			return null;
		}

		$app        = $this->identifier(value: ($source['app'] ?? ''));
		$collection = $this->identifier(value: ($source['collection'] ?? ''));
		if ($app === '' || $collection === '') {
			return null;
		}

		$out   = ['app' => $app, 'collection' => $collection];
		$field = $this->identifier(value: ($source['field'] ?? ''));
		if ($field !== '') {
			$out['field'] = $field;
		}

		$where = ($source['where'] ?? null);
		if (is_array($where) === true && is_array(($where['in'] ?? null)) === true) {
			$whereField = $this->identifier(value: ($where['field'] ?? ''));
			$values     = array_values(
				array_filter(
					array_map(fn (mixed $value): string => $this->text(value: $value), $where['in']),
					static fn (string $value): bool => $value !== ''
				)
			);
			if ($whereField !== '' && $values !== []) {
				$out['where'] = ['field' => $whereField, 'in' => array_slice($values, 0, self::MAX_WHERE_VALUES)];
			}
		}

		return $out;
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
	 */
	private function wording(array $entry, string $field, ?string $plural=null): array {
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
	 */
	private function identifier(mixed $value): string {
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
}//end class
