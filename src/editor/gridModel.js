/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The page grid as data: placements on the shared 12-column grid.
 *
 * Every function here is pure and returns a NEW array, never a mutated one.
 * That is what makes undo cheap and safe: a snapshot taken before a change can
 * never be edited by the change itself.
 *
 * A placement is the manifest-v2 widget entry a page stores:
 * `{id, widgetKey, slot, gridX, gridY, gridWidth, gridHeight, props}`.
 *
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
 */

import { cellOf, GRID_COLUMNS } from './geometry.js'

export { GRID_COLUMNS }

/**
 * A deep copy of placements, detached from whatever held them.
 *
 * @param {Array<object>} widgets The placements.
 * @return {Array<object>} The copy.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-editor-changes-must-be-undoable-and-redoable-req-pie-004
 */
export function cloneWidgets(widgets) {
	return JSON.parse(JSON.stringify(widgets || []))
}

/**
 * Give every stored placement a stable id, a slot, a geometry and a props object.
 *
 * The grid keys its items by id, and a placement without one gets a new key on
 * every render, which tears the DOM node down mid-drag.
 *
 * @param {Array<object>} widgets The stored placements.
 * @return {Array<object>} The normalised placements.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
 */
export function normaliseWidgets(widgets) {
	return (Array.isArray(widgets) ? widgets : []).map((widget, index) => ({
		slot: 'body',
		gridX: 0,
		gridY: index,
		gridWidth: GRID_COLUMNS,
		gridHeight: 4,
		...widget,
		// The cell the public page will draw (REQ-PIE-008): the editor shows
		// and stores exactly that, never a geometry the site reads otherwise.
		...cellOf({ gridY: index, gridHeight: 4, ...widget }),
		id: widget.id || `widget-${index + 1}`,
		props: { ...(widget.props || {}) },
	}))
}

/**
 * The placement as the page stores it, without anything a grid engine added.
 *
 * A block nobody filled in yet has no props: the register refuses an empty
 * `{}` there, which reaches it as an empty array, so the key is left out.
 *
 * @param {object} widget A placement.
 * @return {object} The stored shape.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
 */
export function storedWidget(widget) {
	const props = JSON.parse(JSON.stringify(widget.props || {}))
	return {
		id: widget.id,
		widgetKey: widget.widgetKey,
		slot: widget.slot || 'body',
		...cellOf(widget),
		...(Object.keys(props).length > 0 ? { props } : {}),
	}
}

/**
 * A placement id that is not taken yet: `<key>-<n>`.
 *
 * @param {Array<object>} widgets The placements.
 * @param {string} key The widget key.
 * @return {string} The id.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
 */
export function nextWidgetId(widgets, key) {
	const taken = new Set((widgets || []).map((w) => w.id))
	let counter = 1
	while (taken.has(`${key}-${counter}`)) {
		counter += 1
	}
	return `${key}-${counter}`
}

/**
 * Place a widget BELOW everything already on the page.
 *
 * Not in the first free cell: an author who adds a widget must be able to find
 * it, and a grid that squeezes it into a gap somewhere in the middle looks like
 * nothing happened.
 *
 * @param {Array<object>} widgets The placements.
 * @param {string} key The widget key.
 * @param {{gridWidth: number, gridHeight: number}} size The first size.
 * @return {{widgets: Array<object>, id: string}} The new placements and the new id.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
 */
export function addWidget(widgets, key, size) {
	return withPlacement(widgets, {
		key,
		geometry: {
			gridX: 0,
			gridY: bottomOf(widgets),
			gridWidth: Math.min(Number(size?.gridWidth) || 6, GRID_COLUMNS),
			gridHeight: Number(size?.gridHeight) || 4,
		},
	})
}

/**
 * @param {Array<object>|null} widgets The placements.
 * @return {number} The first row below every placement.
 */
function bottomOf(widgets) {
	return (widgets || []).reduce(
		(max, w) =>
			Math.max(max, (Number(w.gridY) || 0) + (Number(w.gridHeight) || 1)),
		0,
	)
}

/**
 * The placements with one new widget appended, under the next free id.
 *
 * @param {Array<object>|null} widgets The placements.
 * @param {{key: string, geometry: {gridX: number, gridY: number, gridWidth: number, gridHeight: number}, props?: object}} placed The widget key, where it goes and its first props.
 * @return {{widgets: Array<object>, id: string}} The new placements and the new id.
 */
