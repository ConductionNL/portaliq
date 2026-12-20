// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// @spec openspec/changes/archive/2026-11-29-site-multi-step-forms/specs/site-forms/spec.md#requirement-an-action-field-may-ask-for-choice-cards-or-named-days-req-smf-005

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { mountSfc } from './support/mount-sfc.mjs'

const FILE = 'src/site/components/forms/ChoiceCard.vue'

test('a chosen card is marked on the card and on its radio', async () => {
	const w = await mountSfc(FILE, {
		name: 'kind',
		checked: true,
		cardClass: 'extra',
	})
	const label = w.findAll((n) => n.tag === 'label')[0]
	assert.match(String(label.props.class), /\bpq-choice-card\b/)
	assert.match(String(label.props.class), /\bpq-choice-card--checked\b/)
	assert.match(String(label.props.class), /\bextra\b/)
	const radio = w.findAll((n) => n.tag === 'input')[0]
	assert.equal(radio.props.type, 'radio')
	assert.equal(radio.props.name, 'kind')
	assert.equal(radio.props.checked, true)
})

test('an open card is not marked, and an invalid required one says so on its radio', async () => {
	const w = await mountSfc(FILE, { name: 'kind', required: true, invalid: true })
	const label = w.findAll((n) => n.tag === 'label')[0]
	assert.doesNotMatch(String(label.props.class), /pq-choice-card--checked/)
	const radio = w.findAll((n) => n.tag === 'input')[0]
	assert.equal(radio.props['aria-required'], 'true')
	assert.equal(radio.props['aria-invalid'], 'true')
	assert.match(String(radio.props.class), /utrecht-radio-button--invalid/)
})

test('what the caller adds lands on the radio, not on the card', async () => {
	let changed = 0
	const w = await mountSfc(FILE, {
		name: 'kind',
		id: 'kind-2',
		value: 'b',
		'data-testid': 'kind-choice-b',
		onChange: () => changed++,
	})
	const radio = w.find('kind-choice-b')
	assert.equal(radio.tag, 'input')
	assert.equal(radio.props.id, 'kind-2')
	assert.equal(radio.props.value, 'b')
	await w.fire(radio, 'change')
	assert.equal(changed, 1)
	assert.equal(w.findAll((n) => n.tag === 'label')[0].props.id, undefined)
})
