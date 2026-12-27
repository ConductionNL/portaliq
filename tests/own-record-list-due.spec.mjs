/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * An open invoice on the documents page names its due date in the warning
 * tone (client-support-contract REQ-CSP-007, scenario "An open invoice",
 * board conduction/PtDocuments).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'
import {
	authoredSources,
	recordRows,
	statusTones,
	statusWithDue,
} from '../src/site/widgets/nlOwnRecordList/records.js'

const INVOICES = {
	app: 'shillinq',
	collection: 'salesInvoices',
	folder: 'Facturen',
	title: 'invoiceNumber',
	prefix: 'Factuur',
	date: 'invoiceDate',
	due: 'dueDate',
	status: 'lifecycleState',
	statuses: {
		issued: {
			label: 'Open, vervalt {due}',
			labels: { en: 'Open, due {due}' },
			tone: 'warning',
		},
		overdue: { label: 'Te laat', tone: 'error' },
		paid: { label: 'Betaald', tone: 'loud' },
		draft: { tone: 'warning' },
	},
}

const STORE = {
	'shillinq:salesInvoices': [
		{
			id: 'i1',
			invoiceNumber: '2026-118',
			invoiceDate: '2026-12-01',
			dueDate: '2026-12-20',
			lifecycleState: 'issued',
		},
		{
			id: 'i2',
			invoiceNumber: '2026-107',
			invoiceDate: '2026-11-01',
			dueDate: '2026-11-20',
			lifecycleState: 'paid',
		},
		{
			id: 'i3',
			invoiceNumber: '2026-099',
			invoiceDate: '2026-10-01',
			lifecycleState: 'issued',
		},
		{
			id: 'i4',
			invoiceNumber: '2026-090',
			invoiceDate: '2026-09-01',
			lifecycleState: 'draft',
		},
	],
}

// Scenario: an-open-invoice
test('an open invoice shows open with its due date in the warning tone (REQ-CSP-007)', () => {
	const rows = recordRows(authoredSources([INVOICES], 'nl'), STORE, 'nl')
	const open = rows.find((row) => row.title === 'Factuur 2026-118')
	assert.equal(open.tone, 'warning')
	assert.match(open.status, /^Open, vervalt 20 /)
	assert.match(open.status, /2026$/)
	assert.doesNotMatch(open.status, /\{due\}/)

	const en = recordRows(authoredSources([INVOICES], 'en'), STORE, 'en')
	const openEn = en.find((row) => row.title === 'Factuur 2026-118')
	assert.match(openEn.status, /^Open, due 20 /)
	assert.equal(openEn.tone, 'warning')
})

test('a paid invoice keeps its plain status: a tone the portal does not know draws nothing', () => {
	const rows = recordRows(authoredSources([INVOICES], 'nl'), STORE, 'nl')
	const paid = rows.find((row) => row.title === 'Factuur 2026-107')
	assert.equal(paid.status, 'Betaald')
	assert.equal(paid.tone, '')
})

test('an open invoice without a due date drops the clause that names it', () => {
	const rows = recordRows(authoredSources([INVOICES], 'nl'), STORE, 'nl')
	const undated = rows.find((row) => row.title === 'Factuur 2026-099')
	assert.equal(undated.status, 'Open')
	assert.equal(undated.tone, 'warning')
})

test('a status without words shows no tone either, so no empty badge is drawn', () => {
	const rows = recordRows(authoredSources([INVOICES], 'nl'), STORE, 'nl')
	const draft = rows.find((row) => row.title === 'Factuur 2026-090')
	assert.equal(draft.status, '')
	assert.equal(draft.tone, '')
})

test('statusWithDue fills the date or removes its clause; a label without the placeholder is kept', () => {
	assert.equal(
		statusWithDue('Open, vervalt {due}', '20 dec 2026'),
		'Open, vervalt 20 dec 2026',
	)
	assert.equal(statusWithDue('Open, vervalt {due}', ''), 'Open')
	assert.equal(statusWithDue('Open · vervalt {due}', ''), 'Open')
	assert.equal(statusWithDue('Vervalt {due}', ''), 'Vervalt')
	assert.equal(statusWithDue('Betaald', '20 dec 2026'), 'Betaald')
})

test('statusTones keeps only success, warning and error', () => {
	assert.deepEqual(statusTones(INVOICES.statuses), {
		issued: 'warning',
		overdue: 'error',
		draft: 'warning',
	})
	assert.deepEqual(statusTones(null), {})
	assert.deepEqual(statusTones({ paid: 'Betaald' }), {})
})

test('every invoice source of mijn-conduction names its due date and draws open in the warning tone, nl and en', () => {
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
		assert.equal(source.due, 'dueDate')
		assert.equal(source.statuses.issued.tone, 'warning')
		assert.match(source.statuses.issued.label, /\{due\}/)
		assert.match(source.statuses.issued.labels.en, /\{due\}/)
		assert.equal(source.statuses.overdue.tone, 'error')
	}
})
