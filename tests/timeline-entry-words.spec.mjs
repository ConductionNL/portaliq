#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// timeline-entry-words.spec.mjs: a portal's own words reach the entries an
// app writes on a record's timeline (board conduction/PtTicket Tijdlijn).
//
// Usage:
//   node --test tests/timeline-entry-words.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { inPageLanguage, withOwnEntryWords } from '../src/site/components/collections/timeline.js'
import { withPortalTexts } from '../src/site/lib/portalTexts.js'

const ENTRIES = [
	{
		id: 'e1',
		label: 'Wacht op je reactie',
		occurredAt: '2026-12-21T16:12:00+00:00',
	},
	{
		id: 'e2',
		message: 'Telefonisch gesproken',
		occurredAt: '2026-12-20T09:00:00+00:00',
	},
]

test('an entry whose text the portal words reads the portal words', () => {
	const t = withPortalTexts(
		(key) => key,
		{ nl: { 'Wacht op je reactie': 'Wacht op jouw antwoord' } },
		'nl',
	)
	const worded = withOwnEntryWords(ENTRIES, t.portalWords)
	assert.equal(worded[0].label, 'Wacht op jouw antwoord')
	assert.equal(worded[1].message, 'Telefonisch gesproken')
	assert.equal(
		ENTRIES[0].label,
		'Wacht op je reactie',
		'the given list is not changed',
	)
})

test('the page language picks the words', () => {
	const texts = {
		nl: { 'Wacht op je reactie': 'Wacht op jouw antwoord' },
		en: { 'Wacht op je reactie': 'Waiting for your answer' },
	}
	const t = withPortalTexts((key) => key, texts, 'en')
	assert.equal(
		withOwnEntryWords(ENTRIES, t.portalWords)[0].label,
		'Waiting for your answer',
	)
})

test('without own words the entries are returned as is', () => {
	assert.equal(withOwnEntryWords(ENTRIES, null), ENTRIES)
	assert.equal(withOwnEntryWords(ENTRIES, {}), ENTRIES)
	assert.deepEqual(withOwnEntryWords(null, { a: 'b' }), [])
	assert.equal(
		withOwnEntryWords(ENTRIES, (key) => key),
		ENTRIES,
	)
})

test('an empty own word keeps the app text', () => {
	assert.equal(
		withOwnEntryWords(ENTRIES, { 'Wacht op je reactie': '' })[0].label,
		'Wacht op je reactie',
	)
})

test("the collections page's translator carries the portal's words to its blocks", async () => {
	const { collectionsTranslator } =
		await import('../src/site/pages/collections/translate.js')
	const t = withPortalTexts(
		(key) => key,
		{ nl: { 'Wacht op je reactie': 'Wacht op jouw antwoord' } },
		'nl',
	)
	const tr = collectionsTranslator(t, 'nl')
	assert.equal(
		withOwnEntryWords(ENTRIES, tr.portalWords)[0].label,
		'Wacht op jouw antwoord',
	)
	assert.equal(collectionsTranslator((key) => key, 'nl').portalWords, undefined)
})

// The ticket timeline pipelinq sends: Dutch message, English in messages.en.
const TICKET = [
	{ id: 'status-0', occurredAt: '2026-12-09T11:20:00+00:00', message: 'Ontvangen', messages: { en: 'Received' } },
	{ id: 'assigned-0', occurredAt: '2026-12-09T11:34:00+00:00', message: 'Toegewezen aan Sam Pieters', messages: { en: 'Assigned to Sam Pieters' } },
	{ id: 'status-1', occurredAt: '2026-12-09T12:05:00+00:00', message: 'In behandeling' },
]

test('an entry reads the words its app sent for the page language', () => {
	const english = inPageLanguage(TICKET, 'en')
	assert.deepEqual(
		english.map((entry) => entry.message),
		['Received', 'Assigned to Sam Pieters', 'In behandeling'],
	)
	assert.equal(TICKET[0].message, 'Ontvangen', 'the list it was given is not changed')
	assert.equal(inPageLanguage(TICKET, 'en-GB')[1].message, 'Assigned to Sam Pieters', 'a regional language reads its base')
})

test('in Dutch, or without words for the language, an entry reads as before', () => {
	assert.deepEqual(
		inPageLanguage(TICKET, 'nl').map((entry) => entry.message),
		['Ontvangen', 'Toegewezen aan Sam Pieters', 'In behandeling'],
	)
	assert.equal(inPageLanguage([{ message: 'Ontvangen', messages: { en: '' } }], 'en')[0].message, 'Ontvangen')
	assert.deepEqual(inPageLanguage(null, 'en'), [])
})

test("the portal's own words still word an entry in the page language", () => {
	const worded = withOwnEntryWords(inPageLanguage(TICKET, 'en'), { Received: 'Ticket received' })
	assert.equal(worded[0].message, 'Ticket received')
})
