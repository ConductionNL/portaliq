#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// own-month-bars.spec.mjs: a Mijn omgeving block may draw the sum of a field of
// the visitor's own rows per month as bars (board commonground/PtInvoices
// "Verbruik en kosten per maand").
//
// Usage:
//   node --test tests/own-month-bars.spec.mjs
//
// @spec openspec/changes/own-month-bars/specs/client-environment-status/spec.md#requirement-a-mijn-omgeving-block-may-draw-the-sum-of-a-field-per-month-as-bars

import assert from 'node:assert/strict'
import { test } from 'node:test'

const { barsYear, monthBars } =
	await import('../src/site/widgets/nlOwnMonthBars/monthBars.js')
const { metaOf } = await import('../src/site/widgets/nlOwnMonthBars/meta.js')

const invoices = [
	{ invoiceDate: '2026-03-01', netAmount: 1140 },
	{ invoiceDate: '2026-04-01', netAmount: '1260.00' },
	{ invoiceDate: '2026-06-01', netAmount: 1260 },
	{ invoiceDate: '2026-06-20', netAmount: 1200 },
	{ invoiceDate: '2026-12-01', netAmount: 1340 },
	{ invoiceDate: '2025-12-01', netAmount: 999 },
	{ invoiceDate: 'not a date', netAmount: 5 },
	{ netAmount: 7 },
]

test('the bars cover the year of the newest dated row', () => {
	assert.equal(barsYear(invoices, 'invoiceDate'), 2026)
	assert.equal(barsYear([], 'invoiceDate', new Date('2030-05-05')), 2030)
})

test('twelve bars sum the field per month of that year only', () => {
	const bars = monthBars(invoices, {
		dateField: 'invoiceDate',
		sumField: 'netAmount',
		locale: 'nl',
	})
	assert.equal(bars.length, 12)
	assert.deepEqual(
		bars.map((bar) => bar.value),
		[0, 0, 1140, 1260, 0, 2460, 0, 0, 0, 0, 0, 1340],
	)
	assert.equal(bars[0].key, '2026-01')
	assert.equal(bars[0].amount, '–')
	assert.equal(bars[5].share, 1)
	assert.ok(bars[2].share > 0 && bars[2].share < 1)
	assert.match(bars[5].amount, /2\.460/)
	assert.equal(bars[2].month, 'mrt')
})

test('a named year is drawn even when newer rows exist', () => {
	const bars = monthBars(invoices, {
		dateField: 'invoiceDate',
		sumField: 'netAmount',
		year: 2025,
	})
	assert.equal(bars[11].value, 999)
	assert.equal(bars.filter((bar) => bar.value !== 0).length, 1)
})

test('no rows give twelve empty bars, never a division by zero', () => {
	const bars = monthBars(null, {
		dateField: 'invoiceDate',
		sumField: 'netAmount',
		year: 2026,
	})
	assert.equal(bars.length, 12)
	assert.ok(
		bars.every(
			(bar) => bar.value === 0 && bar.share === 0 && bar.amount === '–',
		),
	)
})

test('the editor knows the block as a signed-in Mijn omgeving widget', () => {
	assert.equal(metaOf.key, 'nlOwnMonthBars')
	assert.equal(metaOf.scope, 'signedIn')
	assert.deepEqual(
		metaOf.fields.map((field) => field.name),
		[
			'label',
			'app',
			'collection',
			'dateField',
			'sumField',
			'caption',
			'captions',
		],
	)
})

const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
const WIDGET = 'src/site/widgets/nlOwnMonthBars/NlOwnMonthBars.vue'
const mijn = { api: {}, locale: 'nl', t: null, contributions: [] }

/**
 * @param {Array<object>} rows The rows the read would have returned.
 * @return {Promise<object>} The widget with those rows in place of a read.
 */
async function withRows(rows) {
	const component = await loadSfc(WIDGET)
	return {
		...component,
		mixins: [
			...(component.mixins || []),
			{ data: () => ({ rows, loading: false, failed: false }) },
		],
	}
}

test('signed in, the block draws twelve months with the amounts as text', async () => {
	const html = await renderComponent(await withRows(invoices), {
		mijn,
		dateField: 'invoiceDate',
		sumField: 'netAmount',
		caption: 'zonder btw',
		captions: { en: 'excl. VAT' },
	})
	assert.equal(
		(html.match(/data-testid="nl-own-month-bars-month"/g) || []).length,
		12,
	)
	assert.match(html, /2026, zonder btw/)
	assert.match(html, /class="pq-month-bars__track" aria-hidden="true"/)
	assert.match(html, /block-size:100%/)
})

test('in English the caption follows the page language', async () => {
	const html = await renderComponent(await withRows(invoices), {
		mijn: { ...mijn, locale: 'en' },
		dateField: 'invoiceDate',
		sumField: 'netAmount',
		caption: 'zonder btw',
		captions: { en: 'excl. VAT' },
	})
	assert.match(html, /2026, excl\. VAT/)
	assert.match(html, />Mar</)
})

test('without amounts the block says there is nothing yet, signed out it reads nothing', async () => {
	const empty = await renderComponent(await withRows([]), {
		mijn,
		dateField: 'invoiceDate',
		sumField: 'netAmount',
	})
	assert.match(empty, /data-testid="nl-own-month-bars-none"/)
	const out = await renderComponent(await withRows(invoices), {
		mijn: null,
		dateField: 'invoiceDate',
		sumField: 'netAmount',
	})
	assert.doesNotMatch(out, /nl-own-month-bars-month/)
})
