#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-page-grid-render.spec.mjs: a contribution page with a published grid
// draws its blocks in the grid's cells with each widget's presentation; one
// without draws through blockLayout exactly as before; never both
// (mijn-pages-on-grid REQ-MPG-003, task 4).
//
// Usage:
//   node --test tests/mijn-page-grid-render.spec.mjs
//
// @spec openspec/specs/portal-mijn-page-grid/spec.md#requirement-an-unconverted-page-must-render-through-blocklayout-a-converted-one-through-its-grid-req-mpg-003

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { freeWidgetParts, gridOf, gridParts, inReadingOrder, namesBlock, withPageGrid } from '../src/site/lib/pageGrid.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const PAGE_SOURCE = readFileSync(join(ROOT, 'src/site/pages/collections/ContributionPage.vue'), 'utf8')
const FRAME_SOURCE = readFileSync(join(ROOT, 'src/site/pages/collections/PartsFrame.js'), 'utf8')
const GRID_SOURCE = readFileSync(join(ROOT, 'src/site/lib/pageGrid.js'), 'utf8')

const ref = (type, collection, extra = {}) => ({ app: 'dossiq', page: 'zaak', type, collection, ...extra })

const PAGE = {
	id: 'zaak',
	blocks: [
		{ type: 'documents', collection: 'stukken' },
		{ type: 'steps', collection: 'zaken', display: 'list' },
		{ type: 'messages', collection: 'berichten' },
	],
	grid: {
		type: 'grid',
		widgets: [
			{ id: 'd', widgetKey: 'mijnDocuments', gridX: 8, gridY: 0, gridWidth: 4, gridHeight: 3, props: { block: ref('documents', 'stukken'), label: 'Stukken' } },
			{ id: 's', widgetKey: 'mijnSteps', gridX: 0, gridY: 0, gridWidth: 8, gridHeight: 2, props: { block: ref('steps', 'zaken', { blockDisplay: 'list' }), display: 'bars', place: 'aside', hidden: true, order: 9 } },
			{ id: 'p', widgetKey: 'nlParagraph', gridX: 0, gridY: 3, gridWidth: 12, gridHeight: 1, props: { text: 'Vragen?' } },
		],
	},
}

test('a page without a valid grid has none', () => {
	assert.equal(gridOf({ id: 'x' }), null)
	assert.equal(gridOf({ grid: { type: 'grid' } }), null)
	assert.equal(gridOf({ grid: { type: 'blocks', widgets: [] } }), null)
	assert.equal(gridOf(null), null)
	assert.equal(gridOf(PAGE), PAGE.grid)
})

test('the grid places its blocks in reading order with their own presentation', () => {
	const page = withPageGrid(PAGE, PAGE.grid, 'dossiq', 'nl')
	assert.deepEqual(page.blocks.map((block) => block.type), ['steps', 'documents'])
	const [steps, documents] = page.blocks
	assert.equal(steps.display, 'bars')
	assert.equal(documents.label, 'Stukken')
	// blockLayout's places, hidden flags and order are not the grid's business.
	assert.equal(steps.place, undefined)
	assert.equal(steps.hidden, undefined)
	assert.equal(steps.order, undefined)
	assert.deepEqual(steps.cell, { id: 's', gridX: 0, gridY: 0, gridWidth: 8, gridHeight: 2 })
	assert.equal(page.blocks.some((block) => block.type === 'messages'), false)
})

test('the steps 8 wide and the documents 4 wide stand side by side', () => {
	const page = withPageGrid(PAGE, PAGE.grid, 'dossiq', 'nl')
	const parts = gridParts(page.blocks.map((block, index) => ({ index, block })))
	assert.deepEqual(parts.map((part) => [part.place, part.style.gridColumn, part.style.gridRow]), [
		['cell', '1 / span 8', '1 / span 2'],
		['cell', '9 / span 4', '1 / span 3'],
	])
	assert.deepEqual(gridParts([{ index: 0, block: { type: 'action' } }])[0].style, { gridColumn: '1 / -1' })
})

