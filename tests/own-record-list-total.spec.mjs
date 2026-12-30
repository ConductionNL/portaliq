// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtInvoices: "Totaal € 41.880,00 zonder btw" beside the
// invoices heading. The line under the own-record list's heading may carry
// `{total}`, the sum of the amounts of the rows the table draws.
//
// @spec openspec/changes/invoices-board-layout/specs/client-documents-overview/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	authoredSources,
	countedLede,
	recordTotal,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const now = new Date(2026, 11, 30, 12)
const store = {
	'shillinq:salesInvoices': [
		{
			id: 'i-1',
			invoiceNumber: 'F-1',
			invoiceDate: '2026-12-06',
			netAmount: 1000.1,
		},
		{
			id: 'i-2',
			invoiceNumber: 'F-2',
			invoiceDate: '2026-02-01',
			netAmount: '250.2',
		},
		{
			id: 'i-3',
			invoiceNumber: 'F-3',
			invoiceDate: '2025-12-05',
			netAmount: 99,
		},
		{ id: 'i-4', invoiceDate: '2026-03-01', netAmount: 7 },
		{
			id: 'i-5',
			invoiceNumber: 'F-5',
			invoiceDate: '2026-04-01',
			netAmount: null,
		},
	],
}
const invoices = {
	app: 'shillinq',
	collection: 'salesInvoices',
	title: 'invoiceNumber',
	date: 'invoiceDate',
	amount: 'netAmount',
	statuses: {},
}

test('the total sums the amounts of the rows the table draws', () => {
	const all = recordTotal(authoredSources([invoices], 'nl'), store, 'nl', now)
	const thisYear = recordTotal(
		authoredSources([{ ...invoices, inYear: 'invoiceDate' }], 'nl'),
		store,
		'nl',
		now,
	)
	assert.match(all, /1\.349,30/)
	assert.match(thisYear, /1\.250,30/)
	assert.match(thisYear, /€/)
})

test('a list without amounts has no total', () => {
	const sources = authoredSources([{ ...invoices, amount: '' }], 'nl')
	assert.equal(recordTotal(sources, store, 'nl', now), '')
	assert.equal(recordTotal([], store, 'nl', now), '')
})

test('the line under the heading carries the total, and is left out without one', () => {
	assert.equal(
		countedLede('Totaal {total} zonder btw', 3, '€ 10,00'),
		'Totaal € 10,00 zonder btw',
	)
	assert.equal(countedLede('Totaal {total} zonder btw', 3, ''), '')
	assert.equal(
		countedLede('{count} facturen, {total}', 2, '€ 5,00'),
		'2 facturen, € 5,00',
	)
	assert.equal(
		countedLede('{count} documenten, nieuwste eerst', 4),
		'4 documenten, nieuwste eerst',
	)
	assert.equal(countedLede('{count} documenten', 0), '')
})
