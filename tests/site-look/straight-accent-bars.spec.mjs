#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// straight-accent-bars.spec.mjs: the coloured edge beside the account menu's
// current page and beside an unread inbox message is a straight bar that stops
// where the element's corner curve starts, never an inset shadow or a border
// that bends into the radius (portaliq#5992).
//
// Usage:
//   node --test tests/site-look/straight-accent-bars.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const css = readFileSync('css/site-theme.css', 'utf8').replace(/\s+/g, ' ')

/**
 * The declarations of every rule whose selector list ends with the given selector.
 *
 * @param {string} selector The selector, written as in the stylesheet with whitespace collapsed.
 * @return {string[]} The bodies of the matching rules.
 */
function rulesFor(selector) {
	const escaped = selector.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')
	return [...css.matchAll(new RegExp(`(?:^|[}/]) ?${escaped} \\{([^}]*)\\}`, 'g'))].map((match) => match[1])
}

test('the account menu\'s current page has a straight bar inset by the link\'s radius, not a shadow', () => {
	const bars = rulesFor('.pq-site .pq-account .pq-resident-menu__link--current::before')
	assert.equal(bars.length, 1)
	assert.match(bars[0], /inset-block: var\( ?--nldesign-website-border-radius, 0px ?\)/)
	assert.match(bars[0], /border-inline-start: 4px solid/)
	for (const rule of rulesFor('.pq-site .pq-account .pq-resident-menu__link--current')) {
		assert.doesNotMatch(rule, /box-shadow/)
	}
})

test('in the designed menu, whose links are square, the bar runs the link\'s full height', () => {
	const bars = rulesFor('.pq-site:has(.pq-site__header--designed) .pq-account .pq-resident-menu__link--current::before')
	assert.equal(bars.length, 1)
	assert.match(bars[0], /inset-block: 0;/)
	const links = rulesFor('.pq-site:has(.pq-site__header--designed) .pq-account .pq-resident-menu__link')
	assert.ok(links.some((rule) => /border-radius: 0;/.test(rule)), 'the designed link is square')
})

test('an unread inbox message has a straight bar inset by the row\'s radius, not a shadow', () => {
	const bars = rulesFor('.pq-site:has(.pq-site__header--designed) .pq-inbox-row--unread::before')
	assert.equal(bars.length, 1)
	assert.match(bars[0], /inset-block: var\( ?--nldesign-website-border-radius-large, 6px ?\)/)
	assert.match(bars[0], /border-inline-start: 4px solid/)
	const rows = rulesFor('.pq-site:has(.pq-site__header--designed) .pq-inbox-row')
	assert.ok(rows.some((rule) => /border-radius: var\( ?--nldesign-website-border-radius-large, 6px ?\)/.test(rule)), 'the bar is inset by the radius the row itself has')
	for (const rule of rulesFor('.pq-site:has(.pq-site__header--designed) .pq-inbox-row--unread')) {
		assert.doesNotMatch(rule, /box-shadow/)
	}
})
