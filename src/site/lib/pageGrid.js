// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A contribution (Mijn) page drawn on its published grid instead of through
// the portal's blockLayout (mijn-pages-on-grid REQ-MPG-003, design D3). The
// server hands the page its arranged grid as `page.grid` (PortalPageGrids);
// without one the page draws through blockLayout exactly as before. One
// source per page, never both: on a grid page the blockLayout's places,
// order and hidden flags are not applied, the grid widget's own presentation
// is. Plain functions without Vue, so node tests them.
//
// @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-an-unconverted-page-must-render-through-blocklayout-a-converted-one-through-its-grid-req-mpg-003

import { laidOut } from './blockLayout.js'
import { cellStyle } from './gridPlacement.js'

/** What blockLayout may say that a grid decides instead. */
const LAYOUT_ONLY = [
	'place',
	'order',
	'hidden',
	'type',
	'collection',
	'app',
	'page',
	'blockDisplay',
	'blockTogether',
]

/**
 * The page's published grid, or null when it has none (or a malformed one).
 *
 * @param {object|null} page The contribution page.
 * @return {{type: string, widgets: Array<object>}|null} The grid.
 */
export function gridOf(page) {
	const grid = page?.grid
	if (!grid || grid.type !== 'grid' || !Array.isArray(grid.widgets)) {
		return null
	}
	return grid
}

/**
 * Whether a widget's block reference names this block of this app's page
 * (the rule of PortalPageGrids::matches on the server).
 *
 * @param {object} ref The widget's `block`.
 * @param {object} block A block of the page.
 * @param {string} app The contributing app.
 * @param {string} pageId The page id.
 * @return {boolean} Whether it does.
 */
export function namesBlock(ref, block, app, pageId) {
	if (!ref || !block) {
		return false
	}
	return (
		onPage(ref, app, pageId) && sameKind(ref, block) && sameDisplay(ref, block)
	)
}

/**
 * Whether the reference names this app and page.
 *
 * @param {object} ref The widget's `block`.
 * @param {string} app The contributing app.
 * @param {string} pageId The page id.
 * @return {boolean}
 */
function onPage(ref, app, pageId) {
	return ref.app === app && ref.page === pageId
}

/**
 * Whether the reference's `type` and `collection` are the block's.
 *
 * @param {object} ref The widget's `block`.
 * @param {object} block A block of the page.
 * @return {boolean}
 */
function sameKind(ref, block) {
	return (
		ref.type === block.type
		&& String(ref.collection || '') === String(block.collection || '')
	)
}

/**
 * Whether the reference's optional `blockDisplay` and `blockTogether` fit the block.
 *
 * @param {object} ref The widget's `block`.
 * @param {object} block A block of the page.
 * @return {boolean}
 */
function sameDisplay(ref, block) {
	const displayFits =
		ref.blockDisplay === undefined
		|| ref.blockDisplay === String(block.display || '')
	return (
		displayFits
		&& (ref.blockTogether === undefined
			|| Boolean(ref.blockTogether) === (block.together === true))
	)
}

/**
 * A widget's props as a blockLayout entry: its presentation only.
 *
 * @param {object} props The widget's props.
 * @return {object} The entry.
 */
function presentationEntry(props) {
	const entry = { ...(props || {}) }
	delete entry.block
	for (const key of LAYOUT_ONLY) {
		delete entry[key]
	}
	return entry
}

/**
 * The page with only the blocks its grid places, in reading order (row, then
 * column), each with its widget's presentation applied and its `cell`.
 *
 * @param {object} page The contribution page.
 * @param {{widgets: Array<object>}} grid Its published grid.
 * @param {string} app The contributing app.
 * @param {string} locale The page language.
 * @return {object} The page.
 */
export function withPageGrid(page, grid, app, locale) {
	const blocks = Array.isArray(page?.blocks) ? page.blocks : []
	const used = new Set()
	const placed = []
	const [appId, pageId] = [app, page?.id].map((value) => String(value || ''))
	for (const widget of gridWidgets(grid)) {
		const index = blocks.findIndex(
			(block, i) =>
				!used.has(i) && namesBlock(widget.props.block, block, appId, pageId),
		)
		if (index < 0) {
			continue
		}
		used.add(index)
		placed.push({
			...laidOut(blocks[index], presentationEntry(widget.props), locale),
			cell: cellOf(widget, index),
		})
	}
	return { ...page, blocks: placed }
}

