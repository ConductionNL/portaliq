/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The first grid of a contribution (Mijn) page, computed from its blocks and
 * the portal's `blockLayout` in the old order (mijn-pages-on-grid REQ-MPG-005,
 * design D6, board kvk/PtHomeEdit):
 *
 * - `top` blocks: rows across all 12 columns;
 * - `main` blocks: rows across all 12 columns, stacked below;
 * - `aside` blocks: the last four columns, stacked beside the last `main`
 *   block, which then takes the first eight;
 * - heights from each widget's default size;
 * - `hidden` blocks are not placed; they are returned for "Verborgen blokken".
 *
 * Each widget's props name its block and carry the presentation its
 * `blockLayout` entry gave it, so publishing changes nothing a resident sees
 * but the arrangement. Plain functions without Vue, so node tests them.
 */

import { entryFor, laidOut, ordered, PLACES } from '../site/lib/blockLayout.js'
import { mijnWidgetEntry, mijnWidgetType } from './mijnWidgetEntries.js'

/** The columns of the shared grid. */
export const GRID_COLUMNS = 12

/** The columns of the side column. */
export const ASIDE_COLUMNS = 4

/** Presentation copied as the entry wrote it, per language where it has one. */
const RAW_PRESENTATION = [
	'label',
	'labels',
	'line',
	'lines',
	'count',
	'counts',
	'rows',
]

/** Presentation copied as the layout applied it to the block (validated). */
const APPLIED_PRESENTATION = [
	'display',
	'open',
	'drafts',
	'opensRow',
	'reached',
	'upload',
]

/**
 * The reference a widget keeps to its block: enough to find it back in the
 * contribution, also when two blocks read one collection.
 *
 * @param {object} block The block as the app wrote it.
 * @param {string} app The contributing app.
 * @param {string} page The page id.
 * @return {object} `{app, page, type, collection, blockDisplay?, blockTogether?}`.
 */
export function blockReference(block, app, page) {
	const ref = { ...referenceWords(block, { app, page }), ...displayOf(block) }
	return block?.together === true ? { ...ref, blockTogether: true } : ref
}

/**
 * @param {object|undefined} block The block.
 * @param {{app: string, page: string}} ids The contributing app and the page.
 * @return {{app: string, page: string, type: string, collection: string}} The block's words.
 */
function referenceWords(block, ids) {
	const { app, page } = ids
	return {
		app: String(app || ''),
		page: String(page || ''),
		type: String(block?.type || ''),
		collection: String(block?.collection || ''),
	}
}

/**
 * @param {object|undefined} block The block.
 * @return {{blockDisplay?: string}} The block's display, when it names one.
 */
function displayOf(block) {
	return typeof block?.display === 'string' && block.display !== ''
		? { blockDisplay: block.display }
		: {}
}

/**
 * The presentation props a block's `blockLayout` entry gives its widget.
 *
 * @param {object} applied The block with the entry applied.
 * @param {object|null} entry The entry, null when none names the block.
 * @return {object} The props.
 */
export function presentationOf(applied, entry) {
	const props = {}
	if (!entry) {
		return props
	}
	for (const key of RAW_PRESENTATION) {
		if (![undefined, null, ''].includes(entry[key])) {
			props[key] = structuredClone(entry[key])
		}
	}
	for (const key of APPLIED_PRESENTATION) {
		if (entry[key] !== undefined && applied[key] !== undefined) {
			props[key] = structuredClone(applied[key])
		}
	}
	return props
}

/**
 * The page's blocks with the layout applied, split in those placed (in the
 * order a resident sees them) and those hidden.
 *
 * @param {object} page The contribution page.
 * @param {{layout: Array<object>|null, app: string, locale: string}} context The portal's `blockLayout`, the contributing app and the page language.
 * @return {{shown: Array<object>, hidden: Array<object>}} Each `{block, applied, entry, place}`.
 */
function sortedBlocks(page, context) {
	const { layout, app, locale } = context
	const sources = new Map()
	const all = (Array.isArray(page?.blocks) ? page.blocks : []).map((block) => {
		const entry = entryFor(
			layout,
			block,
			String(app || ''),
			String(page?.id || ''),
		)
		const applied = entry ? laidOut(block, entry, locale) : { ...block }
		sources.set(applied, { block, entry })
		return applied
	})
	const describe = (applied) => ({
		...sources.get(applied),
		applied,
		place: PLACES.includes(applied.place) ? applied.place : 'main',
	})
	return {
		shown: ordered(all.filter((applied) => applied.hidden !== true)).map(
			describe,
		),
		hidden: all.filter((applied) => applied.hidden === true).map(describe),
	}
}

/**
 * One block as a widget (without geometry), or null for a type no widget is registered for.
 *
 * @param {object} item `{block, applied, entry}`.
 * @param {{app: string, page: string}} ids The contributing app and the page id.
 * @return {{widgetKey: string, props: object, gridHeight: number}|null} The widget.
 */
function widgetOf(item, ids) {
	const registered = mijnWidgetEntry(item.block?.type)
	if (!registered) {
		return null
	}
	return {
		widgetKey: mijnWidgetType(item.block.type),
		props: {
			block: blockReference(item.block, ids.app, ids.page),
			...presentationOf(item.applied, item.entry),
		},
		gridHeight: registered.defaultSize.gridHeight,
	}
}

