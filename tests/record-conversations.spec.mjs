#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// record-conversations.spec.mjs: the staff conversations page (board
// portaliq/PtRecordConversations) as the plain functions it draws from: the
// list newest first, its filters and their counts, the record choice, the
// search, the row words, and the opened thread's day separators, new marker
// and read line. Also the menu counter and the staff door's calls.
//
// Usage:
//   node --test tests/record-conversations.spec.mjs
//
// @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { staffMessaging } from '../src/shared/portalApi.js'
import {
	emptyWords,
	filterButtons,
	initialsOf,
	listedThreads,
	listFooter,
	momentLabel,
	notFoundWords,
	pageSummary,
	previewOf,
	recordChoices,
	threadByline,
	threadItems,
	threadRow,
	threadSubject,
	unreadThreadCount,
	whenLabel,
} from '../src/views/conversations/conversations.js'
import {
	bindConversationsCounter,
	conversationsCounter,
	setConversationsCounter,
} from '../src/views/conversations/conversationsCounter.js'

/**
 * The English words with their values put in.
 *
 * @param {string} key The words.
 * @param {object} [vars] The values.
 * @return {string}
 */
function tr(key, vars = {}) {
	return Object.entries(vars).reduce((text, [name, value]) => text.split(`{${name}}`).join(String(value)), key)
}

/** Wednesday 2 December 2026, 09:00 in Amsterdam. */
const CLOCK = { now: new Date('2026-12-02T08:00:00Z'), locale: 'en', timeZone: 'Europe/Amsterdam' }

/**
 * One thread as the staff endpoint answers it.
 *
 * @param {string} id The id.
 * @param {object} fields Its fields.
 * @return {object}
 */
function thread(id, fields) {
	return { id, kind: 'direct', recordRef: '', recordLabel: '', title: '', residentName: '', recordUrl: '', ...fields }
}

/** Meester Daan's threads, as the board draws them. */
const THREADS = [
	thread('t-sem', {
		residentName: 'Priya Bakker',
		recordRef: 'e-sem',
		recordLabel: 'Sem Bakker, Groep 7',
		title: 'Oudergesprek verzetten',
		summary: { unread: 0, lastBody: 'Dat kan, dinsdag 15:30 staat voor u klaar.', lastSentAt: '2026-12-01T13:00:00Z', lastFromMe: true },
	}),
	thread('t-vera', {
		residentName: 'Fatima El-Amrani',
		recordRef: 'e-vera',
		recordLabel: 'Vera El-Amrani, Groep 7',
		title: 'Vera komt dinsdag later',
		recordUrl: '/apps/learniq/#/enrolments/e-vera',
		createdAt: '2026-11-30T13:05:00Z',
		summary: { unread: 2, lastBody: 'En alvast bedankt voor het snelle antwoord van maandag.', lastSentAt: '2026-12-02T07:12:00Z', lastFromMe: false },
	}),
	thread('t-lotte-1', {
		residentName: 'Mark de Vries',
		recordRef: 'e-lotte',
		recordLabel: 'Lotte de Vries, Groep 7',
		title: 'Lotte haar bril',
		summary: { unread: 1, lastBody: 'Ligt hij misschien in de klas?', lastSentAt: '2026-12-01T18:00:00Z', lastFromMe: false },
	}),
	thread('t-lotte-2', {
		residentName: 'Mark de Vries',
		recordRef: 'e-lotte',
		recordLabel: 'Lotte de Vries, Groep 7',
		title: 'Schoolreisje: Lotte wordt wagenziek',
		summary: { unread: 0, lastBody: 'Goed om te weten, we zetten haar voorin.', lastSentAt: '2026-11-26T10:00:00Z', lastFromMe: true },
	}),
	thread('t-noor', {
		residentName: '',
		recordRef: 'e-noor',
		recordLabel: 'Noor Yilmaz, Groep 7',
		title: '',
		summary: { unread: 0, lastBody: 'Wanneer is de rekentoets?', lastSentAt: '2026-11-28T09:00:00Z', lastFromMe: false },
	}),
]

