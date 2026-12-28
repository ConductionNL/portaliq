/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * mijn-commonground's overview draws its open tickets as a list, and the
 * status pills read the stored values (`awaiting_customer`, `in_progress`,
 * `new`), while the same collection drawn as a table on mijn-conduction
 * read "Ontvangen". The words sit on the collection's column, which the
 * table reads and the list did not: a field's text now reads the field
 * config's value labels, else those of a column that shows the field.
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { fieldValueLabels } from '../src/site/components/collections/cells.js'
import { statusText, textOf } from '../src/site/components/mijn/displays.js'

const collection = {
	columns: [
		{ field: 'title', label: 'Onderwerp' },
		{
			field: 'status',
			label: 'Status',
			valueLabels: { new: 'Ontvangen', in_progress: 'In behandeling' },
		},
	],
}

test("a list status reads the column's words for the stored value", () => {
	const block = { statusField: 'status' }
	assert.equal(statusText({ status: 'new' }, block, collection), 'Ontvangen')
	assert.equal(
		textOf({ status: 'in_progress' }, 'status', collection),
		'In behandeling',
	)
})

test("the field config's words come first; an unknown value stays itself", () => {
	const configured = {
		...collection,
		fieldConfigs: { status: { valueLabels: { new: 'Nieuw' } } },
	}
	assert.equal(fieldValueLabels(configured, 'status').new, 'Nieuw')
	assert.equal(textOf({ status: 'odd' }, 'status', collection), 'odd')
	assert.equal(fieldValueLabels(collection, 'title'), undefined)
})

test("the block's own status words still win", () => {
	const block = { statusField: 'status', statusLabels: { new: 'Nieuw binnen' } }
	assert.equal(statusText({ status: 'new' }, block, collection), 'Nieuw binnen')
})

test('the health summary badge wraps inside its note', async () => {
	const { readFileSync } = await import('node:fs')
	const rows = readFileSync(
		new URL('../src/site/components/mijn/HealthRows.vue', import.meta.url),
		'utf8',
	)
	assert.match(
		rows,
		/\.pq-health__summary :deep\(\.pq-data-badge\) \{\s+max-inline-size: 100%;\s+white-space: normal;/,
	)
})

test("mijn-commonground's open tickets list says its chips in English on an English page", async () => {
	const { readFileSync } = await import('node:fs')
	const { rowsIn } = await import('../src/site/lib/blockLayout.js')
	const site = readFileSync(
		new URL('../lib/Settings/sites/mijn-commonground.json', import.meta.url),
		'utf8',
	)
	const found = []
	JSON.parse(site, (key, value) => {
		if (key === 'rows' && value?.translations?.en?.statusLabels) {
			found.push(value)
		}
		return value
	})
	assert.ok(found.length > 0, 'a block names English status words')
	const layout = rowsIn(found[0], 'en')
	const words = { statusField: 'status', ...layout }
	assert.equal(statusText({ status: 'awaiting_customer' }, words, collection, 'en'), 'Waiting for your reply')
	assert.equal(statusText({ status: 'new' }, words, collection, 'en'), 'Received')
	// The Dutch page keeps the collection's own words.
	const dutch = { statusField: 'status', ...rowsIn(found[0], 'nl') }
	assert.equal(statusText({ status: 'new' }, dutch, collection, 'nl'), 'Ontvangen')
})
