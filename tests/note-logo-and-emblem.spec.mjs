#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// note-logo-and-emblem.spec.mjs: a toned note may show the set's logo above
// its heading and mark its lines with the set's emblem (board
// commonground/PtSignIn: the dark card on mijn.commonground.nu).
//
// Usage:
//   node --test tests/note-logo-and-emblem.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { noteItemMark } from '../src/site/widgets/nlNote/noteParts.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

test('only the emblem mark is kept; anything else keeps the bullet', () => {
	assert.equal(noteItemMark('emblem'), 'emblem')
	assert.equal(noteItemMark(''), '')
	assert.equal(noteItemMark('star'), '')
	assert.equal(noteItemMark(undefined), '')
})

test('the dark sign-in card of mijn-commonground shows the logo and the emblem marks', () => {
	const site = JSON.parse(
		readFileSync(
			join(ROOT, 'lib/Settings/sites/mijn-commonground.json'),
			'utf8',
		),
	)
	const cards = []
	const walk = (node) => {
		if (Array.isArray(node)) {
			node.forEach(walk)
		} else if (node && typeof node === 'object') {
			if (
				node.widgetKey === 'nlNote'
				&& node.props?.tone === 'inverse'
				&& node.props?.headingLevel === 1
			) {
				cards.push(node.props)
			}
			Object.values(node).forEach(walk)
		}
	}
	walk(site)
	assert.ok(cards.length >= 2, 'the card in both languages')
	for (const props of cards) {
		assert.equal(props.logo, true)
		assert.equal(props.itemMark, 'emblem')
	}
})
