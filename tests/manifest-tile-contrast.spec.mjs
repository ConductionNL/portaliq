#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// manifest-tile-contrast.spec.mjs: a manifest tile that paints its text with a
// Nextcloud `--color-<name>-text` token sits on that token's own background,
// `--color-<name>`. Nextcloud picks each pair for contrast in light and dark
// mode; a tile that darkens or mixes the background breaks the pair. The
// Themes page's "Portals and their themes" tile mixed the primary colour with
// black under the primary text colour, which in dark mode is black: 3.9:1 to
// 4.3:1 in the demo sweep (nextcloud-vue#3662).
//
// Usage:
//   node --test tests/manifest-tile-contrast.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const manifest = JSON.parse(readFileSync(new URL('../src/manifest.json', import.meta.url), 'utf8'))

/**
 * Every widget of type `tile` anywhere in the manifest.
 *
 * @param {unknown} node a manifest node
 * @param {object[]} out the tiles found so far
 * @return {object[]} the tiles
 */
function tiles(node, out = []) {
	if (Array.isArray(node)) {
		node.forEach((n) => tiles(n, out))
	} else if (node && typeof node === 'object') {
		if (node.type === 'tile') {
			out.push(node)
		}
		Object.values(node).forEach((v) => tiles(v, out))
	}
	return out
}

/**
 * The background a Nextcloud text token is paired with, or null when the text
 * colour is not such a token.
 *
 * @param {string} textColor a tile's textColor
 * @return {string|null} the matching background
 */
export function pairedBackground(textColor) {
	const m = /^var\(--color-([a-z-]+)-text\)$/.exec(String(textColor || '').trim())
	return m ? `var(--color-${m[1]})` : null
}

test('pairedBackground maps a text token to its background', () => {
	assert.equal(pairedBackground('var(--color-primary-element-text)'), 'var(--color-primary-element)')
	assert.equal(pairedBackground('var(--color-primary-element-light-text)'), 'var(--color-primary-element-light)')
	assert.equal(pairedBackground('#ffffff'), null)
})

test('the manifest has tiles to check', () => {
	assert.ok(tiles(manifest).length > 0)
})

test('a tile with a Nextcloud text token sits on that token\'s own background', () => {
	const broken = tiles(manifest)
		.filter((t) => t.backgroundColor && pairedBackground(t.textColor))
		.filter((t) => t.backgroundColor.trim() !== pairedBackground(t.textColor))
		.map((t) => `${t.id}: ${t.backgroundColor} under ${t.textColor}`)
	assert.deepEqual(broken, [])
})
