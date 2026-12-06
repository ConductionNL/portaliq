// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The sign-in page may keep its own edge, and a set may draw a band edge to
// edge (openspec/changes/sign-in-edge-and-full-bleed-band).

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const css = readFileSync(new URL('../css/site-theme.css', import.meta.url), 'utf8')

test('the sign-in page reads its own room, falling back to the signed-in content', () => {
	const at = css.indexOf(".pq-account__content:has(> [data-testid='site-account-signin'])")
	assert.ok(at > 0)
	const rule = css.slice(at, css.indexOf('}', at))
	assert.match(rule, /--nldesign-website-account-signin-inset,\s*var\(--nldesign-website-account-content-inset, 0\)/)
	assert.match(rule, /--nldesign-website-account-signin-padding-block-start,\s*var\(--nldesign-website-account-content-padding-block-start, 0\)/)
})

test('only a set that opts in draws the band edge to edge', () => {
	const at = css.indexOf('@container style(--nldesign-website-band-full-bleed: on)')
	assert.ok(at > 0)
	const block = css.slice(at, css.indexOf('\n}\n', at))
	assert.match(block, /\.container\.pq-row-band/)
	assert.match(block, /max-width: none/)
	assert.match(block, /box-shadow: none/)
	assert.match(block, /clip-path: none/)
	// Outside the query the band keeps its spread shadow.
	const grid = readFileSync(new URL('../src/site/components/WidgetGrid.vue', import.meta.url), 'utf8')
	assert.match(grid, /box-shadow: 0 0 0 100vmax var\(--nldesign-color-primary-light/)
})
