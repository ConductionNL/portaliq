#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-first-grid.spec.mjs: the first grid of a Mijn page follows its
// blockLayout in the old order (mijn-pages-on-grid REQ-MPG-005, design D6,
// board kvk/PtHomeEdit, task 5).
//
// Usage:
//   node --test tests/mijn-first-grid.spec.mjs
//
// @spec openspec/changes/mijn-pages-on-grid/specs/portal-mijn-page-grid/spec.md#requirement-an-editor-must-be-able-to-convert-a-mijn-page-by-editing-it-req-mpg-005

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { blockReference, firstGrid, originLine } from '../src/editor/mijnGrid.js'
import { mijnWidgetEntry } from '../src/editor/mijnWidgetEntries.js'
import { withBlockLayout } from '../src/site/lib/blockLayout.js'

const PAGE = {
	id: 'mijn',
	blocks: [
		{ type: 'greeting' },
		{ type: 'tasks', collection: 'taken' },
		{ type: 'cases', collection: 'zaken', display: 'folder' },
		{ type: 'detail', collection: 'gegevens' },
		{ type: 'detail', collection: 'organisatie' },
		{ type: 'messages', collection: 'berichten' },
	],
}

const LAYOUT = [
	{ type: 'greeting', place: 'top' },
	{ type: 'cases', collection: 'zaken', label: 'Mijn zaken', labels: { en: 'My cases' }, display: 'compact', open: true },
	{ type: 'detail', collection: 'organisatie', place: 'aside', label: 'Je organisatie' },
	{ type: 'messages', collection: 'berichten', hidden: true },
]

/**
 * @param {string} text The source text.
 * @param {object} [vars] Its variables.
 * @return {string} The text with the variables filled in.
 */
const fill = (text, vars = {}) => text.replace(/\{(\w+)\}/g, (_, name) => String(vars[name]))

const height = (type) => mijnWidgetEntry(type).defaultSize.gridHeight

test('the first grid follows blockLayout: top, main stacked, aside beside the last main', () => {
	const { body, origins } = firstGrid(PAGE, LAYOUT, 'dossiq', 'nl')
	assert.equal(body.type, 'grid')
	const at = body.widgets.map(({ widgetKey, gridX, gridY, gridWidth, gridHeight }) => [widgetKey, gridX, gridY, gridWidth, gridHeight])
	const top = height('greeting')
	const afterTasks = top + height('tasks')
	const details = afterTasks + height('cases')
	assert.deepEqual(at, [
		['mijnGreeting', 0, 0, 12, top],
		['mijnTasks', 0, top, 12, height('tasks')],
		['mijnCases', 0, afterTasks, 12, height('cases')],
		['mijnDetail', 0, details, 8, height('detail')],
		['mijnDetail', 8, details, 4, height('detail')],
	])
	const cases = body.widgets[2]
	assert.deepEqual(origins[cases.id], { place: 'main', index: 2 })
	assert.deepEqual(origins[body.widgets[0].id], { place: 'top', index: 0 })
	assert.deepEqual(origins[body.widgets[4].id], { place: 'aside', index: 1 })
	assert.equal(
		originLine(origins[cases.id], 'Mijn zaken', 'dossiq', fill),
		'Mijn zaken (dossiq) · was: main, 2',
	)
})

test('the strip names the old place in each part', () => {
	const tr = (text, vars) => fill({ 'at the top': 'boven', 'main, {n}': 'hoofd, {n}', 'aside, {n}': 'zijkant, {n}' }[text] || text, vars)
	assert.equal(originLine({ place: 'top', index: 0 }, 'Welkom', 'dossiq', tr), 'Welkom (dossiq) · was: boven')
	assert.equal(originLine({ place: 'main', index: 2 }, 'Mijn zaken', 'dossiq', tr), 'Mijn zaken (dossiq) · was: hoofd, 2')
	assert.equal(originLine({ place: 'aside', index: 1 }, 'Je organisatie', 'dossiq', tr), 'Je organisatie (dossiq) · was: zijkant, 1')
})

