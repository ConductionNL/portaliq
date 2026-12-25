#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-figures.spec.mjs: the figures block of a portal-declared overview
// (portal-declared-overview): a figure counts a collection's rows, counts
// the rows that match a filter or shows one field, and without a source or
// on a failed read shows the portal's calm empty value, never an error or 0.
//
// Usage:
//   node --test tests/mijn-figures.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	DEFAULT_EMPTY,
	figureNoteOf,
	figureRowNoteOf,
	figureShownOf,
	figuresIn,
	figureSources,
	figureStateOf,
	figureValueOf,
	sourceOf,
} from '../src/site/components/mijn/figures.js'

const tickets = [
	{ id: 'T-1', status: 'open' },
	{ id: 'T-2', status: 'waiting' },
	{ id: 'T-3', status: 'closed' },
	{ id: 'T-4', status: 'open' },
]

test('a figure without a source shows the empty value', () => {
	const [figure] = figuresIn([{ label: 'Uptime', empty: 'Nog niet gemeten' }], 'nl')
	assert.deepEqual(figureValueOf(figure, null), { value: 'Nog niet gemeten', known: false })
	assert.deepEqual(figureValueOf(figure, tickets), { value: 'Nog niet gemeten', known: false })
})

test('a figure counts the rows that match its filter', () => {
	const [figure] = figuresIn([{
		label: 'Open tickets',
		source: { app: 'pipelinq', collection: 'clientRequests', where: { field: 'status', in: ['open', 'waiting'] } },
	}], 'nl')
	assert.deepEqual(figureValueOf(figure, tickets), { value: '3', known: true })
})

test('a figure without a filter counts every row, and zero rows is a real zero', () => {
	const [figure] = figuresIn([{ label: 'Tickets', source: { collection: 'clientRequests' } }], 'nl')
	assert.equal(figureValueOf(figure, tickets).value, '4')
	assert.deepEqual(figureValueOf(figure, []), { value: '0', known: true })
})

test('a failed read or unknown rows show the empty value, not zero', () => {
	const [figure] = figuresIn([{ label: 'Facturen', empty: 'Nog niet bekend', source: { collection: 'salesInvoices' } }], 'nl')
	assert.equal(figureValueOf(figure, [], true).value, 'Nog niet bekend')
	assert.equal(figureValueOf(figure, null).value, 'Nog niet bekend')
})

test('a field figure shows the first row\'s value, else the empty value', () => {
	const [figure] = figuresIn([{ label: 'Versie', source: { collection: 'clientEnvironments', field: 'version' } }], 'nl')
	assert.equal(figureValueOf(figure, [{ version: '31.0.4' }]).value, '31.0.4')
	assert.equal(figureValueOf(figure, [{ version: '' }]).value, DEFAULT_EMPTY)
	assert.equal(figureValueOf(figure, [{ version: 99.9 }]).value, '99.9')
})

test('labels, notes and empty values follow the page language', () => {
	const [figure] = figuresIn([{
		label: 'Beschikbaarheid', labels: { en: 'Availability' },
		empty: 'Nog niet bekend', empties: { en: 'Not known yet' },
		note: 'deze maand', notes: { en: 'this month' },
	}], 'en-GB')
	assert.equal(figure.label, 'Availability')
	assert.equal(figure.empty, 'Not known yet')
	assert.equal(figure.note, 'this month')
})

test('a figure without a label is left out, and keys are stable', () => {
	const figures = figuresIn([{ label: '' }, { label: 'A' }, { key: 'b', label: 'B' }], 'nl')
	assert.deepEqual(figures.map((f) => f.key), ['figure-1', 'b'])
})

test('a source needs a collection, and each collection is read once', () => {
	assert.equal(sourceOf({ app: 'pipelinq' }), null)
	assert.equal(sourceOf(['x']), null)
	const figures = figuresIn([
		{ label: 'A', source: { app: 'pipelinq', collection: 'clientRequests' } },
		{ label: 'B', source: { app: 'pipelinq', collection: 'clientRequests', where: { field: 'status', in: ['open'] } } },
		{ label: 'C', source: { app: 'shillinq', collection: 'salesInvoices' } },
		{ label: 'D' },
	], 'nl')
	assert.deepEqual(figureSources(figures), [
		{ app: 'pipelinq', collection: 'clientRequests' },
		{ app: 'shillinq', collection: 'salesInvoices' },
	])
})

