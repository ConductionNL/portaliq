#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// collection-sums.spec.mjs: a collection may close its table with sums, board
// zuidwaard/PtInvoices ("Betaald tot nu toe € 6.560,00" under all invoices).
//
// Usage:
//   node --test tests/collection-sums.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { collectionSums } from '../src/site/components/collections/sums.js'
import { renderSfc } from './support/render-sfc.mjs'

const collection = {
	id: 'salesInvoices',
	columns: [
		{ field: 'invoiceNumber', label: 'Factuur', render: 'text' },
		{ field: 'grossAmount', label: 'Bedrag', render: 'currency' },
	],
	sums: [
		{ label: 'Betaald tot nu toe', field: 'grossAmount', where: { field: 'lifecycleState', values: ['paid'] } },
		{ label: 'Nog te betalen', field: 'grossAmount', where: { field: 'lifecycleState', values: ['issued', 'overdue'] } },
	],
}
const rows = [
	{ id: 'a', invoiceNumber: 'VF-2026-0318', grossAmount: 185, lifecycleState: 'issued' },
	{ id: 'b', invoiceNumber: 'VF-2026-0288', grossAmount: 6560, lifecycleState: 'paid' },
	{ id: 'c', invoiceNumber: 'VF-2026-0001', grossAmount: 0.1, lifecycleState: 'overdue' },
	{ id: 'd', invoiceNumber: 'VF-2026-0002', grossAmount: 0.2, lifecycleState: 'overdue' },
]
const nl = { locale: 'nl-NL', t: (key) => key }
const euro = (n) => new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' }).format(n)

test('each sum totals its field over the rows its condition names, in euros', () => {
	assert.deepEqual(collectionSums(collection, rows, nl), [
		{ label: 'Betaald tot nu toe', text: euro(6560) },
		{ label: 'Nog te betalen', text: euro(185.3) },
	])
})

test('no rows, or no sums, show nothing; a sum without matching rows reads zero', () => {
	assert.deepEqual(collectionSums(collection, [], nl), [])
	assert.deepEqual(collectionSums({ ...collection, sums: undefined }, rows, nl), [])
	assert.deepEqual(collectionSums(collection, [rows[0]], nl)[0], { label: 'Betaald tot nu toe', text: euro(0) })
})

test('the site table closes with the sums', async () => {
	const html = await renderSfc('src/site/components/collections/CollectionTable.vue', {
		collection,
		objects: rows.slice(0, 2),
		loading: false,
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.equal((html.match(/data-testid="collection-table-sum"/g) || []).length, 2)
	assert.match(html, /Betaald tot nu toe/)
})