test('a widget names only a block of its own app and page', () => {
	const block = { type: 'steps', collection: 'zaken', display: 'list' }
	assert.equal(namesBlock(ref('steps', 'zaken'), block, 'dossiq', 'zaak'), true)
	assert.equal(namesBlock(ref('steps', 'zaken'), block, 'shillinq', 'zaak'), false)
	assert.equal(namesBlock(ref('steps', 'zaken'), block, 'dossiq', 'other'), false)
	assert.equal(namesBlock(ref('steps', 'zaken', { blockDisplay: 'bars' }), block, 'dossiq', 'zaak'), false)
	assert.equal(namesBlock(ref('documents', 'stukken', { blockTogether: true }), { type: 'documents', collection: 'stukken' }, 'dossiq', 'zaak'), false)
})

test('the page draws from one source: blockLayout without a grid, the grid with one', () => {
	assert.match(PAGE_SOURCE, /if\s*\(\s*this\.pageGrid,?\s*\)\s*\{\s*\n\t+return\s*resolveBlocks\(\s*withPageGrid\(\s*/)
	assert.match(PAGE_SOURCE, /withBlockLayout\(worded, this\.portal\?\.blockLayout, app, this\.lang\)/)
	assert.match(PAGE_SOURCE, /if\s*\(\s*this\.pageGrid,?\s*\)\s*\{\s*\n\t+return\s*inReadingOrder\(\s*\[\s*\.\.\.gridParts\(\s*this\.visibleBlocks,?\s*\)/)
	assert.match(PAGE_SOURCE, /<PartsFrame :grid="Boolean\(pageGrid\)">/)
})

test('an unconverted page gets no frame element, and nothing loads GridStack', () => {
	assert.match(FRAME_SOURCE, /if \(!this\.grid\) \{\n\t+return parts\n/)
	for (const source of [PAGE_SOURCE, FRAME_SOURCE, GRID_SOURCE]) {
		assert.doesNotMatch(source, /(import|require)[^\n]*gridstack/i)
	}
})

test('a widget that names no block stands in its cell, in reading order with the blocks', () => {
	const page = withPageGrid(PAGE, PAGE.grid, 'dossiq', 'nl')
	const free = freeWidgetParts(PAGE.grid)
	assert.deepEqual(free.map((part) => [part.widget.widgetKey, part.widget.props, part.style.gridColumn, part.style.gridRow]), [
		['nlParagraph', { text: 'Vragen?' }, '1 / span 12', '4 / span 1'],
	])
	const parts = inReadingOrder([...gridParts(page.blocks.map((block, index) => ({ index, block }))), ...free])
	assert.deepEqual(parts.map((part) => part.key), ['cell-s', 'cell-d', 'cell-p'])
	assert.deepEqual(inReadingOrder([{ key: 'loose', cell: null }, { key: 'a', cell: { gridX: 0, gridY: 2 } }]).map((part) => part.key), ['a', 'loose'])
})

test('a mijn widget without a block, and a block widget, are not free widgets', () => {
	const grid = { widgets: [
		{ id: 'm', widgetKey: 'mijnCases', props: {} },
		{ id: 'b', widgetKey: 'mijnSteps', props: { block: ref('steps', 'zaken') } },
		null,
	] }
	assert.deepEqual(freeWidgetParts(grid), [])
	assert.deepEqual(freeWidgetParts(null), [])
})

test('the page mounts a free widget through the public renderer and its props', () => {
	assert.match(PAGE_SOURCE, /return\s*inReadingOrder\(\s*\[\s*\.\.\.gridParts\(\s*this\.visibleBlocks,?\s*\),\s*\.\.\.freeWidgetParts\(\s*this\.pageGrid,?\s*\),?\s*\],?\s*\)/)
	assert.match(PAGE_SOURCE, /<GridFreeWidget\n\t+v-if="part\.widget"/)
	assert.match(PAGE_SOURCE, /GridFreeWidget: defineAsyncComponent\(\(\) => import\('\.\/GridFreeWidget\.vue'\)\)/)
	const free = readFileSync(join(ROOT, 'src/site/pages/collections/GridFreeWidget.vue'), 'utf8')
	assert.match(free, /return publicWidgetFor\(this\.widget\.widgetKey\)/)
	assert.match(free, /const props = publicWidgetProps\(\s*this\.widget,\s*\{\s*portal:\s*this\.portal,\s*signedIn:\s*true\s*,?\s*\},?\s*\)/)
})
