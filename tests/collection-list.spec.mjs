#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// collection-list.spec.mjs: a portal may draw a collection's table as a list
// (`blockLayout` `display: list` with `rows`), board zuidwaard/PtInvoices:
// "Al je facturen" in the side column, each invoice a title, a line under it,
// and on the right its amount over a status pill. Lead and sums stay.
//
// Usage: node --test tests/collection-list.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { cellLineIn, rowsIn, withBlockLayout } from '../src/site/lib/blockLayout.js'
import { renderSfc } from './support/render-sfc.mjs'

const ROWS = {
	titleTemplate: '{invoiceLines.0.itemName}',
	subtitleTemplate: 'factuur {invoiceNumber} · betalen voor {dueDate}',
	subtitleTemplates: { paid: 'factuur {invoiceNumber}' },
	amountField: 'grossAmount',
	statusField: 'lifecycleState',
	statusTones: { paid: 'success', issued: 'warning' },
	translations: { en: { subtitleTemplate: 'invoice {invoiceNumber} · pay before {dueDate}' } },
}

const collection = {
	id: 'salesInvoices',
	columns: [{ field: 'invoiceNumber', label: 'Factuur', render: 'text' }],
	fieldConfigs: { lifecycleState: { valueLabels: { issued: 'Open', paid: 'Betaald' } } },
	sums: [{ label: 'Betaald tot nu toe', field: 'grossAmount', where: { field: 'lifecycleState', values: ['paid'] } }],
}
const objects = [
	{ id: 'a', invoiceNumber: '2026-0944', dueDate: '2026-12-12', grossAmount: 185, lifecycleState: 'issued', invoiceLines: [{ itemName: 'Thermostaat extra zone, slaapkamer' }] },
	{ id: 'b', invoiceNumber: '2026-0917', grossAmount: 6560, lifecycleState: 'paid', invoiceLines: [{ itemName: 'Aanbetaling warmtepomp, 40%' }] },
]

test('the rows read in the page language, the base sentences under the translation', () => {
	assert.equal(rowsIn(ROWS, 'en-GB').subtitleTemplate, 'invoice {invoiceNumber} · pay before {dueDate}')
	assert.equal(rowsIn(ROWS, 'nl').subtitleTemplate, ROWS.subtitleTemplate)
	assert.equal(rowsIn(ROWS, 'en').amountField, 'grossAmount')
	assert.equal(rowsIn(ROWS, 'en').translations, undefined)
	assert.equal(rowsIn(null, 'nl'), null)
	assert.equal(rowsIn(['x'], 'nl'), null)
})

test('a collection block the layout draws as a list carries its rows; other blocks and displays do not', () => {
	const page = { id: 'salesInvoices', blocks: [{ type: 'collection', collection: 'salesInvoices' }, { type: 'detail', collection: 'salesInvoices' }] }
	const layout = [
		{ type: 'collection', collection: 'salesInvoices', display: 'list', place: 'aside', label: 'Al je facturen', labels: { en: 'All your invoices' }, rows: ROWS },
		{ type: 'detail', collection: 'salesInvoices', display: 'list', rows: ROWS },
	]
	const laid = withBlockLayout(page, layout, 'shillinq', 'en')
	assert.equal(laid.blocks[0].display, 'list')
	assert.equal(laid.blocks[0].place, 'aside')
	assert.equal(laid.blocks[0].label, 'All your invoices')
	assert.equal(laid.blocks[0].rows.subtitleTemplate, 'invoice {invoiceNumber} · pay before {dueDate}')
	assert.equal(laid.blocks[1].rows, undefined)
	assert.equal(laid.blocks[1].display, undefined)
	// A table keeps its rows' sentences, for the line under its first cell
	// (board conduction/PtTickets); an unknown display is no list.
	const plain = withBlockLayout(page, [{ type: 'collection', collection: 'salesInvoices', display: 'cards', rows: ROWS }], 'shillinq', 'nl')
	assert.equal(plain.blocks[0].display, undefined, 'no list')
	assert.equal(plain.blocks[0].rows.subtitleTemplate, ROWS.subtitleTemplate)
	const bare = withBlockLayout(page, [{ type: 'collection', collection: 'salesInvoices' }], 'shillinq', 'nl')
	assert.equal(bare.blocks[0].rows, undefined, 'no rows declared, none kept')
})

