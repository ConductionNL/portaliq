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