/**
 * The widgets of a grid that name a block, top to bottom and left to right.
 *
 * @param {{widgets: Array<object>}} grid The published grid.
 * @return {Array<object>} The widgets.
 */
function gridWidgets(grid) {
	return [...grid.widgets]
		.filter(
			(widget) => widget && typeof widget === 'object' && widget.props?.block,
		)
		.sort(
			(a, b) =>
				(Number(a.gridY) || 0) - (Number(b.gridY) || 0)
				|| (Number(a.gridX) || 0) - (Number(b.gridX) || 0),
		)
}

/**
 * The cell a widget stands in.
 *
 * @param {object} widget The grid widget.
 * @param {number} index The index of its block, for an id when it has none.
 * @return {{id: string, gridX: number, gridY: number, gridWidth: number, gridHeight: number}} The cell.
 */
function cellOf(widget, index) {
	return {
		id: String(widget.id || `cell-${index}`),
		gridX: widget.gridX,
		gridY: widget.gridY,
		gridWidth: widget.gridWidth,
		gridHeight: widget.gridHeight,
	}
}

/**
 * The parts a grid page draws: one per placed block, in its cell. A resolved
 * item without a cell of its own (tiles grouped into one) stands full width
 * after the cells.
 *
 * @param {Array<object>} items The visible resolved blocks.
 * @return {Array<{place: string, key: string, style: object, items: Array<object>}>} The parts.
 */
export function gridParts(items) {
	return (Array.isArray(items) ? items : []).map((item, n) => {
		const cell = item?.block?.cell
		return {
			place: 'cell',
			key: cell ? `cell-${cell.id}` : `cell-free-${n}`,
			style: cell ? cellStyle(cell) : { gridColumn: '1 / -1' },
			cell: cell || null,
			items: [item],
		}
	})
}

/**
 * Whether a widget names no block and is not a `mijn` widget.
 *
 * @param {unknown} widget The widget.
 * @return {boolean}
 */
function isFreeWidget(widget) {
	return (
		Boolean(widget)
		&& typeof widget === 'object'
		&& !widget.props?.block
		&& typeof widget.widgetKey === 'string'
		&& !widget.widgetKey.startsWith('mijn')
	)
}

/**
 * The parts of the grid's widgets that name no block, such as a paragraph
 * beside the cases: each in its cell, for the public renderer to mount. A
 * `mijn` widget without a block names nothing and is left out.
 *
 * @param {{widgets: Array<object>}|null} grid The published grid.
 * @return {Array<{place: string, key: string, style: object, cell: object, widget: object, items: Array}>} The parts.
 * @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-a-mijn-page-must-be-editable-in-place-previewed-as-a-chosen-account-or-with-sample-content-req-mpg-006
 */
export function freeWidgetParts(grid) {
	const widgets = Array.isArray(grid?.widgets) ? grid.widgets : []
	return widgets.filter(isFreeWidget).map((widget, n) => {
		const id = String(widget.id || `widget-${n}`)
		const cell = {
			id,
			gridX: widget.gridX,
			gridY: widget.gridY,
			gridWidth: widget.gridWidth,
			gridHeight: widget.gridHeight,
		}
		return {
			place: 'cell',
			key: `cell-${id}`,
			style: cellStyle(cell),
			cell,
			widget: {
				id,
				widgetKey: widget.widgetKey,
				props: widget.props || {},
			},
			items: [],
		}
	})
}

/**
 * Parts in reading order: by row, then column; a part without a cell after
 * every cell, in the order given.
 *
 * @param {Array<{cell: object|null}>} parts The parts.
 * @return {Array<object>} The parts, sorted.
 */
export function inReadingOrder(parts) {
	const at = (part) =>
		part.cell
			? [Number(part.cell.gridY) || 0, Number(part.cell.gridX) || 0]
			: [Infinity, 0]
	return parts
		.map((part, n) => ({ part, n }))
		.sort((a, b) => {
			const [ay, ax] = at(a.part)
			const [by, bx] = at(b.part)
			return ay - by || ax - bx || a.n - b.n
		})
		.map(({ part }) => part)
}