test('a block of an app that does not contribute keeps its card when it wrote an empty sentence', async () => {
	const { declaredOverviewOf, ownTasksBlock } = await import('../src/site/components/mijn/home.js')
	const items = declaredOverviewOf([
		{ type: 'detail', app: 'stackiq', collection: 'clientEnvironments', label: 'Je omgeving', empty: 'Je omgeving staat hier zodra we die voor je hebben ingericht.' },
		{ type: 'collection', app: 'pipelinq', collection: 'clientRequests', empties: { en: 'You have no open tickets.' } },
		{ type: 'collection', app: 'stackiq', collection: 'clientMaintenance', empty: '   ' },
		{ type: 'tasks', app: 'pipelinq', empty: 'Niets te doen.' },
	], [])
	assert.deepEqual(items.map((item) => [item.block.type, item.contribution, item.absent]), [
		['detail', null, true],
		['collection', null, true],
		['tasks', null, true],
	])
	// An app's absent task block is not the portal's own task list.
	assert.equal(ownTasksBlock(items[2]), false)
	// With the contribution the block draws as before, not as an absent card.
	const live = declaredOverviewOf([{ type: 'detail', app: 'stackiq', empty: 'x' }], [{ app: 'stackiq' }])
	assert.equal(live[0].absent, undefined)
	assert.equal(live[0].contribution.app, 'stackiq')
})

test('a declared overview keeps its order and drops an app that does not contribute', async () => {
	const { declaredOverviewOf } = await import('../src/site/components/mijn/home.js')
	const contributions = [{ app: 'pipelinq' }, { app: 'stackiq' }]
	const blocks = declaredOverviewOf([
		{ type: 'greeting' },
		{ type: 'figures', figures: [] },
		{ type: 'collection', app: 'stackiq', collection: 'clientEnvironments' },
		{ type: 'collection', app: 'shillinq', collection: 'salesInvoices' },
		{ type: 'collection', app: 'pipelinq', collection: 'clientRequests' },
		{ type: 'collection' },
		null,
	], contributions)
	assert.deepEqual(blocks.map((b) => [b.block.type, b.contribution?.app ?? null]), [
		['greeting', null],
		['figures', null],
		['collection', 'stackiq'],
		['collection', 'pipelinq'],
	])
	assert.equal(declaredOverviewOf(null, contributions), null)
	assert.equal(declaredOverviewOf([], contributions), null)
})

test('a declared overview block heads in the page language (env-portal-match-1220 B)', async () => {
	const { declaredOverviewOf, blockIn, overviewIn } = await import('../src/site/components/mijn/home.js')
	const contributions = [{ app: 'stackiq' }]
	const overview = [{
		type: 'detail',
		app: 'stackiq',
		collection: 'clientEnvironments',
		label: 'Je omgeving',
		labels: { en: 'Your environment' },
	}]
	assert.equal(declaredOverviewOf(overviewIn(overview, 'en-GB'), contributions)[0].block.label, 'Your environment')
	assert.equal(declaredOverviewOf(overviewIn(overview, 'nl'), contributions)[0].block.label, 'Je omgeving')
	assert.equal(declaredOverviewOf(overviewIn(overview, ''), contributions)[0].block.label, 'Je omgeving')
	assert.equal(overviewIn(null, 'en'), null)
	assert.equal(blockIn({ label: 'Tickets', labels: { 'en-GB': ' Tickets (GB) ' } }, 'en-GB').label, 'Tickets (GB)')
	assert.equal(blockIn({ label: 'Tickets', labels: { en: '  ' } }, 'en').label, 'Tickets')
	assert.equal(blockIn(null, 'en'), null)
})

