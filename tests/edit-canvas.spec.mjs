#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// edit-canvas.spec.mjs: the page editor's canvas (CnPageEditor) folds back
// into the editor controller (page-grid-on-the-shared-page-editor tasks 1.1,
// 1.2, REQ-PIE-013). Every page portaliq ships folds back to its own geometry
// with nothing removed or added; a move is geometry only; a remove and a
// duplicate are reported.
//
// Usage:
//   node --test tests/edit-canvas.spec.mjs

import assert from 'node:assert/strict'
import { readdirSync, readFileSync, statSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { applyEditPage, foldEditPage, toEditPage } from '../src/editor/editCanvas.js'
import { createPageEditor } from '../src/editor/pageEditor.js'
import { createPageSaver } from '../src/editor/pageSaver.js'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')

function jsonFiles(dir) {
	return readdirSync(dir).flatMap((name) => {
		const path = join(dir, name)
		if (statSync(path).isDirectory()) {
			return jsonFiles(path)
		}
		return name.endsWith('.json') ? [path] : []
	})
}

function pagesIn(node, found = []) {
	if (Array.isArray(node)) {
		node.forEach((item) => pagesIn(item, found))
	} else if (node && typeof node === 'object') {
		if (Array.isArray(node.widgets) && node.widgets.some((entry) => entry && typeof entry === 'object' && 'widgetKey' in entry)) {
			found.push(node)
		} else {
			Object.values(node).forEach((value) => pagesIn(value, found))
		}
	}
	return found
}

const PAGE = [
	{ id: 'a', widgetKey: 'nlText', slot: 'main', gridX: 0, gridY: 0, gridWidth: 6, gridHeight: 2, props: { text: 'Hallo' } },
	{ id: 'b', widgetKey: 'nlImage', slot: 'main', gridX: 6, gridY: 0, gridWidth: 6, gridHeight: 4, props: { src: '/x.png' } },
]

test('every shipped page folds back to its own geometry, nothing removed or added', () => {
	const pages = jsonFiles(join(root, 'lib', 'Settings')).flatMap((file) => pagesIn(JSON.parse(readFileSync(file, 'utf8'))))
	assert.ok(pages.length > 0)
	for (const page of pages) {
		const widgets = page.widgets.filter((entry) => entry && entry.id !== undefined)
		const folded = foldEditPage(widgets, toEditPage(widgets))
		assert.deepEqual(folded.removed, [])
		assert.deepEqual(folded.added, [])
		folded.layout.forEach((geometry) => {
			const own = widgets.find((widget) => String(widget.id) === String(geometry.id))
			for (const key of ['gridX', 'gridY', 'gridWidth', 'gridHeight']) {
				if (geometry[key] !== undefined) {
					assert.equal(geometry[key], own[key], `${own.id} ${key}`)
				}
			}
		})
	}
})

test('a move is geometry only', () => {
	const page = toEditPage(PAGE)
	page.widgets[0].gridX = 6
	page.widgets[0].gridY = 4
	const folded = foldEditPage(PAGE, page)
	assert.deepEqual(folded.layout[0], { id: 'a', gridX: 6, gridY: 4, gridWidth: 6, gridHeight: 2 })
	assert.deepEqual(Object.keys(folded.layout[0]).sort(), ['gridHeight', 'gridWidth', 'gridX', 'gridY', 'id'])
	assert.deepEqual(folded.removed, [])
})

test('a removed widget is reported', () => {
	const page = toEditPage(PAGE)
	page.widgets = page.widgets.filter((widget) => widget.id !== 'b')
	assert.deepEqual(foldEditPage(PAGE, page).removed, ['b'])
})

test('a duplicate comes back in the stored shape with its props', () => {
	const page = toEditPage(PAGE)
	page.widgets.push({ ...JSON.parse(JSON.stringify(page.widgets[0])), id: 'a-copy', gridY: 6 })
	const folded = foldEditPage(PAGE, page)
	assert.equal(folded.added.length, 1)
	assert.equal(folded.added[0].id, 'a-copy')
	assert.equal(folded.added[0].widgetKey, 'nlText')
	assert.deepEqual(folded.added[0].props, { text: 'Hallo' })
})

// cov-pw-d4 13 Dec: the editor names a widget's actions menu by `title`, else
// its type: the canvas lends it the author's name, never stored back.
test('each widget carries its author name as title, and a duplicate does not store it', () => {
	const names = { nlText: 'Tekst', nlImage: 'Afbeelding' }
	const page = toEditPage(PAGE, 12, (key) => names[key])
	assert.deepEqual(page.widgets.map((widget) => widget.title), ['Tekst', 'Afbeelding'])
	assert.equal(toEditPage(PAGE).widgets[0].title, undefined)
	page.widgets.push({ ...JSON.parse(JSON.stringify(page.widgets[0])), id: 'a-copy', gridY: 6 })
	const folded = foldEditPage(PAGE, page)
	assert.equal(folded.added.length, 1)
	assert.equal('title' in folded.added[0], false)
	assert.deepEqual(folded.removed, [])
})

// Tasks 2.1-2.3: the canvas drives the controller, whose undo stays one step per edit.
async function controllerWith(widgets) {
	const stored = { title: 'Over ons', route: '/over-ons', portal: 'p', status: 'published', '@self': { updated: '2026-12-08T10:00:00+00:00' }, body: { type: 'grid', widgets } }
	const saver = createPageSaver({
		get: async () => ({ data: JSON.parse(JSON.stringify(stored)) }),
		put: async (url, payload) => ({ data: payload }),
		url: (id) => `/x/${id}`,
	})
	const editor = createPageEditor({ saver, pageId: 'p1', t: (app, text) => text })
	await editor.load()
	return editor
}

test('a page the editor emits applies as the controller\'s own actions, each undoable', async () => {
	const editor = await controllerWith(JSON.parse(JSON.stringify(PAGE)))
	assert.equal(editor.state.widgets.length, 2)

	// A move: geometry only, one undo step.
	const moved = toEditPage(editor.state.widgets)
	moved.widgets[0].gridY = 5
	applyEditPage(editor, moved)
	assert.equal(editor.state.widgets.find((w) => w.id === 'a').gridY, 5)
	assert.deepEqual(editor.state.widgets.find((w) => w.id === 'a').props, { text: 'Hallo' })
	editor.undo()
	assert.equal(editor.state.widgets.find((w) => w.id === 'a').gridY, 0)

	// A remove.
	const removed = toEditPage(editor.state.widgets)
	removed.widgets = removed.widgets.filter((w) => w.id !== 'b')
	applyEditPage(editor, removed)
	assert.deepEqual(editor.state.widgets.map((w) => w.id), ['a'])
	editor.undo()
	assert.deepEqual(editor.state.widgets.map((w) => w.id).sort(), ['a', 'b'])

	// A duplicate: its size, slot and props, under a new id the controller gives.
	const twin = toEditPage(editor.state.widgets)
	twin.widgets.push({ ...JSON.parse(JSON.stringify(twin.widgets[1])), id: 'widget-3', gridY: 8 })
	applyEditPage(editor, twin)
	assert.equal(editor.state.widgets.length, 3)
	const copy = editor.state.widgets[2]
	assert.notEqual(copy.id, 'b')
	assert.notEqual(copy.id, 'widget-3')
	assert.deepEqual([copy.widgetKey, copy.slot, copy.gridX, copy.gridY, copy.gridWidth, copy.gridHeight], ['nlImage', 'main', 6, 8, 6, 4])
	assert.deepEqual(copy.props, { src: '/x.png' })
	assert.equal(editor.state.selectedId, copy.id)
	editor.undo()
	assert.equal(editor.state.widgets.length, 2)

	// The page the controller now holds folds back with nothing to do.
	const same = applyEditPage(editor, toEditPage(editor.state.widgets))
	assert.deepEqual([same.removed, same.added], [[], []])
})
