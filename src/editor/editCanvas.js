// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.

/**
 * editCanvas: the editor controller's widgets as the kit's `CnPageEditor`
 * page, and the page the editor emits back into controller actions
 * (openspec change page-grid-on-the-shared-page-editor, REQ-PIE-013; hydra
 * shared-page-editor-kit task 4.3).
 *
 * The editor runs `embedded`: every change arrives as a whole `cnPage` v1
 * page. `foldEditPage` turns it into what the controller does: the new
 * geometry (`layout`, for `applyLayout`, which ignores a layout that moves
 * nothing), the ids that left (`removed`, for `removeWidget`) and the widgets
 * the editor wrote that the controller does not have yet (`added`: a
 * duplicate, in the stored manifest-v2 shape). A widget's props, slot and id
 * never change through the canvas: configure goes through the host.
 *
 * Imports the kit's `cnPage` module by its file, not the barrel, so it runs
 * in plain Node without Vue.
 *
 * @spec openspec/changes/page-grid-on-the-shared-page-editor/specs/portal-page-designer/spec.md#requirement-the-layout-canvas-must-be-the-shared-page-editor-req-pie-013
 */

import {
	fromCnPage,
	toCnPage,
} from '@conduction/nextcloud-vue/dist/esm/utils/cnPage.js'

const FORMAT = 'manifest-v2'
const GEOMETRY = ['gridX', 'gridY', 'gridWidth', 'gridHeight']

/**
 * The controller's widgets as the editor's page.
 *
 * Each widget carries its author-facing name as `title` when `nameOf` is
 * given: the editor names a widget's actions menu and its remove dialog by
 * `title`, and falls back to the type, the widget's CODE ('Acties voor
 * nlHeading'). A stored manifest-v2 widget has no top-level `title`, so
 * `foldEditPage` drops it again from what the editor writes back.
 *
 * @param {Array<object>} widgets The controller's widgets (`{ id, widgetKey, slot, gridX, ..., props }`).
 * @param {number} [columns] The page's column count.
 * @param {(key: string) => string} [nameOf] The name an author reads for a widget key.
 * @return {{version: number, columns: number, widgets: Array<object>}} The page as `cnPage` v1.
 */
export function toEditPage(widgets, columns = 12, nameOf = null) {
	const page = toCnPage(
		{
			widgets: JSON.parse(
				JSON.stringify(Array.isArray(widgets) ? widgets : []),
			),
			columns,
		},
		FORMAT,
	)
	if (typeof nameOf === 'function') {
		page.widgets.forEach((widget) => {
			const name = nameOf(widget.type)
			if (typeof name === 'string' && name !== '') {
				widget.title = name
			}
		})
	}
	return page
}

/**
 * What one page the editor emitted means for the controller.
 *
 * @param {Array<object>} widgets The controller's widgets before the change.
 * @param {{widgets: Array<object>}} page The page the editor emitted.
 * @return {{layout: Array<object>, removed: Array<string>, added: Array<object>}}
 *   The geometry of every kept widget, the ids that left, and new widgets in the stored shape.
 */
export function foldEditPage(widgets, page) {
	const before = Array.isArray(widgets) ? widgets : []
	const known = new Set(before.map((widget) => String(widget.id)))
	const written = fromCnPage(page, FORMAT)
	const result = { layout: [], removed: [], added: [] }
	const seen = new Set()
	written.forEach((widget) => {
		const id = String(widget.id)
		if (known.has(id) && !seen.has(id)) {
			seen.add(id)
			const geometry = { id: widget.id }
			GEOMETRY.forEach((key) => {
				if (widget[key] !== undefined) {
					geometry[key] = widget[key]
				}
			})
			result.layout.push(geometry)
			return
		}
		const added = JSON.parse(JSON.stringify(widget))
		// The name toEditPage lent the editor, not a stored key.
		delete added.title
		result.added.push(added)
	})
	before.forEach((widget) => {
		if (!seen.has(String(widget.id))) {
			result.removed.push(widget.id)
		}
	})
	return result
}

/**
 * Apply one page the editor emitted to the controller: the removed widgets
 * leave, the moved ones take their geometry, a duplicate is added with its
 * own size and props. Each is the controller's own action, so its undo and
 * redo stay the controller's (REQ-PIE-004).
 *
 * @param {object} editor The controller from `createPageEditor()`.
 * @param {{widgets: Array<object>}} page The page the editor emitted.
 * @return {{layout: Array<object>, removed: Array<string>, added: Array<object>}} What was applied.
 * @spec openspec/changes/page-grid-on-the-shared-page-editor/specs/portal-page-designer/spec.md#requirement-the-layout-canvas-must-be-the-shared-page-editor-req-pie-013
 */
export function applyEditPage(editor, page) {
	const folded = foldEditPage(editor.state.widgets, page)
	folded.removed.forEach((id) => editor.removeWidget(id))
	if (folded.layout.length) {
		editor.applyLayout(folded.layout)
	}
	folded.added.forEach((entry) => editor.duplicateWidget(entry))
	return folded
}
