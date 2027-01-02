<?php

/**
 * Portaliq Portal Page Grids
 *
 * The published grid of each contribution (Mijn) page, read server-side for
 * the serving portal and arranged against the contribution the resident gets.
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
 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-2
 */

declare(strict_types=1);

namespace OCA\Portaliq\Service\Cms;

use OCA\Portaliq\Service\CmsRows;
use OCA\Portaliq\Service\PortalRegisterContext;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

/**
 * Residents never read a `portalPageGrid` themselves: its read rule names the
 * staff group only. The portal reads the grids of the serving portal here,
 * server-side, and hands each contribution page its published `body`, never
 * its `draftBody` (REQ-MPG-003). Before that, every widget whose block the
 * resident's normalised, trust-filtered contribution does not hold is dropped,
 * and every block of the page no widget names is added below the last row,
 * full width, in page order (REQ-MPG-004, REQ-MPG-008).
 *
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-grid-must-arrange-only-the-blocks-the-contribution-offers-req-mpg-004
 */
class PortalPageGrids {

	/**
	 * The schema a page's grid is kept in.
	 */
	public const SCHEMA = 'portalPageGrid';

	/**
	 * The columns of the shared grid.
	 */
	public const COLUMNS = 12;

	/**
	 * The rows a block added below the grid takes.
	 */
	public const ADDED_HEIGHT = 3;

	/**
	 * The keys of a stored grid widget the site is handed.
	 *
	 * @var array<int, string>
	 */
	private const WIDGET_KEYS = ['id', 'widgetKey', 'slot', 'gridX', 'gridY', 'gridWidth', 'gridHeight', 'props'];

	/**
	 * The server-side reader of the portal's rows.
	 *
	 * @var CmsRows
	 */
	private readonly CmsRows $rows;

	/**
	 * Constructor.
	 *
	 * @param ContainerInterface    $container For OpenRegister's ObjectService.
	 * @param LoggerInterface       $logger    The logger.
	 * @param PortalRegisterContext $context   Points the shared ObjectService at the schema.
	 * @param CmsRows|null          $rows      The reader, built from the above when absent.
	 */
	public function __construct(
		ContainerInterface $container,
		LoggerInterface $logger,
		PortalRegisterContext $context,
		?CmsRows $rows=null,
	) {
		$this->rows = ($rows ?? new CmsRows(container: $container, logger: $logger, context: $context));
	}//end __construct()

	/**
	 * The aggregate with each converted page of the serving portal carrying its arranged grid as `grid`.
	 *
	 * @param array<string, mixed> $aggregate The resident's aggregate.
	 * @param string               $portal    The serving portal's slug; '' adds nothing.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-2
	 */
	public function withGrids(array $aggregate, string $portal): array {
		if ($portal === '' || is_array($aggregate['contributions'] ?? null) === false) {
			return $aggregate;
		}

		$grids = $this->publishedGrids(portal: $portal);
		if ($grids === []) {
			return $aggregate;
		}

		foreach ($aggregate['contributions'] as $c => $contribution) {
			foreach (self::gridsOfPages(contribution: $contribution, grids: $grids) as $p => $grid) {
				$aggregate['contributions'][$c]['pages'][$p]['grid'] = $grid;
			}
		}

		return $aggregate;
	}//end withGrids()

	/**
	 * The arranged grid of each page of a contribution that has a published grid.
	 *
	 * @param mixed                $contribution One contribution of the aggregate.
	 * @param array<string, mixed> $grids        The published grids by `app/pageId`.
	 *
	 * @return array<int|string, mixed> The arranged grid by page index.
	 */
	private static function gridsOfPages(mixed $contribution, array $grids): array {
		$app = (string)($contribution['app'] ?? '');
		$out = [];
		foreach ((array)($contribution['pages'] ?? []) as $p => $page) {
			$key = $app.'/'.(string)($page['id'] ?? '');
			if (isset($grids[$key]) === true && is_array($page) === true) {
				$out[$p] = self::arranged(body: $grids[$key], page: $page, app: $app);
			}
		}

		return $out;
	}//end gridsOfPages()

