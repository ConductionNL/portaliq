// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A collection table block may draw a column of its own for a field the rows
// carry (board commonground/PtInvoices: Factuur, Periode, Omschrijving,
// Bedrag zonder btw, Status).
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-block-may-draw-a-column-of-its-own

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	columnValue,
	formatCell,
	monthOf,
} from '../src/site/components/collections/cells.js'
import {
	blockColumnsIn,
	columnsPicked,
	withBlockLayout,
} from '../src/site/lib/blockLayout.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const invoices = {
	id: 'salesInvoices',
	columns: [
		{ field: 'invoiceNumber', label: 'Factuur', render: 'text' },
		{ field: 'invoiceDate', label: 'Datum', render: 'date' },
		{ field: 'grossAmount', label: 'Bedrag', render: 'currency' },
		{ field: 'lifecycleState', label: 'Status', render: 'badge' },
	],
}

test('a block column of its own reads its heading in the page language', () => {
	const columns = blockColumnsIn(
		[
			'invoiceNumber',
			{
				field: 'invoiceDate',
				label: 'Periode',
				labels: { en: 'Period' },
				render: 'month',
			},
			{ field: 'invoiceLines', label: 'Omschrijving', itemField: 'itemName' },
		],
		'en',
	)
	assert.deepEqual(columns, [
		'invoiceNumber',
		{ field: 'invoiceDate', label: 'Period', render: 'month' },
		{ field: 'invoiceLines', label: 'Omschrijving', itemField: 'itemName' },
	])
})

test('a block column drops what it cannot keep, and each field once', () => {
	const columns = blockColumnsIn(
		[
			{ field: 'bad name' },
			{ field: 'netAmount', render: 'script', itemField: 'x y' },
			'netAmount',
			7,
			null,
			{ label: 'no field' },
		],
		'nl',
	)
	assert.deepEqual(columns, [{ field: 'netAmount' }])
	assert.deepEqual(blockColumnsIn('invoiceNumber'), [])
})

test('the picked columns lay an own column over the collection column, or add it', () => {
	const picked = columnsPicked(invoices, [
		'invoiceNumber',
		{ field: 'invoiceDate', label: 'Periode', render: 'month' },
		{ field: 'netAmount', label: 'Bedrag (zonder btw)', render: 'currency' },
		'lifecycleState',
	])
	assert.deepEqual(
		picked.columns.map((column) => column.label),
		['Factuur', 'Periode', 'Bedrag (zonder btw)', 'Status'],
	)
	assert.equal(picked.columns[1].render, 'month')
	assert.equal(picked.columns[3].render, 'badge')
	assert.equal(
		invoices.columns[1].label,
		'Datum',
		'the collection itself is untouched',
	)
})

test('a month cell reads the month and its year', () => {
	assert.equal(monthOf('2026-12-01', 'nl'), 'december 2026')
	assert.equal(monthOf('2026-09-15', 'en'), 'September 2026')
	assert.equal(monthOf('soon', 'nl'), 'soon')
	assert.equal(
		formatCell('2026-11-04', 'month', { locale: 'nl', t: (k) => k }),
		'november 2026',
	)
})

test('an item field reads the names of a list, joined', () => {
	const row = {
		invoiceLines: [
			{ itemName: '420 licenties Gemeente' },
			{ itemName: '2 TB extra opslag' },
			{ quantity: 1 },
		],
	}
	assert.equal(
		columnValue(row, { field: 'invoiceLines', itemField: 'itemName' }),
		'420 licenties Gemeente, 2 TB extra opslag',
	)
	assert.equal(
		columnValue(
			{ invoiceLines: [] },
			{ field: 'invoiceLines', itemField: 'itemName' },
		),
		undefined,
	)
	assert.equal(
		columnValue({ invoiceNumber: 'F-1' }, { field: 'invoiceNumber' }),
		'F-1',
	)
	assert.equal(
		columnValue({ title: 'x' }, { field: 'title', itemField: 'itemName' }),
		'x',
		'a plain value stays as it is',
	)
})

