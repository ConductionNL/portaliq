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
import { DRAFT_WORDS, savedSentence, unsentSentence } from '../src/site/components/forms/draftWords.js'
import { dayInWords, ownFormDraft, restoredValues, resumeFormDraft, saveFormDraft } from '../src/site/lib/formDrafts.js'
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
	const html = await renderSfc('src/site/components/forms/DraftSave.vue', { conn: { base: '' }, route: 'melding', values: {} })
	assert.match(html, /data-testid="intake-draft-save-button"[^>]*>\s*Opslaan en later verdergaan/)
	assert.doesNotMatch(html, /intake-draft-code-value/)
	assert.match(html, /role="status"/)
})

test('a signed-in resident with unsent answers is asked to continue or start again', async () => {
	const html = await renderSfc('src/site/components/forms/DraftResume.vue', {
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
	const html = await renderSfc('src/site/components/forms/DraftResume.vue', { conn: { base: '' }, route: 'melding', signedIn: false })
	assert.match(html, /Heeft u eerder antwoorden opgeslagen\? Vul uw code in\./)
	assert.match(html, /data-testid="intake-draft-code-input"/)
	assert.doesNotMatch(html, /intake-draft-code-not-found/)
})

/**
 * The intake block's methods, bound to a stand-in with a step flow
 * (site-multi-step-forms T8b, REQ-SMF-012).
 *
 * @param {object} state The data the stand-in starts with.
 * @return {Promise<object>} The stand-in.
 */
async function blockWithSteps(state) {
	globalThis.window ??= {
		location: { hash: '', pathname: '/', search: '' },
		localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
		sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
		history: { replaceState() {} },
	}
	globalThis.document ??= { getElementById: () => null, querySelector: () => null, documentElement: { dataset: {}, lang: 'nl' } }
	const { loadSfc } = await import('./support/render-sfc.mjs')
	const block = await loadSfc('src/site/components/IntakeFormBlock.vue')
	const vm = {
		fields: [
			{ name: 'a', required: true },
			{ name: 'b', required: true },
			{ name: 'c', required: true },
		],
		values: { a: '', b: '', c: '' },
		errors: { a: 'old' },
		verifiedEmails: {},
		draftCode: '',
		stepIndex: 0,
		backToReview: true,
		hasSteps: true,
		flow: [
			{ id: 's1', fields: ['a'] },
			{ id: 's2', fields: ['b'] },
			{ id: 's3', fields: ['c'] },
			{ id: 'review', fields: [], review: true },
		],
		$refs: {},
		$nextTick: (callback) => callback(),
		...state,
	}
	const { default: stepFlow } = await import('../src/site/components/forms/stepFlow.js')
	for (const [name, method] of Object.entries({ ...stepFlow.methods, ...block.methods })) {
		vm[name] = method.bind(vm)
	}
	return vm
}

test('a resumed draft opens on the first step with a missing required answer (REQ-SMF-012)', async () => {
	const vm = await blockWithSteps({})

	vm.onDraftRestore({ answers: { a: 'een', b: 'twee' }, code: 'abc' })

	assert.equal(vm.stepIndex, 2, 'steps 1 and 2 are complete, step 3 opens')
	assert.deepEqual(vm.errors, {}, 'the resumed step shows no errors yet')
	assert.equal(vm.backToReview, false)
	assert.equal(vm.draftCode, 'abc')
})

test('a resumed draft with every answer opens on the review', async () => {
	const vm = await blockWithSteps({})

	vm.onDraftRestore({ answers: { a: 'een', b: 'twee', c: 'drie' }, code: '' })

	assert.equal(vm.stepIndex, 3)
})

test('a resumed draft of a one-page form only fills the answers', async () => {
	const vm = await blockWithSteps({ hasSteps: false, flow: [] })

	vm.onDraftRestore({ answers: { a: 'een' }, code: '' })

	assert.equal(vm.values.a, 'een')
	assert.equal(vm.stepIndex, 0)
	assert.deepEqual(vm.errors, { a: 'old' })
})