	/**
	 * One page's grid for an editor who passed `mayEdit()`: its id and `@self.updated`
	 * (the conflict check's marker), its published `body` and its `draftBody`; null
	 * when the page has none yet. Only the editing context calls this, after its
	 * own authorization guard (mijn-pages-on-grid REQ-MPG-006, REQ-MPG-007).
	 *
	 * @param string $portal The serving portal's slug.
	 * @param string $app    The contributing app.
	 * @param string $page   The contribution page's id.
	 *
	 * @return array{id: string|null, updated: string|null, body: array|null, draftBody: array|null}|null
	 *
	 * @spec openspec/changes/archive/2026-12-10-mijn-pages-on-grid/tasks.md#task-6
	 */
	public function forEditor(string $portal, string $app, string $page): ?array {
		if ($portal === '' || $app === '' || $page === '') {
			return null;
		}

		foreach ($this->rows->query(schema: self::SCHEMA, filters: ['portal' => $portal, 'app' => $app, 'page' => $page]) as $row) {
			if ([($row['portal'] ?? null), ($row['app'] ?? null), ($row['page'] ?? null)] === [$portal, $app, $page]) {
				return $this->editorRow(row: $row);
			}
		}

		return null;
	}//end forEditor()

	/**
	 * A grid row as the editor gets it.
	 *
	 * @param array<string, mixed> $row The row.
	 *
	 * @return array{id: string|null, updated: string|null, body: array|null, draftBody: array|null}
	 */
	private function editorRow(array $row): array {
		return [
			'id'        => $this->rows->rowId(row: $row),
			'updated'   => self::stringOrNull(value: ($row['@self']['updated'] ?? null)),
			'body'      => self::arrayOrNull(value: ($row['body'] ?? null)),
			'draftBody' => self::arrayOrNull(value: ($row['draftBody'] ?? null)),
		];
	}//end editorRow()

	/**
	 * @param mixed $value A value.
	 *
	 * @return string|null The value when it is a string.
	 */
	private static function stringOrNull(mixed $value): ?string {
		if (is_string($value) === true) {
			return $value;
		}

		return null;
	}//end stringOrNull()

	/**
	 * @param mixed $value A value.
	 *
	 * @return array|null The value when it is an array.
	 */
	private static function arrayOrNull(mixed $value): ?array {
		if (is_array($value) === true) {
			return $value;
		}

		return null;
	}//end arrayOrNull()

	/**
	 * The published bodies of the portal's grids, keyed `<app>/<page>`; a row of another portal is never kept.
	 *
	 * @param string $portal The serving portal's slug.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function publishedGrids(string $portal): array {
		$grids = [];
		foreach ($this->rows->query(schema: self::SCHEMA, filters: ['portal' => $portal]) as $row) {
			$body = ($row['body'] ?? null);
			if (($row['portal'] ?? null) !== $portal || is_array($body) === false || ($body['type'] ?? '') !== 'grid') {
				continue;
			}

			$key = (string)($row['app'] ?? '').'/'.(string)($row['page'] ?? '');
			if (isset($grids[$key]) === false) {
				$grids[$key] = $body;
			}
		}

		return $grids;
	}//end publishedGrids()

	/**
	 * A published body arranged against the page the resident gets: `{type: 'grid', widgets}`.
	 *
	 * @param array<string, mixed> $body The published body.
	 * @param array<string, mixed> $page The normalised, trust-filtered contribution page.
	 * @param string               $app  The contributing app.
	 *
	 * @return array{type: string, widgets: array<int, array<string, mixed>>}
	 *
	 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-grid-must-arrange-only-the-blocks-the-contribution-offers-req-mpg-004
	 */
	public static function arranged(array $body, array $page, string $app): array {
		$used    = [];
		$widgets = [];
		foreach ((array)($body['widgets'] ?? []) as $widget) {
			$kept = self::kept(widget: $widget, page: $page, app: $app, used: $used);
			if ($kept !== null) {
				$widgets[] = $kept;
			}
		}

		return ['type' => 'grid', 'widgets' => self::withAdded(widgets: $widgets, where: ['page' => $page, 'app' => $app, 'used' => $used])];
	}//end arranged()