/**
 * The first grid of a contribution page.
 *
 * @param {object} page The contribution page (`id`, `blocks`).
 * @param {Array<object>|null} layout The portal's `blockLayout`.
 * @param {string} app The contributing app.
 * @param {string} [locale] The page language.
 * @return {{body: {type: string, widgets: Array<object>}, origins: Record<string, {place: string, index: number}>, hidden: Array<object>}}
 *   The draft body; per widget id its old place (`index` counts from 1 within `main` and `aside`, 0 on `top`); the hidden blocks as widgets without geometry.
 */
export function firstGrid(page, layout, app, locale = '') {
	const pageId = String(page?.id || '')
	const { shown, hidden } = sortedBlocks(page, { layout, app, locale })
	const ids = { app, page: pageId }
	const { widgets, origins } = gridOf(placedWidgets(shown, ids))
	return {
		body: { type: 'grid', widgets },
		origins,
		hidden: hidden
			.map((item) => widgetOf(item, ids))
			.filter(Boolean)
			.map(({ widgetKey, props }) => ({ widgetKey, props })),
	}
}

/**
 * The shown blocks as widgets that know their old place and its position.
 *
 * @param {Array<object>} shown The shown blocks, in order.
 * @param {{app: string, page: string}} ids The contributing app and the page id.
 * @return {Array<object>} The widgets with `place` and `index`.
 */
function placedWidgets(shown, ids) {
	const counts = { top: 0, main: 0, aside: 0 }
	const placed = []
	for (const item of shown) {
		const widget = widgetOf(item, ids)
		if (!widget) {
			continue
		}
		counts[item.place] += 1
		placed.push({
			...widget,
			place: item.place,
			index: item.place === 'top' ? 0 : counts[item.place],
		})
	}
	return placed
}

/**
 * Lay the placed widgets out: the top ones across, the main ones beneath
 * (the last beside the aside), the aside ones in the aside column.
 *
 * @param {Array<object>} placed The widgets with `place` and `index`.
 * @return {{widgets: Array<object>, origins: Record<string, {place: string, index: number}>}} The grid.
 */
function gridOf(placed) {
	const widgets = []
	const origins = {}

	const put = (widget, { gridX, gridY, gridWidth }) => {
		const id = `${widget.widgetKey}-${widgets.length + 1}`
		widgets.push({
			id,
			widgetKey: widget.widgetKey,
			gridX,
			gridY,
			gridWidth,
			gridHeight: widget.gridHeight,
			props: widget.props,
		})
		origins[id] = { place: widget.place, index: widget.index }
	}

	layOut(placed, put)
	return { widgets, origins }
}

/**
 * Put each placed widget on the grid: top across, main beneath, aside beside.
 *
 * @param {Array<object>} placed The widgets with `place` and `index`.
 * @param {(widget: object, at: {gridX: number, gridY: number, gridWidth: number}) => void} put Adds a widget.
 * @return {void}
 */
function layOut(placed, put) {
	const onPlace = (place) => placed.filter((one) => one.place === place)
	const y = stack(onPlace('top'), {
		put,
		gridX: 0,
		gridY: 0,
		gridWidth: GRID_COLUMNS,
	})
	const hasAside = onPlace('aside').length > 0
	const asideY = placeMains(onPlace('main'), { put, y, hasAside })
	stack(onPlace('aside'), {
		put,
		gridX: GRID_COLUMNS - ASIDE_COLUMNS,
		gridY: asideY,
		gridWidth: ASIDE_COLUMNS,
	})
}

/**
 * Put the main widgets one beneath the other; the last one sits beside the
 * aside column when there is one.
 *
 * @param {Array<object>} mains The main widgets.
 * @param {{put: Function, y: number, hasAside: boolean}} at The adder of a widget, the first row and whether an aside follows.
 * @return {number} The row the aside column starts on.
 */
function placeMains(mains, at) {
	let y = at.y
	let asideY = y
	for (const widget of mains) {
		const beside = at.hasAside && widget === mains[mains.length - 1]
		asideY = beside ? y : asideY
		at.put(widget, {
			gridX: 0,
			gridY: y,
			gridWidth: beside ? GRID_COLUMNS - ASIDE_COLUMNS : GRID_COLUMNS,
		})
		y += widget.gridHeight
	}
	return asideY
}

/**
 * Put widgets one beneath the other.
 *
 * @param {Array<object>} widgets The widgets.
 * @param {{put: Function, gridX: number, gridY: number, gridWidth: number}} at The adder of a widget, the first cell and the width.
 * @return {number} The row beneath the last widget.
 */
function stack(widgets, at) {
	const { put, gridX, gridY, gridWidth } = at
	let y = gridY
	for (const widget of widgets) {
		put(widget, { gridX, gridY: y, gridWidth })
		y += widget.gridHeight
	}
	return y
}

/**
 * The strip line of a converted widget: its block, its app and its old place,
 * "Mijn zaken (dossiq) · was: hoofd, 2".
 *
 * @param {{place: string, index: number}} origin The widget's old place.
 * @param {string} label The block's heading.
 * @param {string} app The contributing app.
 * @param {function(string, object=): string} tr The translator (`t('portaliq', ...)` with variables).
 * @return {string} The line.
 */
export function originLine(origin, label, app, tr) {
	const places = {
		top: () => tr('at the top'),
		main: () => tr('main, {n}', { n: origin.index }),
		aside: () => tr('aside, {n}', { n: origin.index }),
	}
	const place = (places[origin?.place] || places.main)()
	return tr('{label} ({app}) · was: {place}', { label, app, place })
}
