// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtInvoices: a source of the own-record list may name a
// pay-by date and a description; the table draws each column only when a row
// has one, and the search finds a row by its description.
//
// @spec openspec/changes/invoice-due-and-description/specs/client-documents-overview/spec.md

import assert from 'node:assert/strict'
import { test } from 'node:test'
import strings from '../src/site/components/mijn/strings.js'
import {
	authoredSources,
	hasDescriptions,
	hasDueDates,
	recordRows,
	rowsMatching,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const source = {
	app: 'shillinq',
	collection: 'salesInvoices',
	title: 'invoiceNumber',
	date: 'invoiceDate',
	due: 'dueDate',
	description: 'invoiceNote',
	statuses: {},
}

const store = {
	'shillinq:salesInvoices': [
		{
			id: 'i-1',
			invoiceNumber: 'F-2026-1206',
			invoiceDate: '2026-12-06',
			dueDate: '2027-01-05',
			invoiceNote: 'SLA Plus december',
		},
		{
			id: 'i-2',
			invoiceNumber: 'F-2026-1105',
			invoiceDate: '2026-11-05',
		},
	],
}

test('a source keeps its due and description fields', () => {
	const [kept] = authoredSources([source], 'nl')
	assert.equal(kept.due, 'dueDate')
	assert.equal(kept.description, 'invoiceNote')
	const [bare] = authoredSources([{ ...source, due: 3, description: '' }], 'nl')
	assert.equal(bare.due, '')
	assert.equal(bare.description, '')
})

test('each row writes its pay-by date in words and its description', () => {
	const rows = recordRows(authoredSources([source], 'nl'), store, 'nl')
	assert.equal(rows.length, 2)
	const [open, older] = rows
	assert.equal(open.title, 'F-2026-1206')
	assert.match(open.due, /2027/u)
	assert.match(open.due, /jan/u)
	assert.notEqual(open.due, '2027-01-05')
	assert.equal(open.description, 'SLA Plus december')
	assert.equal(older.due, '')
	assert.equal(older.description, '')
})

test('a source without the fields gives rows without them', () => {
	const plain = { ...source }
	delete plain.due
	delete plain.description
	const rows = recordRows(authoredSources([plain], 'nl'), store, 'nl')
	assert.equal(hasDueDates(rows), false)
	assert.equal(hasDescriptions(rows), false)
})

test('each column shows only when a row has it', () => {
	assert.equal(hasDueDates([{ due: '' }, { due: '5 jan. 2027' }]), true)
	assert.equal(hasDueDates([{ due: '' }]), false)
	assert.equal(hasDueDates([]), false)
	assert.equal(hasDueDates(null), false)
	assert.equal(hasDescriptions([{ description: 'SLA' }]), true)
	assert.equal(hasDescriptions([{ description: '' }]), false)
	assert.equal(hasDescriptions(undefined), false)
})

test('the search finds a row by its description', () => {
	const rows = recordRows(authoredSources([source], 'nl'), store, 'nl')
	const found = rowsMatching(rows, 'december')
	assert.deepEqual(
		found.map((row) => row.title),
		['F-2026-1206'],
	)
})

test('the column headings are worded in every language', () => {
	for (const [language, words] of Object.entries(strings)) {
		if (words && typeof words === 'object' && 'Amount' in words) {
			assert.ok(words['Pay by'], `${language} words Pay by`)
			assert.ok(words.Description, `${language} words Description`)
		}
	}
	assert.equal(strings.nl['Pay by'], 'Betalen voor')
	assert.equal(strings.nl.Description, 'Omschrijving')
})

test('the table draws the Betalen voor and Omschrijving columns with each row', async () => {
	const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
	const file = 'src/site/widgets/nlOwnRecordList/NlOwnRecordList.vue'
	const component = await loadSfc(file)
	const mijn = {
		locale: 'nl',
		api: { fetchCollection: async () => null },
		contributions: [{ app: 'shillinq', collections: [{ id: 'salesInvoices' }] }],
	}
	const withRows = {
		...component,
		data() {
			return { ...component.data.call(this), store }
		},
	}
	const html = await renderComponent(withRows, {
		label: 'Facturen',
		sources: [source],
		mijn,
	})
	assert.match(html, /Betalen voor/u)
	assert.match(html, /Omschrijving/u)
	assert.match(
		html,
		/data-testid="nl-own-record-list-description"[^>]*>\s*SLA Plus december/u,
	)
	assert.equal(
		(html.match(/data-testid="nl-own-record-list-due"/gu) || []).length,
		2,
	)

	const plain = { ...source }
	delete plain.due
	delete plain.description
	const without = await renderComponent(withRows, {
		label: 'Facturen',
		sources: [plain],
		mijn,
	})
	assert.doesNotMatch(without, /Betalen voor/u)
	assert.doesNotMatch(without, /Omschrijving/u)
})
