/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A split inbox names a conversation after its opening message (openspec
 * inbox-thread-title, board conduction/PtMessages).
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { conversationsOf, openingOf } from '../src/site/pages/inbox/inbox.js'

const read = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')

const source = { appId: 'pipelinq', collection: 'messages' }
const opening = {
	id: 'm1',
	subject: 'Plan voor de upgrade naar Nextcloud 32',
	body: 'Hoi Fatima, hierbij het draaiboek voor 18 december.',
	receivedAt: '2026-12-26T08:52:00Z',
	_source: source,
}
const reply = {
	id: 'm2',
	thread: 'm1',
	subject: 'Bericht: draaiboek upgrade',
	receivedAt: '2026-12-26T09:30:00Z',
	_source: source,
}
const other = {
	id: 'm3',
	subject: 'Kwartaalgesprek Q1 2027',
	receivedAt: '2026-12-09T10:00:00Z',
	_source: source,
}

// Scenario: a-thread-with-a-reply-keeps-its-opening-subject
test('the newest message of a thread is named after the message that opened it', () => {
	const messages = [opening, reply, other]
	const listed = conversationsOf(messages)
	assert.deepEqual(
		listed.map((m) => m.id),
		['m2', 'm3'],
		'the newest message still stands for its conversation',
	)
	assert.equal(openingOf(messages, reply), opening)
	assert.equal(openingOf(messages, other), other)
	assert.equal(openingOf(messages, opening), opening)
})

test('without the opener loaded the earliest message of the thread names it', () => {
	const second = { ...reply, id: 'm4', receivedAt: '2026-12-26T10:00:00Z' }
	assert.equal(openingOf([second, reply], second), reply)
	assert.equal(openingOf([reply], reply), reply)
	assert.equal(openingOf(null, reply), reply)
	assert.equal(openingOf([opening], null), null)
})

// Scenario: without-the-option-the-newest-message-names-the-row
test('the page names the row after the opener only for threadTitle true', () => {
	const page = read('../src/site/pages/inbox/InboxPage.vue')
	assert.match(
		page,
		/this\.splitConfig\?\.threadTitle === true\s*\?\s*openingOf\(this\.messages, message\)/,
	)
	assert.match(page, /\{\{ titleOf\(message\)/)
	assert.match(
		page,
		/listPreview\(this\.shownBody\(this\.headMessageOf\(message\)\)\)/,
	)
	const site = JSON.parse(read('../lib/Settings/sites/mijn-conduction.json'))
	assert.equal(JSON.stringify(site).includes('"threadTitle":true'), true)
})