test('a figure reads the collection of the app it names, or nothing', async () => {
	const { figureCollectionOf } = await import('../src/site/components/mijn/figures.js')
	const requests = { id: 'clientRequests', endpoint: '/x' }
	const contributions = [
		{ app: 'pipelinq', collections: [requests] },
		{ app: 'stackiq', collections: [{ id: 'clientEnvironments' }] },
	]
	assert.equal(figureCollectionOf({ app: 'pipelinq', collection: 'clientRequests' }, contributions), requests)
	assert.equal(figureCollectionOf({ app: 'shillinq', collection: 'clientRequests' }, contributions), null)
	assert.equal(figureCollectionOf({ app: 'stackiq', collection: 'clientRequests' }, contributions), null)
	assert.equal(figureCollectionOf(null, contributions), null)
	assert.equal(figureCollectionOf({ app: 'pipelinq', collection: 'clientRequests' }, null), null)
})

test('the overview\'s own tasks block is drawn by the overview, an app\'s by the app (env-portal-data-r5)', async () => {
	const { declaredOverviewOf, ownTasksBlock } = await import('../src/site/components/mijn/home.js')
	const { resolveBlocks } = await import('../src/site/pages/collections/pageBlocks.js')
	const items = declaredOverviewOf(
		[{ type: 'tasks', place: 'aside' }, { type: 'tasks', app: 'pipelinq', collection: 'myTasks' }],
		[{ app: 'pipelinq', collections: [{ id: 'myTasks' }] }],
	)
	assert.equal(items.length, 2)
	// The own block has no collection: as a contributed block it drew nothing.
	assert.equal(resolveBlocks({ id: '__overview__', blocks: [items[0].block] }, null)[0].kind, 'none')
	assert.equal(ownTasksBlock(items[0]), true)
	assert.equal(ownTasksBlock(items[1]), false)
	const { readFile: read } = await import('node:fs/promises')
	const source = await read(new URL('../src/site/components/mijn/MijnHome.vue', import.meta.url), 'utf8')
	assert.match(source, /v-else-if="ownsTasks\(item\)"/)
})

test('a widget block of the overview mounts a public live widget, else it stays out', async () => {
	const { declaredOverviewOf, overviewWidgetOf } = await import('../src/site/components/mijn/home.js')
	const items = declaredOverviewOf(
		[
			{ type: 'greeting' },
			{ type: 'widget', place: 'main', widget: { widgetKey: 'nlOwnUsage', props: { label: 'Opslag en gebruikers', app: 'stackiq' } } },
			{ type: 'widget' },
			{ type: 'widget', widget: { widgetKey: 'mijnCases' } },
		],
		[],
	)
	assert.deepEqual(items.map((item) => item.block.type), ['greeting', 'widget'])
	assert.deepEqual(overviewWidgetOf(items[1].block, 1), {
		id: 'overview-1-nlOwnUsage',
		widgetKey: 'nlOwnUsage',
		props: { label: 'Opslag en gebruikers', app: 'stackiq' },
	})
	assert.equal(overviewWidgetOf({ type: 'widget' }), null)
	const { readFile: read } = await import('node:fs/promises')
	const source = await read(new URL('../src/site/components/mijn/MijnHome.vue', import.meta.url), 'utf8')
	assert.match(source, /v-else-if="item\.block\.type === 'widget'"/)
})

test('an empty figure shows its own note or none, never the note of a value', () => {
	const [invoices, uptime] = figuresIn(
		[
			{ key: 'invoices', label: 'Facturen', empty: 'Geen open facturen', note: 'open facturen' },
			{ key: 'uptime', label: 'Omgeving', note: 'uptime', emptyNote: 'nog geen meting', emptyNotes: { en: 'no measurement yet' } },
		],
		'en',
	)
	assert.equal(figureNoteOf(invoices, true), 'open facturen')
	assert.equal(figureNoteOf(invoices, false), '')
	assert.equal(figureNoteOf(uptime, false), 'no measurement yet')
	assert.equal(figureNoteOf(uptime, true), 'uptime')
})

test('a mean figure averages a number field over the matching rows, in the page language', () => {
	const [figure] = figuresIn([{
		label: 'Omgeving',
		source: { app: 'stackiq', collection: 'clientEnvironmentAvailability', field: 'uptimePercent', aggregate: 'mean', decimals: 2, suffix: '%' },
	}], 'nl')
	const days = [{ uptimePercent: 100 }, { uptimePercent: 99.9 }, { uptimePercent: '99.98' }, { uptimePercent: null }]
	assert.deepEqual(figureValueOf(figure, days, false, 'nl'), { value: '99,96%', known: true })
	assert.equal(figureValueOf(figure, days, false, 'en').value, '99.96%')
	assert.equal(figureValueOf(figure, [{ uptimePercent: null }], false, 'nl').known, false)
})

