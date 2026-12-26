// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A foot line may name the year of its rows (blockLayout `foot.yearField`,
// board commonground/PtInvoices "7 van 10 facturen in 2026" and
// "Totaal 2026: € 12.920,00").
//
// @spec openspec/changes/archive/2026-12-26-foot-line-year/specs/portal-contribution-contract/spec.md#requirement-a-foot-line-may-name-the-year-of-its-rows

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { footIn } from '../src/site/lib/blockLayout.js'
import { footLine } from '../src/site/lib/tableFoot.js'

const raw = {
	sentence: '{count} van {all} facturen in {year}',
	sentences: { en: '{count} of {all} invoices in {year}' },
	sumField: 'netAmount',
	sumLabel: 'Totaal {year}',
	sumLabels: { en: 'Total {year}' },
	yearField: 'invoiceDate',
}

const rows = [
	{ netAmount: 1340, invoiceDate: '2026-03-01' },
	{ netAmount: 1340, invoiceDate: '2026-11-01T00:00:00+00:00' },
	{ netAmount: 1260, invoiceDate: '2025-12-01' },
	{ netAmount: 1340, invoiceDate: null },
]

test('footIn keeps a well formed year field and drops a bad one', () => {
	assert.equal(footIn(raw, 'nl').yearField, 'invoiceDate')
	assert.equal(
		'yearField' in footIn({ ...raw, yearField: 'invoice date' }, 'nl'),
		false,
	)
	assert.equal('yearField' in footIn({ sentence: 'x' }, 'nl'), false)
})

test('footLine writes the year of the newest date in the sentence and the sum label', () => {
	const line = footLine(footIn(raw, 'nl'), {
		shown: rows.slice(0, 3),
		all: rows,
		locale: 'nl',
	})
	assert.equal(line.sentence, '3 van 4 facturen in 2026')
	assert.equal(line.sumLabel, 'Totaal 2026')
	const en = footLine(footIn(raw, 'en'), { shown: rows, all: rows, locale: 'en' })
	assert.equal(en.sentence, '4 of 4 invoices in 2026')
	assert.equal(en.sumLabel, 'Total 2026')
})

test('footLine leaves out words that ask for a year no row gives', () => {
	const undated = rows.map((row) => ({ ...row, invoiceDate: '' }))
	const line = footLine(footIn(raw, 'nl'), {
		shown: undated,
		all: undated,
		locale: 'nl',
	})
	assert.equal(line.sentence, '')
	assert.equal(line.sumLabel, '')
	assert.notEqual(line.total, '')
	const noField = footLine(footIn({ ...raw, yearField: undefined }, 'nl'), {
		shown: rows,
		all: rows,
		locale: 'nl',
	})
	assert.equal(noField.sentence, '')
})

test('a sentence without {year} reads as before', () => {
	const line = footLine(
		footIn({ ...raw, sentence: '{count} van {all} facturen' }, 'nl'),
		{
			shown: rows,
			all: rows,
			locale: 'nl',
		},
	)
	assert.equal(line.sentence, '4 van 4 facturen')
})

test('mijn-commonground names the year under its invoices', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const foot = site.portal.blockLayout.find(
		(entry) => entry.collection === 'salesInvoices',
	).foot
	assert.equal(foot.yearField, 'invoiceDate')
	assert.match(foot.sentence, /\{year\}/)
	assert.match(foot.sumLabel, /\{year\}/)
})
