#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// collection-table-narrow.spec.mjs: in a narrow box (a phone, a side column)
// a collection table reads each row as a block, its name on top and one
// "label value" line per column (board zuidwaard/PtInvoices' Al je facturen).
//
// Usage:
//   node --test tests/collection-table-narrow.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const FILE = 'src/site/components/collections/CollectionTable.vue'
const source = readFileSync(new URL(`../${FILE}`, import.meta.url), 'utf8')

const collection = {
	id: 'salesInvoices',
	columns: [
		{ field: 'invoiceNumber', label: 'Factuur', render: 'text' },
		{ field: 'dueDate', label: 'Vervaldatum', render: 'text' },
		{ field: 'lifecycleState', label: 'Status', render: 'text' },
	],
}

test('every cell after the first carries its column label, the table its roles', async () => {
	const html = await renderSfc(FILE, {
		collection,
		objects: [{ id: 'a', invoiceNumber: 'VF-2026-0318', dueDate: '15-12-2026', lifecycleState: 'Open' }],
		loading: false,
		selectable: true,
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.match(html, /role="table"/)
	assert.match(html, /role="row"/)
	assert.match(html, /role="columnheader"/)
	assert.match(html, /role="cell"[^>]*data-label="Vervaldatum"|data-label="Vervaldatum"[^>]*role="cell"/)
	assert.match(html, /data-label="Status"/)
	// The first cell is the row's name: no label before it.
	assert.doesNotMatch(html, /data-label="Factuur"/)
})

test('the rows stack below 30rem of their own box, not of the screen', () => {
	assert.match(source, /container: pq-collection-table \/ inline-size/)
	assert.match(source, /@container pq-collection-table \(max-width: 30rem\)/)
	assert.match(source, /content: attr\(data-label\)/)
})

test('a date column keeps its date on one line', async () => {
	const html = await renderSfc(FILE, {
		collection: {
			id: 'tickets',
			columns: [
				{ field: 'title', label: 'Titel', render: 'text' },
				{ field: 'created', label: 'Gemeld', render: 'date' },
			],
		},
		objects: [{ id: 'a', title: 'Tijdelijke storing', created: '2026-12-15' }],
		loading: false,
		selectable: false,
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.match(html, /pq-collection-table__cell--moment/)
	assert.match(source, /\.pq-collection-table__cell--moment\s*\{\s*white-space: nowrap/)
})