test('the list is newest first and every filter counts within the record choice and the search', () => {
	assert.deepEqual(listedThreads(THREADS).map((t) => t.id), ['t-vera', 't-lotte-1', 't-sem', 't-noor', 't-lotte-2'])
	assert.deepEqual(
		filterButtons(THREADS, {}, tr).map((b) => [b.label, b.count, b.pressed]),
		[['All', 5, true], ['Unread', 2, false], ['Waiting for your reply', 3, false]],
	)
	assert.deepEqual(listedThreads(THREADS, { filter: 'unread' }).map((t) => t.id), ['t-vera', 't-lotte-1'])
	assert.deepEqual(listedThreads(THREADS, { filter: 'waiting' }).map((t) => t.id), ['t-vera', 't-lotte-1', 't-noor'])
	assert.deepEqual(
		filterButtons(THREADS, { record: 'e-lotte', filter: 'unread' }, tr).map((b) => [b.key, b.count, b.pressed]),
		[['all', 2, false], ['unread', 1, true], ['waiting', 1, false]],
		'the counts follow the record choice',
	)
})

test('choosing one record lists only its threads', () => {
	assert.deepEqual(listedThreads(THREADS, { record: 'e-vera' }).map((t) => t.id), ['t-vera'])
	assert.deepEqual(listedThreads(THREADS, { record: 'e-lotte' }).map((t) => t.id), ['t-lotte-1', 't-lotte-2'])
})

test('the record choice names every record once with its number of threads', () => {
	assert.deepEqual(recordChoices(THREADS, tr), [
		{ key: '', label: 'All records (4)' },
		{ key: 'e-vera', label: 'Vera El-Amrani, Groep 7 (1)' },
		{ key: 'e-lotte', label: 'Lotte de Vries, Groep 7 (2)' },
		{ key: 'e-sem', label: 'Sem Bakker, Groep 7 (1)' },
		{ key: 'e-noor', label: 'Noor Yilmaz, Groep 7 (1)' },
	])
	assert.deepEqual(recordChoices([thread('g', { kind: 'group' })], tr), [{ key: '', label: 'All records (0)' }], 'a group thread names no record')
})

test('the search looks in the name, the record and the subject', () => {
	assert.deepEqual(listedThreads(THREADS, { query: 'fatima' }).map((t) => t.id), ['t-vera'])
	assert.deepEqual(listedThreads(THREADS, { query: 'yilmaz' }).map((t) => t.id), ['t-noor'])
	assert.deepEqual(listedThreads(THREADS, { query: 'BRIL lotte' }).map((t) => t.id), ['t-lotte-1'])
	assert.deepEqual(listedThreads(THREADS, { query: 'dinsdag 15:30' }), [], 'the preview is not searched')
})

test('a row says who, when, about what, the subject and the start of the newest message', () => {
	assert.deepEqual(threadRow(THREADS[1], tr, CLOCK), {
		id: 't-vera',
		name: 'Fatima El-Amrani',
		initials: 'FE',
		when: 'today 08:12',
		record: 'about Vera El-Amrani, Groep 7',
		subject: 'Vera komt dinsdag later',
		preview: 'En alvast bedankt voor het snelle antwoord van maandag.',
		unread: 2,
		unreadLabel: '2 unread',
	})
	const sem = threadRow(THREADS[0], tr, CLOCK)
	assert.equal(sem.when, 'yesterday')
	assert.equal(sem.preview, 'You: Dat kan, dinsdag 15:30 staat voor u klaar.', 'his own newest message reads "You:"')
	const noor = threadRow(THREADS[4], tr, CLOCK)
	assert.equal(noor.name, 'Noor Yilmaz, Groep 7', 'without the resident\'s name the record names the row')
	assert.equal(noor.when, 'Nov 28')
	assert.equal(whenLabel('2026-11-28T09:00:00Z', tr, { ...CLOCK, locale: 'nl' }), '28 nov', 'no dot after a short Dutch month')
})

