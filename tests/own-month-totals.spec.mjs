// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The cost per month of a year over the visitor's own invoices (board
// commonground/PtInvoices "Kosten per maand"): the sums the chart and its
// table alternative draw.
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007

import assert from 'node:assert/strict'
import { test } from 'node:test'

const { amountOf, monthName, monthTotals, moneyText, shownYear } =
	await import('../src/site/widgets/nlOwnMonthTotals/monthTotals.js')

const INVOICES = [
	{ invoiceDate: '2026-02-01', amountExclVat: 1210 },
	{ invoiceDate: '2026-03-01', amountExclVat: '1210.00' },
	{ invoiceDate: '2026-03-15', amountExclVat: '605,00' },
	{ invoiceDate: '2025-12-01', amountExclVat: 999 },
	{ invoiceDate: '', amountExclVat: 50 },
	{ invoiceDate: '2026-04-01', amountExclVat: 'n/a' },
]

const VIEW = { dateField: 'invoiceDate', valueField: 'amountExclVat' }

test('Scenario: The cost per month (sums the rows dated in each month of the latest year)', () => {
	const sums = monthTotals(INVOICES, VIEW)

	assert.equal(sums.year, 2026)
	assert.equal(sums.months.length, 12)
	assert.deepEqual(
		sums.months.map((one) => one.total),
		[0, 1210, 1815, 0, 0, 0, 0, 0, 0, 0, 0, 0],
	)
	assert.equal(sums.total, 3025)
	assert.equal(sums.max, 1815)
})

test('a placement may name the year; other years do not count', () => {
	const sums = monthTotals(INVOICES, { ...VIEW, year: '2025' })

	assert.equal(sums.year, 2025)
	assert.equal(sums.months[11].total, 999)
	assert.equal(sums.total, 999)
})

test('sums are held to cents', () => {
	const sums = monthTotals(
		[
			{ invoiceDate: '2026-01-05', amountExclVat: 0.1 },
			{ invoiceDate: '2026-01-06', amountExclVat: 0.2 },
		],
		VIEW,
	)

	assert.equal(sums.months[0].total, 0.3)
})

test('without dated rows or without the fields the widget has nothing to draw', () => {
	assert.equal(monthTotals([], VIEW), null)
	assert.equal(monthTotals([{ invoiceDate: '', amountExclVat: 5 }], VIEW), null)
	assert.equal(
		monthTotals(INVOICES, { dateField: '', valueField: 'amountExclVat' }),
		null,
	)
	assert.equal(
		monthTotals(INVOICES, { dateField: 'invoiceDate', valueField: '' }),
		null,
	)
})

test('the year is the latest one a row is dated in', () => {
	assert.equal(
		shownYear(INVOICES, { dateField: 'invoiceDate', year: null }),
		2026,
	)
	assert.equal(
		shownYear(INVOICES, { dateField: 'invoiceDate', year: 'not a year' }),
		2026,
	)
	assert.equal(shownYear([], { dateField: 'invoiceDate', year: null }), null)
})

test('an amount is a number, or a string with a dot or a comma', () => {
	assert.equal(amountOf(12.5), 12.5)
	assert.equal(amountOf('12,5'), 12.5)
	assert.equal(amountOf(' 12.5 '), 12.5)
	assert.equal(amountOf(''), null)
	assert.equal(amountOf(null), null)
	assert.equal(amountOf(Number.NaN), null)
	assert.equal(amountOf('twelve'), null)
})

test('the table alternative names the month and the amount in the page language', () => {
	assert.equal(monthName(3, 'nl'), 'mrt')
	assert.equal(monthName(3, 'en'), 'Mar')
	assert.match(moneyText(1815, { locale: 'nl' }), /^€\s?1\.815,00$/)
	assert.match(moneyText(1815, { locale: 'en' }), /^€1,815\.00$/)
})
