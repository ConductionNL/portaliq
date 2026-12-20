#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sign-in-eyebrow.spec.mjs: a portal that writes `signInPage.eyebrow` gets a
// small label over the sign-in heading, inside the form card (board
// commonground/PtSignIn .g-eyebrow); a portal that writes none gets none.
//
// Usage:
//   node --test tests/sign-in-eyebrow.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const vue = readFileSync(
	join(ROOT, 'src/site/components/chrome/SignInPage.vue'),
	'utf8',
)
const css = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')
const site = JSON.parse(
	readFileSync(join(ROOT, 'lib/Settings/sites/mijn-commonground.json'), 'utf8'),
)

test('the eyebrow only when the portal writes one', () => {
	assert.match(vue, /v-if="page\.eyebrow"\s+class="pq-signin__eyebrow"/)
})

test('the eyebrow sits inside the form card, before the heading', () => {
	const main = vue.indexOf('<div class="pq-signin__main">')
	const eyebrow = vue.indexOf('class="pq-signin__eyebrow"')
	const title = vue.indexOf('class="utrecht-heading-1 pq-signin__title"')
	assert.ok(main > 0 && eyebrow > main && eyebrow < title)
})

test("the eyebrow reads the set's eyebrow face, size and colour", () => {
	const rule = css.slice(
		css.indexOf('.pq-signin__eyebrow {'),
		css.indexOf('}', css.indexOf('.pq-signin__eyebrow {')),
	)
	assert.match(rule, /--nldesign-website-eyebrow-font-family/)
	assert.match(rule, /--nldesign-website-eyebrow-font-size/)
	assert.match(rule, /--nldesign-website-eyebrow-color/)
	assert.match(rule, /text-transform: uppercase/)
})

test("mijn-commonground writes the board's eyebrow", () => {
	assert.equal(
		site.portal.authentication.signInPage.eyebrow,
		'platform.commonground.nu',
	)
})
