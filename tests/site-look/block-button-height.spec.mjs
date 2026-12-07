#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// block-button-height.spec.mjs: the buttons in a block (a toned note, a
// sign-in page block) take the set's block button height, 44px without it.
// Board kvk/PtStart and kvk/PtSignIn draw them 48 high.
//
// Usage:
//   node --test tests/site-look/block-button-height.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

function read (path) {
	return readFileSync(new URL(`../../${path}`, import.meta.url), 'utf8')
		.replace(/\/\*[\s\S]*?\*\//g, '')
		.replace(/\s+/g, ' ')
}

const HEIGHT = 'block-size: var(--nldesign-website-block-button-height, 44px);'

test('a toned note button takes the block button height, 44px by default', () => {
	const vue = read('src/site/widgets/nlNote/NlNote.vue')
	const rule = vue.match(/\.nl-note-block__button \{[^}]*\}/)
	assert.ok(rule, 'the note button rule exists')
	assert.ok(rule[0].includes(HEIGHT), rule[0])
	assert.ok(rule[0].includes('box-sizing: border-box;'), rule[0])
})

test('a sign-in block button takes the block button height, 44px by default', () => {
	const css = read('css/site-theme.css')
	const rule = css.match(/\.pq-signin__block-button \{[^}]*\}/)
	assert.ok(rule, 'the sign-in block button rule exists')
	assert.ok(rule[0].includes(HEIGHT), rule[0])
	assert.ok(rule[0].includes('box-sizing: border-box;'), rule[0])
})

test('the outlined button on the subtle note may take a height of its own, else the block button height', () => {
	const vue = read('src/site/widgets/nlNote/NlNote.vue')
	const rule = vue.match(/\.nl-note-block--subtle \.nl-note-block__button \{[^}]*\}/)
	assert.ok(rule, 'the subtle note button rule exists')
	assert.ok(rule[0].includes('block-size: var( --nldesign-website-block-button-outlined-height, var(--nldesign-website-block-button-height, 44px) );'), rule[0])
	const inverse = vue.match(/\.nl-note-block--inverse \.nl-note-block__button \{[^}]*\}/)
	assert.ok(inverse && !inverse[0].includes('outlined-height'), 'the inverse note keeps the block button height')
})
