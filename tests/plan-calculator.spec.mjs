// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The package calculator's rules (client-plan-order task 1, REQ-CPO-001).
//
// @spec openspec/changes/client-plan-order/specs/client-plan-order/spec.md#requirement-a-visitor-compares-the-packages-and-works-out-a-price-req-cpo-001

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { catalogueOf, euros, hasPrices, quoteOf, word } from '../src/site/widgets/nlPlanCalculator/calculator.js'
import { metas } from '../src/site/widgets/index.js'
import { loaders } from '../src/site/widgets/loaders.js'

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
