/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The open-invoice cards of the own-record list (board conduction/PtDocuments
 * 'Facturen', open-invoice-cards REQ-CDO-015).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import {
	authoredSources,
	displayIn,
	hasActions,
	openRows,
	recordRows,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const INVOICES = {
	app: 'shillinq',
	collection: 'salesInvoices',
	folder: 'Facturen',
	title: 'invoiceNumber',
	prefix: 'Factuur',
	date: 'invoiceDate',
	due: 'dueDate',
	description: 'invoiceNote',
	status: 'lifecycleState',
	openStatuses: ['issued', 'overdue'],
	statuses: {
		issued: { label: 'Open' },
		overdue: { label: 'Te laat' },
		paid: { label: 'Betaald' },
	},
	amount: 'grossAmount',
	download: 'pdfUrl',
	ubl: 'ublUrl',
}

const STORE = {
	'shillinq:salesInvoices': [
		{
			id: 'a',
			invoiceNumber: 'CD-001',
			invoiceDate: '2026-10-01',
			dueDate: '2026-10-31',
			lifecycleState: 'paid',
			grossAmount: 100,
		},
		{
			id: 'b',
			invoiceNumber: 'CD-002',
			invoiceDate: '2026-11-01',
			dueDate: '2026-12-01',
			invoiceNote: 'Hosting november',
			lifecycleState: 'overdue',
			grossAmount: 250,
			pdfUrl: '/files/cd-002.pdf',
			ublUrl: 'https://example.org/cd-002.xml',
		},
		{
			id: 'c',
			invoiceNumber: 'CD-003',
			invoiceDate: '2026-12-01',
			dueDate: '2026-12-31',
			lifecycleState: 'issued',
			grossAmount: 300,
			ublUrl: 'javascript:alert(1)',
		},
	],
}

function rows() {
	return recordRows(authoredSources([INVOICES], 'nl'), STORE, 'nl')
}

test('only rows whose status the source calls open get a card, newest first', () => {
	const open = openRows(rows())
	assert.deepEqual(
		open.map((row) => row.title),
		['Factuur CD-003', 'Factuur CD-002'],
	)
})

test('a card row carries its status, amount, description, pay-by date and files', () => {
	const card = openRows(rows()).find((row) => row.title === 'Factuur CD-002')
	assert.equal(card.status, 'Te laat')
	assert.notEqual(card.amount, '')
	assert.equal(card.description, 'Hosting november')
	assert.notEqual(card.due, '')
	assert.equal(card.download, '/files/cd-002.pdf')
	assert.equal(card.ubl, 'https://example.org/cd-002.xml')
})

test('a UBL address that is not https or on the site is dropped', () => {
	const card = openRows(rows()).find((row) => row.title === 'Factuur CD-003')
	assert.equal(card.ubl, '')
})

test('a source without openStatuses gives no card at all', () => {
	const plain = { ...INVOICES, openStatuses: undefined }
	const all = recordRows(authoredSources([plain], 'nl'), STORE, 'nl')
	assert.equal(all.length, 3)
	assert.deepEqual(openRows(all), [])
	assert.deepEqual(openRows(null), [])
})

test('a UBL file alone counts as an action for the table', () => {
	assert.equal(hasActions([{ download: '', share: '', ubl: '/x.xml' }]), true)
	assert.equal(hasActions([{ download: '', share: '', ubl: '' }]), false)
})

test('the display is the table unless the placement asks for cards', () => {
	assert.equal(displayIn('open-cards'), 'open-cards')
	assert.equal(displayIn('cards'), 'cards')
	assert.equal(displayIn('grid'), 'table')
	assert.equal(displayIn(undefined), 'table')
})

test('the documents page shows its latest invoices as cards in both languages', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const found = []
	JSON.stringify(site, (key, value) => {
		if (
			value
			&& (value.id === 'mc-docs-invoices'
				|| value.id === 'mc-docs-en-invoices')
		) {
			found.push(value)
		}
		return value
	})
	assert.equal(found.length, 2)
	for (const placement of found) {
		assert.equal(placement.props.display, 'cards')
		const [source] = placement.props.sources
		assert.deepEqual(source.openStatuses, ['issued', 'overdue'])
		assert.equal(source.due, 'dueDate')
		assert.equal(source.description, 'invoiceNote')
	}
})

