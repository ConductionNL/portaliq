#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// embed-drafts.spec.mjs: "Save and continue later" in the embed frame
// (intake-conditional-questions-and-drafts REQ-ICQ-005, T07). The frame reads
// no session, so a save is anonymous and answers a code once; the code brings
// the answers back for the fields the form still has; a form that keeps no
// drafts offers neither.
//
// Usage:
//   node --test tests/embed-drafts.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import drafts from '../src/embed/draftStrings.js'
import { draftConnectionOf, readEmbedConfig } from '../src/embed/frame.js'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

/**
 * Browser storage for the packages the embed form loads.
 *
 * @return {object} The storage.
 */
function memory() {
	const items = new Map()
	return {
		getItem: (key) => (items.has(key) ? items.get(key) : null),
		setItem: (key, value) => items.set(key, String(value)),
		removeItem: (key) => items.delete(key),
		clear: () => items.clear(),
		key: (index) => [...items.keys()][index] ?? null,
		get length() {
			return items.size
		},
	}
}
globalThis.window ??= { localStorage: memory(), sessionStorage: memory(), OC: {} }

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const DRAFTS = '/index.php/apps/portaliq/portal/api/intake/drafts'

test('the template hands the frame the draft route', () => {
	const template = readFileSync(join(ROOT, 'templates', 'embed.php'), 'utf8')
	assert.match(template, /'draftsUrl' => \$url->linkToRoute\('portaliq\.portalIntakeDraft\.save'\)/)

	const doc = { getElementById: () => ({ textContent: JSON.stringify({ payload: { route: 'a' }, submitUrl: '/s', draftsUrl: DRAFTS }) }) }
	assert.equal(readEmbedConfig(doc).draftsUrl, DRAFTS)
})

test('only a form that keeps drafts gets a draft connection, anonymous, portal from the host', () => {
	assert.deepEqual(draftConnectionOf({ settings: { savesDrafts: true } }, DRAFTS), {
		base: '/index.php/apps/portaliq/portal/api',
		portal: '',
		token: '',
	})
	assert.equal(draftConnectionOf({ settings: {} }, DRAFTS), null)
	assert.equal(draftConnectionOf({ settings: { savesDrafts: 'yes' } }, DRAFTS), null)
	assert.equal(draftConnectionOf({ settings: { savesDrafts: true } }, ''), null)
	assert.equal(draftConnectionOf({ settings: { savesDrafts: true } }, '/elsewhere'), null)
})

test('a frame whose form keeps drafts loads the draft block lazily; one that keeps none loads nothing', async () => {
	const form = await loadSfc('src/embed/EmbedForm.vue')
	const keepsNone = { draftConnection: null, draftBlock: null }

	await form.mounted.call(keepsNone)

	assert.equal(keepsNone.draftBlock, null)
	const source = readFileSync(join(ROOT, 'src', 'embed', 'EmbedForm.vue'), 'utf8')
	assert.match(source, /if \(this\.draftConnection\) \{\s+this\.draftBlock = markRaw\(\(await import\('\.\/EmbedDraft\.vue'\)\)\.default\)/)
	assert.doesNotMatch(source, /^import EmbedDraft/m, 'the draft block is not in the frame\'s entry')
})

test('the draft block offers the code entry above the form and the save button under it', async () => {
	const conn = { base: '/api', portal: '', token: '' }
	const resume = await renderSfc('src/embed/EmbedDraft.vue', { mode: 'resume', conn, route: 'melding', locale: 'nl' })
	const save = await renderSfc('src/embed/EmbedDraft.vue', { conn, route: 'melding', locale: 'en' })

	assert.match(resume, /Heeft u eerder antwoorden opgeslagen\? Vul uw code in\./)
	assert.match(resume, /data-testid="embed-draft-code-input"/)
	assert.doesNotMatch(resume, /embed-draft-save"/)
	assert.match(save, /data-testid="embed-draft-save"[^>]*>\s*Save and continue later/)
	assert.doesNotMatch(save, /embed-draft-code-value/, 'no code before a save')
})

test('every word of the draft block exists in Dutch and English, without em-dashes', () => {
	const source = readFileSync(join(ROOT, 'src', 'embed', 'EmbedDraft.vue'), 'utf8')
	const keys = [...source.matchAll(/\bt\(\s*'([^']+)'/g)].map((match) => match[1])
	assert.ok(keys.length >= 9)
	for (const locale of ['nl', 'en']) {
		for (const key of keys) {
			assert.ok(drafts[locale][key], `${locale} has "${key}"`)
			assert.doesNotMatch(drafts[locale][key], /\u2014/)
		}
	}
})

test('a save answers the code once, with the kept-until day in the frame\'s language', async () => {
	const draft = await loadSfc('src/embed/EmbedDraft.vue')
	const calls = []
	const fetchImpl = async (url, init) => {
		calls.push({ url, body: JSON.parse(init.body) })
		return { status: 200, json: async () => ({ saved: true, savedAt: '2026-11-29T10:00:00+00:00', keptUntil: '2026-12-29', code: 'K7Q2' }) }
	}
	const vm = { ...draft.data.call({ initialCode: '' }), conn: { base: '/api', portal: '', token: '', fetchImpl }, route: 'melding', values: { title: 'Tegel' }, locale: 'en' }
	vm.t = draft.computed.t.call(vm)
	vm.save = draft.methods.save.bind(vm)

	await vm.save()

	assert.equal(vm.code, 'K7Q2')
	assert.deepEqual(calls[0], { url: '/api/intake/drafts', body: { route: 'melding', answers: { title: 'Tegel' }, code: '' } })
	assert.equal(draft.computed.savedText.call(vm), 'Keep this code to continue. We keep your answers until 29 December 2026.')
	vm.locale = 'nl'
	vm.t = draft.computed.t.call(vm)
	assert.equal(draft.computed.savedText.call(vm), 'Bewaar deze code om verder te gaan. We bewaren uw antwoorden tot 29 december 2026.')
})

test('a wrong code says so, and a right one brings the answers back for the fields the form still has', async () => {
	const draft = await loadSfc('src/embed/EmbedDraft.vue')
	const form = await loadSfc('src/embed/EmbedForm.vue')
	const answering = (status, body) => async () => ({ status, json: async () => body })
	const emitted = []
	const vm = { ...draft.data.call({ initialCode: '' }), route: 'melding', locale: 'nl', $emit: (name, payload) => emitted.push([name, payload]) }
	vm.t = draft.computed.t.call(vm)
	vm.resume = draft.methods.resume.bind(vm)

	vm.conn = { base: '/api', fetchImpl: answering(404, { error: 'draft_not_found' }) }
	vm.typed = 'nope'
	await vm.resume()
	assert.equal(vm.notFound, true)
	assert.deepEqual(emitted, [])

	vm.conn = { base: '/api', fetchImpl: answering(200, { draft: { answers: { title: 'Tegel', gone: 'x' }, savedAt: 's', keptUntil: null } }) }
	vm.typed = ' K7Q2 '
	await vm.resume()
	assert.deepEqual(emitted, [['restore', { answers: { title: 'Tegel', gone: 'x' }, code: 'K7Q2' }]])

	const formVm = { fields: [{ name: 'title' }, { name: 'kind' }], answers: { kind: 'stoep' }, draftCode: '' }
	form.methods.onDraftRestore.call(formVm, emitted[0][1])
	assert.deepEqual(formVm.answers, { kind: 'stoep', title: 'Tegel' })
	assert.equal(formVm.draftCode, 'K7Q2', 'a later save updates the same run')
})