	/**
	 * The kept widgets, then a full-width widget under them for each offered block no widget took.
	 *
	 * @param array<int, array<string, mixed>>                                      $widgets The kept widgets.
	 * @param array{page: array<string, mixed>, app: string, used: array<int, bool>} $where   The page the resident
	 *        gets, the contributing app and the block indexes already placed.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private static function withAdded(array $widgets, array $where): array {
		$bottom = self::bottomOf(widgets: $widgets);
		$pageId = (string)($where['page']['id'] ?? '');
		foreach (self::blocksOf(page: $where['page']) as $index => $block) {
			if (isset($where['used'][$index]) === true || (string)($block['type'] ?? '') === '') {
				continue;
			}

			$reference = (new GridBlockReference())->reference(block: $block, app: $where['app'], pageId: $pageId);
			$widgets[] = self::addedWidget(at: ['index' => $index, 'type' => (string)$block['type'], 'bottom' => $bottom], reference: $reference);
			$bottom   += self::ADDED_HEIGHT;
		}

		return $widgets;
	}//end withAdded()

	/**
	 * The first free row under the kept widgets.
	 *
	 * @param array<int, array<string, mixed>> $widgets The kept widgets.
	 *
	 * @return int
	 */
	private static function bottomOf(array $widgets): int {
		$bottom = 0;
		foreach ($widgets as $widget) {
			$bottom = max($bottom, (int)($widget['gridY'] ?? 0) + (int)($widget['gridHeight'] ?? 0));
		}

		return $bottom;
	}//end bottomOf()

	/**
	 * The blocks of a page that are objects.
	 *
	 * @param array<string, mixed> $page The page the resident gets.
	 *
	 * @return array<int, array>
	 */
	private static function blocksOf(array $page): array {
		return array_values(array_filter((array)($page['blocks'] ?? []), 'is_array'));
	}//end blocksOf()

	/**
	 * A full-width widget for an offered block no stored widget took.
	 *
	 * @param array{index: int, type: string, bottom: int} $at        The block's index and type, and the row it starts on.
	 * @param array<string, mixed>                         $reference The block's reference.
	 *
	 * @return array<string, mixed>
	 */
	private static function addedWidget(array $at, array $reference): array {
		return [
			'id'         => 'added-'.($at['index'] + 1),
			'widgetKey'  => 'mijn'.ucfirst($at['type']),
			'gridX'      => 0,
			'gridY'      => $at['bottom'],
			'gridWidth'  => self::COLUMNS,
			'gridHeight' => self::ADDED_HEIGHT,
			'props'      => ['block' => $reference],
			'added'      => true,
		];
	}//end addedWidget()

	/**
	 * One widget in its stored shape when it may stand, else null. A widget that
	 * names a block stands only on a block of this app and page that the page
	 * holds and no earlier widget took; a `mijn` widget without a block never does.
	 *
	 * @param mixed                $widget The stored widget.
	 * @param array<string, mixed> $page   The page the resident gets.
	 * @param string               $app    The contributing app.
	 * @param array<int, bool>     $used   The block indexes already placed, updated.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function kept(mixed $widget, array $page, string $app, array &$used): ?array {
		if (is_array($widget) === false || is_string($widget['widgetKey'] ?? null) === false) {
			return null;
		}

		$ref = ($widget['props']['block'] ?? null);
		if (is_array($ref) === false) {
			return self::unreferenced(widget: $widget);
		}

		if (self::claimBlock(ref: $ref, page: $page, app: $app, used: $used) === false) {
			return null;
		}

		return array_intersect_key($widget, array_flip(self::WIDGET_KEYS));
	}//end kept()

	/**
	 * Mark the first unused block of a page that a widget's block reference matches.
	 *
	 * @param array<string, mixed> $ref  The widget's block reference.
	 * @param array<string, mixed> $page The page.
	 * @param string               $app  The app id.
	 * @param array<int, bool>     $used The block indexes already claimed; the match is added.
	 *
	 * @return bool Whether a block was claimed.
	 */
	private static function claimBlock(array $ref, array $page, string $app, array &$used): bool {
		$pageId = (string)($page['id'] ?? '');
		foreach (self::blocksOf(page: $page) as $index => $block) {
			if (isset($used[$index]) === false && (new GridBlockReference())->matches(ref: $ref, block: $block, app: $app, pageId: $pageId) === true) {
				$used[$index] = true;
				return true;
			}
		}

		return false;
	}//end claimBlock()

	/**
	 * A widget that names no block, in its stored shape; a `mijn` widget never stands without one.
	 *
	 * @param array<string, mixed> $widget The stored widget, with a string `widgetKey`.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function unreferenced(array $widget): ?array {
		if (str_starts_with($widget['widgetKey'], 'mijn') === true) {
			return null;
		}

		return array_intersect_key($widget, array_flip(self::WIDGET_KEYS));
	}//end unreferenced()
}//end class
