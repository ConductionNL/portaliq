// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A tab's count may take the set's shape and a warning tone (board
// commonground/PtTickets: navy diamond for the open tab, yellow for "Wacht op jou").
//
// @spec openspec/changes/notes-in-a-row-under-the-page/specs/portal-contribution-contract/spec.md#requirement-a-tab-count-may-take-the-sets-shape-and-a-warning-tone

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { tabsIn } from '../src/site/lib/blockLayout.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')

test('a tab keeps a warning tone and nothing else', () => {
	const tabs = tabsIn(
		{
			field: 'status',
			items: [
				{ id: 'waiting', label: 'Wacht op jou', tone: 'warning' },
				{ id: 'open', label: 'Open', tone: 'loud' },
			],
		},
		'nl',
	)
	assert.equal(tabs.items[0].tone, 'warning')
	assert.equal('tone' in tabs.items[1], false)
})

test('the count draws its tone, its shape and the open tab from tokens', () => {
	const page = read('src/site/pages/collections/ContributionPage.vue')
	assert.match(page, /`pq-contribution-page__tab-count--\$\{tab\.tone\}`/)
	assert.match(
		page,
		/clip-path: var\(--nldesign-website-tab-count-clip-path, none\)/,
	)
	assert.match(
		page,
		/\.pq-contribution-page__tab--active \.pq-contribution-page__tab-count \{/,
	)
	assert.match(page, /\.pq-contribution-page__tab-count--warning \{/)
})

test('mijn-commonground draws diamond counts, yellow for Wacht op jou', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
	const tokens = site.portal.tokens
	assert.match(
		tokens['--nldesign-website-tab-count-clip-path'],
		/^polygon\(50% 0, 100% 50%, 50% 100%, 0 50%\)$/,
	)
	assert.equal(tokens['--nldesign-website-tab-count-active-background'], '#143462')
	const entry = site.portal.blockLayout.find(
		(one) => one.collection === 'clientRequests' && one.tabs,
	)
	const waiting = entry.tabs.items.find((tab) => tab.id === 'waiting')
	assert.equal(waiting.tone, 'warning')
})

test('a side or foot note card takes its padding, radius and sizes from tokens', () => {
	const note = read('src/site/components/mijn/BlockNote.vue')
	assert.match(
		note,
		/padding: var\(--nldesign-website-note-aside-padding, 1\.5rem\)/,
	)
	assert.match(
		note,
		/border-radius: var\(--nldesign-website-note-aside-border-radius, 0\)/,
	)
	assert.match(
		note,
		/--nldesign-website-note-aside-title-font-size,\n\t\tvar\(--utrecht-heading-3-font-size\)/,
	)
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-commonground.json'))
		.portal.tokens
	assert.equal(tokens['--nldesign-website-note-aside-title-font-size'], '16px')
})
