// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// An inbox shows a conversation once (an-inbox-shows-a-conversation-once,
// board zuidwaard/PtMessages): a collection that names a thread field lists
// each conversation by its newest message, its tabs count conversations, and
// the opened message shows the earlier ones under "Eerder in dit gesprek".
//
// @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-2
// @spec openspec/changes/archive/2026-12-05-an-inbox-shows-a-conversation-once/tasks.md#task-3

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	conversationKeyOf,
	conversationsOf,
	earlierInConversation,
	inboxTabs,
} from '../src/site/pages/inbox/inbox.js'
import { inState, t } from './support/page-instance.mjs'
import { loadSfc, renderComponent } from './support/render-sfc.mjs'

const MessagePage = await loadSfc('src/site/pages/inbox/MessagePage.vue')
const InboxPage = await loadSfc('src/site/pages/inbox/InboxPage.vue')

const SOURCE = { appId: 'pipelinq', label: 'Zuidwaard', register: 'pipelinq', schema: 'ticket', collection: 'myMessages' }

const KEES_TODAY = {
	id: 'kees-today',
	thread: 'wilma-30',
	subject: 'Vanmiddag kom ik om 14.00 uur, is de meterkast vrij?',
	body: 'Goedemorgen Wilma,',
	receivedAt: '2026-12-05T07:50:00Z',
	read: false,
	senderRole: 'Kees Rozendaal',
	tab: 'Over mijn project',
	_source: SOURCE,
}
const KEES_EARLIER = {
	id: 'kees-1',
	thread: 'wilma-30',
	subject: 'Re: Wat moet ik klaarzetten?',
	body: 'Zorg dat de meterkast vrij is.',
	receivedAt: '2026-12-01T10:15:00Z',
	read: true,
	senderRole: 'Kees Rozendaal',
	tab: 'Over mijn project',
	_source: SOURCE,
}
const WILMA = {
	id: 'wilma-30',
	subject: 'Wat moet ik klaarzetten?',
	body: 'Moet ik iets voorbereiden voor de inbedrijfstelling?',
	receivedAt: '2026-11-30T19:02:00Z',
	read: true,
	senderRole: 'Jij',
	tab: 'Over mijn project',
	_source: SOURCE,
}
const FEMKE = {
	id: 'femke',
	subject: 'Factuur 2026-0944: eerste termijn',
	receivedAt: '2026-11-28T11:02:00Z',
	read: true,
	senderRole: 'Femke Stam',
	tab: 'Facturen',
	_source: SOURCE,
}
const INBOX = [KEES_TODAY, KEES_EARLIER, WILMA, FEMKE]

test('a message that names no thread opens its own conversation', () => {
	assert.equal(conversationKeyOf(WILMA), 'pipelinq/myMessages:wilma-30')
	assert.equal(conversationKeyOf(KEES_EARLIER), 'pipelinq/myMessages:wilma-30')
	assert.equal(conversationKeyOf(FEMKE), 'pipelinq/myMessages:femke')
	assert.equal(conversationKeyOf({}), '')
})

test('the list keeps each conversation once, by its newest message, in list order', () => {
	assert.deepEqual(conversationsOf(INBOX).map((m) => m.id), ['kees-today', 'femke'])
	assert.deepEqual(conversationsOf([WILMA, KEES_EARLIER, KEES_TODAY]).map((m) => m.id), ['kees-today'])
})

test('a list without a thread field reads as before', () => {
	const plain = [{ ...WILMA }, { ...FEMKE }, { id: 'x', _source: SOURCE }]
	assert.equal(conversationsOf(plain), plain)
	assert.deepEqual(conversationsOf(null), [])
})

test('the same id in two collections is two conversations', () => {
	const other = { ...KEES_TODAY, id: 'o1', _source: { ...SOURCE, appId: 'shillinq' } }
	assert.deepEqual(conversationsOf([KEES_TODAY, other, WILMA]).map((m) => m.id), ['kees-today', 'o1'])
})

test('the tabs count conversations', () => {
	const tabs = inboxTabs(conversationsOf(INBOX)).map((tab) => tab.key)
	assert.deepEqual(tabs, ['all', 'unread', 'tab:Over mijn project', 'tab:Facturen'])
})

test('the earlier messages of a conversation, newest first, without the opened one', () => {
	assert.deepEqual(earlierInConversation(INBOX, KEES_TODAY).map((m) => m.id), ['kees-1', 'wilma-30'])
	assert.deepEqual(earlierInConversation(INBOX, WILMA).map((m) => m.id), ['kees-today', 'kees-1'])
	assert.deepEqual(earlierInConversation(INBOX, FEMKE), [])
	assert.deepEqual(earlierInConversation(null, KEES_TODAY), [])
})

test('the inbox page lists the conversation once', async () => {
	const html = await renderComponent(
		inState(InboxPage, { loading: false, messages: INBOX }),
		{ api: {}, t, locale: 'nl' },
	)
	assert.equal((html.match(/data-testid="inbox-row-title"/g) || []).length, 2)
	assert.match(html, /Vanmiddag kom ik om 14\.00 uur/)
	assert.doesNotMatch(html, /Wat moet ik klaarzetten\?/)
})

test('the opened message shows "Eerder in dit gesprek" with the earlier lines', async () => {
	const html = await renderComponent(
		inState(MessagePage, { state: 'shown', message: KEES_TODAY }),
		{ opened: { source: 'myMessages', id: 'kees-today' }, inboxMessages: INBOX, api: {}, t, locale: 'nl' },
	)
	assert.match(html, /data-testid="message-earlier"/)
	assert.match(html, />\s*Eerder in dit gesprek\s*</)
	assert.equal((html.match(/data-testid="message-earlier-item"/g) || []).length, 2)
	assert.ok(html.indexOf('Zorg dat de meterkast vrij is.') < html.indexOf('Moet ik iets voorbereiden'), 'newest first')
	assert.match(html, /<strong>Jij<\/strong>/)
})

test('a message alone in its conversation shows no earlier block', async () => {
	const html = await renderComponent(
		inState(MessagePage, { state: 'shown', message: FEMKE }),
		{ opened: { source: 'myMessages', id: 'femke' }, inboxMessages: INBOX, api: {}, t, locale: 'nl' },
	)
	assert.doesNotMatch(html, /data-testid="message-earlier"/)
})

test('every tab names how many conversations it holds', async () => {
	const html = await renderComponent(
		inState(InboxPage, { loading: false, messages: INBOX }),
		{ api: {}, t, locale: 'nl', entry: { tabs: true } },
	)
	assert.match(html, /data-testid="inbox-tab-all"[^>]*>\s*Alles \(2\)/)
	assert.match(html, /data-testid="inbox-tab-unread"[^>]*>\s*Ongelezen \(1\)/)
	assert.match(html, /data-testid="inbox-tab-tab:Over mijn project"[^>]*>\s*Over mijn project \(1\)/)
	assert.match(html, /data-testid="inbox-tab-tab:Facturen"[^>]*>\s*Facturen \(1\)/)
})
