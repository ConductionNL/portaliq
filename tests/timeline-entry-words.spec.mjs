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
import { withOwnEntryWords } from '../src/site/components/collections/timeline.js'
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
