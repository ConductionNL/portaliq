// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtInvoices: the invoices table has no folder column. The
// own-record list draws that column only when a row sits in a folder, and the
// invoices sources of mijn-conduction name no folder.
//
// @spec openspec/changes/invoices-board-layout/specs/client-documents-overview/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	authoredSources,
	hasFolders,
	recordRows,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const store = {
	'shillinq:salesInvoices': [
		{ id: 'i-1', invoiceNumber: 'F-2026-1206', invoiceDate: '2026-12-06' },
	],
}
const invoices = {
	app: 'shillinq',
	collection: 'salesInvoices',
	title: 'invoiceNumber',
	date: 'invoiceDate',
	statuses: {},
}

test('rows from a source without a folder draw no folder column', () => {
	const rows = recordRows(authoredSources([invoices], 'nl'), store, 'nl')
	assert.equal(rows.length, 1)
	assert.equal(hasFolders(rows), false)
})

test('rows from a source with a folder draw the folder column', () => {
	const rows = recordRows(
		authoredSources(
			[{ ...invoices, folder: 'Facturen', folders: { en: 'Invoices' } }],
			'en',
		),
		store,
		'en',
	)
	assert.equal(rows[0].folder, 'Invoices')
	assert.equal(hasFolders(rows), true)
})

test('no rows draw no folder column', () => {
	assert.equal(hasFolders([]), false)
	assert.equal(hasFolders(null), false)
})

test('the invoices pages of mijn-conduction name no folder, the documents page does', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
		),
	)
	const lists = site.pages
		.flatMap((page) => page.body?.widgets ?? [])
		.filter((widget) => widget.widgetKey === 'nlOwnRecordList')
	const byId = Object.fromEntries(lists.map((widget) => [widget.id, widget]))
	for (const id of ['mc-docs-facturen-all', 'mc-docs-facturen-en-all']) {
		assert.ok(byId[id], id)
		assert.ok(
			byId[id].props.sources.every((source) => !source.folder),
			id,
		)
	}
	assert.ok(
		lists.some((widget) => widget.props.sources.some((source) => source.folder)),
	)
})
