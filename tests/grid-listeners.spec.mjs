#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// grid-listeners.spec.mjs: every widget grid in the site shell tells the shell
// through the one `gridListeners` set (navigate, search, subject).
//
// Usage:
//   node --test tests/grid-listeners.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const app = readFileSync(join(ROOT, 'src/site/App.vue'), 'utf8')

test('each widget grid binds the one listener set, not three listeners of its own', () => {
	const grids = app.match(/<WidgetGrid\b[^>]*?\/>/gs) || []
	assert.equal(grids.length, 6)
	for (const grid of grids) {
		assert.match(grid, /v-on="gridListeners"/)
		assert.doesNotMatch(grid, /@navigate=|@search=|@subject=/)
	}
})

test('the listener set routes navigate, search and subject to the shell', () => {
	const set = app.slice(app.indexOf('gridListeners() {'))
	assert.match(
		set,
		/navigate: this\.go,\s*search: this\.goSearch,\s*subject: this\.onSubject\b/,
	)
})
