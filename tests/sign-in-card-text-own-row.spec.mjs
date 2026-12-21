#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sign-in-card-text-own-row.spec.mjs: on a sign-in page with blocks a card
// without a mark sets its line after the head (sign-in-card-text-own-row).
//
// Usage:
//   node --test tests/sign-in-card-text-own-row.spec.mjs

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

test('the line inside the title block only when it is not its own row', () => {
	assert.match(vue, /v-if="way\.card && way\.card\.text && !textOwnRow\(way\)"/)
})

test('the line after the head when it is its own row', () => {
	const head = vue.indexOf('class="pq-signin__card-head"')
	// The condition may be wrapped over several lines by the formatter.
	const own = vue.search(
		/v-if="\s*way\.card\s*&& way\.card\.text\s*&& textOwnRow\(way\)\s*&& !plainCard\s*"/,
	)
	const form = vue.indexOf('<PasswordSignIn')
	assert.ok(head > 0 && own > head && own < form)
})

test('own row only beside blocks and without a mark', () => {
	assert.match(
		vue,
		/textOwnRow\(way\) \{\s*return this\.blocks\.length > 0 && !this\.hasMark\(way\)/,
	)
})
