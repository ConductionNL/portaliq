#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// widget-palette.spec.mjs: the palette's groups and its search
// (site-nlds-widget-palette REQ-SNW-001), and placing a widget by drop, by
// click and by key (REQ-SNW-002).
//
// Grouping, searching and the cell a drop means are plain functions, so this
// runs them without a browser. The gesture itself is one line of Vue over
// these answers; what could go wrong silently is the arithmetic and the
// matching, and that is what is asserted here.
//
// Usage:
//   node --test tests/widget-palette.spec.mjs

import assert from 'node:assert/strict'
import { existsSync, readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { cellFromDrop, GRID_COLUMNS } from '../src/editor/geometry.js'
import { addWidget, addWidgetAt, moveRows } from '../src/editor/gridModel.js'
import {
	DUTCH_LABELS,
	matchesQuery,
	NOT_PUBLIC_GROUP,
	PALETTE_GROUPS,
	paletteGroups,
	paletteHitCount,
	paletteLabel,
} from '../src/lib/widgetPalette.js'

/** A catalogue to group and search, in the shape `widgetCatalogue()` answers. */
const CATALOGUE = [
	{
		key: 'nlLink',
		label: 'Link',
		publicSafe: true,
		reason: '',
		group: 'content',
		nlds: 'Link',
		synonyms: ['hyperlink', 'verwijzing', 'koppeling'],
	},
	{
		key: 'nlCases',
		label: 'Zaakkaarten',
		publicSafe: true,
		reason: '',
		group: 'mijn',
		nlds: 'Case Card',
		synonyms: ['zaak', 'mijn zaken', 'dossier'],
	},
	{
		key: 'siteNavigation',
		label: 'Site navigation',
		publicSafe: true,
		reason: '',
		group: '',
		nlds: '',
		synonyms: [],
	},
	{
		key: 'form',
		label: 'form',
		publicSafe: true,
		reason: '',
		group: '',
		nlds: '',
		synonyms: [],
	},
	{
		key: 'table',
		label: 'Tabel',
		publicSafe: false,
		reason: 'Deze widget wordt niet getoond op een openbare pagina.',
		group: '',
		nlds: '',
		synonyms: [],
	},
]

test('the palette shows the six groups in order, and what is not public last', () => {
	assert.deepEqual(
		PALETTE_GROUPS.map((entry) => entry.label),
		['Inhoud', 'Navigatie', 'Formulieren', 'Terugkoppeling', 'Mijn omgeving', 'Opmaak'],
	)

	const groups = paletteGroups(CATALOGUE)
	assert.deepEqual(
		groups.map((group) => group.group),
		['content', 'mijn', 'other', NOT_PUBLIC_GROUP.group],
		'a group with nothing in it is left out, and the not-public entries come last',
	)
	assert.deepEqual(
		groups.at(-1).entries.map((entry) => entry.key),
		['table'],
	)
})

test('an author types the word for the thing, not the design system name', () => {
	// The search reads the Dutch label, the synonyms, the NL Design System
	// name and the key. "zaak" is the case cards' synonym and appears in no
	// label; a search that read labels alone would find nothing.
	const zaak = paletteGroups(CATALOGUE, 'zaak')
	assert.deepEqual(
		zaak.flatMap((group) => group.entries.map((entry) => entry.key)),
		['nlCases'],
	)
	assert.equal(paletteHitCount(CATALOGUE, 'zaak'), 1, 'the number the palette announces')

	// Each of the four haystacks on its own.
	assert.ok(matchesQuery(CATALOGUE[0], 'Link'), 'the label')
	assert.ok(matchesQuery(CATALOGUE[0], 'koppeling'), 'a synonym')
	assert.ok(matchesQuery(CATALOGUE[1], 'case card'), 'the NL Design System name')
	assert.ok(matchesQuery(CATALOGUE[1], 'nlcases'), 'the key')

	// Case and part words both match, and a word nothing answers to finds
	// nothing rather than everything.
	assert.ok(matchesQuery(CATALOGUE[1], 'ZAAK'))
	assert.ok(matchesQuery(CATALOGUE[1], 'doss'))
	assert.equal(paletteHitCount(CATALOGUE, 'parkeervergunning'), 0)
	assert.deepEqual(paletteGroups(CATALOGUE, 'parkeervergunning'), [])

	// An empty search is not a filter.
	assert.equal(paletteHitCount(CATALOGUE, ''), CATALOGUE.length)
	assert.equal(paletteHitCount(CATALOGUE, '   '), CATALOGUE.length)
})

test('the two widgets whose own name is English read Dutch in the palette', () => {
	// T2 names these two: an author read "Site navigation" and "form", which
	// is the key dressed up rather than a label.
	assert.equal(paletteLabel(CATALOGUE[2]), 'Menu van deze site')
	assert.equal(paletteLabel(CATALOGUE[3]), 'Formulier')
	assert.deepEqual(Object.keys(DUTCH_LABELS), ['siteNavigation', 'form'])

	// And they are findable by that Dutch label, which is the point of giving
	// them one.
	assert.equal(paletteHitCount(CATALOGUE, 'menu'), 1)
	assert.equal(paletteHitCount(CATALOGUE, 'formulier'), 1)

	// Every widget an author may place reads something other than its key.
	for (const group of paletteGroups(CATALOGUE)) {
		for (const entry of group.entries) {
			assert.notEqual(entry.label, entry.key, `${entry.key} reads as its own key`)
		}
	}
})

test('a drop lands in the cell it was aimed at, clamped into the grid', () => {
	// A canvas 1200 wide starting at x=10: half way across is column 6.
	assert.deepEqual(
		cellFromDrop({ x: 610, y: 120, left: 10, top: 0, width: 1200 }),
		{ gridX: 6, gridY: 2 },
	)

	// The right edge is the last column, not column 12, which does not exist.
	assert.deepEqual(
		cellFromDrop({ x: 1210, y: 0, left: 10, top: 0, width: 1200 }),
		{ gridX: GRID_COLUMNS - 1, gridY: 0 },
	)

	// Above and left of the canvas is the first cell, not a negative one.
	assert.deepEqual(cellFromDrop({ x: -50, y: -50, left: 0, top: 0, width: 1200 }), {
		gridX: 0,
		gridY: 0,
	})

	// An unmeasurable canvas (an empty page before layout) is the first cell.
	assert.deepEqual(cellFromDrop({ x: 100, y: 100, left: 0, top: 0, width: 0 }), {
		gridX: 0,
		gridY: 0,
	})
})

test('a dropped widget keeps its whole width on the grid', () => {
	const dropped = addWidgetAt([], 'nlLink', { gridWidth: 4, gridHeight: 2 }, { gridX: 11, gridY: 3 })
	const placed = dropped.widgets[0]

	assert.equal(placed.gridX + placed.gridWidth, GRID_COLUMNS, 'pushed in, not cut off')
	assert.equal(placed.gridY, 3)
	assert.equal(placed.widgetKey, 'nlLink')
	assert.equal(placed.id, 'nlLink-1', 'its own identifier')
	assert.deepEqual(placed.props, {})

	// A drop with no usable cell still places something: the gesture must not
	// be able to do nothing at all.
	const nowhere = addWidgetAt([], 'nlLink', { gridWidth: 4, gridHeight: 2 }, null)
	assert.equal(nowhere.widgets.length, 1)
})

test('placing without a pointer puts the widget where an author will find it', () => {
	// REQ-SNW-002: a click or Enter on a palette entry places the widget. The
	// dialog's entry IS a button, so the browser fires the same click for both
	// and this is the placement they share. It appends below everything, which
	// `addWidget` documents as deliberate: a widget squeezed into a gap in the
	// middle looks like nothing happened.
	const first = addWidget([], 'nlLink', { gridWidth: 3, gridHeight: 1 })
	assert.deepEqual(
		{ x: first.widgets[0].gridX, y: first.widgets[0].gridY },
		{ x: 0, y: 0 },
		'on an empty page the first cell is also the one below everything',
	)

	const second = addWidget(first.widgets, 'nlLink', { gridWidth: 3, gridHeight: 1 })
	assert.equal(second.widgets[1].gridY, 1, 'the next one is below the first')
	assert.equal(second.widgets[1].id, 'nlLink-2', 'and has its own identifier')

	// Two ways in, one result: a drop on the cell a keyboard placement would
	// choose produces the same geometry, so neither gesture is a different
	// feature.
	const dropped = addWidgetAt(first.widgets, 'nlLink', { gridWidth: 3, gridHeight: 1 }, { gridX: 0, gridY: 1 })
	assert.deepEqual(
		{ x: dropped.widgets[1].gridX, y: dropped.widgets[1].gridY, w: dropped.widgets[1].gridWidth },
		{
			x: second.widgets[1].gridX,
			y: second.widgets[1].gridY,
			w: second.widgets[1].gridWidth,
		},
	)
})

// ---------------------------------------------------------------------------
// THE PALETTE MUST NOT COVER ITS OWN DROP TARGET (REQ-SNW-002).
//
// Found live on 4 Oct 2026 and not by any test: the palette was an `aria-modal`
// NcDialog with a full-screen backdrop, so while it was open the canvas behind
// it took no pointer at ANY coordinate. Playwright's drop over
// `designer-canvas` was intercepted by the dialog's own header after 164
// retries. Every unit test above still passed, because grouping, matching and
// `cellFromDrop` were all correct: the gesture was wired and walled off.
//
// So these read the wiring the arithmetic cannot see. They are source
// assertions rather than mounts because this repo has no browser in its unit
// run, and a mount without layout cannot tell a backdrop from no backdrop
// either. Each one names the fault it would catch.
// ---------------------------------------------------------------------------

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const source = (path) => readFileSync(join(ROOT, path), 'utf8')

/**
 * A file's code with its comments taken out.
 *
 * ⚠️ THE COMMENTS ARE WHY THIS EXISTS. The checks below forbid `NcDialog` and
 * `aria-modal`, and the panel's own header explains at length that it used to be
 * both. Matching the raw file failed on that explanation, which is a test
 * failing on its own documentation: the first run of this test caught the
 * sentence, not the code.
 *
 * @param {string} path The file, relative to the repository root.
 * @return {string} The file without HTML, block or line comments.
 */
function code(path) {
	return source(path)
		.replace(/<!--[\s\S]*?-->/g, '')
		.replace(/\/\*[\s\S]*?\*\//g, '')
		.replace(/^\s*\/\/.*$/gm, '')
}

test('the editor mounts the shared page editor, which brings the picker and its drop outline; no host mounts one', () => {
	const editor = code('src/editor/PageGridEditor.vue')

	// One picker for every page builder (pages-on-shared-widget-gallery D4),
	// now inside the kit's page editor (page-grid-on-the-shared-page-editor
	// REQ-PIE-013): it collapses to a tray while a card is dragged, so nothing
	// of it covers the canvas (REQ-SNW-004), and the kit's outline takes the drop.
	const panes = editor.indexOf('page-grid-editor__panes')
	const kit = editor.indexOf('<CnPageEditor')
	assert.ok(panes > -1 && kit > panes, 'the kit editor is in the editor')
	assert.match(editor, /:catalogue="pickerCards"/)
	assert.match(editor, /:kinds="pickerKinds"/)
	assert.match(editor, /:sections="pickerSections"/)
	assert.match(editor, /:includeRegistry="false"/)
	assert.match(editor, /:hostAdds="true"/)
	assert.match(editor, /@add="onPickerAdd"/)
	// The kit owns the picker, the outline and the grid now.
	assert.doesNotMatch(editor, /<CnWidgetPicker|<CnWidgetDropOutline|<CnDashboardGrid/)
	assert.doesNotMatch(editor, /WidgetPalettePanel|paletteDrag|PALETTE_DRAG_TYPE/)
	// The host's button and the kit's picker stay one state.
	assert.match(editor, /instance\.\$watch\('pickerOpen'/)
	assert.match(editor, /kit\.openPicker\(\)/)

	// NO HOST MOUNTS IT: a host only says whether it is open, and its button
	// says it opens a dialog.
	for (const host of [
		'src/views/PageLayoutDesigner.vue',
		'src/editor/SiteEditMode.vue',
	]) {
		const text = code(host)
		assert.doesNotMatch(text, /WidgetPalette|CnWidgetPicker/, `${host} mounts a picker itself`)
		assert.match(text, /v-model:paletteOpen="paletteOpen"/, host)
		assert.match(text, /:aria-expanded="paletteOpen"/, host)
		assert.match(text, /aria-haspopup="dialog"/, host)
	}
})

test('the old palette and its drag type are gone', () => {
	assert.equal(existsSync(join(ROOT, 'src/editor/WidgetPalettePanel.vue')), false)
	assert.equal(existsSync(join(ROOT, 'src/editor/paletteDrag.js')), false)
})

test('a placed card goes to the picker\'s spot, the page making the room it asks for', () => {
	const editor = code('src/editor/PageGridEditor.vue')
	const place = editor.slice(editor.indexOf('place(card, spot) {'))
	// A greyed card is never placed.
	assert.match(place, /if \(!card \|\| card\.unavailable \|\| !spot\) \{\s*return/)
	// Top moves every widget down; taken cells push the widgets below down.
	assert.match(place, /spot\.makeRoom === 'all'[\s\S]*?shiftedDownBy\(spot, this\.state\.widgets\)/)
	assert.match(place, /else if \(spot\.makeRoom\)[\s\S]*?pushedBy\(spot, this\.state\.widgets\)/)
	// A Mijn block card places its block's widget with its reference (mijn-pages-on-grid REQ-MPG-006).
	assert.match(place, /this\.editor\.addWidgetAt\(\s*card\.widgetKey\s*\|\|\s*card\.type,\s*\{\s*gridX:\s*spot\.x,\s*gridY:\s*spot\.y\s*,?\s*\},\s*moves,\s*card\.props\s*\|\|\s*null,?\s*\)\s*this\.configureNewWidget\(\s*,?\s*\)/)
	// A drop on the kit's outline arrives as the same add (hostAdds).
	assert.match(editor, /onPickerAdd\(\{ card, spot \}\) \{\s*this\.place\(card, spot\)/)
})

test('an empty canvas is big enough to drop on', () => {
	// A page with no widgets renders one line of hint text. Without a minimum
	// height there is nothing under the pointer to drop onto, and the drop lands
	// on whatever follows the editor.
	const editor = source('src/editor/PageGridEditor.vue')
	const block = editor.slice(editor.indexOf('.page-grid-editor__canvas {'))
	const height = block.match(/min-height:\s*(\d+)px/)
	assert.ok(height, 'the canvas declares a minimum height')
	assert.ok(Number(height[1]) >= 120, `the canvas is ${height[1]}px tall when empty`)
})

test('making room moves the named placements to their new rows and nothing else', () => {
	const widgets = [
		{ id: 'a', widgetKey: 'markdown', gridX: 0, gridY: 0, gridWidth: 12, gridHeight: 2, props: {} },
		{ id: 'b', widgetKey: 'heading', gridX: 0, gridY: 2, gridWidth: 6, gridHeight: 2, props: {} },
	]
	const moved = moveRows(widgets, [{ id: 'b', gridY: 5 }, { id: 'gone', gridY: 9 }])
	assert.deepEqual(moved.map((w) => [w.id, w.gridY]), [['a', 0], ['b', 5]])
	assert.equal(widgets[1].gridY, 2, 'the input is not changed')
})
