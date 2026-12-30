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
	recordTotal,
	totalChip,
	yearLabel,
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
		assert.equal(list.props.sources[0].total, 'netAmount')
		assert.match(list.props.label, /\{year\}$/)
		assert.match(list.props.chip, /\{total\}/)
		const terms = page.body.widgets.find(
			(widget) => widget.widgetKey === 'nlOwnFacts',
		)
		assert.equal(terms.props.card, true)
	}
})

test('the chip sums the total field of the rows listed, this year only', () => {
	const store = {
		'shillinq:salesInvoices': [
			{
				invoiceNumber: 'F-1',
				invoiceDate: `${YEAR}-03-01`,
				netAmount: 1000.1,
			},
			{
				invoiceNumber: 'F-2',
				invoiceDate: `${YEAR - 1}-12-31`,
				netAmount: 500,
			},
			{
				invoiceNumber: 'F-3',
				invoiceDate: `${YEAR}-11-15`,
				netAmount: '2490.2',
			},
			{ invoiceNumber: 'F-4', invoiceDate: `${YEAR}-01-15`, netAmount: 'n/a' },
		],
	}
	const yearOnly = authoredSources(
		[{ ...INVOICES, thisYear: true, total: 'netAmount' }],
		'nl',
	)
	assert.equal(recordTotal(yearOnly, store), 3490.3)
	const every = authoredSources([{ ...INVOICES, total: 'netAmount' }], 'nl')
	assert.equal(recordTotal(every, store), 3990.3)
	assert.equal(recordTotal(authoredSources([INVOICES], 'nl'), store), 0)
})

test('the chip leaves out rows whose state is not named in totalStates', () => {
	const store = {
		'shillinq:salesInvoices': [
			{ invoiceNumber: 'F-1', invoiceDate: `${YEAR}-03-01`, netAmount: 1000, lifecycleState: 'issued' },
			{ invoiceNumber: 'F-2', invoiceDate: `${YEAR}-04-01`, netAmount: 500, lifecycleState: 'draft' },
			{ invoiceNumber: 'F-3', invoiceDate: `${YEAR}-05-01`, netAmount: 250, lifecycleState: 'paid' },
		],
	}
	const counted = ['issued', 'overdue', 'disputed', 'paid']
	const named = authoredSources([{ ...INVOICES, total: 'netAmount', status: 'lifecycleState', totalStates: counted }], 'nl')
	assert.equal(recordTotal(named, store), 1250)
	const unnamed = authoredSources([{ ...INVOICES, total: 'netAmount', status: 'lifecycleState' }], 'nl')
	assert.equal(recordTotal(unnamed, store), 1750)
})

test('the chip writes the total in euros and is left out at zero', () => {
	const chip = totalChip('Totaal {total} zonder btw', { total: 41880, locale: 'nl' })
	assert.match(chip, /^Totaal €\s?41\.880,00 zonder btw$/u)
	assert.match(
		totalChip({ nl: 'Totaal {total}', en: 'Total {total}' }, { total: 5, locale: 'en' }),
		/^Total /,
	)
	assert.equal(totalChip('Totaal {total}', { total: 0, locale: 'nl' }), '')
	assert.equal(totalChip('', { total: 10, locale: 'nl' }), '')
})

test('the heading writes {year} as the year', () => {
	assert.equal(yearLabel('Facturen {year}', 2026), 'Facturen 2026')
	assert.equal(yearLabel('Facturen', 2026), 'Facturen')
})

test('the first column takes documentHead, and reads Document without it', () => {
	const vue = readFileSync(
		new URL(
			'../src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(vue, /\{\{ documentHead \|\| tr\('Document'\) \}\}/u)
	assert.match(vue, /documentHead: \{ type: String, default: '' \}/u)
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const heads = site.pages
		.filter((page) => page.route === '/documenten/facturen')
		.map((page) => [
			page.locale,
			page.body.widgets.find(
				(widget) => widget.widgetKey === 'nlOwnRecordList',
			).props.documentHead,
		])
		.sort()
	assert.deepEqual(heads, [
		['en', 'Invoice'],
		['nl', 'Factuur'],
	])
})
