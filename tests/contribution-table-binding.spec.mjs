#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// contribution-table-binding.spec.mjs: every table of a collection block on
// a contribution page, grouped or not, gets the same collection, selection,
// row actions and drawing, and hands a select or a row action back to the
// page for its own block (ContributionPage tableBinding).
//
// Usage:
//   node --test tests/contribution-table-binding.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { instance, t } from './support/page-instance.mjs'
import { loadSfc } from './support/render-sfc.mjs'

const ContributionPage = await loadSfc(
	'src/site/pages/collections/ContributionPage.vue',
)

const contribution = {
	app: 'learniq',
	collections: [{ id: 'parentGrades', label: 'Cijfers' }],
}
const entry = {
	key: 'learniq:grades',
	label: 'Cijfers',
	contribution,
	page: {
		id: 'grades',
		blocks: [
			{ type: 'collection', collection: 'parentGrades', display: 'tiles' },
		],
	},
}

test('a collection table gets the block collection, its state and the page translator', () => {
	const page = instance(ContributionPage, {
		entry,
		nav: [entry],
		t,
		locale: 'nl',
		initialData: { parentGrades: { loading: true, objects: [] } },
	})
	const item = page.blocks[0]
	const binding = page.tableBinding(item)
	assert.equal(binding.collection.id, 'parentGrades')
	assert.equal(binding.loading, true, 'still loading')
	assert.equal(binding.selectable, true)
	// The buttons are the block's actions minus a note's log action (handover-log-block): a new array, equal here.
	assert.deepEqual(binding.rowActions, item.tableActions)
	assert.equal(binding.offers, page.offers)
	assert.equal(binding.locale, 'nl')
	assert.equal(binding.tiles, true, 'display: tiles draws tiles')
	assert.equal(
		page.tableBinding({ ...item, block: { ...item.block, display: 'list' } })
			.tiles,
		false,
	)
})

test('a select or a row action in the table goes back to the page with its block', () => {
	const page = instance(ContributionPage, {
		entry,
		nav: [entry],
		t,
		locale: 'nl',
		initialData: { parentGrades: { loading: false, objects: [] } },
	})
	const calls = []
	page.select = (collection, row) => calls.push(['select', collection.id, row.id])
	page.onRowAction = (block, action, row) =>
		calls.push(['action', block.collection.id, action, row.id])
	const binding = page.tableBinding(page.blocks[0])
	binding.onSelect({ id: 'g1' })
	binding.onRowAction('sign', { id: 'g2' })
	assert.deepEqual(calls, [
		['select', 'parentGrades', 'g1'],
		['action', 'parentGrades', 'sign', 'g2'],
	])
})
