#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// details-sections.spec.mjs: a contributed page may add its blocks to the
// resident's details page (`detailsSection: true`), as `homeSection` does for
// the overview. Board zuidwaard/PtAccount: planninq's installations under
// "Mijn gegevens".
//
// Usage:
//   node --test tests/details-sections.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { detailsSectionsOf } from '../src/site/components/mijn/home.js'

test('the pages marked detailsSection, in order, never the home page or a section of the shell', () => {
	const nav = [
		{ key: 'planninq:clientAddress', page: { id: 'clientAddress', detailsSection: true, menu: false } },
		{ key: 'planninq:clientProjects', page: { id: 'clientProjects' } },
		{ key: 'x:home', page: { id: 'home', home: true, detailsSection: true } },
		{ key: '__details__', special: 'details' },
	]
	assert.deepEqual(detailsSectionsOf(nav).map((e) => e.key), ['planninq:clientAddress'])
	assert.deepEqual(detailsSectionsOf(null), [])
})

test('the details page draws each section as a contribution page, with the nav and contributions it is handed', () => {
	const page = readFileSync(new URL('../src/site/pages/e/RegisteredDetailsPage.vue', import.meta.url), 'utf8')
	assert.match(page, /v-for="entry in detailsSections"/)
	assert.match(page, /<ContributionPage/)
	assert.match(page, /nav: \{ type: Array/)
	assert.match(page, /contributions: \{ type: Object/)
})
