#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// record-conversations.spec.mjs: the staff conversations menu counter and the
// staff door's calls. The page itself is a manifest chat page.
//
// Usage:
//   node --test tests/record-conversations.spec.mjs
//
// @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { staffMessaging } from '../src/shared/portalApi.js'
import {
	bindConversationsCounter,
	conversationsCounter,
	setConversationsCounter,
	unreadThreadCount,
} from '../src/views/conversations/conversationsCounter.js'

/**
 * A thread as the staff endpoint answers it, with its unread count.
 *
 * @param {string} id The id.
 * @param {number} unread The unread messages.
 * @return {object}
 */
function thread(id, unread) {
	return { id, summary: { unread } }
}

const THREADS = [thread('a', 0), thread('b', 3), thread('c', 1), thread('d', 0)]

test('the unread thread count counts threads, not messages, and ignores a missing summary', () => {
	assert.equal(unreadThreadCount(THREADS), 2)
	assert.equal(unreadThreadCount([{ id: 'x' }, thread('y', -4)]), 0)
	assert.equal(unreadThreadCount(null), 0)
})

test('the menu counter counts the threads with unread messages', () => {
	const manifest = { menu: [{ id: 'PortalAccounts' }, { id: 'ConversationsMenu', label: 'Conversations', count: 0 }] }
	bindConversationsCounter(manifest)
	setConversationsCounter(THREADS)
	assert.equal(manifest.menu[1].count, 2)
	assert.equal(conversationsCounter(), 2)
	setConversationsCounter(THREADS.map((t) => ({ ...t, summary: { ...t.summary, unread: 0 } })))
	assert.equal(manifest.menu[1].count, 0)
	assert.deepEqual(JSON.parse(JSON.stringify(manifest.menu[1])), { id: 'ConversationsMenu', label: 'Conversations', count: 0 }, 'a copy sees a plain number')
})

test('the staff door calls the staff endpoints with the request token and never throws', async () => {
	const calls = []
	globalThis.fetch = async (url, init) => {
		calls.push([url, init])
		return { ok: false, status: 404, json: async () => ({ error: 'not_found' }) }
	}
	const session = { appRoot: '/index.php/apps/portaliq', requestToken: 'tok' }
	assert.deepEqual(await staffMessaging('POST', '/threads/t-1/messages', { body: 'Dat is goed' }, session), {
		ok: false,
		status: 404,
		data: { error: 'not_found' },
	})
	assert.equal(calls[0][0], '/index.php/apps/portaliq/api/staff/messages/threads/t-1/messages')
	assert.equal(calls[0][1].headers.requesttoken, 'tok')
	assert.equal(calls[0][1].body, JSON.stringify({ body: 'Dat is goed' }))
	globalThis.fetch = async () => {
		throw new Error('offline')
	}
	assert.deepEqual(await staffMessaging('GET', '/threads', null, session), { ok: false, status: 0, data: null })
})
