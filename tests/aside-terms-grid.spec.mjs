/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board conduction/PtTickets "Deze maand": the aside's terms stand two by
 * two, each figure behind a rule, its label in small mono capitals. Every
 * look is a token, so a portal that sets none keeps the plain list.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const note = read('src/site/components/mijn/BlockNote.vue')
const style = note.slice(note.indexOf('<style'))

test('the terms grid reads its columns, rule and label from tokens, unset one plain column', () => {
	assert.match(style, /--nldesign-website-account-aside-terms-columns,\s*1\s*\)/)
	assert.match(style, /--nldesign-website-account-aside-terms-rule-width, 0\)/)
	assert.match(
		style,
		/--nldesign-website-account-aside-terms-label-text-transform,\s*none\s*\)/,
	)
})

test('mijn-conduction draws its month figures two by two behind a rule', () => {
	const tokens = JSON.parse(read('lib/Settings/sites/mijn-conduction.json')).portal
		.tokens
	assert.equal(tokens['--nldesign-website-account-aside-terms-columns'], '2')
	assert.equal(tokens['--nldesign-website-account-aside-terms-rule-width'], '3px')
	assert.equal(
		tokens['--nldesign-website-account-aside-terms-label-text-transform'],
		'uppercase',
	)
})
