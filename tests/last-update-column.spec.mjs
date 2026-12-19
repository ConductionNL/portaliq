// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A collection may show when a record last changed (board conduction/PtTickets
// "Laatste update"): a column names `@self.updated`, its cell reads that
// envelope member, and `render: recent` reads today and yesterday as words
// with the time and an older moment as its day and month.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-show-when-a-record-last-changed

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	fieldValue,
	formatCell,
	recentMoment,
} from '../src/site/components/collections/cells.js'
import { columnsPicked, omittedFields } from '../src/site/lib/blockLayout.js'

const t = (key) => key
const now = new Date(2026, 11, 19, 10, 30)

test('a column field reads the row, or the named envelope moment', () => {
	const row = {
		title: 'Koppeling',
		'@self': { id: 'a', updated: '2026-12-19T09:40:00' },
	}
	assert.equal(fieldValue(row, 'title'), 'Koppeling')
	assert.equal(fieldValue(row, '@self.updated'), '2026-12-19T09:40:00')
	assert.equal(fieldValue(row, '@self.created'), undefined)
	assert.equal(fieldValue(null, '@self.updated'), undefined)
	assert.equal(fieldValue({ title: 'x' }, '@self.updated'), undefined)
})

test('a recent moment reads as today, yesterday or its day and month', () => {
	assert.equal(
		recentMoment(new Date(2026, 11, 19, 9, 40), { locale: 'nl', now }),
		'Vandaag 09:40',
	)
	assert.equal(
		recentMoment(new Date(2026, 11, 18, 16, 12), { locale: 'nl', now }),
		'Gisteren 16:12',
	)
	assert.equal(recentMoment(new Date(2026, 11, 8, 11, 0), { locale: 'nl', now }), '8 december')
	assert.equal(
		recentMoment(new Date(2025, 10, 26, 11, 0), { locale: 'nl', now }),
		'26 november 2025',
	)
	assert.match(
		recentMoment(new Date(2026, 11, 18, 16, 12), { locale: 'en', now }),
		/^Yesterday 0?4:12/,
	)
	assert.equal(recentMoment('not a moment', { locale: 'nl', now }), 'not a moment')
})

test('a recent column renders through formatCell and reads nothing when empty', () => {
	assert.match(
		formatCell('2026-01-02T08:00:00', 'recent', { locale: 'nl', t }),
		/2 januari/,
	)
	assert.equal(formatCell(null, 'recent', { locale: 'nl', t }), '')
})

test('a block may pick the envelope moment as a column, and nothing else of the envelope', () => {
	assert.deepEqual(
		omittedFields(['title', '@self.updated', '@self.owner', '@self.created']),
		['title', '@self.updated', '@self.created'],
	)
	const collection = {
		id: 'clientRequests',
		columns: [
			{ field: 'title', label: 'Onderwerp' },
			{ field: '@self.updated', label: 'Laatste update', render: 'recent' },
			{ field: 'handlerName', label: 'Behandelaar' },
		],
	}
	assert.deepEqual(
		columnsPicked(collection, [
			'title',
			'@self.updated',
			'handlerName',
		]).columns.map((c) => c.label),
		['Onderwerp', 'Laatste update', 'Behandelaar'],
	)
})

test('the PHP normaliser knows the recent render', async () => {
	const { readFileSync } = await import('node:fs')
	const source = readFileSync(new URL('../lib/Contribution/CollectionColumnsNormaliser.php', import.meta.url), 'utf8')
	assert.match(source, /'recent'[,\]]/)
})