function withPlacement(widgets, placed) {
	const id = nextWidgetId(widgets, placed.key)
	return {
		id,
		widgets: [
			...cloneWidgets(widgets),
			{
				id,
				widgetKey: placed.key,
				slot: 'body',
				...placed.geometry,
				props: placed.props ? JSON.parse(JSON.stringify(placed.props)) : {},
			},
		],
	}
}

/**
 * Add a copy of a placement the page editor wrote (its Duplicate), with its
 * own geometry and props and a fresh id (page-grid-on-the-shared-page-editor
 * D1). The copy's id in the editor is not kept: the page names its widgets.
 *
 * @param {Array<object>} widgets The placements.
 * @param {{widgetKey: string, gridX: number, gridY: number, gridWidth: number, gridHeight: number, props: object}} entry The written widget, in the stored shape.
 * @return {{id: string, widgets: Array<object>}} The new id and placements.
 * @spec openspec/changes/page-grid-on-the-shared-page-editor/specs/portal-page-designer/spec.md#requirement-the-layout-canvas-must-be-the-shared-page-editor-req-pie-013
 */
export function addCopiedWidget(widgets, entry) {
	const result = withPlacement(widgets, {
		key: entry.widgetKey,
		geometry: copiedGeometry(entry),
		props: entry?.props && typeof entry.props === 'object' ? entry.props : null,
	})
	if (typeof entry?.slot === 'string' && entry.slot !== '') {
		result.widgets[result.widgets.length - 1].slot = entry.slot
	}
	return result
}

/**
 * The geometry of a copied widget, clamped into the grid.
 *
 * @param {object} entry The copied entry.
 * @return {{gridX: number, gridY: number, gridWidth: number, gridHeight: number}} The geometry.
 */
function copiedGeometry(entry) {
	const width = Math.min(Math.max(Number(entry?.gridWidth) || 6, 1), GRID_COLUMNS)
	return {
		gridX: Math.min(
			Math.max(Math.round(Number(entry?.gridX) || 0), 0),
			GRID_COLUMNS - width,
		),
		gridY: Math.max(Math.round(Number(entry?.gridY) || 0), 0),
		gridWidth: width,
		gridHeight: Math.max(Number(entry?.gridHeight) || 4, 1),
	}
}

/**
 * Move placements to new rows, which is how the page makes room for a widget
 * placed on taken cells or at the top (nextcloud-vue `pushedBy` and
 * `shiftedDownBy` compute the moves; pages-on-shared-widget-gallery
 * REQ-SNW-002). A move for an unknown id changes nothing.
 *
 * @param {Array<object>} widgets The placements.
 * @param {Array<{id: string, gridY: number}>} moves The new rows.
 * @return {Array<object>} New placements.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
 */
export function moveRows(widgets, moves) {
	const rows = new Map(
		(moves || []).map((move) => [
			String(move.id),
			Math.max(0, Math.round(Number(move.gridY) || 0)),
		]),
	)
	return cloneWidgets(widgets).map((widget) =>
		rows.has(String(widget.id))
			? { ...widget, gridY: rows.get(String(widget.id)) }
			: widget,
	)
}

/**
 * Place a widget AT a cell, which is what a drop onto the grid means
 * (site-nlds-widget-palette REQ-SNW-002).
 *
 * The cell is clamped into the grid rather than refused: a drop near the right
 * edge is an author aiming at the last column, not an author making a mistake,
 * and a widget placed half outside would be unreachable. A drop with no usable
 * cell falls back to `addWidget()`, so the gesture always places something.
 *
 * @param {Array<object>} widgets The placements.
 * @param {string} key The widget key.
 * @param {{gridWidth: number, gridHeight: number}} size The first size.
 * @param {{gridX: number, gridY: number}} cell Where it was dropped.
 * @param {object|null} [props] The widget's first props (a Mijn block's reference and presentation), copied.
 * @return {{widgets: Array<object>, id: string}} The new placements and the new id.
 * @spec openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#requirement-an-editor-must-be-able-to-drag-a-widget-from-the-palette-onto-the-grid-req-snw-002
 */
export function addWidgetAt(widgets, key, size, cell, props = null) {
	const x = Number(cell?.gridX)
	const y = Number(cell?.gridY)
	if (Number.isFinite(x) === false || Number.isFinite(y) === false) {
		const added = addWidget(widgets, key, size)
		if (props) {
			added.widgets[added.widgets.length - 1].props = JSON.parse(
				JSON.stringify(props),
			)
		}
		return added
	}

	return withPlacement(widgets, {
		key,
		geometry: droppedGeometry(size, { x, y }),
		props,
	})
}

