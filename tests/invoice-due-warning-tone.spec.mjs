// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Scenario "An open invoice" (client-support-contract, REQ-CSP-007): an invoice
// still to pay shows its pay-by date in the warning tone; a paid one does not.
//
// @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-an-open-invoice

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { authoredSources, recordRows } from '../src/site/widgets/nlOwnRecordList/records.js'

const source = {
	app: 'shillinq',
	collection: 'salesInvoices',
	title: 'invoiceNumber',
	date: 'invoiceDate',
	due: 'dueDate',
	status: 'lifecycleState',
	statuses: { open: 'Open', paid: 'Betaald' },
	openStatuses: ['open'],
}

const store = {
	'shillinq:salesInvoices': [
		{ id: 'a', invoiceNumber: '2026-118', invoiceDate: '2026-12-01', dueDate: '2026-12-20', lifecycleState: 'open' },
		{ id: 'b', invoiceNumber: '2026-117', invoiceDate: '2026-11-01', dueDate: '2026-11-20', lifecycleState: 'paid' },
		{ id: 'c', invoiceNumber: '2026-116', invoiceDate: '2026-10-01', lifecycleState: 'open' },
	],
}

test('an open invoice draws its due date in the warning tone', () => {
	const [kept] = authoredSources([source], 'nl')
	assert.deepEqual(kept.openStatuses, ['open'])
	const rows = recordRows([kept], store, 'nl')
	const open = rows.find((row) => row.title === '2026-118')
	assert.equal(open.status, 'Open')
	assert.equal(open.dueTone, 'warning')
	assert.match(open.due, /20/)
})

test('a paid invoice, or one without a due date, has no warning tone', () => {
	const [kept] = authoredSources([source], 'nl')
	const rows = recordRows([kept], store, 'nl')
	assert.equal(rows.find((row) => row.title === '2026-117').dueTone, '')
	assert.equal(rows.find((row) => row.title === '2026-116').dueTone, '')
})

test('a source naming no open statuses never warns', () => {
	const [kept] = authoredSources([{ ...source, openStatuses: undefined }], 'nl')
	assert.deepEqual(kept.openStatuses, [])
	assert.ok(recordRows([kept], store, 'nl').every((row) => row.dueTone === ''))
})
