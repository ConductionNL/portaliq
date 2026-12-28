/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The whole thread in the open conversation of the split inbox (openspec
 * inbox-thread-posts, board conduction/PtMessages).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { postHeadOf, threadPostsOf } from '../src/site/pages/inbox/inbox.js'

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')

const source = { appId: 'pipelinq', collection: 'messages', label: 'Pipelinq' }
const opening = {
	id: 'm1',
	senderRole: 'Noor de Vries, consultant',
	receivedAt: '2026-12-26T08:52:00Z',
	_source: source,
}
const reply = {
	id: 'm2',
	thread: 'm1',
	senderRole: 'Jij',
	receivedAt: '2026-12-26T09:30:00Z',
	_source: source,
}
const answer = {
	id: 'm3',
	thread: 'm1',
	senderRole: 'Noor de Vries, consultant',
	receivedAt: '2026-12-26T09:41:00Z',
	_source: source,
}
const alone = { id: 'm4', receivedAt: '2026-12-09T10:00:00Z', _source: source }

// Scenario: the-open-thread-shows-each-post-with-its-sender
test('the open thread lists every loaded message of the conversation, oldest first', () => {
	const messages = [answer, alone, reply, opening]
	assert.deepEqual(
		threadPostsOf(messages, answer).map((m) => m.id),
		['m1', 'm2', 'm3'],
	)
	assert.deepEqual(postHeadOf(opening), {
		name: 'Noor de Vries',
		role: 'consultant',
	})
	assert.deepEqual(postHeadOf(reply), { name: 'Jij', role: '' })
	assert.deepEqual(postHeadOf(alone), { name: 'Pipelinq', role: '' })
	assert.deepEqual(
		postHeadOf({ senderRole: ' Sam , ontwikkelaar, Conduction ' }),
		{
			name: 'Sam',
			role: 'ontwikkelaar, Conduction',
		},
	)
})

// Scenario: a-single-message-keeps-its-bubble
test('a message alone is its own only post, and the page keeps the bubble then', () => {
	assert.deepEqual(threadPostsOf([alone, opening], alone), [alone])
	assert.deepEqual(threadPostsOf(null, alone), [alone])
	assert.deepEqual(threadPostsOf([alone], null), [])
	const page = read('../src/site/pages/inbox/InboxPage.vue')
	assert.match(
		page,
		/this\.splitConfig\?\.threadPosts === true\s*&&\s*this\.threadPosts\.length > 1/,
	)
	assert.match(page, /<ol\s+v-if="threadPostsOn"/)
	const site = JSON.parse(read('../lib/Settings/sites/mijn-conduction.json'))
	assert.equal(JSON.stringify(site).includes('"threadPosts":true'), true)
})