test('a sum figure adds up a number field over the matching rows, with its prefix', () => {
	const [figure] = figuresIn([{
		label: 'Facturen',
		empty: 'Geen open facturen',
		source: { app: 'shillinq', collection: 'salesInvoices', field: 'netAmount', aggregate: 'sum', prefix: '€ ', where: { field: 'lifecycleState', in: ['issued', 'overdue', 'disputed'] } },
	}], 'nl')
	const invoices = [
		{ lifecycleState: 'paid', netAmount: 4840 },
		{ lifecycleState: 'issued', netAmount: 4840 },
		{ lifecycleState: 'overdue', netAmount: '1210.5' },
		{ lifecycleState: 'issued', netAmount: null },
	]
	assert.deepEqual(figureValueOf(figure, invoices.slice(0, 2), false, 'nl'), { value: '€ 4.840', known: true })
	assert.equal(figureValueOf(figure, invoices, false, 'en').value, '€ 6,051')
	assert.deepEqual(figureValueOf(figure, [invoices[0]], false, 'nl'), { value: 'Geen open facturen', known: false })
})

test('a soonest figure shows the earliest date still to come, among the matching rows', () => {
	const [figure] = figuresIn([{
		label: 'Volgende update',
		empty: 'Nog niet gepland',
		source: { collection: 'clientMaintenance', field: 'startsAt', aggregate: 'soonest', where: { field: 'status', in: ['planned'] } },
	}], 'nl')
	const now = new Date('2026-12-15T12:00:00Z')
	const windows = [
		{ status: 'completed', startsAt: '2026-12-16T20:00:00Z' },
		{ status: 'planned', startsAt: '2026-12-01T20:00:00Z' },
		{ status: 'planned', startsAt: '2027-01-05T02:00:00Z' },
		{ status: 'planned', startsAt: '2026-12-18T19:00:00Z' },
	]
	assert.deepEqual(figureValueOf(figure, windows, false, 'nl', now), { value: '18 dec', known: true })
	assert.deepEqual(
		figureValueOf(figure, [{ status: 'planned', startsAt: '2026-12-01T20:00:00Z' }], false, 'nl', now),
		{ value: 'Nog niet gepland', known: false },
	)
})

test('an aggregate only stands beside a field, and an unknown one is dropped', () => {
	assert.equal(sourceOf({ collection: 'c', aggregate: 'mean' }).aggregate, '')
	assert.equal(sourceOf({ collection: 'c', field: 'f', aggregate: 'total' }).aggregate, '')
	assert.equal(sourceOf({ collection: 'c', field: 'f', aggregate: 'sum' }).aggregate, 'sum')
	assert.equal(sourceOf({ collection: 'c', field: 'f', aggregate: 'soonest' }).aggregate, 'soonest')
	assert.equal(sourceOf({ collection: 'c', field: 'f', aggregate: 'mean', decimals: 9 }).decimals, 3)
})

test('a list field of the first row reads as how many entries it holds', () => {
	const [figure] = figuresIn([{ label: 'Apps', empty: 'Nog niet bekend', source: { app: 'stackiq', collection: 'clientEnvironments', field: 'apps' } }], 'nl')
	assert.deepEqual(figureValueOf(figure, [{ apps: [{ appId: 'files' }, { appId: 'mail' }, { appId: 'calendar' }] }]), { value: '3', known: true })
	assert.deepEqual(figureValueOf(figure, [{ apps: [] }]), { value: '0', known: true })
	assert.deepEqual(figureValueOf(figure, [{}]), { value: 'Nog niet bekend', known: false })
})

