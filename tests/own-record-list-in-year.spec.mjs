// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtInvoices: the invoices table lists this year's invoices.
// A source of the own-record list that names `inYear` keeps only the rows
// whose date falls in the current year.
//
// @spec openspec/changes/invoices-board-layout/specs/client-documents-overview/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	authoredSources,
	inYearOf,
	recordCount,
	recordRows,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const now = new Date(2026, 11, 30, 12)
const store = {
	'shillinq:salesInvoices': [
		{ id: 'i-1', invoiceNumber: 'F-2026-1206', invoiceDate: '2026-12-06' },
		{ id: 'i-2', invoiceNumber: 'F-2026-0101', invoiceDate: '2026-01-01' },
		{ id: 'i-3', invoiceNumber: 'F-2025-1205', invoiceDate: '2025-12-05' },
		{ id: 'i-4', invoiceNumber: 'F-undated' },
	],
}
const invoices = {
	app: 'shillinq',
	collection: 'salesInvoices',
	title: 'invoiceNumber',
	date: 'invoiceDate',
	statuses: {},
}

const titles = (rows) => rows.map((row) => row.title)

test('a source with inYear keeps only the rows of this year', () => {
	const sources = authoredSources([{ ...invoices, inYear: 'invoiceDate' }], 'nl')
	assert.equal(sources[0].inYear, 'invoiceDate')
	assert.deepEqual(titles(recordRows(sources, store, 'nl', 50, now)), [
		'F-2026-1206',
		'F-2026-0101',
	])
})

test('the count under the heading counts only the rows of this year', () => {
	const sources = authoredSources([{ ...invoices, inYear: 'invoiceDate' }], 'nl')
	assert.equal(recordCount(sources, store, now), 2)
	assert.equal(typeof recordCount(sources, store), 'number')
})

test('a source without inYear keeps every row', () => {
	const sources = authoredSources([invoices], 'nl')
	assert.equal(sources[0].inYear, '')
	assert.equal(recordRows(sources, store, 'nl', 50, now).length, 4)
})

test('a date-only value counts in the year it names, a missing or broken one in none', () => {
	assert.equal(inYearOf('2026-01-01', now), true)
	assert.equal(inYearOf('2025-12-31', now), false)
	assert.equal(inYearOf('2026-06-01T10:00:00Z', now), true)
	assert.equal(inYearOf('', now), false)
	assert.equal(inYearOf('not a date', now), false)
	assert.equal(inYearOf(undefined, now), false)
})

test('the invoices pages of mijn-conduction list this year', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		),
	)
	const lists = site.pages.flatMap((page) => page.body?.widgets ?? [])
	for (const id of ['mc-docs-facturen-all', 'mc-docs-facturen-en-all']) {
		const widget = lists.find((entry) => entry.id === id)
		assert.ok(widget, id)
		assert.ok(
			widget.props.sources.every((source) => source.inYear === 'invoiceDate'),
			id,
		)
	}
})
