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

use OCA\Portaliq\Contribution\BlockLead;
use OCA\Portaliq\Contribution\BlockShownWhen;
use OCA\Portaliq\Contribution\HeadLink;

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
	 * The blocks the portal draws itself, without an app.
	 */
	public const OWN_BLOCKS = ['greeting', 'figures', 'tasks', 'inbox', 'widget'];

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
		'greeting'   => ['plain', 'band'],
		'figures'    => ['row', 'overEdge'],
		'collection' => ['list', 'table', 'tiles', 'nextStep'],
		'detail'     => ['pairs'],
		'tasks'      => ['checklist'],
		'inbox'      => ['list', 'senders'],
	];

	/**
	 * The patterns a block may draw, by block type: the hexagon raster on a
	 * greeting band (board conduction/PtHome; Conduction only, set per portal).
	 */
	public const MOTIFS = [
		'greeting' => ['hex-mesh'],
	];

	/**
	 * The highest `limit` a block may give.
	 */
	public const MAX_LIMIT = 50;

	/**
	 * At most this many values in a detail block's `opensRow.in`.
	 *
	 * @var integer
	 */
	private const OPENS_ROW_VALUES = 20;

	/**
	 * The keys under which a block type lists field names: what a detail card
	 * leaves out or keeps alone. A collection table's columns go through
	 * {@see PortalBlockLayoutColumns}, so a column may carry its own heading.
	 *
	 * @var array<string, list<string>>
	 */
	private const FIELD_LISTS = ['detail' => ['omit', 'only']];

	/**
	 * At most this long, each `opensRow.in` value.
	 *
	 * @var integer
	 */
	private const OPENS_ROW_VALUE_LENGTH = 80;

	/**
	 * Constructor.
	 *
	 * @param PortalOverviewFigures $figures The figures of a figures block, and the shared text rules.
	 * @param PortalBlockLayoutRows $rows    How a list or tiles block reads its rows.
	 */
	public function __construct(
		private readonly PortalOverviewFigures $figures=new PortalOverviewFigures(),
		private readonly PortalBlockLayoutRows $rows=new PortalBlockLayoutRows(),
	) {
	}//end __construct()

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
		$one = $this->head(block: $block);
		if ($one === null) {
			return null;
		}

		$one = [...$one, ...$this->keysOf(block: $block, type: $one['type'])];
		return match ($one['type']) {
			'widget'  => (new PortalNoteWidget())->onBlock(one: $one, block: $block),
			'figures' => $this->figures->onBlock(one: $one, block: $block),
			// The line over the greeting, instead of today's date (board conduction/PtHome).
			'greeting' => [
				...$one,
				...$this->figures->wording(entry: $block, field: 'eyebrow'),
				// The status line said from the client's rows (board conduction/PtHome).
				...(new PortalOverviewStatusLine(figures: $this->figures))->project(block: $block),
			],
			default   => $one,
		};
	}//end block()

	/**
	 * A block's type and, for an app block, its app and collection; null for
	 * an unknown type or an app block without app or collection.
	 *
	 * @param mixed $block The entry.
	 *
	 * @return array<string, string>|null The head.
	 */
	private function head(mixed $block): ?array {
		if (is_array($block) === false) {
			return null;
		}

		$type       = $this->figures->identifier(value: ($block['type'] ?? ''));
		$app        = $this->figures->identifier(value: ($block['app'] ?? ''));
		$collection = $this->figures->identifier(value: ($block['collection'] ?? ''));
		if ($app === '' && in_array($type, self::OWN_BLOCKS, true) === true) {
			return ['type' => $type];
		}

		return $this->appHead(type: $type, app: $app, collection: $collection);
	}//end head()

	/**
	 * The head of an app block: an app block type, an app and a collection; else null.
	 *
	 * @param string $type       The block type.
	 * @param string $app        The app id.
	 * @param string $collection The collection.
	 *
	 * @return array<string, string>|null
	 */
	private function appHead(string $type, string $app, string $collection): ?array {
		if ($app === '' || $collection === '' || in_array($type, self::APP_BLOCKS, true) === false) {
			return null;
		}

		return ['type' => $type, 'app' => $app, 'collection' => $collection];
	}//end appHead()

	/**
	 * A block's display, place and limit, each only when valid.
	 *
	 * @param array<mixed> $block The entry.
	 * @param string       $type  The block's type.
	 *
	 * @return array<string, mixed> The options.
	 */
	private function options(array $block, string $type): array {
		$out     = [];
		$display = ($block['display'] ?? '');
		if (in_array($display, (self::DISPLAYS[$type] ?? []), true) === true) {
			$out['display'] = $display;
		}

		$motif = ($block['motif'] ?? '');
		if (in_array($motif, (self::MOTIFS[$type] ?? []), true) === true) {
			$out['motif'] = $motif;
		}

		$place = ($block['place'] ?? '');
		if (in_array($place, self::PLACES, true) === true) {
			$out['place'] = $place;
		}

		$limit = ($block['limit'] ?? null);
		if (is_int($limit) === true && $limit >= 1) {
			$out['limit'] = min($limit, self::MAX_LIMIT);
		}

		$opensRow = $this->opensRow(block: $block, type: $type);
		if ($opensRow !== null) {
			$out['opensRow'] = $opensRow;
		}

		return [...$out, ...$this->fieldList(block: $block, type: $type)];
	}//end options()

	/**
	 * Everything a block carries besides its head: its label in each
	 * language, its options and, for a collection block, its rows and condition.
	 *
	 * @param array<mixed> $block The declared block.
	 * @param string       $type  Its type.
	 *
	 * @return array<string, mixed> The keys.
	 */
	private function keysOf(array $block, string $type): array {
		return [
			...$this->figures->wording(entry: $block, field: 'label'),
			// What the block says without rows (env-portal-match-1220 C): `empty`, `empties` per language.
			...$this->figures->wording(entry: $block, field: 'empty', plural: 'empties'),
			...$this->options(block: $block, type: $type),
			...$this->collectionKeys(block: $block, type: $type),
			// Drawn only when the visitor's rows meet it (a self-hosted client sees no hosting block).
			...(new BlockShownWhen())->keys(block: $block),
		];
	}//end keysOf()

	/**
	 * What only a `collection` block carries besides its options: how its
	 * rows read as a list or tiles, the rows it keeps and the columns it draws.
	 *
	 * @param array<mixed> $block The declared block.
	 * @param string       $type  Its type.
	 *
	 * @return array<string, mixed> `rows`, `where` and `columns`, each only when valid.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-pick-its-columns
	 * @spec openspec/changes/overview-column-heading/specs/site-mijn-omgeving/spec.md#requirement-a-collection-table-on-the-overview-may-head-a-column-itself
	 */
	private function collectionKeys(array $block, string $type): array {
		if ($type !== 'collection') {
			return [];
		}

		$display = (string) ($block['display'] ?? '');
		return [
			...$this->rowsOf(block: $block, display: $display),
			...$this->where(block: $block, type: $type),
			// The link that opens the next step's row ("Bekijk het plan", board conduction/PtHome).
			...$this->figures->wording(entry: $block, field: 'more'),
			// Names pick the collection's columns; `{field, label, labels}` heads one itself (board conduction/PtHome "Ticket").
			...(new PortalBlockLayoutColumns())->forEntry(entry: $block),
			...(new HeadLink())->keys(block: $block),
			...(new BlockLead())->keys(block: $block),
		];
	}//end collectionKeys()

	/**
	 * How a collection block drawn as a list or as tiles reads its rows (its
	 * `rows`, as blockLayout takes them): title, line, status and tone
	 * (board commonground/PtStart "Gezondheid van je omgeving"). A table
	 * keeps only the line under its first cell, as a blockLayout table does.
	 *
	 * @param array<mixed> $block   The declared block.
	 * @param string       $display The block's valid display, '' without one.
	 *
	 * @return array<string, array<string, mixed>> `['rows' => keys]`, or empty.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-draw-its-rows-as-tiles
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-table-on-the-overview-may-draw-a-line-under-its-first-cell
	 */
	private function rowsOf(array $block, string $display): array {
		if (in_array($display, ['list', 'tiles', 'nextStep'], true) === true) {
			return $this->rows->forEntry(entry: $block);
		}

		if ($display !== 'table') {
			return [];
		}

		return $this->tableLine(block: $block);
	}//end rowsOf()

	/**
	 * A table's `rows`: only the line under its first cell (board conduction/PtHome
	 * "Open tickets": T-2026-0871 · OpenCatalogi under the subject).
	 *
	 * @param array<mixed> $block The declared block.
	 *
	 * @return array<string, array<string, mixed>> `['rows' => line keys]`, or empty.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-table-on-the-overview-may-draw-a-line-under-its-first-cell
	 */
	private function tableLine(array $block): array {
		$line = array_intersect_key(
			($this->rows->forEntry(entry: $block)['rows'] ?? []),
			array_flip(['subtitleTemplate', 'subtitleTemplates'])
		);
		if ($line === []) {
			return [];
		}

		return ['rows' => $line];
	}//end tableLine()

	/**
	 * The rows a `collection` block keeps: those whose `field` holds one of
	 * the `in` values, so "Open tickets" lists only the open ones (boards
	 * conduction/PtHome, commonground/PtStart).
	 *
	 * @param array<mixed> $block The declared block.
	 * @param string       $type  Its type.
	 *
	 * @return array<string, array{field: string, in: list<string>}> `['where' => condition]`, or empty.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-collection-block-on-the-overview-may-keep-only-the-rows-it-names
	 */
	private function where(array $block, string $type): array {
		$when = ($block['where'] ?? null);
		if ($type !== 'collection' || is_array($when) === false) {
			return [];
		}

		$condition = $this->condition(when: $when);
		if ($condition === null) {
			return [];
		}

		return ['where' => $condition];
	}//end where()

	/**
	 * The row a `detail` block opens on: the first whose `field` holds one of
	 * the `in` values (blockLayout's `opensRow`), so the overview shows one
	 * record as a card ('Je omgeving', board conduction/PtOverview).
	 *
	 * @param array<string, mixed> $block The declared block.
	 * @param string               $type  Its type.
	 *
	 * @return array{field: string, in: list<string>}|null The condition, or null.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-detail-block-on-the-overview-opens-on-one-record
	 */
	private function opensRow(array $block, string $type): ?array {
		$when = ($block['opensRow'] ?? null);
		if ($type !== 'detail' || is_array($when) === false) {
			return null;
		}

		return $this->condition(when: $when);
	}//end opensRow()

	/**
	 * A `{field, in}` condition, well formed, or null.
	 *
	 * @param array<mixed> $when The declared condition.
	 *
	 * @return array{field: string, in: list<string>}|null The condition, or null.
	 */
	private function condition(array $when): ?array {
		if (is_array(($when['in'] ?? null)) === false) {
			return null;
		}

		$field  = $this->figures->identifier(value: ($when['field'] ?? ''));
		$values = $this->conditionValues(values: $when['in']);
		if ($field === '' || $values === []) {
			return null;
		}

		return ['field' => $field, 'in' => $values];
	}//end condition()

	/**
	 * A condition's values: non-empty strings of a bounded length, at most
	 * {@see self::OPENS_ROW_VALUES}.
	 *
	 * @param array<mixed> $values The declared values.
	 *
	 * @return list<string> The values kept.
	 */
	private function conditionValues(array $values): array {
		$kept = array_filter(
			$values,
			static fn (mixed $value): bool => is_string($value) === true && $value !== '' && mb_strlen($value) <= self::OPENS_ROW_VALUE_LENGTH
		);
		return array_slice(array_values($kept), 0, self::OPENS_ROW_VALUES);
	}//end conditionValues()

	/**
	 * The field names a block lists under its type's key
	 * ({@see self::FIELD_LISTS}): a `detail` block's `omit` (the fields its card
	 * leaves off, so the overview shows the few facts its board draws) and its
	 * `only` (the fields it keeps alone, when the board draws one or two facts of
	 * a record with many, board commonground/PtStart 'Apps').
	 *
	 * @param array<string, mixed> $block The declared block.
	 * @param string               $type  Its type.
	 *
	 * @return array<string, list<string>> `[key => names]`, each name once, or empty.
	 *
	 * @spec openspec/changes/portal-declared-overview/specs/site-mijn-omgeving/spec.md#requirement-a-detail-block-on-the-overview-opens-on-one-record
	 */
	private function fieldList(array $block, string $type): array {
		$out = [];
		foreach ((self::FIELD_LISTS[$type] ?? []) as $key) {
			$names = ($block[$key] ?? null);
			if (is_array($names) === false) {
				continue;
			}

			$fields = $this->identifiers(values: $names);
			if ($fields !== []) {
				$out[$key] = $fields;
			}
		}

		return $out;
	}//end fieldList()

	/**
	 * The field names in a list: identifiers only, each once, at most
	 * {@see self::OPENS_ROW_VALUES}.
	 *
	 * @param array<mixed> $values The declared names.
	 *
	 * @return list<string> The names, possibly none.
	 */
	private function identifiers(array $values): array {
		$names = array_map(fn (mixed $field): string => $this->figures->identifier(value: $field), $values);
		$names = array_unique(array_filter($names, static fn (string $field): bool => $field !== ''));

		return array_slice(array_values($names), 0, self::OPENS_ROW_VALUES);
	}//end identifiers()

}//end class
