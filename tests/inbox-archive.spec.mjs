/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A resident archives a message (board conduction/PtMessages "Archiveer",
 * "Gearchiveerd"): the archived tab lists it, every other tab leaves it out,
 * and the open message says how to take it back.
 */

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	archiveCall,
	messagesOnTab,
	splitTabs,
	withArchived,
} from '../src/site/pages/inbox/inbox.js'

const messages = [
	{ id: 'a', subject: 'Plan voor de upgrade naar Nextcloud 32', read: false },
	{ id: 'b', subject: 'Kwartaalgesprek Q1 2027', read: true, archived: true },
	{ id: 'c', subject: 'Welkom bij SLA Plus', read: false, archived: true },
]

test('an archived message shows on the archived tab only', () => {
	assert.deepEqual(
		messagesOnTab(messages, 'archived').map((m) => m.id),
		['b', 'c'],
	)
	assert.deepEqual(
		messagesOnTab(messages, 'all').map((m) => m.id),
		['a'],
	)
	assert.deepEqual(
		messagesOnTab(messages, 'unread').map((m) => m.id),
		['a'],
	)
})

test('a portal that names the archived tab gets it with its count', () => {
	const tabs = splitTabs(messages, { tabs: ['all', 'unread', 'archived'] })
	assert.deepEqual(
		tabs.map((tab) => [tab.key, tab.count]),
		[
			['all', 1],
			['unread', 1],
			['archived', 2],
		],
	)
})

test('without the archived tab named, nothing changes for a message never archived', () => {
	const plain = [
		{ id: 'x', read: false },
		{ id: 'y', read: true },
	]
	assert.deepEqual(
		splitTabs(plain).map((tab) => [tab.key, tab.count]),
		[
			['all', 2],
			['unread', 1],
			['files', 0],
		],
	)
})

test('archiving and taking back changes only that message', () => {
	const archived = withArchived(messages, { id: 'a', archived: true })
	assert.equal(archived[0].archived, true)
	assert.equal(archived[1], messages[1])
	assert.equal(
		withArchived(archived, { id: 'a', archived: false })[0].archived,
		false,
	)
})

test('the open message offers Archiveer only for a row its server marks archivable', () => {
	const page = readFileSync(
		new URL('../src/site/pages/inbox/InboxPage.vue', import.meta.url),
		'utf8',
	)
	assert.match(page, /v-if="chosen\._source\?\.archivable === true"/)
	assert.match(page, /data-testid="inbox-split-archive"/)
	const strings = readFileSync(
		new URL('../src/site/pages/inbox/strings.js', import.meta.url),
		'utf8',
	)
	assert.match(strings, /Archive: 'Archiveer'/)
	assert.match(strings, /Archived: 'Gearchiveerd'/)
})

test('the archive call is PUT to archive and DELETE to take back, none without an address', () => {
	const row = {
		id: 'p1',
		_source: {
			register: 'pipelinq',
			schema: 'ticket',
			collection: 'myMessages',
		},
	}
	assert.deepEqual(archiveCall(row, true), {
		method: 'PUT',
		path: '/inbox/pipelinq/ticket/p1/archive?collection=myMessages',
	})
	assert.equal(archiveCall(row, false).method, 'DELETE')
	assert.equal(archiveCall({ id: 'x' }, true), null)
})
