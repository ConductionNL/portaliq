// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board commonground/PtInvoices: the invoices foot ends with "alles
// downloaden (zip)". The foot keeps its download words per language, and the
// line offers them only when the collection lists documents.
//
// @spec openspec/changes/table-foot-documents-zip/specs/portal-contribution-contract/spec.md#requirement-a-table-foot-may-download-the-documents-of-its-rows-as-one-zip

import assert from 'node:assert/strict'
import test from 'node:test'
import { footIn } from '../src/site/lib/blockLayout.js'
import { footLine } from '../src/site/lib/tableFoot.js'

const stored = {
	sentence: '{count} van {all} facturen',
	sumField: 'netAmount',
	sumLabel: 'Totaal',
	download: 'alles downloaden (zip)',
	downloads: { en: 'download all (zip)' },
}
const rows = [{ netAmount: 100 }]

test('a foot keeps its download words in the page language', () => {
	assert.equal(footIn(stored, 'nl').download, 'alles downloaden (zip)')
	assert.equal(footIn(stored, 'en').download, 'download all (zip)')
	const { download, downloads, ...without } = stored
	assert.equal(
		'download' in footIn(without, 'nl'),
		false,
		`${download} ${downloads.en} dropped`,
	)
})

test('the line offers the download only over a collection that lists documents', () => {
	const foot = footIn(stored, 'nl')
	assert.equal(
		footLine(foot, { shown: rows, all: rows, locale: 'nl', documents: true })
			.download,
		'alles downloaden (zip)',
	)
	assert.equal(
		footLine(foot, { shown: rows, all: rows, locale: 'nl' }).download,
		'',
	)
	assert.equal(
		footLine(null, { shown: rows, all: rows, locale: 'nl' }).download,
		'',
	)
})

test('the contribution page draws the link and asks the zip for the held rows', async () => {
	const { readFileSync } = await import('node:fs')
	const page = readFileSync(
		new URL(
			'../src/site/pages/collections/ContributionPage.vue',
			import.meta.url,
		),
		'utf8',
	)
	assert.match(page, /data-testid="contribution-page-foot-download"/)
	assert.match(
		page,
		/documents: Boolean\(item\.collection\?\.documents\?\.provider\)/,
	)

	const { documentsExtrasApi } =
		await import('../src/shared/documentsExtrasApi.js')
	const calls = []
	const api = {
		request: async (...args) => {
			calls.push(args)
			return { ok: false, status: 413 }
		},
	}
	const answer = await documentsExtrasApi(api).downloadDocumentsZip(
		{ register: 'shillinq', schema: 'ARInvoice' },
		[{ id: 'a1', title: 'F-1' }],
		'documenten.zip',
	)
	assert.deepEqual(answer, { ok: false, status: 413 })
	assert.deepEqual(calls, [
		[
			'POST',
			'/collections/shillinq/ARInvoice/documents-zip',
			{ rows: [{ id: 'a1', title: 'F-1' }] },
			true,
		],
	])
})
