#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// cost-per-month.spec.mjs: the invoices of one year are summed per calendar
// month, a row without a usable date or amount is left out, and the years
// offered are the ones the invoices fall in.
//
// Usage:
//   node --test tests/cost-per-month.spec.mjs
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-finds-every-invoice-and-what-it-costs-per-month-req-csp-007

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	costPerMonth,
	invoiceYears,
} from '../src/site/widgets/nlOwnCostPerMonth/costPerMonth.js'

const fields = { dateField: 'invoiceDate', amountField: 'netAmount' }
const rows = [
	{ invoiceDate: '2026-01-15', netAmount: 100.1 },
	{ invoiceDate: '2026-01-31T10:00:00Z', netAmount: '200.2' },
	{ invoiceDate: '2026-03-02', netAmount: 4840 },
	{ invoiceDate: '2025-12-20', netAmount: 999 },
	{ invoiceDate: 'not a date', netAmount: 5 },
	{ invoiceDate: '2026-04-01', netAmount: 'n/a' },
	{ invoiceDate: '2026-13-01', netAmount: 7 },
	null,
]

test('sums the invoices of the year per month, January first', () => {
	const { months, total } = costPerMonth(rows, { ...fields, year: 2026 })
	assert.equal(months.length, 12)
	assert.deepEqual(months[0], { month: 0, total: 300.3, count: 2 })
	assert.deepEqual(months[2], { month: 2, total: 4840, count: 1 })
	assert.equal(months[1].total, 0)
	assert.equal(total, 5140.3)
})

test('leaves out rows with no usable date or amount', () => {
	const { months } = costPerMonth(rows, { ...fields, year: 2026 })
	assert.equal(months[3].count, 0)
	assert.equal(
		months.reduce((n, entry) => n + entry.count, 0),
		3,
	)
})

test('another year sums only its own invoices', () => {
	const { months, total } = costPerMonth(rows, { ...fields, year: 2025 })
	assert.equal(months[11].total, 999)
	assert.equal(total, 999)
})

test('no rows give twelve empty months', () => {
	for (const input of [null, undefined, []]) {
		const { months, total } = costPerMonth(input, { ...fields, year: 2026 })
		assert.equal(months.length, 12)
		assert.equal(total, 0)
	}
})

test('offers the years the invoices fall in, newest first', () => {
	assert.deepEqual(invoiceYears(rows, 'invoiceDate'), [2026, 2025])
	assert.deepEqual(invoiceYears(null, 'invoiceDate'), [])
})
