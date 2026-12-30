#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sign-in-card-icon-over-mark.spec.mjs: a government way in shows its name on
// a tile unless its card names an icon, which Mijn Zuiddrecht's eHerkenning
// card does (signin-card-matches-board, board portaliq/SignIn).
//
// @spec openspec/changes/signin-card-matches-board/specs/portal-sign-in-in-page/spec.md#scenario-the-eherkenning-card-carries-the-boards-icon
//
// Usage:
//   node --test tests/sign-in-card-icon-over-mark.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import icons from '../src/site/lib/menuIcons.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const vue = readFileSync(join(ROOT, 'src/site/components/chrome/SignInPage.vue'), 'utf8')

// The component's own markText(), run with the real icon map.
const body = vue.match(/\n\t\tmarkText\(way\) \{([\s\S]*?)\n\t\t\},/)[1]
const markText = new Function('icons', 'way', body).bind(null, icons)

const zuiddrecht = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/zuiddrecht.json'), 'utf8'))
const cards = zuiddrecht.portal.authentication.modeLabels

test('a government way without an icon keeps its name on the tile', () => {
	assert.equal(markText({ mode: 'digid', card: { title: 'Als inwoner' } }), 'DigiD')
	assert.equal(markText({ mode: 'eherkenning' }), 'eH')
})

test('a card that names a known icon draws the icon instead', () => {
	assert.equal(markText({ mode: 'eherkenning', card: { icon: 'Lock' } }), '')
})

test('an unknown icon name does not hide the tile', () => {
	assert.equal(markText({ mode: 'eherkenning', card: { icon: 'NoSuchIcon' } }), 'eH')
})

test("Mijn Zuiddrecht's eHerkenning card names the board's lock, in both languages", () => {
	assert.equal(cards.eherkenning.icon, 'Lock')
	assert.equal(zuiddrecht.portal.authentication.translations.en.modeLabels.eherkenning.icon, 'Lock')
	assert.equal(markText({ mode: 'eherkenning', card: cards.eherkenning }), '')
	assert.equal(markText({ mode: 'digid', card: cards.digid }), 'DigiD', 'the DigiD tile stays')
})

test("the designed header's briefcase steps aside when the card draws its own icon", () => {
	const css = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')
	const briefcase = /\.pq-signin__mark--eherkenning::before \{[^}]*mask:/
	assert.match(css, briefcase, 'the briefcase is drawn for a card without an icon')
	assert.match(
		css,
		/\.pq-signin__mark--eherkenning:has\(svg\)::before \{\s*content: none;\s*\}/,
		'a mark holding an icon draws no briefcase beside it',
	)
})
