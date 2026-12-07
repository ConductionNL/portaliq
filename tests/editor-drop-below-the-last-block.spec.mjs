#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// editor-drop-below-the-last-block.spec.mjs: an author drags a block from the
// palette to just below the last block on the page. The canvas, the drop
// target, keeps two empty rows under its grid for that, and a drop there
// lands in the row after the grid.
//
// Usage:
//   node --test tests/editor-drop-below-the-last-block.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { cellFromDrop, GRID_ROW_HEIGHT } from '../src/editor/geometry.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

test('the canvas keeps two empty rows below its grid to drop on', () => {
	const source = readFileSync(join(ROOT, 'src/editor/PageGridEditor.vue'), 'utf8')
	const rule = source.match(/\n\.page-grid-editor__canvas \{([^}]*)\}/)
	assert.ok(rule, 'the canvas rule is there')
	const padding = rule[1].match(/padding-block-end:\s*(\d+)px/)
	assert.ok(padding, 'the canvas leaves room below its grid')
	assert.ok(
		Number(padding[1]) >= 2 * GRID_ROW_HEIGHT,
		`at least two rows (${2 * GRID_ROW_HEIGHT}px), got ${padding[1]}px`,
	)
})

test('a drop in that room lands in the row after the grid', () => {
	// A grid of three rows: its bottom is at 3 rows from the canvas top.
	const gridBottom = 3 * GRID_ROW_HEIGHT
	const cell = cellFromDrop({
		x: 40,
		y: 100 + gridBottom + 20,
		left: 0,
		top: 100,
		width: 600,
	})
	assert.deepEqual(cell, { gridX: 0, gridY: 3 })
})
