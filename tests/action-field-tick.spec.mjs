#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// action-field-tick.spec.mjs: an action field may be one tick (`widget:
// 'tick'`), its label the sentence beside the box, answered 'true' when ticked
// and nothing otherwise, so a required tick must be ticked. Board
// zuidwaard/PtQuoteAccept's three statements above "Akkoord geven".
//
// Usage:
//   node --test tests/action-field-tick.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { renderSfc } from './support/render-sfc.mjs'

function props (modelValue) {
  return {
	id: 'f-statementRead',
	field: 'statementRead',
	label: 'Ik heb de offerte gelezen en de prijs is me duidelijk.',
	required: true,
	config: { widget: 'tick' },
	modelValue,
	t: (key) => key,
}
}

test('a tick field draws one checkbox with the sentence as its label', async () => {
	const html = await renderSfc('src/site/components/c/SchemaField.vue', props(''))
	assert.match(html, /type="checkbox"/)
	assert.match(html, /pq-field-shell--checkbox/)
	assert.match(html, /Ik heb de offerte gelezen/)
	assert.doesNotMatch(html, /utrecht-textbox/, 'no text box')
	assert.doesNotMatch(html, /\bchecked\b/)
})

test('the answer true reads as ticked', async () => {
	const html = await renderSfc('src/site/components/c/SchemaField.vue', props('true'))
	assert.match(html, /\bchecked\b/)
})
