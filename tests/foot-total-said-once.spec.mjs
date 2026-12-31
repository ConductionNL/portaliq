// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A foot line with a total stands for the collection's own sums, so a table
// says its total once (board commonground/PtInvoices: only "Totaal: € 12.920,00"
// under the invoices).
//
// @spec openspec/changes/archive/2026-12-26-foot-total-said-once/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-with-a-total-stands-for-the-collections-own-sums

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { withoutSumsTheFootSays } from '../src/site/lib/tableFoot.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const invoices = {
	key: 'salesInvoices',
	lead: { sentence: 'Eén factuur staat open' },
	sums: [{ label: 'Betaald tot nu toe', field: 'grossAmount' }],
}

test('a foot with a sum field drops the collection sums and keeps the rest', () => {
	const drawn = withoutSumsTheFootSays(invoices, {
		sentence: '{count} van {all} facturen',
		sumLabel: 'Totaal',
		sumField: 'netAmount',
	})
	assert.equal('sums' in drawn, false)
	assert.deepEqual(drawn.lead, invoices.lead)
	assert.equal(drawn.key, 'salesInvoices')
	assert.ok('sums' in invoices, 'the collection itself is left as it was')
})

test('a foot without a sum field keeps the collection sums', () => {
	const drawn = withoutSumsTheFootSays(invoices, {
		sentence: '{count} van {all} facturen',
		sumLabel: '',
		sumField: '',
	})
	assert.deepEqual(drawn.sums, invoices.sums)
})

test('no foot keeps the collection as it is', () => {
	assert.equal(withoutSumsTheFootSays(invoices, null), invoices)
	assert.equal(withoutSumsTheFootSays(null, { sumField: 'netAmount' }), null)
})

test('the contribution page draws the table collection through it', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /withoutSumsTheFootSays\(shown, item\.block\.foot\)/)
})
