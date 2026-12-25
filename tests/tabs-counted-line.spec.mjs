// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A table's tabs may write a counted line over themselves (tab `sentence`,
// board conduction/PtTickets "3 open. 1 wacht op je antwoord.").
//
// @spec openspec/changes/tab-counted-line/specs/portal-contribution-contract/spec.md#requirement-tabs-may-write-a-counted-line-over-a-table

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { tabCounts, tabsIn, tabsLine } from '../src/site/lib/blockLayout.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

const raw = {
	field: 'status',
	items: [
		{
			id: 'open',
			label: 'Open',
			sentence: '{count} open.',
			sentences: { en: '{count} open.' },
			in: ['open'],
		},
		{
			id: 'waiting',
			label: 'Wacht op jou',
			sentence: '{count} wacht op je antwoord.',
			sentences: { en: '{count} waiting for your answer.' },
			in: ['awaiting_customer'],
		},
		{ id: 'all', label: 'Alles' },
	],
}

const rows = [
	{ status: 'open' },
	{ status: 'open' },
	{ status: 'open' },
	{ status: 'awaiting_customer' },
	{ status: 'resolved' },
]

test('the line counts the tabs that carry a sentence, in their order', () => {
	const line = tabsLine(tabCounts(tabsIn(raw, 'nl'), rows))
	assert.equal(line, '3 open. 1 wacht op je antwoord.')
})

test('the line is in the page language', () => {
	const line = tabsLine(tabCounts(tabsIn(raw, 'en'), rows))
	assert.equal(line, '3 open. 1 waiting for your answer.')
})

test('a tab that holds no row leaves its sentence out', () => {
	const line = tabsLine(tabCounts(tabsIn(raw, 'nl'), [{ status: 'open' }]))
	assert.equal(line, '1 open.')
})

test('no rows, or no sentences, give no line', () => {
	assert.equal(tabsLine(tabCounts(tabsIn(raw, 'nl'), [])), '')
	assert.equal(tabsLine(null), '')
	const plain = { field: 'status', items: [{ id: 'all', label: 'Alles' }] }
	assert.equal(tabsLine(tabCounts(tabsIn(plain, 'nl'), rows)), '')
})

test('the tickets page draws the line over its tabs', () => {
	const vue = read('src/site/pages/collections/ContributionPage.vue')
	const line = vue.indexOf('data-testid="contribution-page-tabs-line"')
	const tabs = vue.indexOf('data-testid="contribution-page-tabs"')
	assert.ok(line > 0 && line < tabs)
})

test('mijn-conduction counts its open and waiting tickets', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const entry = site.portal.blockLayout.find(
		(one) => one.collection === 'clientRequests' && one.tabs,
	)
	const words = entry.tabs.items.map((tab) => tab.sentence || '')
	assert.deepEqual(words.slice(0, 2), [
		'{count} open.',
		'{count} wacht op je antwoord.',
	])
})