test('a laid-out collection table keeps its own columns', () => {
	const page = {
		id: 'salesInvoices',
		blocks: [{ type: 'collection', collection: 'salesInvoices' }],
	}
	const entry = {
		type: 'collection',
		collection: 'salesInvoices',
		columns: [
			'invoiceNumber',
			{
				field: 'invoiceDate',
				label: 'Periode',
				labels: { en: 'Period' },
				render: 'month',
			},
		],
	}
	assert.deepEqual(
		withBlockLayout(page, [entry], 'shillinq', 'nl').blocks[0].columns,
		[
			'invoiceNumber',
			{ field: 'invoiceDate', label: 'Periode', render: 'month' },
		],
	)
})

test('the table reads its cells through the column, also in the export', () => {
	assert.match(
		read('src/site/components/collections/CollectionTable.vue'),
		/formatCell\(columnValue\(row, column\)/,
	)
	assert.match(
		read('src/site/pages/collections/ContributionPage.vue'),
		/formatCell\(columnValue\(row, column\)/,
	)
})

test('the invoice of 8 December reads its number, month, lines and net amount', () => {
	const row = {
		invoiceNumber: 'F-2026-118',
		invoiceDate: '2026-12-08',
		invoiceLines: [{ itemName: '420 licenties Gemeente' }, { itemName: '2 TB extra opslag' }],
		netAmount: 1340,
	}
	const columns = [
		{ field: 'invoiceNumber' },
		{ field: 'invoiceDate', label: 'Periode', render: 'month' },
		{ field: 'invoiceLines', label: 'Omschrijving', itemField: 'itemName' },
		{ field: 'netAmount', label: 'Bedrag (zonder btw)', render: 'currency' },
	]
	const options = { locale: 'nl', t: (k) => k }
	const cells = columns.map((c) => formatCell(columnValue(row, c), c.render ?? 'text', options))
	assert.equal(cells[0], 'F-2026-118')
	assert.equal(cells[1], 'december 2026')
	assert.equal(cells[2], '420 licenties Gemeente, 2 TB extra opslag')
	assert.match(cells[3].replace(/\u00a0/g, ' '), /^€ 1\.340,00$/)
})

test('mijn-commonground draws its invoices as on board commonground/PtInvoices', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const table = site.portal.blockLayout.find(
		(b) =>
			b.collection === 'salesInvoices'
			&& b.type === 'collection'
			&& Array.isArray(b.columns),
	)
	const columns = blockColumnsIn(table.columns, 'nl')
	assert.deepEqual(
		columns.map((c) => (typeof c === 'string' ? c : c.label)),
		[
			'invoiceNumber',
			'Periode',
			'Omschrijving',
			'Bedrag (zonder btw)',
			'Status',
			'Documenten',
		],
	)
	assert.equal(
		table.foot.sumField,
		'netAmount',
		'the total adds the amounts without VAT, as the column reads',
	)
})

// Board conduction/PtHome: the overview's "Open tickets" heads its first
// column itself. A declared overview block keeps its translations, so the
// heading is read in the page language here.
test('an own column on the overview reads its heading in the page language', () => {
	const tickets = { columns: [{ field: 'title', label: 'Onderwerp' }, { field: 'status', label: 'Status' }] }
	const columns = [{ field: 'title', label: 'Onderwerp NL', labels: { en: 'Subject EN' } }, 'status']
	assert.deepEqual(
		columnsPicked(tickets, blockColumnsIn(columns, 'en')).columns.map((column) => column.label),
		['Subject EN', 'Status'],
	)
	assert.deepEqual(
		columnsPicked(tickets, blockColumnsIn(columns, 'nl')).columns.map((column) => column.label),
		['Onderwerp NL', 'Status'],
	)
	assert.deepEqual(
		columnsPicked(tickets, columns).columns.map((column) => column.label),
		['Onderwerp NL', 'Status'],
		'without a language the stored heading is used, as before',
	)
})
