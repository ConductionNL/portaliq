#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// table-title-cell.spec.mjs: a selectable table's first cell (a subtle
// button that opens the row) reads the set's table-title role and, unset,
// keeps the subtle button's own look.
//
// Board conduction/PtTickets draws the ticket title as the row's title
// (15px/600 in the text's ink, flush with the cell's 16px inset); the portal
// drew a subtle button (16px/500 in the link blue, 35px in).
//
// Usage:
//   node --test tests/table-title-cell.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const THEME_CSS = new URL('../css/site-theme.css', import.meta.url)
const TABLE_VUE = new URL(
	'../src/site/components/collections/CollectionTable.vue',
	import.meta.url,
)

/**
 * The body of the first rule whose selector is exactly `selector`.
 *
 * @param {string} css The stylesheet.
 * @param {string} selector The rule's selector.
 * @return {string} The rule's body, whitespace collapsed, or ''.
 */
function ruleFor(css, selector) {
	const plain = css.replace(/\/\*[\s\S]*?\*\//g, ' ')
	for (const match of plain.matchAll(/([^{}]+){([^}]*)}/g)) {
		if (match[1].trim() === selector) {
			return match[2].replace(/\s+/g, ' ').trim()
		}
	}
	return ''
}

const body = ruleFor(
	readFileSync(THEME_CSS, 'utf8'),
	'.pq-site .pq-collection-table__select',
)

test('the first cell of a selectable table is the select button', () => {
	const vue = readFileSync(TABLE_VUE, 'utf8')
	assert.match(
		vue,
		/class="utrecht-button utrecht-button--subtle pq-collection-table__select"/,
	)
})

test('the site theme styles the select button', () => {
	assert.notEqual(body, '', 'no .pq-site .pq-collection-table__select rule')
})

for (const [property, role, fallback] of [
	[
		'--_utrecht-button-appearance-font-size',
		'font-size',
		'var(--utrecht-button-subtle-font-size)',
	],
	[
		'--_utrecht-button-appearance-font-weight',
		'font-weight',
		'var(--utrecht-button-subtle-font-weight)',
	],
	[
		'--_utrecht-button-appearance-color',
		'color',
		'var(--utrecht-button-subtle-color)',
	],
	[
		'min-block-size',
		'min-block-size',
		'var(--utrecht-button-min-block-size, 44px)',
	],
]) {
	test(`${property} reads --nldesign-website-table-title-${role}, else the subtle button's`, () => {
		const expected = `${property}: var( --nldesign-website-table-title-${role}, ${fallback} );`
		assert.ok(body.includes(expected), `expected "${expected}" in: ${body}`)
	})
}

test('the side padding reads the role, else the button padding', () => {
	assert.match(
		body,
		/padding-inline: var\( --nldesign-website-table-title-padding-inline, var\(--utrecht-button-padding-inline-start\) \) var\( --nldesign-website-table-title-padding-inline, var\(--utrecht-button-padding-inline-end\) \);/,
	)
})
