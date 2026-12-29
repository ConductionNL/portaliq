// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTickets: the side column, the search magnifier and the
// initials badge are drawn by the token set. The component reads each token
// and keeps its old look when the set gives none.
//
// Usage: node --test tests/ticket-list-set-tokens.spec.mjs
//
// @spec openspec/changes/portal-tickets-list-set-tokens/specs/portal-contribution-contract/spec.md#requirement-a-token-set-may-draw-the-tickets-lists-side-column-search-field-and-initials-badge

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
		/padding-inline-start: var\(--nldesign-website-search-padding-inline-start, 14px\)/,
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
