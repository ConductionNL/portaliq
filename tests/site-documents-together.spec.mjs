// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A documents block for each record with `together` draws one card with the
// papers of every row, or with `rowWhen` of the rows it names: the proofs of
// the paid invoices beside the list (board zuidwaard/PtInvoices
// 'Betaalbewijzen').
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-each-record-documents-block-may-gather-the-papers-of-some-records-in-one-card

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { mergeRecordDocuments, togetherRows } from '../src/site/components/mijn/documents.js'
import { instance, inState, t } from './support/page-instance.mjs'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const DocumentsBlock = await loadSfc('src/site/components/mijn/DocumentsBlock.vue')
const ContributionPage = await loadSfc('src/site/pages/collections/ContributionPage.vue')

const INVOICES = { id: 'salesInvoices', register: 'shillinq', schema: 'ARInvoice', documents: { label: 'Documents', provider: 'invoiceDocuments' } }
const PROOFS = { type: 'documents', collection: 'salesInvoices', label: 'Betaalbewijzen', eachRecord: true, together: true, rowWhen: { field: 'lifecycleState', in: ['paid'] } }
const ROWS = [
	{ id: 'inv-0944', invoiceNumber: '2026-0944', lifecycleState: 'issued' },
	{ id: 'inv-0917', invoiceNumber: '2026-0917', lifecycleState: 'paid' },
	{ id: 'inv-0812', invoiceNumber: '2026-0812', lifecycleState: 'paid' },
]

test('a together block reads the rows its rowWhen names, every row without one', () => {
	assert.deepEqual(togetherRows(PROOFS, ROWS).map((row) => row.id), ['inv-0917', 'inv-0812'])
	assert.deepEqual(togetherRows({ ...PROOFS, rowWhen: undefined }, ROWS).length, 3)
	assert.deepEqual(togetherRows(PROOFS, null), [])
})

test('the papers of several records read as one list, each marked with its record', () => {
	const merged = mergeRecordDocuments(['a', 'b'], [{ documents: [{ id: '1', title: 'Factuur' }] }, { documents: [{ id: '1', title: 'Betaalbewijs' }] }])
	assert.deepEqual(merged, [{ id: '1', title: 'Factuur', _record: 'a' }, { id: '1', title: 'Betaalbewijs', _record: 'b' }])
	assert.equal(mergeRecordDocuments(['a', 'b'], [{ documents: [] }, null]), null, 'one failed read fails the card')
	assert.equal(mergeRecordDocuments(['a'], null), null)
})

test('the page draws one card for the paid invoices, beside the detail row documents', () => {
	const page = {
		id: 'salesInvoices',
		blocks: [
			{ type: 'collection', collection: 'salesInvoices' },
			{ type: 'detail', collection: 'salesInvoices' },
			{ type: 'documents', collection: 'salesInvoices', label: 'Documents' },
			PROOFS,
		],
	}
	const ctx = instance(ContributionPage, {
		entry: { key: 'shillinq:salesInvoices', page, contribution: { app: 'shillinq', collections: [INVOICES] } },
		t,
		initialData: { salesInvoices: { loading: false, objects: ROWS } },
	})
	const proofs = ctx.blocks.filter((item) => item.kind === 'documents' && item.block.together)
	assert.equal(proofs.length, 1)
	assert.deepEqual(ctx.togetherRowsOf(proofs[0]).map((row) => row.id), ['inv-0917', 'inv-0812'])
})

test('the card reads each record through the collection route and opens a paper through its own record', async () => {
	const asked = []
	const opened = []
	const api = {
		fetchCollectionDocuments: async (collection, id) => {
			asked.push(id)
			return { documents: [{ id: `f-${id}`, title: `Betaalbewijs ${id}` }] }
		},
		downloadCollectionDocument: async (collection, id, entry) => {
			opened.push([id, entry.id])
			return { ok: true }
		},
	}
	const ctx = instance(DocumentsBlock, { block: PROOFS, collection: INVOICES, records: ROWS.slice(1), api, t })
	assert.equal(ctx.shown, true)
	await ctx.load()
	assert.deepEqual(asked, ['inv-0917', 'inv-0812'])
	assert.deepEqual(ctx.documents.map((entry) => entry.title), ['Betaalbewijs inv-0917', 'Betaalbewijs inv-0812'])
	await ctx.openDocument(ctx.documents[1])
	assert.deepEqual(opened, [['inv-0812', 'f-inv-0812']])
	assert.equal(ctx.openFailed, false)
})

test('a failed read says so, and no record leaves the card out', async () => {
	const failing = instance(DocumentsBlock, { block: PROOFS, collection: INVOICES, records: ROWS.slice(1), api: { fetchCollectionDocuments: async () => null }, t })
	await failing.load()
	assert.equal(failing.failed, true)
	const none = instance(DocumentsBlock, { block: PROOFS, collection: INVOICES, records: [], t })
	assert.equal(none.shown, false)
})

test('the card renders its heading and the papers of every record', async () => {
	const html = await renderComponent(inState(DocumentsBlock, {
		answer: { documents: [{ id: '1', _record: 'inv-0917', title: 'Betaalbewijs aanbetaling 2026-0917', date: '2026-11-07', mimeType: 'application/pdf' }, { id: '1', _record: 'inv-0812', title: 'Factuur 2026-0812', date: '2026-10-01', mimeType: 'application/pdf' }] },
	}), { block: PROOFS, collection: INVOICES, records: ROWS.slice(1), t, locale: 'nl' })
	assert.match(html, /Betaalbewijzen/)
	assert.match(html, /Betaalbewijs aanbetaling 2026-0917[\s\S]*Factuur 2026-0812/)
	assert.match(html, /id="pq-documents-salesInvoices-together"/)
})
