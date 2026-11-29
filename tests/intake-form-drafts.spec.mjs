#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// intake-form-drafts.spec.mjs: "Save and continue later" on a bound form
// (intake-conditional-questions-and-drafts REQ-ICQ-005, T07). The save posts
// the answers and answers the code once; a signed-in resident reads only
// their own draft; a resume by code answers null for every miss; the words
// name the kept-until day.
//
// Usage:
//   node --test tests/intake-form-drafts.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { dayInWords, ownFormDraft, restoredValues, resumeFormDraft, saveFormDraft } from '../src/shared/formDrafts.js'
import { DRAFT_WORDS, DRAFT_WORDS_EN, draftWordsFor, savedSentence, unsentSentence } from '../src/shared/forms/draftWords.js'
import { renderSfc } from './support/render-sfc.mjs'

/**
 * A fetch that records its calls and answers one status and body.
 *
 * @param {number} status The status.
 * @param {object} body The body.
 * @return {{fetchImpl: Function, calls: Array<{url: string, init: object}>}} The fetch and its calls.
 */
function answering(status, body) {
	const calls = []
	const fetchImpl = async (url, init = {}) => {
		calls.push({ url, init })
		return { status, ok: status < 300, json: async () => body }
	}
	return { fetchImpl, calls }
}

test('a save posts the route, the answers and the portal, and answers the code once', async () => {
	const { fetchImpl, calls } = answering(200, { saved: true, savedAt: '2026-11-29T10:00:00+00:00', keptUntil: '2026-12-29', code: 'abc' })
	const conn = { base: '/index.php/apps/portaliq/portal/api', portal: 'zuid', token: '', fetchImpl }

	const outcome = await saveFormDraft(conn, { route: 'melding', answers: { title: 'Tegel' } })

	assert.deepEqual(outcome, { ok: true, status: 200, savedAt: '2026-11-29T10:00:00+00:00', keptUntil: '2026-12-29', code: 'abc' })
	assert.equal(calls[0].url, '/index.php/apps/portaliq/portal/api/intake/drafts')
	assert.equal(calls[0].init.method, 'POST')
	assert.deepEqual(JSON.parse(calls[0].init.body), { route: 'melding', answers: { title: 'Tegel' }, code: '', portal: 'zuid' })
	assert.equal(calls[0].init.headers.Authorization, undefined, 'an anonymous save sends no bearer')
})

test('a refused or failed save is not ok', async () => {
	assert.deepEqual(await saveFormDraft({ base: '', fetchImpl: answering(409, { error: 'drafts_not_offered' }).fetchImpl }, { route: 'x', answers: {} }), { ok: false, status: 409 })
	const throwing = { base: '', fetchImpl: async () => { throw new Error('offline') } }
	assert.deepEqual(await saveFormDraft(throwing, { route: 'x', answers: {} }), { ok: false, status: 0 })
})

test('a signed-in resident reads their own draft with the bearer; without a session nothing is asked', async () => {
	const { fetchImpl, calls } = answering(200, { draft: { answers: { title: 'Mine' }, savedAt: '2026-11-28T08:00:00+00:00', keptUntil: '2026-12-28' } })

	const draft = await ownFormDraft({ base: '/api', portal: 'zuid', token: 't0k', fetchImpl }, 'melding')
	const none = await ownFormDraft({ base: '/api', portal: 'zuid', token: '', fetchImpl }, 'melding')

	assert.deepEqual(draft, { answers: { title: 'Mine' }, savedAt: '2026-11-28T08:00:00+00:00', keptUntil: '2026-12-28' })
	assert.equal(calls.length, 1)
	assert.equal(calls[0].url, '/api/intake/drafts?route=melding&portal=zuid')
	assert.equal(calls[0].init.headers.Authorization, 'Bearer t0k')
	assert.equal(none, null)
})

test('a resume by code answers the draft, and null for a miss or an empty code', async () => {
	const found = answering(200, { draft: { answers: { title: 'A' }, savedAt: 'x', keptUntil: null } })
	const missing = answering(404, { error: 'draft_not_found', message: 'We could not find answers for this code.' })

	assert.deepEqual((await resumeFormDraft({ base: '', fetchImpl: found.fetchImpl }, { route: 'melding', code: ' abc ' })).answers, { title: 'A' })
	assert.deepEqual(JSON.parse(found.calls[0].init.body), { route: 'melding', code: 'abc' })
	assert.equal(await resumeFormDraft({ base: '', fetchImpl: missing.fetchImpl }, { route: 'melding', code: 'nope' }), null)
	assert.equal(await resumeFormDraft({ base: '', fetchImpl: missing.fetchImpl }, { route: 'melding', code: '  ' }), null)
	assert.equal(missing.calls.length, 1, 'an empty code asks nothing')
})