test('a field with format bytes reads as kB, MB, GB or TB in the page language', () => {
	const [figure] = figuresIn([{ label: 'Opslag', empty: 'Nog niet bekend', source: { app: 'stackiq', collection: 'clientEnvironments', field: 'storageUsedBytes', format: 'bytes' } }], 'nl')
	assert.equal(figure.source.format, 'bytes')
	assert.deepEqual(figureValueOf(figure, [{ storageUsedBytes: 1840000000000 }], false, 'nl'), { value: '1,84 TB', known: true })
	assert.deepEqual(figureValueOf(figure, [{ storageUsedBytes: 612000000000 }], false, 'en'), { value: '612 GB', known: true })
	assert.deepEqual(figureValueOf(figure, [{ storageUsedBytes: 512 }], false, 'nl'), { value: '512 B', known: true })
	assert.deepEqual(figureValueOf(figure, [{ storageUsedBytes: 0 }], false, 'nl'), { value: '0 B', known: true })
	assert.deepEqual(figureValueOf(figure, [{ storageUsedBytes: null }], false, 'nl'), { value: 'Nog niet bekend', known: false })
	assert.deepEqual(figureValueOf(figure, [{}], false, 'nl'), { value: 'Nog niet bekend', known: false })
})

test('a format only stands beside a field, and an unknown one is dropped', () => {
	assert.equal(sourceOf({ collection: 'c', format: 'bytes' }).format, '')
	assert.equal(sourceOf({ collection: 'c', field: 'f', format: 'euro' }).format, '')
	assert.equal(sourceOf({ collection: 'c', field: 'f', format: 'bytes' }).format, 'bytes')
})

test('a state chip stands only beside a real value, in the page language', () => {
	const declared = [{
		label: 'Volgende update',
		empty: 'Nog niet gepland',
		state: 'Gepland',
		states: { en: 'Planned' },
		source: { collection: 'clientMaintenance', field: 'startsAt', aggregate: 'soonest' },
	}]
	const [nl] = figuresIn(declared, 'nl')
	const [en] = figuresIn(declared, 'en')
	assert.equal(figureStateOf(nl, true), 'Gepland')
	assert.equal(figureStateOf(en, true), 'Planned')
	assert.equal(figureStateOf(nl, false), '')
	assert.equal(figureStateOf(figuresIn([{ label: 'Tickets' }], 'nl')[0], true), '')
})

test('a shown figure carries its value, note and state from its source rows', () => {
	const [figure] = figuresIn([{
		label: 'Facturen',
		empty: 'Geen open facturen',
		note: 'open facturen',
		state: 'Open',
		source: { app: 'shillinq', collection: 'salesInvoices' },
	}], 'nl')
	const shown = figureShownOf(figure, { rowsBySource: { 'shillinq:salesInvoices': [{}, {}] }, locale: 'nl' })
	assert.equal(shown.value, '2')
	assert.equal(shown.note, 'open facturen')
	assert.equal(shown.state, 'Open')
	const failed = figureShownOf(figure, { rowsBySource: { 'shillinq:salesInvoices': 'failed' }, locale: 'nl' })
	assert.deepEqual([failed.value, failed.note, failed.state], ['Geen open facturen', '', ''])
})

test('a figure note may be filled from the row its value comes from, never half', () => {
	const declared = [{
		label: 'Volgende update',
		empty: 'Nog niet gepland',
		note: 'van je omgeving',
		noteFrom: '{title}, {startsAt:time} tot {endsAt:time}',
		noteFroms: { en: '{title}, {startsAt:time} to {endsAt:time}' },
		source: { app: 'stackiq', collection: 'clientMaintenance', field: 'startsAt', aggregate: 'soonest', where: { field: 'status', in: ['planned'] } },
	}]
	const now = new Date('2026-12-15T12:00:00')
	const windows = [
		{ status: 'planned', title: 'Later', startsAt: '2027-01-05T02:00:00', endsAt: '2027-01-05T04:00:00' },
		{ status: 'completed', title: 'Done', startsAt: '2026-12-16T20:00:00', endsAt: '2026-12-16T22:00:00' },
		{ status: 'planned', title: 'Release 2026.12', startsAt: '2026-12-18T20:00:00', endsAt: '2026-12-18T22:00:00' },
	]
	const [nl] = figuresIn(declared, 'nl')
	const shown = figureShownOf(nl, { rowsBySource: { 'stackiq:clientMaintenance': windows }, locale: 'nl', now })
	assert.equal(shown.value, '18 dec')
	assert.equal(shown.note, 'Release 2026.12, 20:00 tot 22:00')
	const [en] = figuresIn(declared, 'en')
	assert.equal(
		figureShownOf(en, { rowsBySource: { 'stackiq:clientMaintenance': windows }, locale: 'en', now }).note,
		'Release 2026.12, 20:00 to 22:00',
	)
	// A window without an end leaves the plain note.
	const open = [{ status: 'planned', title: 'Release', startsAt: '2026-12-18T20:00:00' }]
	assert.equal(figureShownOf(nl, { rowsBySource: { 'stackiq:clientMaintenance': open }, locale: 'nl', now }).note, 'van je omgeving')
	// No value, no row note.
	assert.equal(figureShownOf(nl, { rowsBySource: { 'stackiq:clientMaintenance': [] }, locale: 'nl', now }).note, '')
	assert.equal(figureRowNoteOf(nl, { row: null, locale: 'nl' }), '')
	assert.equal(figureRowNoteOf({ noteFrom: '{title}' }, { row: { title: 'Plan' }, locale: 'nl' }), 'Plan')
	assert.equal(figureRowNoteOf({ noteFrom: '{startsAt:day}' }, { row: { startsAt: 'no date' }, locale: 'nl' }), '')
})

