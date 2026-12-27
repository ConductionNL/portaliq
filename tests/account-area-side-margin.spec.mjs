#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// account-area-side-margin.spec.mjs: the resident area shell keeps a side
// margin below 1280px, so a contribution page's title, head buttons, tabs and
// search field start where the header does (story portaliq#5390).
//
// Usage:
//   node --test tests/account-area-side-margin.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const area = readFileSync(new URL('../src/site/components/AccountArea.vue', import.meta.url), 'utf8')
const css = area.slice(area.indexOf('<style scoped>'))

test('the shell names its side margin below 1280px with the page gutter token', () => {
	assert.match(
		css,
		/@media \(max-width: 1279px\) \{\s*\.container\.pq-account \{\s*padding-inline: var\(--nldesign-website-page-gutter, 16px\);/,
	)
})

test('the side margin is not set on the bare .pq-account (AccountPage would be inset twice)', () => {
	assert.doesNotMatch(css, /\n\s*\.pq-account \{[^}]*padding-inline/)
})
