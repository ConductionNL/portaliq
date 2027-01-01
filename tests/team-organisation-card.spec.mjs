// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTeam draws the Organisatie block as a card. The facts
// widget draws a card only where a placement asks for one.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { metaOf } from '../src/site/widgets/nlOwnFacts/meta.js'

const read = (path) => readFileSync(new URL(`../${path}`, import.meta.url), 'utf8')
const vue = read('src/site/widgets/nlOwnFacts/NlOwnFacts.vue')

test('the card is opt-in and the editor offers it', () => {
	assert.match(vue, /card: \{ type: Boolean, default: false \}/)
	assert.match(vue, /:class="\{ 'nl-own-facts--card': card \}"/)
	assert.ok(metaOf.fields.some((f) => f.name === 'card' && f.kind === 'boolean'))
	const rule = vue.match(/\.nl-own-facts--card \{([^}]*)\}/)
	assert.ok(rule, 'the card rule exists')
	assert.match(
		rule[1],
		/border: 1px solid var\(--nldesign-color-border, currentcolor\);/,
	)
})

test('both team pages draw Organisatie as a card, and no other placement does', () => {
	const site = JSON.parse(read('lib/Settings/sites/mijn-conduction.json'))
	const carded = site.pages
		.flatMap((page) => page.body?.widgets ?? [])
		.filter((w) => w.widgetKey === 'nlOwnFacts' && w.props?.card === true)
		.map((w) => w.id)
		.sort()
	assert.deepEqual(carded, ['mc-team-en-organisation', 'mc-team-organisation'])
})
