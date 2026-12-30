#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sensitive-reveal-card.spec.mjs: the card that shows a handed-over value once, as boards
// conduction/PtCredentialReveal and commonground/PtCredentialReveal draw it: a dark head with the
// title, the time shown and the countdown, a progress bar, the values with a copy button each, and a
// foot with the vault hint and "Hide now" (portaliq#5233).
//
// @spec openspec/changes/reveal-card-board/specs/portal-contribution-contract/spec.md#requirement-the-reveal-card-draws-the-boards-head-countdown-and-foot
//
// Usage:
//   node --test tests/sensitive-reveal-card.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { mountSfc } from './support/mount-sfc.mjs'
import { renderSfc } from './support/render-sfc.mjs'

const FILE = 'src/site/modals/c/SensitiveReveal.vue'

/** An English translator that fills `{name}` placeholders. */
function t(key, vars = {}) {
	return key.replace(/\{(\w+)\}/g, (_, name) => String(vars[name] ?? ''))
}

const FIELDS = [
	{ label: 'API-sleutel', value: 'k-123' },
	{ label: 'Client secret', value: 's-456' },
]

test('the card draws the head, the countdown, the bar, each value with its copy button and the foot', async () => {
	const html = await renderSfc(FILE, { fields: FIELDS, seconds: 60, t })
	assert.match(html, /This is what you see now, and only now/)
	assert.match(html, /Shown at \d/)
	assert.match(html, /Hides in 1:00/)
	assert.match(html, /We see that you showed it, not what you do with it\./)
	assert.match(
		html,
		/role="progressbar"[^>]*aria-valuemax="60"[^>]*aria-valuenow="60"/,
	)
	assert.match(html, /width:\s*100%/)
	assert.equal(
		(html.match(/data-testid="sensitive-reveal-value"/g) || []).length,
		2,
	)
	assert.match(html, />k-123</)
	assert.match(html, /aria-label="Copy API-sleutel"/)
	assert.match(
		html,
		/Copied\? Paste it into your password vault right away, then close this screen\./,
	)
	assert.match(html, /data-testid="sensitive-reveal-hide"[^>]*>\s*Hide now/)
})

test('the head names the lock as decoration and reads the time left for assistive technology', async () => {
	const html = await renderSfc(FILE, { fields: FIELDS, seconds: 90, t })
	assert.match(html, /pq-reveal__lock"[^>]*aria-hidden="true"/)
	assert.match(
		html,
		/role="status"[^>]*aria-live="polite"[^>]*aria-label="Hides in 1:30"/,
	)
})

test('the card names the three steps of the handover and marks the current one', async () => {
	const html = await renderSfc(FILE, { fields: FIELDS, seconds: 60, t })
	assert.match(html, /aria-label="Steps of the handover"/)
	const steps = [
		...html.matchAll(
			/<li class="pq-reveal__step[^"]*"([^>]*)>\s*([^<]+?)\s*<\/li>/g,
		),
	]
	assert.deepEqual(
		steps.map((m) => m[2]),
		['Read it', 'Show', 'Confirm'],
	)
	assert.equal((html.match(/aria-current="step"/g) || []).length, 1)
	assert.match(html, /aria-current="step">\s*Show/)
})

test('the card asks the client to confirm the value is saved in a vault, unchecked at first', async () => {
	const html = await renderSfc(FILE, { fields: FIELDS, seconds: 60, t })
	assert.match(
		html,
		/data-testid="sensitive-reveal-confirm"[^>]*>\s*<input[^>]*type="checkbox"/,
	)
	assert.match(
		html,
		/I saved it in a password vault, not in mail, chat or a document\./,
	)
	assert.doesNotMatch(html, /type="checkbox"[^>]*checked/)
	assert.equal((html.match(/pq-reveal__step--done/g) || []).length, 1)
})

test('the confirm button is disabled until the client ticks the box', async () => {
	const html = await renderSfc(FILE, { fields: FIELDS, seconds: 60, t })
	assert.match(
		html,
		/data-testid="sensitive-reveal-done"[^>]*disabled[^>]*>\s*I saved it/,
	)
})

test('the card draws the sender\'s note and the breadcrumb when it is given them, and neither without', async () => {
	const html = await renderSfc(FILE, {
		fields: FIELDS,
		seconds: 60,
		t,
		note: { author: 'Noor de Vries', text: 'Alleen lezen op het register Zaken.' },
		trail: ['Toegangsgegevens', 'API-sleutel OpenRegister'],
	})
	assert.match(html, /data-testid="sensitive-reveal-note"[^>]*>\s*<strong[^>]*>Note from Noor de Vries<\/strong>/)
	assert.match(html, /Alleen lezen op het register Zaken\./)
	assert.match(html, /<nav[^>]*aria-label="You are here"[^>]*data-testid="sensitive-reveal-trail"/)
	assert.match(html, /<li aria-current="page">\s*API-sleutel OpenRegister\s*<\/li>/)
	assert.equal((html.match(/aria-current="page"/g) || []).length, 1)

	const bare = await renderSfc(FILE, { fields: FIELDS, seconds: 60, t })
	assert.doesNotMatch(bare, /sensitive-reveal-note/)
	assert.doesNotMatch(bare, /sensitive-reveal-trail/)
})

test('a note without an author is titled Note', async () => {
	const html = await renderSfc(FILE, { fields: FIELDS, seconds: 60, t, note: { author: '', text: 'Hallo' } })
	assert.match(html, /<strong[^>]*>Note<\/strong>/)
})

test('"I saved it" hides the values and tells the page only once the box is ticked', async () => {
	const card = await mountSfc(FILE, { fields: FIELDS, seconds: 60, t })
	const done = card.find('sensitive-reveal-done')
	assert.ok(done, 'the confirm button is drawn')

	await card.fire(done, 'click')
	assert.equal(
		card.emitted.confirmed,
		undefined,
		'an unticked box confirms nothing',
	)
	assert.ok(card.find('sensitive-reveal-done'), 'the values stay shown')

	const box = card.findAll(
		(n) => n.tag === 'input' && n.props.type === 'checkbox',
	)[0]
	assert.ok(box, 'the confirm checkbox is drawn')
	await card.fire(box, 'change', { checked: true })
	await card.fire(card.find('sensitive-reveal-done'), 'click')

	assert.equal(card.emitted.confirmed.length, 1)
	assert.equal(card.emitted.hidden.length, 1)
	assert.equal(card.find('sensitive-reveal-done'), null, 'the values are dropped')
	assert.doesNotMatch(card.text(), /k-123|s-456/)
})
