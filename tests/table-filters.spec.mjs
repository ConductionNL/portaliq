// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTickets: over the ticket table the choice filters
// 'Alle apps' and 'Prioriteit'. A blockLayout collection entry declares
// `filters` (field + words); the choices are the rows' own values.
//
// Usage: node --test tests/table-filters.spec.mjs
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-table-may-offer-choice-filters

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { withBlockLayout } from '../src/site/lib/blockLayout.js'
import {
	chosenWithPressed,
	filterChoices,
	filtersIn,
	rowsChosen,
} from '../src/site/lib/tableFilters.js'

const collection = {
	id: 'clientRequests',
	fieldConfigs: {
		category: {
			valueLabels: { opencatalogi: 'OpenCatalogi', integriq: 'Integriq' },
		},
	},
}
const rows = [
	{ id: 1, category: 'opencatalogi', priority: 'P2' },
	{ id: 2, category: 'integriq', priority: 'P2' },
	{ id: 3, category: 'opencatalogi', priority: 'P4' },
	{ id: 4, priority: 'P3' },
]

test('the filters read in the page language, each field once, five at most', () => {
	const raw = [
		{ field: 'category', label: 'Alle apps', labels: { en: 'All apps' } },
		{ field: 'category', label: 'Twice' },
		{ field: 'bad field', label: 'X' },
		{ field: 'status', label: ' ' },
		'priority',
		{ field: 'priority', label: 'Prioriteit' },
	]
	assert.deepEqual(filtersIn(raw, 'en-GB'), [
		{ field: 'category', label: 'All apps' },
		{ field: 'priority', label: 'Prioriteit' },
	])
	assert.equal(filtersIn([], 'nl'), null)
	assert.equal(filtersIn(true, 'nl'), null)
	const many = ['a', 'b', 'c', 'd', 'e', 'f'].map((field) => ({
		field,
		label: field,
	}))
	assert.equal(filtersIn(many, 'nl').length, 5)
})

test('the choices are the rows own values, once each, in the collection words and text order', () => {
	assert.deepEqual(
		filterChoices({ field: 'category' }, { rows, collection, locale: 'nl' }),
		[
			{ value: 'integriq', text: 'Integriq' },
			{ value: 'opencatalogi', text: 'OpenCatalogi' },
		],
	)
	assert.deepEqual(
		filterChoices({ field: 'priority' }, { rows, locale: 'nl' }).map(
			(c) => c.value,
		),
		['P2', 'P3', 'P4'],
	)
	assert.deepEqual(filterChoices({ field: 'priority' }, { rows: null }), [])
})

test('a chosen value narrows the rows; every filter counts, an empty choice keeps all', () => {
	const filters = [{ field: 'category' }, { field: 'priority' }]
	assert.deepEqual(
		rowsChosen(rows, { filters, chosen: { category: 'opencatalogi' } }).map(
			(r) => r.id,
		),
		[1, 3],
	)
	assert.deepEqual(
		rowsChosen(rows, {
			filters,
			chosen: { category: 'opencatalogi', priority: 'P4' },
		}).map((r) => r.id),
		[3],
	)
	assert.equal(rowsChosen(rows, { filters, chosen: { category: '' } }).length, 4)
	assert.equal(rowsChosen(rows, { filters, chosen: undefined }).length, 4)
	assert.equal(
		rowsChosen(rows, { filters: null, chosen: { category: 'integriq' } }).length,
		4,
		'no filters, no narrowing',
	)
})

test('a collection block keeps its filters; another block type does not', () => {
	const page = {
		id: 'organisationRequests',
		blocks: [
			{ type: 'collection', collection: 'clientRequests' },
			{ type: 'detail', collection: 'clientRequests' },
		],
	}
	const filters = [{ field: 'category', label: 'Alle apps' }]
	const laid = withBlockLayout(
		page,
		[
			{ type: 'collection', collection: 'clientRequests', filters },
			{ type: 'detail', collection: 'clientRequests', filters },
		],
		'pipelinq',
		'nl',
	)
	assert.deepEqual(laid.blocks[0].filters, [
		{ field: 'category', label: 'Alle apps' },
	])
	assert.equal(laid.blocks[1].filters, undefined)
})

test('Mijn Conduction filters its tickets on app and priority, and on your own', () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const page = {
		id: 'organisationRequests',
		blocks: [{ type: 'collection', collection: 'clientRequests' }],
	}
	for (const [locale, words] of [
		['nl', ['Alle apps', 'Prioriteit', 'Gemeld door mij']],
		['en', ['All apps', 'Priority', 'Reported by me']],
	]) {
		const laid = withBlockLayout(
			page,
			site.portal.blockLayout,
			'pipelinq',
			locale,
		)
		assert.deepEqual(laid.blocks[0].filters, [
			{ field: 'category', label: words[0] },
			{ field: 'priority', label: words[1] },
			{ field: 'reporterName', label: words[2], mine: true, pressed: true },
		])
	}
})

test('a chip that starts pressed keeps the person\'s rows until it is released', () => {
	const filters = [
		{ field: 'reporterName', label: 'Mine', mine: true, pressed: true },
		{ field: 'priority', label: 'Priority', mine: true },
	]
	const session = { displayName: 'Fatima el Idrissi' }
	assert.deepEqual(chosenWithPressed({ filters, session }), {
		reporterName: 'Fatima el Idrissi',
	})
	assert.deepEqual(chosenWithPressed({ filters, chosen: { reporterName: '' }, session }), {
		reporterName: '',
	})
	assert.deepEqual(
		chosenWithPressed({
			filters,
			chosen: { reporterName: 'Other', priority: 'P2' },
			session,
		}),
		{ reporterName: 'Other', priority: 'P2' },
	)
	assert.deepEqual(chosenWithPressed({ filters, session: null }), {
		reporterName: '',
	})
})
