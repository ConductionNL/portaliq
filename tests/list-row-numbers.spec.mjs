// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A list may number its rows (list-row-numbers, board commonground/PtStart
// "Open tickets"): each row leads with its place in a badge in the row's
// status tone, the one waiting on the client highlighted.
//
// @spec openspec/changes/archive/2026-12-26-list-row-numbers/specs/portal-contribution-contract/spec.md#requirement-a-list-may-number-its-rows

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const collection = {
	id: 'clientRequests',
	columns: [{ field: 'title', label: 'Titel' }],
}
const objects = [
	{ id: 'r1', title: 'Opslag uitbreiden naar 4 TB', status: 'awaiting_customer' },
	{ id: 'r2', title: 'SSO-koppeling', status: 'in_progress' },
	{ id: 'r3', title: 'App Vergaderen', status: 'in_progress' },
]
const rowsLayout = {
	titleTemplate: '{title}',
	statusField: 'status',
	statusTones: { awaiting_customer: 'warning', in_progress: 'neutral' },
	numbered: true,
}

function render(layout) {
	return renderSfc('src/site/components/collections/CollectionTable.vue', {
		collection,
		objects,
		loading: false,
		selectable: true,
		rowsLayout: layout,
		t: (key) => key,
		locale: 'nl',
	})
}

test('a numbered list leads each row with its place in the row tone', async () => {
	const html = await render(rowsLayout)
	const numbers = [
		...html.matchAll(
			/pq-collection-table__item-number--(\w+)[^>]*data-testid="collection-list-number">\s*(\d+)\s*</g,
		),
	].map((match) => [match[1], match[2]])
	assert.deepEqual(numbers, [
		['warning', '1'],
		['neutral', '2'],
		['neutral', '3'],
	])
})

test('without numbered a list draws no numbers', async () => {
	const { numbered, ...plain } = rowsLayout
	assert.equal(numbered, true)
	assert.doesNotMatch(await render(plain), /collection-list-number/)
})

test('mijn-commonground numbers its open tickets in a diamond', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
			'utf8',
		),
	)
	const tickets = site.portal.overview.find(
		(block) => block.collection === 'clientRequests',
	)
	assert.equal(tickets.rows.numbered, true)
	assert.match(
		site.portal.tokens['--nldesign-website-collection-list-number-clip-path'],
		/^polygon\(50% 0, 100% 50%/,
	)
})