test('restored answers fill only the fields the form still has', () => {
	assert.deepEqual(restoredValues({ title: '', kind: 'x' }, { title: 'Tegel', gone: 'y' }), { title: 'Tegel', kind: 'x' })
})

test('the words name the kept-until day, or say nothing of a day when the destination keeps drafts', () => {
	assert.equal(dayInWords('2026-12-29'), '29 december 2026')
	assert.equal(dayInWords('2026-11-28T08:00:00+00:00'), '28 november 2026')
	assert.equal(
		savedSentence({ keptUntil: '2026-12-29' }, true),
		'We hebben uw antwoorden opgeslagen. Open dit formulier opnieuw om verder te gaan. We bewaren ze tot 29 december 2026.',
	)
	assert.equal(savedSentence({ keptUntil: '2026-12-29' }, false), 'Bewaar deze code om verder te gaan. We bewaren uw antwoorden tot 29 december 2026.')
	assert.equal(savedSentence({ keptUntil: null }, false), 'Bewaar deze code om verder te gaan.')
	assert.equal(unsentSentence({ savedAt: '2026-11-28T08:00:00+00:00' }), 'U heeft nog niet verstuurde antwoorden van 28 november 2026. Ga verder of begin opnieuw.')
	assert.equal(DRAFT_WORDS.codeNotFound, 'We konden geen antwoorden vinden bij deze code.')
})

test('the save button reads "Opslaan en later verdergaan" and shows no code before a save', async () => {
	const html = await renderSfc('src/shared/forms/DraftSave.vue', { conn: { base: '' }, route: 'melding', values: {} })
	assert.match(html, /data-testid="intake-draft-save-button"[^>]*>\s*Opslaan en later verdergaan/)
	assert.doesNotMatch(html, /intake-draft-code-value/)
	assert.match(html, /role="status"/)
})

test('a signed-in resident with unsent answers is asked to continue or start again', async () => {
	const html = await renderSfc('src/shared/forms/DraftResume.vue', {
		conn: { base: '' },
		route: 'melding',
		signedIn: true,
		initialDraft: { answers: { title: 'Mine' }, savedAt: '2026-11-28T08:00:00+00:00', keptUntil: '2026-12-28' },
	})
	assert.match(html, /U heeft nog niet verstuurde antwoorden van 28 november 2026\. Ga verder of begin opnieuw\./)
	assert.match(html, /Verdergaan/)
	assert.match(html, /Opnieuw beginnen/)
	assert.doesNotMatch(html, /intake-draft-code-entry/)
})

test('an anonymous visitor may enter the code they kept', async () => {
	const html = await renderSfc('src/shared/forms/DraftResume.vue', { conn: { base: '' }, route: 'melding', signedIn: false })
	assert.match(html, /Heeft u eerder antwoorden opgeslagen\? Vul uw code in\./)
	assert.match(html, /data-testid="intake-draft-code-input"/)
	assert.doesNotMatch(html, /intake-draft-code-not-found/)
})

test('the English words are the design\'s, with English dates (the embed frame)', () => {
	assert.equal(draftWordsFor('en-GB'), DRAFT_WORDS_EN)
	assert.equal(draftWordsFor('nl'), DRAFT_WORDS)
	assert.equal(draftWordsFor('de'), DRAFT_WORDS)
	assert.equal(dayInWords('2026-12-29', 'en'), '29 December 2026')
	assert.equal(
		savedSentence({ keptUntil: '2026-12-29' }, false, DRAFT_WORDS_EN),
		'Keep this code to continue. We keep your answers until 29 December 2026.',
	)
	assert.equal(
		savedSentence({ keptUntil: '2026-12-29' }, true, DRAFT_WORDS_EN),
		'We saved your answers. Open this form again to continue. We keep them until 29 December 2026.',
	)
	assert.equal(
		unsentSentence({ savedAt: '2026-11-28T08:00:00+00:00' }, DRAFT_WORDS_EN),
		'You have unsent answers from 28 November 2026. Continue or start again.',
	)
	assert.equal(DRAFT_WORDS_EN.codeNotFound, 'We could not find answers for this code.')
	for (const words of [DRAFT_WORDS, DRAFT_WORDS_EN]) {
		assert.deepEqual(Object.keys(words).sort(), Object.keys(DRAFT_WORDS).sort())
		for (const value of Object.values(words)) {
			assert.doesNotMatch(value, /—/)
		}
	}
})