test('a count figure has no row behind it, so its note stays plain', () => {
	const [figure] = figuresIn([{ label: 'Tickets', note: 'open tickets', noteFrom: '{title}', source: { app: 'pipelinq', collection: 'clientRequests' } }], 'nl')
	assert.equal(figureShownOf(figure, { rowsBySource: { 'pipelinq:clientRequests': [{ title: 'A' }] }, locale: 'nl' }).note, 'open tickets')
})

// A declared overview with a block in the aside splits into a top row and
// two columns (board conduction/PtHome); without one it stays one flow.
test('a declared overview with an aside block lays out its regions', async () => {
	const { overviewLayoutOf, overviewRegionsOf } = await import(
		'../src/site/components/mijn/home.js'
	)
	const item = (key, block) => ({ key, block, contribution: null })
	const regions = overviewRegionsOf([
		item('g', { type: 'greeting' }),
		item('f', { type: 'figures', place: 'top' }),
		item('e', { type: 'detail', app: 'stackiq', place: 'main' }),
		item('n', { type: 'collection', app: 'stackiq', place: 'aside' }),
		item('t', { type: 'collection', app: 'pipelinq' }),
		item('i', { type: 'inbox', place: 'aside' }),
	])
	assert.equal(regions.columns, true)
	assert.deepEqual(regions.top.map((one) => one.key), ['g', 'f'])
	assert.deepEqual(regions.main.map((one) => one.key), ['e', 't'])
	assert.deepEqual(regions.aside.map((one) => one.key), ['n', 'i'])
	assert.deepEqual(regions.aside.map((one) => one.index), [3, 5])
	assert.deepEqual(regions.flow, [])

	const layout = overviewLayoutOf(regions)
	assert.deepEqual(layout.map((row) => row.key), ['top', 'columns'])
	assert.deepEqual(
		layout[1].columns.map((column) => [column.key, column.tag, column.class]),
		[
			['main', 'div', 'pq-mijn-home__overview-main'],
			['aside', 'aside', 'pq-mijn-home__overview-aside'],
		],
	)
})

test('a declared overview without an aside block stays one flow in its order', async () => {
	const { overviewLayoutOf, overviewRegionsOf } = await import(
		'../src/site/components/mijn/home.js'
	)
	const regions = overviewRegionsOf([
		{ key: 'g', block: { type: 'greeting' } },
		{ key: 'c', block: { type: 'collection', place: 'main' } },
		{ key: 'f', block: { type: 'figures', place: 'top' } },
	])
	assert.equal(regions.columns, false)
	assert.deepEqual(regions.flow.map((one) => one.key), ['g', 'c', 'f'])
	const layout = overviewLayoutOf(regions)
	assert.equal(layout.length, 1)
	assert.deepEqual(layout[0].columns[0].items.map((one) => one.key), ['g', 'c', 'f'])
	assert.deepEqual(overviewLayoutOf(overviewRegionsOf(null))[0].columns[0].items, [])
})
