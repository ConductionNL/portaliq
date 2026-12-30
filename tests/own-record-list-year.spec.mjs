/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The invoices table of board conduction/PtInvoices: a source may list only
 * this year's rows (REQ-CDO-015) and a list may leave out its folder column
 * (REQ-CDO-016).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import {
	authoredSources,
	entriesInYear,
	recordCount,
	recordRows,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const YEAR = new Date().getFullYear()

const INVOICES = {
	app: 'shillinq',
	collection: 'salesInvoices',
	folder: 'Facturen',
	title: 'invoiceNumber',
	date: 'invoiceDate',
}

const STORE = {
	'shillinq:salesInvoices': [
		{ id: 'a', invoiceNumber: 'F-1', invoiceDate: `${YEAR}-03-01` },
		{ id: 'b', invoiceNumber: 'F-2', invoiceDate: `${YEAR - 1}-12-31` },
		{ id: 'c', invoiceNumber: 'F-3', invoiceDate: `${YEAR}-11-15` },
		{ id: 'd', invoiceNumber: 'F-4' },
	],
}

test('a thisYear source lists only the rows dated this year, newest first', () => {
	const sources = authoredSources([{ ...INVOICES, thisYear: true }], 'nl')
	const titles = recordRows(sources, STORE, 'nl').map((row) => row.title)
	assert.deepEqual(titles, ['F-3', 'F-1'])
	assert.equal(recordCount(sources, STORE), 2)
})

test('a source without thisYear keeps every year and the undated row', () => {
	const sources = authoredSources([INVOICES], 'nl')
	assert.equal(recordRows(sources, STORE, 'nl').length, 4)
	assert.equal(recordCount(sources, STORE), 4)
})

test('only a literal true switches thisYear on', () => {
	assert.equal(
		authoredSources([{ ...INVOICES, thisYear: 'yes' }])[0].thisYear,
		false,
	)
	assert.equal(
		authoredSources([{ ...INVOICES, thisYear: true }])[0].thisYear,
		true,
	)
})

test('entriesInYear keeps the entries of the given year and drops undated ones', () => {
	const entries = [
		{ time: Date.parse('2025-06-01') },
		{ time: Date.parse('2026-01-02') },
		{ time: Number.NaN },
	]
	assert.deepEqual(entriesInYear(entries, 2026), [entries[1]])
	assert.deepEqual(entriesInYear(null, 2026), [])
})

test('the widget draws the folder column unless hideFolder is set', () => {
	const vue = readFileSync(
		new URL(
			'../src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(vue, /hideFolder: \{ type: Boolean, default: false \}/)
	assert.equal((vue.match(/v-if="!hideFolder"/g) || []).length, 2)
})

test('the facts widget stands on a card only when card is set', () => {
	const vue = readFileSync(
		new URL('../src/site/widgets/nlOwnFacts/NlOwnFacts.vue', import.meta.url),
		'utf8',
	)
	assert.match(vue, /card: \{ type: Boolean, default: false \}/)
	assert.match(vue, /'nl-own-facts--card': card/)
	const css = readFileSync(
		new URL('../css/site-theme.css', import.meta.url),
		'utf8',
	)
	assert.match(css, /\.nl-own-facts--card \{/)
})

test('both invoices pages list this year without a Map column, terms on a card', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const pages = site.pages.filter((page) => page.route === '/documenten/facturen')
	assert.equal(pages.length, 2)
	for (const page of pages) {
		const list = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlOwnRecordList',
		)
		assert.equal(list.props.hideFolder, true)
		assert.equal(list.props.sources[0].thisYear, true)
		const terms = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlOwnFacts',
		)
		assert.equal(terms.props.card, true)
	}
})
