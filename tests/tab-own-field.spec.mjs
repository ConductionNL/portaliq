// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A tab may read its own field (board commonground/PtTickets: "Storingen en
// onderhoud" reads the request type where the other tabs read the status).
//
// @spec openspec/changes/tab-own-field/specs/portal-contribution-contract/spec.md#requirement-a-tab-may-read-its-own-field

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { rowsInTab, tabCounts, tabsIn } from '../src/site/lib/blockLayout.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const raw = {
	field: 'status',
	items: [
		{ id: 'open', label: 'Open', in: ['open'] },
		{ id: 'outages', label: 'Storingen', field: 'requestType', in: ['storing'] },
		{ id: 'bad', label: 'Bad', field: 'agreement.state', in: ['open'] },
	],
}

const rows = [
	{ status: 'open', requestType: 'storing' },
	{ status: 'open', requestType: 'vraag' },
	{ status: 'closed', requestType: 'storing' },
]

test('a tab keeps a plain own field and drops a bad one', () => {
	const tabs = tabsIn(raw, 'nl')
	assert.equal('field' in tabs.items[0], false)
	assert.equal(tabs.items[1].field, 'requestType')
	assert.equal('field' in tabs.items[2], false)
})

test('a tab with its own field counts and shows by that field', () => {
	const tabs = tabsIn(raw, 'nl')
	const counts = tabCounts(tabs, rows).map((tab) => tab.count)
	assert.deepEqual(counts, [2, 2, 2])
	assert.equal(rowsInTab(tabs, rows, 'outages').length, 2)
	assert.ok(
		rowsInTab(tabs, rows, 'outages').every(
			(row) => row.requestType === 'storing',
		),
	)
})

test('mijn-commonground draws Storingen en onderhoud on the request type', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const tabs = site.portal.blockLayout.find((entry) => entry.tabs)?.tabs
	const outages = tabs.items.find((item) => item.id === 'outages')
	assert.equal(outages.label, 'Storingen en onderhoud')
	assert.equal(outages.labels.en, 'Outages and maintenance')
	assert.equal(outages.field, 'requestType')
	assert.deepEqual(outages.in, ['storing'])
})