test('the subject is the title, else the start of the first message', () => {
	assert.equal(threadSubject(THREADS[1]), 'Vera komt dinsdag later')
	const messages = [
		{ senderRef: 'ayse', body: 'Tweede bericht', sentAt: '2026-11-28T10:00:00Z' },
		{ senderRef: 'ayse', body: 'Wanneer is   de rekentoets van Noor?\nZe is er die week niet.', sentAt: '2026-11-28T09:00:00Z' },
	]
	assert.equal(threadSubject(THREADS[4], messages), 'Wanneer is de rekentoets van Noor? Ze is er die week niet.')
	assert.equal(threadSubject(thread('x', {}), [{ body: 'x'.repeat(80) }]).length, 60)
	assert.equal(previewOf(null, tr), '')
})

test('the page and the list say how many in words, and the empty page says no resident has written yet', () => {
	assert.equal(
		pageSummary(THREADS, tr),
		'3 unread in 5 conversations · residents write to you about one of their records, you reply here',
	)
	assert.equal(listFooter(2, 5, tr), '2 of 5 conversations · newest first · a conversation always starts with a resident')
	assert.match(emptyWords(tr).text, /No resident has written to you yet/)
	assert.equal(notFoundWords(tr), 'This conversation was not found')
	assert.equal(unreadThreadCount(THREADS), 2)
	assert.equal(initialsOf('  '), '')
})

/** Vera's thread as Meester Daan opens it: two messages after his reply he has not read. */
const VERA = [
	{ id: 'm3', senderRef: 'fatima', body: 'Ik breng haar zelf.', sentAt: '2026-12-02T07:10:00Z', readBy: ['fatima'] },
	{ id: 'm1', senderRef: 'fatima', body: 'Vera komt dinsdag later.', sentAt: '2026-11-30T13:05:00Z', readBy: ['fatima', 'daan'] },
	{ id: 'm2', senderRef: 'daan', body: 'Komt ze zelf?', sentAt: '2026-11-30T15:40:00Z', readBy: ['daan', 'fatima'], readAt: '2026-11-30T18:12:00Z' },
	{ id: 'm4', senderRef: 'fatima', body: 'En alvast bedankt.', sentAt: '2026-12-02T07:12:00Z', readBy: ['fatima'] },
]

test('the opened thread is oldest first with a day separator and the new marker before the first unread message', () => {
	const items = threadItems(VERA, 'daan', 'Fatima El-Amrani', tr, CLOCK)
	assert.deepEqual(
		items.map((item) => (item.type === 'message' ? item.key : `${item.type}:${item.label}`)),
		['day:Monday, November 30', 'm1', 'm2', 'new:New since your last visit', 'm3', 'm4'],
	)
	assert.deepEqual(
		items.filter((item) => item.type === 'message').map((item) => [item.mine, item.meta]),
		[
			[false, 'Fatima El-Amrani · Nov 30, 14:05'],
			[true, 'You · Nov 30, 16:40'],
			[false, 'Fatima El-Amrani · today, 08:10'],
			[false, 'Fatima El-Amrani · today, 08:12'],
		],
	)
	assert.equal(items[2].read, 'Read by Fatima El-Amrani on Nov 30, 19:12', 'his own message says when she read it')
	assert.equal(items[1].read, '', 'her messages carry no read line')
	assert.equal(items[1].initials, 'FE')
})

test('a thread read to the end has no new marker, and each day has its separator', () => {
	const read = VERA.map((message) => ({ ...message, readBy: ['fatima', 'daan'] }))
	const items = threadItems(read, 'daan', 'Fatima El-Amrani', tr, CLOCK)
	assert.deepEqual(items.filter((item) => item.type !== 'message').map((item) => item.label), ['Monday, November 30', 'Wednesday, December 2'])
	assert.equal(threadItems(VERA, 'daan', 'Fatima El-Amrani', tr, { ...CLOCK, locale: 'nl' })[0].label, 'maandag 30 november')
	assert.equal(momentLabel('not a date', tr, CLOCK), '')
})

test('the thread header names who, when it started and how many messages', () => {
	assert.equal(threadByline(THREADS[1], VERA, tr, CLOCK), 'Fatima El-Amrani · started on Nov 30, 2026 · 4 messages')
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