/**
 * Where a dropped widget goes: clamped so the whole widget stays on the grid,
 * and never above the first row.
 *
 * @param {{gridWidth: number, gridHeight: number}|null} size The first size.
 * @param {{x: number, y: number}} at The dropped cell.
 * @return {{gridX: number, gridY: number, gridWidth: number, gridHeight: number}} The geometry.
 */
function droppedGeometry(size, at) {
	const width = Math.min(Math.max(Number(size?.gridWidth) || 6, 1), GRID_COLUMNS)
	return {
		gridX: Math.min(Math.max(Math.round(at.x), 0), GRID_COLUMNS - width),
		gridY: Math.max(Math.round(at.y), 0),
		gridWidth: width,
		gridHeight: Math.max(Number(size?.gridHeight) || 4, 1),
	}
}

/**
 * Remove a placement.
 *
 * @param {Array<object>} widgets The placements.
 * @param {string} id The placement id.
 * @return {Array<object>} The remaining placements.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
 */
export function removeWidget(widgets, id) {
	return cloneWidgets(widgets).filter((w) => w.id !== id)
}

/**
 * Take a grid engine's new geometry, merged by id.
 *
 * Only the geometry is taken: the engine owns where a widget is and nothing
 * else, and a payload that round-tripped `props` through the layout engine
 * would make the engine the owner of content it never reads.
 *
 * @param {Array<object>} widgets The placements.
 * @param {Array<object>} layout The engine's items.
 * @return {{widgets: Array<object>, changed: boolean}} The placements and whether any moved.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
 */
export function applyLayout(widgets, layout) {
	const next = cloneWidgets(widgets)
	let changed = false
	for (const item of layout || []) {
		const target = next.find((w) => w.id === item.id)
		if (target && takeGeometry(target, geometryOf(item, target))) {
			changed = true
		}
	}
	return { widgets: next, changed }
}

/**
 * @param {object} item The engine's item.
 * @param {object} target The placement it moves.
 * @return {{gridX: number, gridY: number, gridWidth: number, gridHeight: number}} The engine's geometry; a size it does not give stays.
 */
function geometryOf(item, target) {
	return {
		gridX: Number(item.gridX) || 0,
		gridY: Number(item.gridY) || 0,
		gridWidth: Number(item.gridWidth) || target.gridWidth,
		gridHeight: Number(item.gridHeight) || target.gridHeight,
	}
}

/**
 * Write a geometry onto a placement.
 *
 * @param {object} target The placement.
 * @param {object} geometry The geometry.
 * @return {boolean} Whether any value changed.
 */
function takeGeometry(target, geometry) {
	let changed = false
	for (const [key, value] of Object.entries(geometry)) {
		if (target[key] !== value) {
			target[key] = value
			changed = true
		}
	}
	return changed
}

/**
 * Write one prop on one placement; `undefined` deletes it.
 *
 * @param {Array<object>} widgets The placements.
 * @param {string} id The placement id.
 * @param {string} name The prop name.
 * @param {*} value The value.
 * @return {Array<object>} The placements.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-the-admin-designer-and-the-portal-edit-mode-must-share-one-editor-core-req-pie-002
 */
export function setWidgetProp(widgets, id, name, value) {
	const next = cloneWidgets(widgets)
	const target = next.find((w) => w.id === id)
	if (target) {
		target.props = { ...(target.props || {}) }
		if (value === undefined) {
			delete target.props[name]
		} else {
			target.props[name] = value
		}
	}
	return next
}

/**
 * Replace a placement's props wholesale, as a shared form hands them over.
 *
 * @param {Array<object>} widgets The placements.
 * @param {string} id The placement id.
 * @param {object} props The new props.
 * @return {Array<object>} The placements.
 * @spec openspec/specs/portal-page-designer/spec.md#requirement-a-widget-with-a-shared-configuration-form-must-be-configured-through-it-req-pie-003
 */
export function replaceWidgetProps(widgets, id, props) {
	const next = cloneWidgets(widgets)
	const target = next.find((w) => w.id === id)
	if (target) {
		target.props = JSON.parse(JSON.stringify(props || {}))
	}
	return next
}
