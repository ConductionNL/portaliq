#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// family-members.spec.mjs: the family block offers the partner and children
// the BRP holds, one card each with name, relation and birth year, and says so
// when the register cannot be asked (data-lookups-and-checks-in-forms REQ-DIF-004).
//
// Usage:
//   node --test tests/family-members.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { chosenNames, toggleRef } from '../src/site/components/forms/family.js'
import { fetchFamily, fetchFamilyAnswer, initialValues } from '../src/site/lib/intakeApi.js'
import { initialsOf } from '../src/site/lib/publicRecordsApi.js'
import { loadSfc, renderSfc } from './support/render-sfc.mjs'

const FAMILY = 'src/site/components/forms/FamilyMembers.vue'
const PEOPLE = [
	{ ref: 'partner-aaaaaaaaaaaaaaaaaaaa', name: 'Henk de Vries', relation: 'partner', birthYear: '1983' },
	{ ref: 'child-bbbbbbbbbbbbbbbbbbbb', name: 'Sanne de Vries', relation: 'child', birthYear: '2012' },
]

test('toggleRef adds, removes and never doubles a reference', () => {
	assert.deepEqual(toggleRef([], 'a'), ['a'])
	assert.deepEqual(toggleRef(['a', 'b'], 'a'), ['b'])
	assert.deepEqual(toggleRef(undefined, 'a'), ['a'])
	assert.equal(chosenNames(['child-bbbbbbbbbbbbbbbbbbbb', 'ghost'], PEOPLE), 'Sanne de Vries')
})

test('fetchFamily sends the bearer and turns every failure into null', async () => {
	let seen = null
	const ok = async (url, init) => {
		seen = { url, init }
		return { ok: true, json: async () => ({ members: PEOPLE }) }
	}
	assert.deepEqual(await fetchFamily({ base: '/api', token: 'tok', fetchImpl: ok }, true), PEOPLE)
	assert.match(seen.url, /\/api\/intake\/family\?sameAddressOnly=1$/)
	assert.equal(seen.init.headers.Authorization, 'Bearer tok')

	assert.equal(await fetchFamily({ base: '/api', token: 'tok', fetchImpl: async () => ({ ok: false }) }, true), null)
	assert.equal(await fetchFamily({ base: '/api', token: 'tok', fetchImpl: async () => { throw new Error('x') } }, true), null)
	assert.equal(await fetchFamily({ base: '/api', token: 'tok', fetchImpl: async () => ({ ok: true, json: async () => ({}) }) }, true), null)
})

test('a family field starts with nobody chosen', () => {
	assert.deepEqual(initialValues([{ name: 'mee', type: 'familyMembers' }], {}).mee, [])
})

test('site: one card per person with the relation and the birth year, and the fixed line', async () => {
	const html = await renderSfc(FAMILY, { initialPeople: PEOPLE, modelValue: ['child-bbbbbbbbbbbbbbbbbbbb'], locale: 'nl' })
	assert.match(html, /Henk de Vries/)
	assert.match(html, /Partner, geboren in 1983/)
	assert.match(html, /Kind, geboren in 2012/)
	assert.match(html, /data-testid="family-note"[^>]*>\s*Staat er iemand niet bij/)
	assert.match(html, /<input type="checkbox" checked data-testid="family-child-bbbbbbbbbbbbbbbbbbbb">/)
	assert.match(html, /<input type="checkbox" data-testid="family-partner-aaaaaaaaaaaaaaaaaaaa">/)
})

test('load shows the unavailable sentence and no cards when the register is down', async () => {
	const screen = await loadSfc(FAMILY)
	globalThis.window = {
		location: { hash: '', pathname: '/', search: '' },
		sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
		localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
		history: { replaceState() {} },
	}
	globalThis.fetch = async () => ({ ok: false })
	globalThis.window.fetch = globalThis.fetch
	const vm = { base: '/api', sameAddressOnly: true, people: [], address: '', state: 'loading' }
	await screen.methods.load.call(vm)
	assert.equal(vm.state, 'unavailable')
	assert.deepEqual(vm.people, [])
	assert.equal(vm.address, '')

	globalThis.window.fetch = async () => ({ ok: true, json: async () => ({ members: PEOPLE, address: 'Lindelaan 14' }) })
	await screen.methods.load.call(vm)
	assert.equal(vm.state, 'ready')
	assert.deepEqual(vm.people, PEOPLE)
	assert.equal(vm.address, 'Lindelaan 14')
})

