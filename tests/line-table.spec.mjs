#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// line-table.spec.mjs: a detail field of lines (an invoice's lines) reads as a
// table with its totals, board zuidwaard/PtInvoices; before, it read as one run
// of comma-joined values ("1, Thermostaat ..., 1, C62, 152.89, ...").
//
// Usage:
//   node --test tests/line-table.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { lineTable } from '../src/site/components/collections/lineTable.js'
import { renderSfc } from './support/render-sfc.mjs'

const collection = {
	id: 'salesInvoices',
	detail: { layout: 'card', fields: ['invoiceNumber', 'grossAmount', 'invoiceLines'] },
	columns: [
		{ field: 'invoiceNumber', label: 'Factuur', render: 'text' },
		{ field: 'grossAmount', label: 'Bedrag', render: 'currency' },
	],
	fieldConfigs: {
		invoiceLines: {
			format: 'lines',
			columns: [
				{ field: 'itemName', label: 'Omschrijving' },
				{ field: 'quantity', label: 'Aantal', render: 'number' },
				{ field: 'netPrice', label: 'Prijs', render: 'currency' },
				{ field: 'netAmount', label: 'Bedrag', render: 'currency' },
			],
			totals: [
				{ field: 'netAmount', label: 'Subtotaal' },
				{ field: 'vatAmount', label: 'Btw' },
				{ field: 'grossAmount', label: 'Totaal', emphasis: true },
			],
		},
	},
}
const row = {
	id: 'f1',
	invoiceNumber: 'VF-2026-0318',
	netAmount: 152.89,
	vatAmount: 32.11,
	grossAmount: 185,
	invoiceLines: [
		{ lineId: '1', itemName: 'Thermostaat extra zone slaapkamer', quantity: 1, unitCode: 'C62', netPrice: 152.89, netAmount: 152.89 },
	],
}
const nl = { locale: 'nl-NL', t: (key) => key }
const euro = (n) => new Intl.NumberFormat('nl-NL', { style: 'currency', currency: 'EUR' }).format(n)

test('a line field reads as columns, one row per line and the totals', () => {
	const table = lineTable(collection, 'invoiceLines', row, nl)
	assert.deepEqual(table.columns.map((c) => c.label), ['Omschrijving', 'Aantal', 'Prijs', 'Bedrag'])
	assert.deepEqual(table.rows, [['Thermostaat extra zone slaapkamer', '1', euro(152.89), euro(152.89)]])
	assert.deepEqual(table.totals, [
		{ label: 'Subtotaal', text: euro(152.89), emphasis: false },
		{ label: 'Btw', text: euro(32.11), emphasis: false },
		{ label: 'Totaal', text: euro(185), emphasis: true },
	])
})

test('a record without lines, or a field without the lines format, has no table', () => {
	assert.equal(lineTable(collection, 'invoiceLines', { ...row, invoiceLines: [] }, nl), null)
	assert.equal(lineTable(collection, 'grossAmount', row, nl), null)
	assert.equal(lineTable({ ...collection, fieldConfigs: {} }, 'invoiceLines', row, nl), null)
})

test('a total without a value in the record is left out', () => {
	const { vatAmount, ...withoutVat } = row
	const table = lineTable(collection, 'invoiceLines', withoutVat, nl)
	assert.deepEqual(table.totals.map((t) => t.label), ['Subtotaal', 'Totaal'])
	assert.equal(vatAmount, 32.11)
})

test('the detail card draws the lines as a table, not as a comma run among the facts', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection,
		row,
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.match(html, /data-testid="detail-card-lines"/)
	assert.equal((html.match(/data-testid="detail-card-line"/g) || []).length, 1)
	assert.equal((html.match(/data-testid="detail-card-total"/g) || []).length, 3)
	assert.match(html, /Omschrijving/)
	assert.doesNotMatch(html, /C62/, 'the line no longer reads as its raw parts')
	assert.match(html, /VF-2026-0318/, 'the other facts stay')
})

// Board conduction/PtHome 'Je omgeving': each app with its version, then its
// state as a chip in the column's words and tone.
const apps = {
	id: 'clientEnvironments',
	detail: { layout: 'card', fields: ['name', 'apps'] },
	columns: [{ field: 'name', label: 'Omgeving', render: 'text' }],
	fieldConfigs: {
		apps: {
			format: 'lines',
			columns: [
				{ field: 'name', label: 'App' },
				{ field: 'version', label: 'Versie' },
				{
					field: 'enabled',
					label: 'Status',
					render: 'chip',
					valueLabels: { true: 'Aan', false: 'Uit' },
					tones: { true: 'success', false: 'party' },
				},
			],
		},
	},
}
const env = {
	id: 'e1',
	name: 'Productie',
	apps: [
		{ name: 'Pipelinq', version: '1.4.0', enabled: true },
		{ name: 'Filinq', version: '0.9.2', enabled: false },
		{ name: 'Larpinq', version: '0.1.0' },
	],
}

test('a chip column reads in its words, with a tone per cell and neutral for an unknown one', () => {
	const table = lineTable(apps, 'apps', env, nl)
	assert.deepEqual(table.rows, [
		['Pipelinq', '1.4.0', 'Aan'],
		['Filinq', '0.9.2', 'Uit'],
		['Larpinq', '0.1.0', ''],
	])
	assert.deepEqual(table.tones, [
		['', '', 'success'],
		['', '', 'neutral'],
		['', '', ''],
	])
})

test('a chip value without a word reads as itself; the tables without chips carry empty tones', () => {
	const bare = structuredClone(apps)
	bare.fieldConfigs.apps.columns[2].valueLabels = {}
	assert.deepEqual(lineTable(bare, 'apps', env, nl).rows[0], ['Pipelinq', '1.4.0', 'true'])
	assert.deepEqual(lineTable(collection, 'invoiceLines', row, nl).tones, [['', '', '', '']])
})

test('the detail card draws a chip cell as a data badge in its tone', async () => {
	const html = await renderSfc('src/site/components/collections/DetailCard.vue', {
		collection: apps,
		row: env,
		t: (key) => key,
		locale: 'nl-NL',
	})
	assert.equal((html.match(/data-testid="mijn-data-badge"/g) || []).length, 2)
	assert.match(html, /nl-data-badge--success[^>]*>(<!--\[-->)?Aan/)
	assert.match(html, /nl-data-badge--neutral[^>]*>(<!--\[-->)?Uit/)
})