test('the table drawn as a list: title, line, amount over the pill, the open row marked, sums kept', async () => {
	const html = await renderSfc('src/site/components/collections/CollectionTable.vue', {
		collection,
		objects,
		loading: false,
		selectable: true,
		selectedRow: objects[0],
		rowsLayout: ROWS,
		t: (key) => key,
		locale: 'nl',
	})
	assert.doesNotMatch(html, /data-testid="collection-table"/, 'no table')
	assert.equal((html.match(/data-testid="collection-list-row"/g) || []).length, 2)
	assert.match(html, /Thermostaat extra zone, slaapkamer/)
	assert.match(html, /factuur 2026-0944 · betalen voor/)
	assert.match(html, /factuur 2026-0917</)
	assert.match(html, /185,00/)
	assert.match(html, /Betaald/)
	assert.match(html, /aria-current="true"/)
	assert.equal((html.match(/data-testid="collection-list-open"/g) || []).length, 2, 'each row opens its record')
	assert.match(html, /Betaald tot nu toe/)
})

test('without rowsLayout the table stays a table', async () => {
	const html = await renderSfc('src/site/components/collections/CollectionTable.vue', {
		collection,
		objects,
		loading: false,
		t: (key) => key,
		locale: 'nl',
	})
	assert.match(html, /data-testid="collection-table"/)
	assert.doesNotMatch(html, /collection-list-row/)
})

test('Mijn Zuidwaard draws Al je facturen as the board, aside', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-zuidwaard.json', import.meta.url), 'utf8'))
	const entry = site.portal.blockLayout.find((e) => e.type === 'collection' && e.collection === 'salesInvoices')
	assert.equal(entry.display, 'list')
	assert.equal(entry.place, 'aside')
	assert.equal(entry.label, 'Al je facturen')
	assert.equal(entry.rows.amountField, 'grossAmount')
	assert.equal(entry.rows.subtitleTemplates.paid, 'factuur {invoiceNumber} · {invoiceDate}')
})

// portal-declared-overview 5.4: `display: tiles` draws the same entries as
// tiles (board commonground/PtStart "Gezondheid van je omgeving"): a mark in
// the row's tone, the title and its line, the status in words for a reader.
test('the list drawn as tiles: a mark per tone, title and line, the status in words, no pill', async () => {
	const checks = {
		id: 'clientEnvironmentChecks',
		columns: [{ field: 'service', label: 'Service', render: 'text' }],
		fieldConfigs: { service: { valueLabels: { workplace: 'Werkplek', mail: 'Mail' } }, state: { valueLabels: { ok: 'Werkt', failed: 'Werkt niet' } } },
	}
	const rows = [
		{ id: 'w', service: 'workplace', state: 'ok', text: 'noorderwaard.commonground.nu, 212 ms' },
		{ id: 'm', service: 'mail', state: 'failed', text: 'wachtrij loopt op' },
	]
	const html = await renderSfc('src/site/components/collections/CollectionTable.vue', {
		collection: checks,
		objects: rows,
		loading: false,
		selectable: false,
		rowsLayout: { titleTemplate: '{service}', subtitleTemplate: '{text}', statusField: 'state', statusTones: { ok: 'success', failed: 'error' } },
		tiles: true,
		t: (key) => key,
		locale: 'nl',
	})
	assert.match(html, /pq-collection-table__list--tiles/)
	assert.equal((html.match(/data-testid="collection-tile-mark"/g) || []).length, 2)
	assert.match(html, /pq-collection-table__item-mark--success/)
	assert.match(html, /pq-collection-table__item-mark--error/)
	assert.match(html, /Werkplek/)
	assert.match(html, /noorderwaard\.commonground\.nu, 212 ms/)
	assert.match(html, /data-testid="collection-tile-status"[^>]*>Werkt niet</)
	assert.doesNotMatch(html, /nl-data-badge/, 'the mark replaces the pill')
})

test('without tiles the list keeps its pill and draws no mark', async () => {
	const html = await renderSfc('src/site/components/collections/CollectionTable.vue', {
		collection,
		objects,
		loading: false,
		selectable: true,
		rowsLayout: ROWS,
		t: (key) => key,
		locale: 'nl',
	})
	assert.doesNotMatch(html, /collection-tile-mark/)
	assert.doesNotMatch(html, /pq-collection-table__list--tiles/)
})