test('a widget names its block and carries its presentation', () => {
	const { body } = firstGrid(PAGE, LAYOUT, 'dossiq', 'nl')
	const cases = body.widgets.find((widget) => widget.widgetKey === 'mijnCases')
	assert.deepEqual(cases.props, {
		block: { app: 'dossiq', page: 'mijn', type: 'cases', collection: 'zaken', blockDisplay: 'folder' },
		label: 'Mijn zaken',
		labels: { en: 'My cases' },
		display: 'compact',
		open: true,
	})
	const tasks = body.widgets.find((widget) => widget.widgetKey === 'mijnTasks')
	assert.deepEqual(tasks.props, { block: { app: 'dossiq', page: 'mijn', type: 'tasks', collection: 'taken' } })
	assert.deepEqual(blockReference({ type: 'documents', collection: 'stukken', together: true }, 'dossiq', 'zaak'), {
		app: 'dossiq', page: 'zaak', type: 'documents', collection: 'stukken', blockTogether: true,
	})
})

test('a hidden block is not placed and is offered back', () => {
	const { body, hidden } = firstGrid(PAGE, LAYOUT, 'dossiq', 'nl')
	assert.equal(body.widgets.some((widget) => widget.widgetKey === 'mijnMessages'), false)
	assert.deepEqual(hidden, [{
		widgetKey: 'mijnMessages',
		props: { block: { app: 'dossiq', page: 'mijn', type: 'messages', collection: 'berichten' } },
	}])
})

test('the order is the one a resident sees today', () => {
	const ordered = {
		id: 'mijn',
		blocks: [{ type: 'tasks', collection: 'a' }, { type: 'cases', collection: 'b' }, { type: 'inbox', collection: 'c' }],
	}
	const layout = [
		{ type: 'tasks', collection: 'a', order: 3 },
		{ type: 'cases', collection: 'b', order: 1 },
		{ type: 'inbox', collection: 'c', order: 2 },
	]
	const resident = withBlockLayout(ordered, layout, 'dossiq', 'nl').blocks.map((block) => block.type)
	const grid = firstGrid(ordered, layout, 'dossiq', 'nl').body.widgets.map((widget) => widget.props.block.type)
	assert.deepEqual(grid, resident)
	assert.deepEqual(grid, ['cases', 'inbox', 'tasks'])
})

test('without a layout every block stands in main, 12 wide; an unknown type is left out', () => {
	const { body, hidden } = firstGrid({ id: 'p', blocks: [{ type: 'steps' }, { type: 'brandNew' }, { type: 'timeline' }] }, null, 'dossiq')
	assert.deepEqual(body.widgets.map((widget) => [widget.widgetKey, widget.gridX, widget.gridWidth]), [
		['mijnSteps', 0, 12],
		['mijnTimeline', 0, 12],
	])
	assert.equal(body.widgets[1].gridY, height('steps'))
	assert.deepEqual(hidden, [])
	assert.deepEqual(firstGrid(null, null, 'x').body, { type: 'grid', widgets: [] })
})

test('asides without main blocks stand in the side column under the top', () => {
	const { body } = firstGrid(
		{ id: 'p', blocks: [{ type: 'greeting' }, { type: 'calendar', collection: 'a' }, { type: 'news', collection: 'n' }] },
		[{ type: 'greeting', place: 'top' }, { type: 'calendar', collection: 'a', place: 'aside' }, { type: 'news', collection: 'n', place: 'aside' }],
		'dossiq',
	)
	const g = height('greeting')
	assert.deepEqual(body.widgets.map((widget) => [widget.widgetKey, widget.gridX, widget.gridY, widget.gridWidth]), [
		['mijnGreeting', 0, 0, 12],
		['mijnCalendar', 8, g, 4],
		['mijnNews', 8, g + height('calendar'), 4],
	])
})
