#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// case-tile-display.spec.mjs: the segments of a case tile's step bar
// (case-tile-display), and that the cases block and card accept `tile`.
//
// Usage:
//   node --test tests/case-tile-display.spec.mjs
//
// @spec openspec/changes/archive/2026-12-06-case-tile-display/specs/portal-contribution-contract/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { caseSegments } from '../src/site/components/mijn/cases.js'

test('an open case: the steps before the current one done, the current one current', () => {
	assert.deepEqual(
		caseSegments({ position: { current: 2, total: 4 }, closed: false, yourTurn: false }),
		['done', 'current', 'todo', 'todo'],
	)
})

test('the resident must act: the current step is the turn segment', () => {
	assert.deepEqual(
		caseSegments({ position: { current: 2, total: 4 }, closed: false, yourTurn: true }),
		['done', 'turn', 'todo', 'todo'],
	)
})

test('a closed case: every step done', () => {
	assert.deepEqual(
		caseSegments({ position: { current: 5, total: 5 }, closed: true, yourTurn: false }),
		['done', 'done', 'done', 'done', 'done'],
	)
})

test('no position, or a silly one, draws no segments', () => {
	assert.deepEqual(caseSegments({ position: null }), [])
	assert.deepEqual(caseSegments({ position: { current: 1, total: 500 } }), [])
	assert.deepEqual(caseSegments(null), [])
})

test('the cases block and the card accept the tile display', () => {
	const block = readFileSync(new URL('../src/site/components/mijn/CasesBlock.vue', import.meta.url), 'utf8')
	const card = readFileSync(new URL('../src/site/components/mijn/CaseCard.vue', import.meta.url), 'utf8')
	assert.match(block, /\['compact', 'row', 'tile'\]\.includes\(display\)/)
	assert.match(card, /const DISPLAYS = \['', 'compact', 'folder', 'row', 'tile'\]/)
	assert.match(card, /v-else-if="display === 'tile'"/)
})

test('mijn-kvk draws its cases as tiles', () => {
	const site = JSON.parse(readFileSync(new URL('../lib/Settings/sites/mijn-kvk.json', import.meta.url), 'utf8'))
	const found = JSON.stringify(site).includes('"label":"Waar staan je zaken","display":"tile"')
	assert.equal(found, true)
})
