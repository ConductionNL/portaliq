// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A table block column may open its row with one word (board
// commonground/PtInvoices: "pdf · UBL" opens the invoice and its papers).
//
// @spec openspec/changes/table-open-column/specs/portal-contribution-contract/spec.md#requirement-a-table-block-column-may-open-its-row-with-one-word

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { blockColumnsIn } from '../src/site/lib/blockLayout.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('an open column keeps its word in the page language', () => {
	const columns = blockColumnsIn(
		[
			{
				field: 'id',
				label: 'Documenten',
				labels: { en: 'Documents' },
				render: 'open',
				word: 'pdf · UBL',
				words: { en: 'pdf and UBL' },
			},
		],
		'en',
	)
	assert.deepEqual(columns, [
		{ field: 'id', label: 'Documents', render: 'open', word: 'pdf and UBL' },
	])
	assert.equal(
		blockColumnsIn([{ field: 'id', render: 'open', word: 'pdf · UBL' }], 'nl')[0]
			.word,
		'pdf · UBL',
	)
})

test('an open column without a word reads as text', () => {
	assert.deepEqual(blockColumnsIn([{ field: 'id', render: 'open' }], 'nl'), [
		{ field: 'id' },
	])
	assert.equal(
		blockColumnsIn(
			[{ field: 'id', render: 'open', word: 'x'.repeat(60) }],
			'nl',
		)[0].word.length,
		40,
	)
})

test('the table draws the word as a button that opens the row', () => {
	const table = read('src/site/components/collections/CollectionTable.vue')
	assert.match(table, /column\.render === 'open' && selectable && column\.word/)
	assert.match(table, /data-testid="collection-table-open"/)
	assert.match(table, /:aria-label="openLabel\(row, column\)"/)
	assert.match(table, /<span class="sr-only">{{ column\.label }}<\/span>/)
})

test('the export leaves an open column out', () => {
	assert.match(
		read('src/site/pages/collections/ContributionPage.vue'),
		/filter\(\s*\(column\) => column\.render !== 'open',?\s*\)/,
	)
})

test('mijn-commonground opens an invoice from its pdf · UBL cell', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const table = site.portal.blockLayout.find(
		(b) => b.collection === 'salesInvoices' && Array.isArray(b.columns),
	)
	const open = blockColumnsIn(table.columns, 'nl').find(
		(c) => typeof c === 'object' && c.render === 'open',
	)
	assert.equal(open.word, 'pdf · UBL')
	assert.equal(open.label, 'Documenten')
})
