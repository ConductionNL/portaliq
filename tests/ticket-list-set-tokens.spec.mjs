// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTickets: the side column, the search magnifier and the
// initials badge are drawn by the token set. The component reads each token
// and keeps its old look when the set gives none.
//
// Usage: node --test tests/ticket-list-set-tokens.spec.mjs
//
// @spec openspec/changes/portal-tickets-list-set-tokens/specs/portal-contribution-contract/spec.md#requirement-a-sites-tokens-may-draw-the-tickets-lists-side-column-search-field-and-initials-badge

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const page = readFileSync(
	new URL('../src/site/pages/collections/ContributionPage.vue', import.meta.url),
	'utf8',
)
const table = readFileSync(
	new URL(
		'../src/site/components/collections/CollectionTable.vue',
		import.meta.url,
	),
	'utf8',
)

test('the side column width is read from the set and defaults to one fraction', () => {
	assert.match(
		page,
		/minmax\(0, 2fr\)\s+var\(--nldesign-website-page-aside-width, minmax\(0, 1fr\)\)/,
	)
})

test('the search field reads its magnifier and its text start, plain when unset', () => {
	assert.match(
		page,
		/background-image: var\(--nldesign-website-search-icon, none\)/,
	)
	assert.match(
		page,
		/padding-inline-start: var\(\s*--nldesign-website-search-padding-inline-start,\s*var\(--utrecht-textbox-padding-inline-start\)\s*\)/,
	)
})

test('the initials badge reads its size and corner, 1.75rem and round when unset', () => {
	assert.match(
		table,
		/inline-size: var\(--nldesign-website-table-initials-size, 1\.75rem\)/,
	)
	assert.match(
		table,
		/block-size: var\(--nldesign-website-table-initials-size, 1\.75rem\)/,
	)
	assert.match(
		table,
		/border-radius: var\(--nldesign-website-table-initials-radius, 50%\)/,
	)
})

test("mijn-conduction's tokens give the board's values", () => {
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	const tokens = site.portal.tokens
	assert.equal(tokens['--nldesign-website-page-aside-width'], '340px')
	assert.equal(tokens['--nldesign-website-table-initials-size'], '32px')
	assert.equal(tokens['--nldesign-website-table-initials-radius'], '6px')
	assert.equal(tokens['--nldesign-website-search-padding-inline-start'], '42px')
	assert.match(tokens['--nldesign-website-search-icon'], /^url\(/)
	assert.equal(tokens['--utrecht-table-header-background-color'], '#ffffff')
	assert.equal(tokens['--nldesign-website-table-badge-priority-font-size'], '11px')
})

test('a priority pill reads its text look per field and inherits when unset', () => {
	assert.match(table, /font-size: var\(--pq-badge-font-size, inherit\)/)
	const typography = readFileSync(
		new URL('../src/site/components/collections/badgeTypography.js', import.meta.url),
		'utf8',
	)
	assert.match(typography, /--nldesign-website-table-badge-\$\{field\}-\$\{name\}/)
	assert.match(typography, /'--pq-badge-font-size': token\('font-size', 'inherit'\)/)
})

test('the released chip reads its fill and a suffix from the site, plain when unset', () => {
	assert.match(
		page,
		/background: var\(--nldesign-website-table-chip-background-color, transparent\)/,
	)
	assert.match(page, /content: var\(--nldesign-website-table-chip-suffix, none\)/)
})

test('a body row reads its height from the set, natural height when unset', () => {
	assert.match(
		table,
		/block-size: var\(--nldesign-website-table-row-block-size, auto\)/,
	)
})

test('a table cell reads its head padding, line height, top padding and ground from the set', () => {
	assert.match(table, /padding-block: var\(--nldesign-website-table-head-padding-block, revert-layer\)/)
	assert.match(table, /line-height: var\(--nldesign-website-table-line-height, inherit\)/)
	assert.match(table, /--nldesign-website-table-cell-padding-block-start,/)
	assert.match(table, /background-color: var\(--nldesign-website-table-cell-background, revert-layer\)/)
	const site = JSON.parse(
		readFileSync(new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url), 'utf8'),
	)
	const text = JSON.stringify(site)
	for (const token of ['head-padding-block', 'line-height', 'cell-padding-block-start', 'cell-background']) {
		assert.ok(text.includes(`--nldesign-website-table-${token}`), token)
	}
})
