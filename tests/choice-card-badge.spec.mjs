#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// choice-card-badge.spec.mjs: a choice field whose options come from the
// account's own records (choices-from-the-accounts-own-records) shows each
// record as a card with a small status beside its label, in the record's
// tone, and sends the record's id (board zuidwaard/PtFault).
//
// Usage:
//   node --test tests/choice-card-badge.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'

globalThis.window = globalThis.window || {
	location: { hash: '', pathname: '/', search: '' },
	localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	history: { replaceState() {} },
}
const { inState, t } = await import('./support/page-instance.mjs')
const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
const BLOCK = await loadSfc('src/site/components/IntakeFormBlock.vue')

// The options as the server fills them for Wilma Brands' two installations.
const FIELD = {
	name: 'installation',
	label: 'Om welke installatie gaat het?',
	type: 'select',
	display: 'cards',
	required: true,
	options: [
		{ value: 'a1b2', label: 'Zonnepanelen, 12 stuks 430 Wp', description: 'Dijkweg 14 · geplaatst 12 juni 2024', badge: 'in gebruik', badgeTone: 'success' },
		{ value: 'c3d4', label: 'Warmtepomp Thermoflux 8 kW', description: 'Dijkweg 14 · in gebruik vanaf vandaag', badge: 'in aanbouw', badgeTone: 'warning' },
		{ value: 'e5f6', label: 'Thuisbatterij', description: '', badge: 'gepland', badgeTone: 'loud' },
	],
}

async function render(field) {
	return renderComponent(
		inState(BLOCK, { state: 'form', render: { kind: 'hosted', fields: [field], steps: [], settings: {} }, values: { [field.name]: '' }, errors: {} }),
		{ t, route: 'storing-melden', portal: 'mijn-zuidwaard' },
	)
}

test('each record shows as a card with its status beside the label', async () => {
	const html = await render(FIELD)

	assert.match(html, /type="radio"[^>]*value="a1b2"/)
	assert.match(html, /type="radio"[^>]*value="c3d4"/)
	assert.match(html, /class="[^"]*pq-choice-card__badge--success[^"]*"[^>]*>in gebruik</)
	assert.match(html, /class="[^"]*pq-choice-card__badge--warning[^"]*"[^>]*>in aanbouw</)
	assert.match(html, /Dijkweg 14 · geplaatst 12 juni 2024/)
})

test('a tone the card does not know reads as neutral', async () => {
	const html = await render(FIELD)

	assert.match(html, /pq-choice-card__badge--neutral[^"]*"[^>]*>gepland</)
})

test('an option without a badge draws none', async () => {
	const html = await render({ ...FIELD, options: [{ value: 'x', label: 'Eén installatie' }] })

	assert.doesNotMatch(html, /pq-choice-card__badge/)
})
