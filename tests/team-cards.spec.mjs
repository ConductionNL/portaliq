// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Board conduction/PtTeam draws the team table and the roles each as a card.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const vue = readFileSync(
	new URL('../src/site/widgets/nlOwnTeam/NlOwnTeam.vue', import.meta.url),
	'utf8',
)

test('the team table and the roles each sit in a card', () => {
	assert.match(
		vue,
		/<section class="pq-team__card" data-testid="nl-own-team-card">\s*<div class="pq-team__head">/,
	)
	assert.match(vue, /class="pq-team__card pq-team__roles"/)
	const table = vue.indexOf('class="pq-team__scroll"')
	const close = vue.indexOf('</section>', table)
	const roles = vue.indexOf('class="pq-team__card pq-team__roles"')
	assert.ok(
		table > 0 && close > table && close < roles,
		'the team card closes after the table, before the roles',
	)
})

test('the card has a frame and padding from theme tokens', () => {
	const rule = vue.match(/\.pq-team__card \{([^}]*)\}/)
	assert.ok(rule, 'the card rule exists')
	assert.match(
		rule[1],
		/border: 1px solid var\(--nldesign-color-border, currentcolor\);/,
	)
	assert.match(rule[1], /border-radius: 10px;/)
	assert.match(rule[1], /padding: 24px;/)
})
