#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// choice-card-field.spec.mjs: a choice field with `display: cards` shows its
// options as radio cards with an explanation under each, and sends the
// stored value (board rijkshuisstijl/PtForm, the organisation a Woo request
// goes to).
//
// Usage:
//   node --test tests/choice-card-field.spec.mjs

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
const { choiceCardOptions, showsChoiceCards } = await import('../src/site/components/forms/fields.js')
const BLOCK = await loadSfc('src/site/components/IntakeFormBlock.vue')

const FIELD = {
	name: 'organisatie',
	label: 'Bij welke organisatie dient u het verzoek in?',
	type: 'select',
	display: 'cards',
	options: ['ministerie', 'dienst'],
	optionLabels: { ministerie: 'Ministerie van Voorbeeldzaken', dienst: 'Dienst Voorbeeldregelingen' },
	optionDescriptions: { ministerie: 'beleid, wetgeving en Kamervragen', dienst: 'subsidies en regelingen voor inwoners' },
}

async function render(field) {
	return renderComponent(
		inState(BLOCK, { state: 'form', render: { kind: 'hosted', fields: [field], steps: [], settings: {} }, values: { [field.name]: '' }, errors: {} }),
		{ t, route: 'woo-verzoek-indienen', portal: 'mijnoverheid-voorbeeld' },
	)
}

test('a choice field with display cards shows each option as a radio card with its explanation', async () => {
	const html = await render(FIELD)

	assert.match(html, /data-testid="choice-cards"/)
	assert.match(html, /type="radio"[^>]*value="ministerie"/)
	assert.match(html, /type="radio"[^>]*value="dienst"/)
	assert.match(html, /Ministerie van Voorbeeldzaken/)
	assert.match(html, /beleid, wetgeving en Kamervragen/)
	assert.match(html, /subsidies en regelingen voor inwoners/)
	assert.doesNotMatch(html, /<select[^>]*data-testid="intake-field-organisatie"/)
})

test('without display cards the same field stays a select', async () => {
	const { display, ...plain } = FIELD
	assert.equal(display, 'cards')
	const html = await render(plain)

	assert.doesNotMatch(html, /data-testid="choice-cards"/)
	assert.match(html, /<select[^>]*data-testid="intake-field-organisatie"/)
})

test('a card carries the stored value; object options keep their own words', () => {
	assert.deepEqual(choiceCardOptions(FIELD)[1], {
		value: 'dienst',
		label: 'Dienst Voorbeeldregelingen',
		description: 'subsidies en regelingen voor inwoners',
	})
	assert.deepEqual(
		choiceCardOptions({ options: [{ value: 'a', label: 'Een', description: 'De eerste' }] }),
		[{ value: 'a', label: 'Een', description: 'De eerste' }],
	)
	assert.equal(showsChoiceCards({ display: 'cards', options: [] }), false)
	assert.equal(showsChoiceCards({ options: ['a'] }), false)
})