test('toggling hands the new list to the form', async () => {
	const screen = await loadSfc(FAMILY)
	const emitted = []
	const vm = { chosen: ['a'], $emit: (...args) => emitted.push(args) }
	screen.methods.toggle.call(vm, 'b')
	assert.deepEqual(emitted, [['update:modelValue', ['a', 'b']]])
})

// data-lookups-and-checks-in-forms T08: FormFamilyMembers draws a framed
// panel naming the address, an initials avatar per card and the chosen card
// in the primary border.

test('the avatar takes the first name and the last word of the surname', () => {
	assert.equal(initialsOf('Henk de Vries'), 'HV')
	assert.equal(initialsOf('  noor  '), 'N')
	assert.equal(initialsOf(''), '')
	assert.equal(initialsOf(undefined), '')
})

test('fetchFamilyAnswer carries the address beside the people, and null on every failure', async () => {
	const answer = (body) => async () => ({ ok: true, json: async () => body })
	assert.deepEqual(
		await fetchFamilyAnswer({ base: '/api', token: 'tok', fetchImpl: answer({ members: PEOPLE, address: ' Lindelaan 14 ' }) }, true),
		{ members: PEOPLE, address: 'Lindelaan 14' },
	)
	assert.deepEqual(
		await fetchFamilyAnswer({ base: '/api', token: 'tok', fetchImpl: answer({ members: [] }) }, true),
		{ members: [], address: '' },
	)
	assert.equal(await fetchFamilyAnswer({ base: '/api', token: 'tok', fetchImpl: answer({ address: 'x' }) }, true), null)
	assert.equal(await fetchFamilyAnswer({ base: '/api', token: 'tok', fetchImpl: async () => ({ ok: false }) }, true), null)
})

test('site: the panel names the address, each card an avatar, the chosen card is marked', async () => {
	const html = await renderSfc(FAMILY, {
		initialPeople: PEOPLE,
		initialAddress: 'Lindelaan 14',
		modelValue: ['child-bbbbbbbbbbbbbbbbbbbb'],
		locale: 'nl',
	})
	assert.match(html, /class="pq-family__panel" data-testid="family-intro"/)
	assert.match(html, /<strong>Wij vonden deze personen op uw adres<\/strong>/)
	assert.match(html, /Ze staan op Lindelaan 14 ingeschreven in de Basisregistratie Personen\. Kies wie er met u meeverhuist\./)
	assert.match(html, /class="pq-family__avatar" aria-hidden="true">HV</)
	assert.match(html, /class="pq-family__avatar" aria-hidden="true">SV</)
	assert.match(html, /class="pq-family__card--chosen pq-family__card"><input type="checkbox" checked data-testid="family-child-/)
	assert.match(html, /class="pq-family__card"><input type="checkbox" data-testid="family-partner-/)
})

test('site: without an address the panel says "uw adres"; with nobody it says so and draws no cards', async () => {
	const here = await renderSfc(FAMILY, { initialPeople: PEOPLE, locale: 'nl' })
	assert.match(here, /Ze staan op uw adres ingeschreven in de Basisregistratie Personen/)

	const none = await renderSfc(FAMILY, { initialPeople: [], locale: 'nl' })
	assert.match(none, /Wij vonden geen partner of kinderen op uw adres in de Basisregistratie Personen/)
	assert.doesNotMatch(none, /pq-family__card/)
	assert.match(none, /data-testid="family-note"/)

	const all = await renderSfc(FAMILY, { initialPeople: PEOPLE, sameAddressOnly: false, locale: 'en' })
	assert.match(all, /<strong>We found these people<\/strong>/)
	assert.match(all, /The Personal Records Database lists them as your partner or child/)
})

test('style: the initials and the panel icon are drawn in the primary, never in the text-on-primary colour', async () => {
	// FormFamilyMembers draws both in the primary on the light panel. The
	// `primary-text` token is the colour of text ON the primary (white on the
	// Zuiddrecht house style), so with it the initials vanished on the live site.
	const { readFile } = await import('node:fs/promises')
	const source = await readFile(new URL('../src/site/components/forms/FamilyMembers.vue', import.meta.url), 'utf8')
	const rule = (name) => source.match(new RegExp(`\\.${name} \\{([^}]*)\\}`))?.[1] ?? ''
	assert.match(rule('pq-family__avatar'), /\n\tcolor: var\(--nldesign-color-primary, #234a78\);/)
	assert.match(rule('pq-family__panel-icon'), /\n\tfill: var\(--nldesign-color-primary, #234a78\);/)
	assert.doesNotMatch(rule('pq-family__avatar') + rule('pq-family__panel-icon'), /--nldesign-color-primary-text/)
})
