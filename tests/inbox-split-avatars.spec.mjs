/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The sender's initials before each conversation of the split inbox (openspec
 * inbox-split-avatars, board conduction/PtMessages).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { senderInitials } from '../src/site/pages/inbox/inbox.js'

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')

// Scenario: the-list-shows-the-senders-initials-in-a-hexagon
test("the initials are the first letters of the sender's first and last word", () => {
	assert.equal(senderInitials('Noor de Vries'), 'NV')
	assert.equal(senderInitials('Conduction support'), 'CS')
	assert.equal(senderInitials('zoë'), 'Z')
	assert.equal(senderInitials('  Émile   (Ops) '), 'ÉO')
	assert.equal(senderInitials('Team - Beheer'), 'TB')
})

// Scenario: without-the-option-no-badge-is-drawn
test('a sender without letters gives no initials', () => {
	for (const sender of ['', '   ', ' - ', null, undefined, 7, {}]) {
		assert.equal(senderInitials(sender), '', String(sender))
	}
})

test('the inbox draws the badge only for a round or hex itemAvatar, decorative', () => {
	const page = read('../src/site/pages/inbox/InboxPage.vue')
	assert.match(
		page,
		/\['round', 'hex'\]\.includes\(this\.splitConfig\?\.itemAvatar\)/,
	)
	assert.match(
		page,
		/class="pq-inbox-split__avatar"[\s\S]{0,200}aria-hidden="true"/,
	)
	// The open conversation carries the same badge beside its text.
	assert.match(page, /data-testid="inbox-split-open-avatar"/)
	const css = read('../css/site-theme.css')
	assert.match(css, /\.pq-inbox-split__avatar--hex \{\s*clip-path: polygon/)
	assert.match(css, /\.pq-inbox-split__avatar--round \{\s*border-radius: 50%/)
	// A read conversation's badge is pale; an unread one keeps the primary colour.
	assert.match(
		css,
		/\.pq-inbox-split__item:not\(\.pq-inbox-split__item--unread\)\s*\.pq-inbox-split__avatar \{/,
	)
})

test('mijn-conduction draws hexagons and the schema names the looks', () => {
	const site = JSON.parse(read('../lib/Settings/sites/mijn-conduction.json'))
	assert.equal(site.portal.inboxSplit.itemAvatar, 'hex')
	assert.match(
		read('../lib/Settings/portaliq_register.json'),
		/"itemAvatar": \{"type": "string", "enum": \["", "round", "hex"\]/,
	)
})
