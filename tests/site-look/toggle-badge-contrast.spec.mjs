#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// toggle-badge-contrast.spec.mjs: on the phone the resident menu's toggle
// badge ("2 nieuw") reads the set's count-badge colours, like the menu's own
// badges, never the accent with the primary's text colour on it (white on De
// Wilgenboom's yellow read 1.8:1; school-portals-match-their-boards T7).
//
// Usage:
//   node --test tests/site-look/toggle-badge-contrast.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..', '..')
const CSS = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')

test('the phone toggle badge reads the count-badge colours', () => {
	const at = CSS.indexOf('.pq-resident-menu__toggle\n\t\t.pq-resident-menu__toggle-badge {')
	assert.ok(at > 0, 'the phone rule for the toggle badge')
	const rule = CSS.slice(at, CSS.indexOf('}', at))
	assert.match(rule, /background-color: var\(\s*--thematiq-badge-background-color,/)
	assert.match(rule, /color: var\(\s*--thematiq-badge-color,/)
	assert.doesNotMatch(rule, /background-color: var\(\s*--thematiq-accent-color,/)
})
