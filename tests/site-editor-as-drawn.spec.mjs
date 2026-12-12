#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-editor-as-drawn.spec.mjs: the editing bar and the menu panel on the
// portal draw as their boards do. The bar is one band in the deep primary with
// white-outlined 40px buttons (PtSiteEditMode); a menu item is a 57px row
// (40px name field, 8px above and below, a hairline under it; EditorMenu).
//
// Usage:
//   node --test tests/site-editor-as-drawn.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const style = (source) => source.slice(source.indexOf('<style scoped>'))
function rule (css, selector) {
	const at = css.indexOf(`\n${selector} {`)
	assert.ok(at >= 0, `${selector} has a rule`)
	return css.slice(at, css.indexOf('}', at))
}

const bar = style(read('src/editor/SiteEditMode.vue'))
const panel = style(read('src/editor/SiteMenuPanel.vue'))

test('the editing bar is one band in the deep primary (boards portaliq/PtSiteEditMode, kvk/PtHomeEdit)', () => {
	const css = rule(bar, '.pq-site-editor__bar')
	assert.match(css, /background: var\(--nldesign-color-primary-hover/)
	assert.match(css, /padding: 12px 28px;/)
	assert.match(css, /gap: 12px;/)
	assert.doesNotMatch(css, /border-radius/)
	assert.match(rule(bar, '.pq-site-editor__spacer'), /flex: 1;/)
})

test('the bar buttons are white-outlined, 40px high, square; Publiceren is filled white', () => {
	const css = rule(bar, '.pq-site-editor__bar .button-vue')
	assert.match(css, /height: 40px;/)
	assert.match(css, /border: 1px solid currentColor;/)
	assert.match(css, /border-radius: 0;/)
	assert.match(rule(bar, '.pq-site-editor__bar .button-vue--primary'), /color: var\(--nldesign-color-primary-hover/)
})

test('the editor column has the site page insets', () => {
	assert.match(rule(bar, '.pq-site-editor'), /padding: 24px 24px 64px;/)
})

test('a menu item is a 57px row: a 40px field, 8px above and below, a hairline', () => {
	assert.match(rule(panel, '.pq-site-panel__row'), /padding: 8px 0;[\s\S]*border-bottom: 1px solid/)
	const field = rule(panel, '.pq-site-panel input,\n.pq-site-panel select')
	assert.match(field, /height: 40px;/)
	assert.match(field, /border-radius: 4px;/)
	assert.match(rule(panel, '.pq-site-panel__list'), /list-style: none;/)
})

test('the menu panel has the 2px deep-primary edge', () => {
	assert.match(rule(panel, '.pq-site-panel'), /border: 2px solid var\(--nldesign-color-primary-hover/)
})
