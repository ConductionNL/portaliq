// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The package calculator's rules (client-plan-order task 1, REQ-CPO-001).
//
// @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { metas } from '../src/site/widgets/index.js'
import { loaders } from '../src/site/widgets/loaders.js'
import { catalogueOf, euros, hasPrices, hasYearly, quoteOf, word } from '../src/site/widgets/nlPlanCalculator/calculator.js'

const rows = [
	{ cells: { kind: 'plan', id: 'gemeente', label: 'Gemeente', cents: '300' } },
	{ cells: { kind: 'option', id: 'storage', label: 'Extra opslag', cents: '8000' } },
	{ cells: { kind: 'plan', id: 'broken', label: 'No price', cents: 'abc' } },
	{ cells: { kind: 'other', id: 'x', cents: '1' } },
]

test('the calculator sums the choice from the catalogue (REQ-CPO-001)', () => {
	const catalogue = catalogueOf(rows)
	assert.deepEqual(Object.keys(catalogue.plans), ['gemeente'], 'a row without a whole price is left out')
	const quote = quoteOf(catalogue, { plan: 'gemeente', users: 420, options: ['storage'] })
	assert.deepEqual(quote.lines.map((line) => line.cents), [126000, 8000])
	assert.equal(quote.monthlyCents, 134000)
	assert.equal(quote.perUserCents, 319)
	assert.match(euros(quote.monthlyCents, 'nl'), /1\.340,00/)
})

test('an unknown package, option or user count gives no price (REQ-CPO-001)', () => {
	const catalogue = catalogueOf(rows)
	assert.equal(quoteOf(catalogue, { plan: 'nope', users: 5, options: [] }), null)
	assert.equal(quoteOf(catalogue, { plan: 'gemeente', users: 5, options: ['nope'] }), null)
	assert.equal(quoteOf(catalogue, { plan: 'gemeente', users: 0, options: [] }), null)
})

test('a catalogue that does not answer prices nothing and says so (REQ-CPO-001)', () => {
	assert.equal(hasPrices(catalogueOf(null)), false)
	assert.equal(hasPrices(catalogueOf([])), false)
	assert.equal(word('nl', 'absent'), 'De prijzen zijn nu niet te tonen.')
	assert.equal(word('en', 'absent'), 'Prices cannot be shown right now.')
	assert.ok(metas.nlPlanCalculator, 'the editor lists it')
	assert.equal(typeof loaders.nlPlanCalculator, 'function')
})

test('the yearly term prices what the price list has per year, and says so when it has not (REQ-CPO-001, Q5)', () => {
	const catalogue = catalogueOf([
		{ cells: { kind: 'plan', id: 'gemeente', label: 'Gemeente', cents: '300', yearlyCents: '3240' } },
		{ cells: { kind: 'option', id: 'storage', label: 'Extra opslag', cents: '8000', yearlyCents: '86400' } },
		{ cells: { kind: 'option', id: 'support', label: 'Support', cents: '5000' } },
		{ cells: { kind: 'plan', id: 'basis', label: 'Basis', cents: '200', yearlyCents: 'n/a' } },
	])
	assert.equal(hasYearly(catalogue), true)
	assert.equal(catalogue.plans.basis.yearlyCents, undefined, 'a yearly price that is not a whole number is left out')
	const year = quoteOf(catalogue, { plan: 'gemeente', users: 10, options: ['storage'], term: 'year' })
	assert.equal(year.term, 'year')
	assert.equal(year.yearlyCents, 32400 + 86400)
	assert.equal(year.totalCents, year.yearlyCents)
	assert.equal(year.monthlyCents, undefined)
	assert.equal(quoteOf(catalogue, { plan: 'gemeente', users: 10, options: ['support'], term: 'year' }), null, 'an option without a yearly price gives no yearly quote')
	assert.equal(quoteOf(catalogue, { plan: 'basis', users: 1, options: [], term: 'year' }), null)
	const month = quoteOf(catalogue, { plan: 'gemeente', users: 10, options: ['support'] })
	assert.equal(month.term, 'month')
	assert.equal(month.monthlyCents, 3000 + 5000)
	assert.equal(hasYearly(catalogueOf(rows)), false)
	assert.equal(word('nl', 'noYearly'), 'Voor deze keuze is geen jaarprijs bekend.')
	assert.equal(word('en', 'sumYear'), 'Total per year, without VAT')
})

test('the catalogue kind passes prices at the top of an item and a flat price is not per user (REQ-CPO-001)', () => {
	const catalogue = catalogueOf([
		{ id: 'shillinq:gemeente', kind: 'plan', title: 'Gemeente', cents: 300, unit: 'per-user' },
		{ id: 'shillinq:storage', kind: 'option', title: 'Extra opslag', cents: 8000, unit: 'flat' },
		{ id: 'shillinq:suite', kind: 'plan', title: 'Suite', cents: 50000, unit: 'flat' },
	])
	const quote = quoteOf(catalogue, { plan: 'shillinq:gemeente', users: 420, options: ['shillinq:storage'] })
	assert.deepEqual(quote.lines.map((line) => line.cents), [126000, 8000])
	assert.equal(quote.monthlyCents, 134000)
	assert.equal(quote.perUserCents, 319)
	assert.equal(quote.lines[0].label, 'Gemeente', 'the title is the label when no label is given')
	const flat = quoteOf(catalogue, { plan: 'shillinq:suite', users: 100, options: [] })
	assert.equal(flat.monthlyCents, 50000, 'a flat plan is not multiplied by the users')
})
