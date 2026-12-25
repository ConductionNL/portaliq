/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The search over the split inbox's conversation list (openspec
 * inbox-split-search, board conduction/PtMessages "Zoek in berichten").
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { messagesMatching } from '../src/site/pages/inbox/inbox.js'
import strings from '../src/site/pages/inbox/strings.js'

const conversations = [
	{
		id: 'a',
		subject: 'Plan voor de upgrade naar Nextcloud 32',
		senderRole: 'Noor de Vries',
		body: 'Hierbij het draaiboek voor 18 december.',
	},
	{
		id: 'b',
		subject: 'Ticket T-2026-0871: kun je dit bevestigen?',
		senderRole: 'Conduction support',
		about: 'T-2026-0871',
	},
	{
		id: 'c',
		subject: 'Kwartaalgesprek Q1 2027',
		senderRole: 'Zoë Smit',
		body: 'Zullen we het plannen?',
	},
	{ id: 'd', subject: null, senderRole: 7 },
]

// Scenario: an-empty-search-keeps-every-conversation
test('an empty or blank search keeps every conversation, in order', () => {
	assert.deepEqual(
		messagesMatching(conversations, '').map((m) => m.id),
		['a', 'b', 'c', 'd'],
	)
	assert.deepEqual(
		messagesMatching(conversations, '   ').map((m) => m.id),
		['a', 'b', 'c', 'd'],
	)
	assert.deepEqual(
		messagesMatching(conversations, undefined).map((m) => m.id),
		['a', 'b', 'c', 'd'],
	)
	assert.deepEqual(messagesMatching(null, 'plan'), [])
})

// Scenario: a-search-keeps-the-conversations-that-hold-every-word
test('a search keeps the conversations that hold every word, in subject, sender, record or text', () => {
	assert.deepEqual(
		messagesMatching(conversations, 'plan').map((m) => m.id),
		['a', 'c'],
	)
	assert.deepEqual(
		messagesMatching(conversations, 'DRAAIBOEK').map((m) => m.id),
		['a'],
	)
	assert.deepEqual(
		messagesMatching(conversations, 'support 0871').map((m) => m.id),
		['b'],
	)
	assert.deepEqual(
		messagesMatching(conversations, 'noor kwartaal').map((m) => m.id),
		[],
	)
	assert.deepEqual(
		messagesMatching(conversations, 'zoe').map((m) => m.id),
		['c'],
	)
	assert.deepEqual(
		messagesMatching(conversations, 'Zoë').map((m) => m.id),
		['c'],
	)
})

test('the field and its empty sentence are worded in Dutch and English', () => {
	assert.equal(strings.nl['Search messages'], 'Zoek in berichten')
	assert.equal(strings.en['Search messages'], 'Search messages')
	assert.ok(strings.nl['No messages match your search.'])
	assert.ok(strings.en['No messages match your search.'])
})

test('the split inbox draws the field only when the portal asks for it, and mijn-conduction does', () => {
	const page = readFileSync(
		new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url),
		'utf8',
	)
	assert.match(page, /v-if="splitConfig\.search === true"/)
	assert.match(page, /messagesMatching\(onTab, this\.searchQuery\)/)
	const site = JSON.parse(
		readFileSync(
			new URL('../lib/Settings/sites/mijn-conduction.json', import.meta.url),
			'utf8',
		),
	)
	assert.equal(site.portal.inboxSplit.search, true)
})
