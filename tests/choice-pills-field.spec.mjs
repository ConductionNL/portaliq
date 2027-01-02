#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// choice-pills-field.spec.mjs: an action field may ask for choice pills
// (`widget: 'pills'`): its options as a row of single-select chips, each a
// radio sending the option's value, inside a fieldset, the first radio
// carrying the field's id. Board conduction/PtTicketNew, "Waar gebeurde het"
// and "In welke app", whose lists end with Anders and N.v.t.
//
// Usage:
//   node --test tests/choice-pills-field.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

const OPTIONS = [
	{ value: 'productie', label: 'Productie' },
	{ value: 'acceptatie', label: 'Acceptatie' },
	{ value: 'anders', label: 'Anders' },
	{ value: 'nvt', label: 'N.v.t.' },
]

function props(modelValue, config = { widget: 'pills', required: true }) {
	return {
		id: 'f-environment',
		field: 'environment',
		label: 'Waar gebeurde het?',
		input: 'select',
		options: OPTIONS,
		config,
		modelValue,
		t: (key) => key,
	}
}

test('a pills field draws one radio chip per option in a fieldset, not a select', async () => {
	const html = await renderSfc('src/site/components/c/SchemaField.vue', props(''))
	assert.match(html, /data-testid="choice-pills"/)
	assert.match(html, /<fieldset/)
	for (const option of OPTIONS) {
		assert.match(html, new RegExp(`type="radio"[^>]*value="${option.value}"`))
		assert.match(html, new RegExp(`>${option.label.replace('.', '\\.')}<`))
	}
	assert.doesNotMatch(html, /utrecht-select--html-select/, 'no select')
	assert.doesNotMatch(html, /\bchecked\b/)
})

test('the first pill carries the field id, the others their index', async () => {
	const html = await renderSfc('src/site/components/c/SchemaField.vue', props(''))
	assert.match(html, /id="f-environment"[^>]*value="productie"/)
	assert.match(html, /id="f-environment-3"[^>]*value="nvt"/)
	assert.match(html, /aria-required="true"/)
})

test('the stored value reads as the checked pill', async () => {
	const html = await renderSfc(
		'src/site/components/c/SchemaField.vue',
		props('nvt'),
	)
	assert.match(html, /pq-choice-pill--checked/)
	assert.match(html, /value="nvt"[^>]*checked|checked[^>]*value="nvt"/)
	assert.doesNotMatch(html, /value="productie"[^>]*checked/)
})

test('without the pills widget the same field stays a select', async () => {
	const html = await renderSfc(
		'src/site/components/c/SchemaField.vue',
		props('', { required: true }),
	)
	assert.doesNotMatch(html, /data-testid="choice-pills"/)
	assert.match(html, /utrecht-select--html-select/)
})

test('an option marked disabled draws a disabled pill, the others stay pickable', async () => {
	const options = [
		{ value: 'dossiq', label: 'Dossiq', disabled: true },
		{ value: 'decidiq', label: 'Decidiq' },
	]
	const html = await renderSfc('src/site/components/c/SchemaField.vue', { ...props(''), options })
	assert.match(html, /<input[^>]*value="dossiq"[^>]*disabled|<input[^>]*disabled[^>]*value="dossiq"/)
	assert.doesNotMatch(html, /<input[^>]*value="decidiq"[^>]*disabled|<input[^>]*disabled[^>]*value="decidiq"/)
})

test('a plain select draws an option marked disabled as disabled', async () => {
	const options = [
		{ value: 'dossiq', label: 'Dossiq', disabled: true },
		{ value: 'decidiq', label: 'Decidiq' },
	]
	const html = await renderSfc('src/site/components/c/SchemaField.vue', { ...props('', {}), options })
	assert.match(html, /<option[^>]*value="dossiq"[^>]*disabled/)
	assert.doesNotMatch(html, /<option[^>]*value="decidiq"[^>]*disabled/)
})
