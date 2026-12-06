/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The tile that opens the inbox carries its unread count beside the label
 * (openspec resident-menu-link-items task 4, board kvk/PtHome "Berichten 2").
 */
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { routeForNav } from '../src/shared/portalNav.js'

const page = readFileSync(new URL('../src/site/pages/collections/ContributionPage.vue', import.meta.url), 'utf8')
const tiles = readFileSync(new URL('../src/site/components/mijn/QuickTiles.vue', import.meta.url), 'utf8')

test('the inbox route is the one the tile is compared with', () => {
	assert.equal(routeForNav({ special: 'inbox' }), '/mijn/inbox')
})

test('only a tile on the inbox route counts, and only with unread messages', () => {
	const body = page.slice(page.indexOf('tilesOf(item) {'), page.indexOf('\t\ttileTarget(block) {'))
	assert.match(body, /routeForNav\(\{ special: 'inbox' \}\)/)
	assert.match(body, /target\.route === inbox && unread > 0 \? unread : 0/)
	assert.match(body, /countLabel: count > 0 \? this\.tr\('\{count\} unread', \{ count \}\) : ''/)
})

test('the count is drawn beside the label, its number hidden from and its label read to a screen reader', () => {
	assert.match(tiles, /v-if="tile\.count"/)
	assert.match(tiles, /<span aria-hidden="true">\{\{ tile\.count \}\}<\/span><span class="sr-only">\{\{ tile\.countLabel \}\}<\/span>/)
	const css = tiles.slice(tiles.indexOf('.pq-quick-tiles__count {'))
	assert.doesNotMatch(css.slice(0, css.indexOf('}')), /#[0-9a-fA-F]{3,6}\b/, 'no hardcoded colour')
})
