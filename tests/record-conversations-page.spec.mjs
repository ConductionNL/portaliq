#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// record-conversations-page.spec.mjs: the manifest declares the staff
// conversations page and its menu entry as the board
// portaliq/PtRecordConversations draws them: "Conversations" under the
// "My Zuiddrecht" caption, right after Accounts, with a counter, and the
// chat page over the staff messaging endpoints.
//
// Usage:
//   node --test tests/record-conversations-page.spec.mjs
//
// @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const root = new URL('../', import.meta.url)
const manifest = JSON.parse(readFileSync(new URL('src/manifest.json', root), 'utf8'))
const registry = readFileSync(new URL('src/registry.js', root), 'utf8')
const icons = readFileSync(new URL('src/icons.js', root), 'utf8')
const nl = JSON.parse(readFileSync(new URL('l10n/source/nl.json', root), 'utf8')).translations

test('the page is a chat page at /conversations over the staff chat endpoints', () => {
	const page = manifest.pages.find((p) => p.id === 'RecordConversations')
	assert.ok(page, 'the page is declared')
	assert.deepEqual(
		[page.type, page.route, page.title],
		['chat', '/conversations', 'Conversations'],
	)
	assert.equal(page.config.threadsEndpoint, '/apps/portaliq/api/staff/messages/chat/threads')
	assert.equal(page.config.messagesEndpoint, '/apps/portaliq/api/staff/messages/chat/threads/{thread}/messages')
	assert.equal(page.config.threadSearch, true)
	assert.deepEqual(page.config.threadFilters.map((filter) => filter.id), ['unread', 'waiting'])
	assert.equal(page.config.markAllReadEndpoint, '/apps/portaliq/api/staff/messages/chat/threads/read')
	assert.ok(page.config._note, 'the page says where its data comes from')
	assert.match(registry, /RecordConversationsView: \{\s*kind: 'page',\s*component: RecordConversationsView,/, 'the old view stays registered until the next change removes it')
})

test('the menu entry sits under "My Zuiddrecht" after Accounts, for every staff member, with a counter', () => {
	const ordered = [...manifest.menu].filter((item) => !item.section).sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
	const ids = ordered.map((item) => item.id)
	const entry = manifest.menu.find((item) => item.id === 'ConversationsMenu')
	assert.deepEqual(
		[entry.label, entry.icon, entry.route, entry.order, entry.count],
		['Conversations', 'ForumOutline', 'RecordConversations', 31, 0],
	)
	assert.equal(entry.visibleIf, undefined, 'every staff member may have conversations')
	assert.ok(ids.indexOf('CapMijn') < ids.indexOf('ConversationsMenu'))
	assert.equal(ids[ids.indexOf('ConversationsMenu') - 1], 'PortalAccounts')
	assert.equal(ids[ids.indexOf('ConversationsMenu') + 1], 'InvitationsMenu')
	assert.match(icons, /import ForumOutline from 'vue-material-design-icons\/ForumOutline.vue'/)
})

test('the page speaks Dutch with the board\'s words', () => {
	for (const [en, words] of Object.entries({
		Conversations: 'Gesprekken',
		'Mark all as read': 'Alles als gelezen markeren',
		'Waiting for your reply': 'Wacht op uw antwoord',
		'New since your last visit': 'Nieuw sinds uw laatste bezoek',
		'Your reply to {name}': 'Uw antwoord aan {name}',
		'Mark as read': 'Markeer als gelezen',
		Send: 'Versturen',
	})) {
		assert.equal(nl[en], words, en)
	}
})
