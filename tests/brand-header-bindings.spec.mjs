#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// brand-header-bindings.spec.mjs: the brand header hands the organisation chip,
// the header tools and each menu one shared set of bindings, whichever of its
// two layouts draws them.
//
// Usage:
//   node --test tests/brand-header-bindings.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const header = readFileSync(
	join(ROOT, 'src/site/components/BrandHeader.vue'),
	'utf8',
)

const count = (pattern) => (header.match(pattern) || []).length

test('both layouts bind the same chip, tools listeners and menu props', () => {
	assert.equal(count(/v-bind="organisationChipProps"/g), 2)
	assert.equal(count(/v-on="headerToolsListeners"/g), 2)
	assert.equal(count(/v-bind="menuProps\(menu\)"/g), 2)
})

test('the shared sets carry what the pieces used to be given one by one', () => {
	assert.match(
		header,
		/organisation: this\.headerTools\.organisation,\s*hrefFor: this\.hrefFor,/,
	)
	assert.match(header, /search: \(term\) => this\.\$emit\('search', term\)/)
	assert.match(
		header,
		/navigate: \(target\) => this\.\$emit\('navigate', target\)/,
	)
	assert.match(header, /signout: \(\) => this\.\$emit\('signout'\)/)
	assert.match(header, /toggleMenu: \(\) => \{\s*this\.menuOpen = !this\.menuOpen/)
	assert.match(header, /return \{ menu, currentRoute: this\.currentRoute \}/)
})
