/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The released pdf and UBL file on an open-invoice card (board
 * conduction/PtDocuments 'Facturen', open-invoice-card-files REQ-CDO-016).
 */

import assert from 'node:assert/strict'
import test from 'node:test'
import {
	cardFilesOf,
	downloadCardFile,
	readCardFiles,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const COLLECTIONS = {
	'shillinq:salesInvoices': {
		id: 'salesInvoices',
		register: 'shillinq',
		schema: 'ARInvoice',
	},
}

test('the first pdf and the first XML entry are the card files', () => {
	const files = cardFilesOf([
		{ id: '1', title: 'betaalbewijs.png', mimeType: 'image/png' },
		{ id: '2', title: 'CD-002.pdf', mimeType: 'application/pdf' },
		{ id: '3', title: 'CD-002.xml', mimeType: 'application/xml' },
		{ id: '4', title: 'tweede.pdf', mimeType: 'application/pdf' },
	])
	assert.equal(files.pdf.id, '2')
	assert.equal(files.ubl.id, '3')
})

test('a file without a mime type is known by its name', () => {
	const files = cardFilesOf([
		{ id: '5', title: 'factuur.PDF' },
		{ id: '6', title: 'factuur-ubl.xml' },
	])
	assert.equal(files.pdf.id, '5')
	assert.equal(files.ubl.id, '6')
})

test('a row without released files gets no card files', () => {
	assert.deepEqual(cardFilesOf([]), { pdf: null, ubl: null })
	assert.deepEqual(cardFilesOf(null), { pdf: null, ubl: null })
	assert.deepEqual(
		cardFilesOf([{ id: '7', title: 'notitie.txt', mimeType: 'text/plain' }]),
		{ pdf: null, ubl: null },
	)
})

test('each card row reads its own documents, and a failed read gives no files', async () => {
	const asked = []
	const api = {
		async fetchCollectionDocuments(collection, owner) {
			asked.push(`${collection.id}/${owner}`)
			if (owner === 'broken') {
				throw new Error('500')
			}
			return {
				documents: [
					{
						id: `${owner}-pdf`,
						title: `${owner}.pdf`,
						mimeType: 'application/pdf',
					},
				],
			}
		},
	}
	const files = await readCardFiles({
		api,
		collections: COLLECTIONS,
		rows: [
			{ key: 'shillinq:salesInvoices:b' },
			{ key: 'shillinq:salesInvoices:broken' },
			{ key: 'other:x:1' },
		],
	})
	assert.deepEqual(asked, ['salesInvoices/b', 'salesInvoices/broken'])
	assert.equal(files['shillinq:salesInvoices:b'].pdf.id, 'b-pdf')
	assert.deepEqual(files['shillinq:salesInvoices:broken'], {
		pdf: null,
		ubl: null,
	})
	assert.equal(files['other:x:1'], undefined)
})

test('an api that cannot list documents gives no card files', async () => {
	assert.deepEqual(
		await readCardFiles({
			api: {},
			collections: COLLECTIONS,
			rows: [{ key: 'shillinq:salesInvoices:b' }],
		}),
		{},
	)
	assert.deepEqual(
		await readCardFiles({ api: null, collections: COLLECTIONS, rows: null }),
		{},
	)
})

test('a card file opens through the api download, with the invoice as owner', async () => {
	const calls = []
	const api = {
		async downloadCollectionDocument(collection, owner, entry) {
			calls.push([collection.id, owner, entry])
		},
	}
	const row = { key: 'shillinq:salesInvoices:b' }
	assert.equal(
		await downloadCardFile({
			api,
			collections: COLLECTIONS,
			row,
			entry: { id: 'p', title: 'CD-002.pdf', file: 'secret' },
		}),
		true,
	)
	assert.deepEqual(calls, [
		['salesInvoices', 'b', { id: 'p', title: 'CD-002.pdf' }],
	])
	assert.equal(
		await downloadCardFile({ api, collections: COLLECTIONS, row, entry: null }),
		false,
	)
	assert.equal(
		await downloadCardFile({
			api: {},
			collections: COLLECTIONS,
			row,
			entry: { id: 'p' },
		}),
		false,
	)
	assert.equal(
		await downloadCardFile({
			api,
			collections: COLLECTIONS,
			row: { key: 'other:x:1' },
			entry: { id: 'p' },
		}),
		false,
	)
})

test('a card without a file address shows the PDF and UBL it read from the invoice', async () => {
	const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
	const component = await loadSfc(
		'src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue',
	)
	const source = {
		app: 'shillinq',
		collection: 'salesInvoices',
		folder: 'Facturen',
		title: 'invoiceNumber',
		prefix: 'Factuur',
		status: 'lifecycleState',
		openStatuses: ['issued'],
		statuses: { issued: { label: 'Open' } },
	}
	const store = {
		'shillinq:salesInvoices': [
			{ id: 'b', invoiceNumber: 'CD-002', lifecycleState: 'issued' },
			{ id: 'c', invoiceNumber: 'CD-003', lifecycleState: 'issued' },
		],
	}
	const loaded = {
		...component,
		data() {
			return {
				...component.data.call(this),
				store,
				collections: COLLECTIONS,
				cardFiles: {
					'shillinq:salesInvoices:b': {
						pdf: { id: 'p', title: 'CD-002.pdf' },
						ubl: { id: 'u', title: 'CD-002.xml' },
					},
				},
			}
		},
		mounted() {},
	}
	const html = await renderComponent(loaded, {
		label: 'Facturen',
		display: 'open-cards',
		sources: [source],
		mijn: {
			locale: 'nl',
			api: {},
			contributions: [
				{ app: 'shillinq', collections: [{ id: 'salesInvoices' }] },
			],
		},
	})
	assert.equal(
		html.match(/data-testid="nl-own-record-list-card-pdf"/g).length,
		1,
		'only the invoice with a released pdf',
	)
	assert.equal(html.match(/data-testid="nl-own-record-list-card-ubl"/g).length, 1)
	assert.doesNotMatch(
		html,
		/CD-002\.pdf/,
		'the file reference stays out of the page',
	)
})