test('the widget draws a card per open invoice with its PDF and UBL, and no table', async () => {
	const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
	const component = await loadSfc(
		'src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
	)
	const loaded = {
		...component,
		data() {
			return { ...component.data.call(this), store: STORE }
		},
		mounted() {},
	}
	const mijn = {
		locale: 'nl',
		api: {
			async fetchCollection() {
				return null
			},
		},
		contributions: [{ app: 'shillinq', collections: [{ id: 'salesInvoices' }] }],
	}
	const html = await renderComponent(loaded, {
		label: 'Facturen',
		display: 'open-cards',
		sources: [INVOICES],
		mijn,
	})
	assert.doesNotMatch(html, /<table/)
	assert.equal(html.match(/data-testid="nl-own-record-list-card"/g).length, 2)
	assert.match(html, /Factuur CD-002/)
	assert.doesNotMatch(html, /Factuur CD-001/, 'a paid invoice gets no card')
	assert.match(html, /data-testid="nl-own-record-list-card-pdf"/)
	assert.match(html, /href="https:\/\/example.org\/cd-002.xml"/)
	assert.doesNotMatch(html, /javascript:/)

	const table = await renderComponent(loaded, {
		label: 'Facturen',
		sources: [INVOICES],
		mijn,
	})
	assert.match(table, /<table/)
	assert.match(table, /Factuur CD-001/, 'the table keeps every row')
})

test('a client whose invoices are all paid reads the empty sentence and sees no card', async () => {
	const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
	const component = await loadSfc(
		'src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
	)
	const paid = {
		'shillinq:salesInvoices': STORE['shillinq:salesInvoices'].filter(
			(row) => row.lifecycleState === 'paid',
		),
	}
	const loaded = {
		...component,
		data() {
			return { ...component.data.call(this), store: paid }
		},
		mounted() {},
	}
	const html = await renderComponent(loaded, {
		label: 'Facturen',
		display: 'open-cards',
		empty: 'Je hebt geen openstaande facturen.',
		sources: [INVOICES],
		mijn: {
			locale: 'nl',
			api: {
				async fetchCollection() {
					return null
				},
			},
			contributions: [{ app: 'shillinq', collections: [{ id: 'salesInvoices' }] }],
		},
	})
	assert.doesNotMatch(html, /data-testid="nl-own-record-list-card"/)
	assert.doesNotMatch(html, /<table/)
	assert.match(html, /data-testid="nl-own-record-list-no-open"/)
	assert.match(html, /Je hebt geen openstaande facturen\./)
})

test('with display cards the widget draws a card per invoice, the paid one included', async () => {
	const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
	const component = await loadSfc(
		'src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
	)
	const loaded = {
		...component,
		data() {
			return { ...component.data.call(this), store: STORE }
		},
		mounted() {},
	}
	const html = await renderComponent(loaded, {
		label: 'Facturen',
		display: 'cards',
		limit: 3,
		sources: [INVOICES],
		mijn: {
			locale: 'nl',
			api: {
				async fetchCollection() {
					return null
				},
			},
			contributions: [{ app: 'shillinq', collections: [{ id: 'salesInvoices' }] }],
		},
	})
	assert.doesNotMatch(html, /<table/)
	assert.equal(
		html.match(/data-testid="nl-own-record-list-card"/g).length,
		Math.min(3, STORE['shillinq:salesInvoices'].length),
	)
	assert.match(html, /Factuur CD-001/, 'a paid invoice gets a card too')
	assert.match(html, /Betaald/)
})