// portal-declared-overview 5.5: a block keeps only the rows its `where` names,
// so the overview's "Open tickets" leaves a resolved one out.
test('a block keeps the rows its where names; without a usable condition, all rows', async () => {
	const { rowsWhere } = await import('../src/site/lib/blockLayout.js')
	const tickets = [
		{ id: '1', status: 'open' },
		{ id: '2', status: 'resolved' },
		{ id: '3', status: 'awaiting_customer' },
	]
	const open = { field: 'status', in: ['new', 'open', 'in_progress', 'awaiting_customer'] }
	assert.deepEqual(rowsWhere(open, tickets).map((row) => row.id), ['1', '3'])
	assert.equal(rowsWhere(null, tickets).length, 3)
	assert.equal(rowsWhere({ field: 'status', in: [] }, tickets).length, 3)
	assert.equal(rowsWhere({ in: ['open'] }, tickets).length, 3)
	assert.deepEqual(rowsWhere(open, null), [])
	const page = readFileSync(new URL('../src/site/pages/collections/ContributionPage.vue', import.meta.url), 'utf8')
	assert.match(page, /rowsWhere\(item\.block\.where, this\.rowsOf\(item\)\)/, 'the table reads the kept rows')
})

// Board conduction/PtTickets: under each ticket's title in the table the
// line "T-2026-0871 · OpenCatalogi", from the table's `rows.subtitleTemplate`.
test('a table takes only its line from the rows; a list or tiles draw their own', () => {
	assert.deepEqual(cellLineIn({ rows: ROWS }, 'en'), {
		subtitleTemplate: 'invoice {invoiceNumber} · pay before {dueDate}',
		subtitleTemplates: { paid: 'factuur {invoiceNumber}' },
	})
	assert.equal(cellLineIn({ display: 'list', rows: ROWS }, 'nl'), null)
	assert.equal(cellLineIn({ display: 'tiles', rows: ROWS }, 'nl'), null)
	assert.equal(cellLineIn({ rows: { amountField: 'grossAmount' } }, 'nl'), null, 'no sentence, no line')
	assert.equal(cellLineIn({}, 'nl'), null)
	assert.equal(cellLineIn(null, 'nl'), null)
})

const tickets = {
	id: 'clientRequests',
	columns: [
		{ field: 'title', label: 'Ticket', render: 'text' },
		{ field: 'priority', label: 'Prioriteit', render: 'text' },
	],
	fieldConfigs: { category: { valueLabels: { opencatalogi: 'OpenCatalogi' } } },
}
const ticketRows = [
	{ id: 't1', title: 'Woo-publicatie blijft hangen op indexeren', reference: 'T-2026-0871', category: 'opencatalogi', priority: 'P2' },
	{ id: 't2', title: 'Zonder nummer', category: 'opencatalogi', priority: 'P3' },
]

test('the table draws the line under the first cell only, and none where a field is empty', async () => {
	const html = await renderSfc('src/site/components/collections/CollectionTable.vue', {
		collection: tickets,
		objects: ticketRows,
		loading: false,
		selectable: true,
		cellLine: { subtitleTemplate: '{reference} · {category}' },
		t: (key) => key,
		locale: 'nl',
	})
	assert.match(html, /data-testid="collection-table"/, 'still a table')
	assert.equal((html.match(/data-testid="collection-table-cell-line"/g) || []).length, 2)
	assert.match(html, /collection-table-cell-line"[^>]*>T-2026-0871 · OpenCatalogi</)
	assert.match(html, /collection-table-cell-line"[^>]*>OpenCatalogi</, 'the part without a value drops')
	const firstRow = html.split('data-testid="collection-table-row"')[1]
	const cells = firstRow.split('role="cell"')
	assert.match(cells[1], /T-2026-0871/, 'in the first cell')
	assert.doesNotMatch(cells[2], /collection-table-cell-line/, 'not in the next cell')
})

test('without a line the table draws none', async () => {
	const html = await renderSfc('src/site/components/collections/CollectionTable.vue', {
		collection: tickets,
		objects: ticketRows,
		loading: false,
		t: (key) => key,
		locale: 'nl',
	})
	assert.doesNotMatch(html, /collection-table-cell-line/)
})

test('Mijn Conduction draws reference and app under each ticket title', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url), 'utf8'))
	const page = { id: 'organisationRequests', blocks: [{ type: 'collection', collection: 'clientRequests' }] }
	const laid = withBlockLayout(page, site.portal.blockLayout, 'pipelinq', 'nl')
	assert.deepEqual(cellLineIn(laid.blocks[0], 'nl'), { subtitleTemplate: '{reference} · {category}' })
})
