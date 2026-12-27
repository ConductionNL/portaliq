/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * An invoice row on the documents page offers its files to download, "PDF"
 * and "UBL" (client-support-contract REQ-CSP-007, scenario "An open
 * invoice", board conduction/PtDocuments).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import {
	authoredSources,
	fileLabels,
	readRowFiles,
	recordRows,
	rowFiles,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const SOURCE = {
	app: 'shillinq',
	collection: 'salesInvoices',
	folder: 'Facturen',
	title: 'invoiceNumber',
	date: 'invoiceDate',
	files: { 'application/pdf': 'PDF', 'application/xml': 'UBL' },
}

const DOCUMENTS = {
	i1: [
		{
			id: 'f1',
			title: 'Factuur 2026-118',
			mimeType: 'application/pdf',
			date: '2026-12-01',
		},
		{
			id: 'f2',
			title: 'Factuur 2026-118',
			mimeType: 'application/xml',
			date: '2026-12-01',
		},
		{
			id: 'f0',
			title: 'Factuur 2026-118 concept',
			mimeType: 'application/pdf',
			date: '2026-11-30',
		},
		{ id: 'f9', title: 'Notitie', mimeType: 'text/plain', date: '2026-12-02' },
	],
	i2: [
		{
			id: 'f3',
			title: 'Factuur 2026-107',
			mimeType: 'application/pdf',
			date: '2026-11-01',
		},
	],
}

function api(fail = '') {
	const calls = []
	return {
		calls,
		async fetchCollectionDocuments(collection, owner) {
			calls.push([collection.id, owner])
			return owner === fail ? null : { documents: DOCUMENTS[owner] || [] }
		},
	}
}

const ROWS = [
	{ id: 'i1', invoiceNumber: '2026-118', invoiceDate: '2026-12-01' },
	{ id: 'i2', invoiceNumber: '2026-107', invoiceDate: '2026-11-01' },
]

// Scenario: an-open-invoice
test('an invoice row offers its newest pdf and its UBL file, in the order the source names them (REQ-CSP-007)', async () => {
	const portal = api()
	const rows = await readRowFiles({
		api: portal,
		collection: { id: 'c' },
		rows: ROWS,
	})
	assert.deepEqual(portal.calls, [
		['c', 'i1'],
		['c', 'i2'],
	])
	const shown = recordRows(
		authoredSources([SOURCE], 'nl'),
		{ 'shillinq:salesInvoices': rows },
		'nl',
	)
	assert.deepEqual(
		shown[0].files.map((file) => [file.label, file.owner, file.entry.id]),
		[
			['PDF', 'i1', 'f1'],
			['UBL', 'i1', 'f2'],
		],
	)
	assert.deepEqual(
		shown[1].files.map((file) => file.label),
		['PDF'],
	)
})

test('a failed read keeps the rows and offers no files', async () => {
	const rows = await readRowFiles({
		api: api('i2'),
		collection: { id: 'c' },
		rows: ROWS,
	})
	assert.equal(rows, ROWS)
	const shown = recordRows(
		authoredSources([SOURCE], 'nl'),
		{ 'shillinq:salesInvoices': rows },
		'nl',
	)
	assert.deepEqual(
		shown.map((row) => row.files),
		[[], []],
	)
})

test('without a documents api the rows stay as they are', async () => {
	assert.equal(await readRowFiles({ api: {}, collection: {}, rows: ROWS }), ROWS)
	assert.equal(
		await readRowFiles({ api: api(), collection: {}, rows: null }),
		null,
	)
})

test('fileLabels keeps a mime type with a short label of letters or digits', () => {
	assert.deepEqual(
		fileLabels({
			'application/pdf': 'pdf',
			'application/xml': 'UBL',
			'not a mime': 'X',
			'text/plain': 'a long label',
		}),
		{ 'application/pdf': 'PDF', 'application/xml': 'UBL' },
	)
	assert.deepEqual(fileLabels(null), {})
	assert.deepEqual(fileLabels(['PDF']), {})
})

test('a source without files offers none, and a row without an id offers none', () => {
	assert.deepEqual(
		rowFiles({ files: {} }, { id: 'i1', _documents: DOCUMENTS.i1 }),
		[],
	)
	assert.deepEqual(
		rowFiles({ files: SOURCE.files }, { _documents: DOCUMENTS.i1 }),
		[],
	)
})

test('every invoice source of mijn-conduction offers PDF and UBL, nl and en', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const sources = site.pages
		.flatMap((page) => page.body?.widgets || [])
		.filter((widget) => widget.widgetKey === 'nlOwnRecordList')
		.flatMap((widget) => widget.props.sources || [])
		.filter((source) => source.collection === 'salesInvoices')
	assert.ok(sources.length >= 2)
	for (const source of sources) {
		assert.deepEqual(source.files, {
			'application/pdf': 'PDF',
			'application/xml': 'UBL',
		})
	}
})
