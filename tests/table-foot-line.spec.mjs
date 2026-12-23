// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A collection table may write a foot line under its rows (blockLayout
// `foot`, board commonground/PtInvoices "7 van 10 facturen" and
// "Totaal: € 12.920,00").
//
// @spec openspec/changes/table-foot-line/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-write-a-foot-line-under-its-rows

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { footIn } from '../src/site/lib/blockLayout.js'
import { footLine } from '../src/site/lib/tableFoot.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const raw = {
	sentence: '{count} van {all} facturen',
	sentences: { en: '{count} of {all} invoices' },
	sumField: 'grossAmount',
	sumLabel: 'Totaal',
	sumLabels: { en: 'Total' },
}

const all = [
	{ grossAmount: 1000.1 },
	{ grossAmount: '920.2' },
	{ grossAmount: 11000 },
	{ grossAmount: 5 },
]

test('footIn keeps the sentence and the sum label in the page language', () => {
	assert.deepEqual(footIn(raw, 'nl'), {
		sentence: '{count} van {all} facturen',
		sumLabel: 'Totaal',
		sumField: 'grossAmount',
	})
	assert.equal(footIn(raw, 'en').sentence, '{count} of {all} invoices')
	assert.equal(footIn(raw, 'en').sumLabel, 'Total')
})

test('footIn asks for nothing without words and without a usable sum field', () => {
	assert.equal(footIn(undefined, 'nl'), null)
	assert.equal(footIn({}, 'nl'), null)
	assert.equal(footIn({ sumField: '1bad field' }, 'nl'), null)
	assert.deepEqual(footIn({ sumField: 'amount' }, 'nl'), {
		sentence: '',
		sumLabel: '',
		sumField: 'amount',
	})
})

test('footLine fills the counts and adds up every held row in cents', () => {
	const line = footLine(footIn(raw, 'nl'), {
		shown: all.slice(0, 3),
		all,
		locale: 'nl',
	})
	assert.equal(line.sentence, '3 van 4 facturen')
	assert.equal(line.sumLabel, 'Totaal')
	assert.equal(line.total.replace(/\s/g, ' '), '€ 12.925,30')
})

test('footLine leaves the total out when no held row carries a number', () => {
	const empty = [
		{ grossAmount: null },
		{ grossAmount: '' },
		{},
		{ grossAmount: 'x' },
	]
	const line = footLine(footIn(raw, 'nl'), {
		shown: empty.slice(0, 3),
		all: empty,
		locale: 'nl',
	})
	assert.equal(line.sentence, '3 van 4 facturen')
	assert.equal(line.total, '')
	assert.equal(line.sumLabel, '')
})

test('footLine draws nothing for a block without a foot', () => {
	assert.deepEqual(footLine(null, { shown: all, all, locale: 'nl' }), {
		sentence: '',
		sumLabel: '',
		total: '',
		download: '',
	})
})

test('the contribution page writes the foot under a table and mijn-commonground words its invoices', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /data-testid="contribution-page-foot"/)
	assert.match(page, /footLine\(item\.block\.foot,/)
	assert.match(page, /shown: this\.tableWindow\(item\)\.rows/)
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const entry = site.portal.blockLayout.find(
		(one) =>
			one.app === 'shillinq'
			&& one.collection === 'salesInvoices'
			&& one.type === 'collection',
	)
	assert.ok(entry, 'mijn-commonground lays out the invoices table')
	assert.equal(entry.collection, 'salesInvoices')
	assert.equal(
		entry.foot.sumField,
		'netAmount',
		'the total adds the amounts without VAT (board commonground/PtInvoices)',
	)
	assert.ok(entry.foot.sentences.en)
})
