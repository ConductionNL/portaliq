/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The inbox as a list beside the open message (openspec inbox-split, board
 * kvk/PtMessages): the tabs and their counts, which message opens, the counts
 * in the line under the heading, the text as paragraphs.
 */
import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	messagesOnTab,
	openBeside,
	paragraphsOf,
	splitTabs,
	withCounts,
} from '../src/site/pages/inbox/inbox.js'

const messages = [
	{ id: 'a', subject: 'Je uittreksel staat klaar', read: true, _files: [{ id: 'f1', name: 'uittreksel.pdf' }] },
	{ id: 'b', subject: 'Bevestiging van je inschrijving', read: false, _files: [{ id: 'f2', name: 'brief.pdf' }] },
	{ id: 'c', subject: 'We hebben nog een document nodig', read: false },
	{ id: 'd', subject: 'Welkom bij Mijn KVK', read: true },
]

test('the tabs count all, new and with an attachment', () => {
	assert.deepEqual(
		splitTabs(messages).map((tab) => [tab.key, tab.count]),
		[['all', 4], ['unread', 2], ['files', 2]],
	)
	assert.deepEqual(messagesOnTab(messages, 'files').map((m) => m.id), ['a', 'b'])
	assert.deepEqual(splitTabs([]).map((tab) => tab.count), [0, 0, 0])
})

test('the newest unread message opens until the resident chooses one', () => {
	assert.equal(openBeside(messages, null).id, 'b')
	assert.equal(openBeside(messages, 'd').id, 'd')
	// A choice that is not on the tab falls back.
	assert.equal(openBeside(messagesOnTab(messages, 'files'), 'd').id, 'b')
	assert.equal(openBeside(messages.filter((m) => m.read), null).id, 'a')
	assert.equal(openBeside([], null), null)
})

test('the line under the heading takes the counts', () => {
	assert.equal(
		withCounts('Je hebt {count} berichten, {unread} zijn nieuw.', { count: 6, unread: 2 }),
		'Je hebt 6 berichten, 2 zijn nieuw.',
	)
	assert.equal(withCounts('', { count: 1, unread: 0 }), '')
})

test('a blank line starts a paragraph', () => {
	assert.deepEqual(paragraphsOf('Beste Fenna,\n\nVandaag.\n \nSanne\nteam'), ['Beste Fenna,', 'Vandaag.', 'Sanne\nteam'])
	assert.deepEqual(paragraphsOf(''), [])
})

test('only a portal with inboxSplit draws the split, and its styles hang on that class', () => {
	const page = readFileSync(new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url), 'utf8')
	assert.match(page, /'pq-inbox-page--split': split/)
	assert.match(page, /v-if="messages\.length > 0 && !split" class="pq-inbox"/)
	const css = readFileSync(new URL('../css/site-theme.css', import.meta.url), 'utf8')
	const block = css.slice(css.indexOf('THE INBOX AS A LIST BESIDE THE OPEN MESSAGE'))
	assert.doesNotMatch(block, /#[0-9a-fA-F]{3,6}\b/, 'no hardcoded colour')
})
