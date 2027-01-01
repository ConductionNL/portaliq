/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The empty inbox of mijn-conduction says who reads a message in the words of
 * board conduction/PtMessagesEmpty, in Dutch and in English (portaliq#5225).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import test from 'node:test'

const NOTE = 'Je bericht komt bij je vaste team. Je krijgt antwoord binnen een werkdag.'
const NOTE_EN = 'Your message goes to your regular team. You get an answer within one working day.'

const site = JSON.parse(
	readFileSync(new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url), 'utf8'),
)

/**
 * Every object in a JSON tree that satisfies a test.
 *
 * @param {unknown} node The tree.
 * @param {(value: object) => boolean} match The test.
 * @return {object[]} The objects found.
 */
function find(node, match) {
	if (Array.isArray(node)) {
		return node.flatMap((item) => find(item, match))
	}
	if (node && typeof node === 'object') {
		return [...(match(node) ? [node] : []), ...Object.values(node).flatMap((item) => find(item, match))]
	}
	return []
}

test('the empty inbox aside names the team and the one-working-day answer', () => {
	const asides = find(site, (value) => value.props?.label === 'Wie leest je bericht')
	assert.equal(asides.length, 1)
	assert.equal(asides[0].props.note, NOTE)
})

test('the note has its English words', () => {
	const maps = find(site, (value) => Object.hasOwn(value, NOTE))
	assert.ok(maps.length >= 1)
	for (const map of maps) {
		assert.equal(map[NOTE], NOTE_EN)
	}
})
