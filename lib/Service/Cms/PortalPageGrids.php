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
 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-2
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
 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-grid-must-arrange-only-the-blocks-the-contribution-offers-req-mpg-004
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
	 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-2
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
			$app = (string)($contribution['app'] ?? '');
			foreach ((array)($contribution['pages'] ?? []) as $p => $page) {
				$key = $app.'/'.(string)($page['id'] ?? '');
				if (isset($grids[$key]) === true && is_array($page) === true) {
					$aggregate['contributions'][$c]['pages'][$p]['grid'] = self::arranged(body: $grids[$key], page: $page, app: $app);
				}
			}
		}

		return $aggregate;
	}//end withGrids()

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
	 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-6
	 */
	public function forEditor(string $portal, string $app, string $page): ?array {
		if ($portal === '' || $app === '' || $page === '') {
			return null;
		}

		foreach ($this->rows->query(schema: self::SCHEMA, filters: ['portal' => $portal, 'app' => $app, 'page' => $page]) as $row) {
			if (($row['portal'] ?? null) !== $portal || ($row['app'] ?? null) !== $app || ($row['page'] ?? null) !== $page) {
				continue;
			}

			$updated = ($row['@self']['updated'] ?? null);
			return [
				'id'        => $this->rows->rowId(row: $row),
				'updated'   => is_string($updated) === true ? $updated : null,
				'body'      => is_array($row['body'] ?? null) === true ? $row['body'] : null,
				'draftBody' => is_array($row['draftBody'] ?? null) === true ? $row['draftBody'] : null,
			];
		}

		return null;
	}//end forEditor()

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
	 * @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-a-grid-must-arrange-only-the-blocks-the-contribution-offers-req-mpg-004
	 */
	public static function arranged(array $body, array $page, string $app): array {
		$blocks  = array_values(array_filter((array)($page['blocks'] ?? []), 'is_array'));
		$pageId  = (string)($page['id'] ?? '');
		$used    = [];
		$widgets = [];
		foreach ((array)($body['widgets'] ?? []) as $widget) {
			$kept = self::kept(widget: $widget, blocks: $blocks, app: $app, pageId: $pageId, used: $used);
			if ($kept !== null) {
				$widgets[] = $kept;
			}
		}

		$bottom = 0;
		foreach ($widgets as $widget) {
			$bottom = max($bottom, (int)($widget['gridY'] ?? 0) + (int)($widget['gridHeight'] ?? 0));
		}

		foreach ($blocks as $index => $block) {
			if (isset($used[$index]) === true || (string)($block['type'] ?? '') === '') {
				continue;
			}

			$widgets[] = [
				'id'         => 'added-'.($index + 1),
				'widgetKey'  => 'mijn'.ucfirst((string)$block['type']),
				'gridX'      => 0,
				'gridY'      => $bottom,
				'gridWidth'  => self::COLUMNS,
				'gridHeight' => self::ADDED_HEIGHT,
				'props'      => ['block' => self::reference(block: $block, app: $app, pageId: $pageId)],
				'added'      => true,
			];
			$bottom += self::ADDED_HEIGHT;
		}

		return ['type' => 'grid', 'widgets' => $widgets];
	}//end arranged()

	/**
	 * One widget in its stored shape when it may stand, else null. A widget that
	 * names a block stands only on a block of this app and page that the page
	 * holds and no earlier widget took; a `mijn` widget without a block never does.
	 *
	 * @param mixed                $widget The stored widget.
	 * @param array<int, array>    $blocks The page's blocks.
	 * @param string               $app    The contributing app.
	 * @param string               $pageId The page id.
	 * @param array<int, bool>     $used   The block indexes already placed, updated.
	 *
	 * @return array<string, mixed>|null
	 */
	private static function kept(mixed $widget, array $blocks, string $app, string $pageId, array &$used): ?array {
		if (is_array($widget) === false || is_string($widget['widgetKey'] ?? null) === false) {
			return null;
		}

		$ref = ($widget['props']['block'] ?? null);
		if (is_array($ref) === false) {
			if (str_starts_with($widget['widgetKey'], 'mijn') === true) {
				return null;
			}

			return array_intersect_key($widget, array_flip(self::WIDGET_KEYS));
		}

		foreach ($blocks as $index => $block) {
			if (isset($used[$index]) === false && self::matches(ref: $ref, block: $block, app: $app, pageId: $pageId) === true) {
				$used[$index] = true;
				return array_intersect_key($widget, array_flip(self::WIDGET_KEYS));
			}
		}

		return null;
	}//end kept()

	/**
	 * Whether a widget's block reference names this block of this app's page.
	 *
	 * @param array<string, mixed> $ref    The widget's `block`.
	 * @param array<string, mixed> $block  A block of the page.
	 * @param string               $app    The contributing app.
	 * @param string               $pageId The page id.
	 *
	 * @return bool
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-2
	 */
	public static function matches(array $ref, array $block, string $app, string $pageId): bool {
		if (($ref['app'] ?? null) !== $app || ($ref['page'] ?? null) !== $pageId) {
			return false;
		}

		if (($ref['type'] ?? null) !== ($block['type'] ?? null) || (string)($ref['collection'] ?? '') !== (string)($block['collection'] ?? '')) {
			return false;
		}

		if (isset($ref['blockDisplay']) === true && $ref['blockDisplay'] !== (string)($block['display'] ?? '')) {
			return false;
		}

		return isset($ref['blockTogether']) === false || (bool)$ref['blockTogether'] === (($block['together'] ?? false) === true);
	}//end matches()

	/**
	 * The reference a widget keeps to a block, as the editor writes it (mijnGrid.js `blockReference`).
	 *
	 * @param array<string, mixed> $block  The block.
	 * @param string               $app    The contributing app.
	 * @param string               $pageId The page id.
	 *
	 * @return array<string, mixed>
	 *
	 * @spec openspec/changes/mijn-pages-on-grid/tasks.md#task-2
	 */
	public static function reference(array $block, string $app, string $pageId): array {
		$ref = [
			'app'        => $app,
			'page'       => $pageId,
			'type'       => (string)($block['type'] ?? ''),
			'collection' => (string)($block['collection'] ?? ''),
		];
		if (is_string($block['display'] ?? null) === true && $block['display'] !== '') {
			$ref['blockDisplay'] = $block['display'];
		}

		if (($block['together'] ?? false) === true) {
			$ref['blockTogether'] = true;
		}

		return $ref;
	}//end reference()
}//end class
