// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A foot line may show the cost per month of its year (blockLayout
// `foot.monthsLabel`, client-support-contract REQ-CSP-007, board
// commonground/PtInvoices "Kosten per maand"): one amount per month from
// January to the newest month, for a chart and its table alternative alike.
//
// @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-show-the-cost-per-month

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { footIn } from '../src/site/lib/blockLayout.js'
import { footMonths } from '../src/site/lib/tableFoot.js'

const raw = {
	sentence: '{count} van {all} facturen in {year}',
	sumField: 'netAmount',
	yearField: 'invoiceDate',
	monthsLabel: 'Kosten per maand in {year}',
	monthsLabels: { en: 'Cost per month in {year}' },
}

const rows = [
	{ netAmount: 1340, invoiceDate: '2026-01-01' },
	{ netAmount: 0.1, invoiceDate: '2026-03-01' },
	{ netAmount: 0.2, invoiceDate: '2026-03-15T00:00:00+00:00' },
	{ netAmount: 2680, invoiceDate: '2026-04-01' },
	{ netAmount: 'open', invoiceDate: '2026-04-02' },
	{ netAmount: 999, invoiceDate: '2025-12-01' },
]

test('every month from January to the newest one, with its total and share', () => {
	const months = footMonths(footIn(raw, 'nl'), { all: rows, locale: 'nl' })
	assert.equal(months.label, 'Kosten per maand in 2026')
	assert.equal(months.year, '2026')
	assert.deepEqual(
		months.months.map((month) => month.month),
		['2026-01', '2026-02', '2026-03', '2026-04'],
	)
	assert.deepEqual(
		months.months.map((month) => month.amount),
		[1340, 0, 0.3, 2680],
	)
	assert.deepEqual(
		months.months.map((month) => month.share),
		[0.5, 0, 0.3 / 2680, 1],
	)
	assert.equal(months.months[0].name, 'januari')
	assert.match(months.months[3].total, /^€\s?2\.680,00$/)
	assert.match(months.months[1].total, /^€\s?0,00$/)
	assert.match(months.months[2].total, /^€\s?0,30$/)
})

test('the heading and the month names follow the page language', () => {
	const months = footMonths(footIn(raw, 'en'), { all: rows, locale: 'en' })
	assert.equal(months.label, 'Cost per month in 2026')
	assert.equal(months.months[0].name, 'January')
})

test('no heading, no sum field, no year field or nothing to add: no months', () => {
	const without = (key) =>
		Object.fromEntries(Object.entries(raw).filter(([name]) => name !== key))
	assert.equal(
		footMonths(footIn(without('monthsLabel'), 'nl'), {
			all: rows,
			locale: 'nl',
		}),
		null,
	)
	assert.equal(
		footMonths(footIn(without('sumField'), 'nl'), { all: rows, locale: 'nl' }),
		null,
	)
	assert.equal(
		footMonths(footIn(without('yearField'), 'nl'), { all: rows, locale: 'nl' }),
		null,
	)
	assert.equal(
		footMonths(footIn(raw, 'nl'), {
			all: [{ netAmount: 'x', invoiceDate: '2026-02-01' }],
			locale: 'nl',
		}),
		null,
	)
	assert.equal(footMonths(footIn(raw, 'nl'), { all: [], locale: 'nl' }), null)
	assert.equal(footMonths(null, { all: rows, locale: 'nl' }), null)
})
