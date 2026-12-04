#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// quote-form-fields.spec.mjs: board zuidwaard/PtQuote. A choice with
// `display: radios` is a plain radio list under its question, a `checkbox`
// field is one tick with its sentence beside it, and a step's note ("Goed om
// te weten") shows under that step's questions, not on the review.
//
// Usage:
//   node --test tests/quote-form-fields.spec.mjs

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
const { isTick, showsRadios } = await import('../src/site/components/forms/fields.js')
const { flowSteps } = await import('../src/site/components/forms/steps.js')
const BLOCK = await loadSfc('src/site/components/IntakeFormBlock.vue')

const HEATING = {
	name: 'verwarming',
	label: 'Hoe verwarm je nu?',
	type: 'select',
	display: 'radios',
	required: true,
	options: ['cv-ketel-gas', 'stadsverwarming'],
	optionLabels: { 'cv-ketel-gas': 'Cv-ketel op gas', stadsverwarming: 'Stadsverwarming' },
}
const ISDE = {
	name: 'isde',
	label: 'Ik wil ook weten wat ik terugkrijg aan ISDE-subsidie.',
	type: 'checkbox',
	required: false,
}
const STEPS = [
	{
		id: 'wat-wil-je',
		title: 'Wat wil je',
		fields: ['verwarming', 'isde'],
		note: { title: 'Goed om te weten', items: ['Invullen duurt ongeveer vijf minuten.', 'Een adviseur belt je binnen een werkdag.'] },
	},
	{ id: 'controleren', title: 'Controleren en versturen', review: true },
]

async function render(fields, values, extra = {}) {
	return renderComponent(
		inState(BLOCK, { state: 'form', render: { kind: 'hosted', fields, steps: [], settings: {} }, values, errors: {}, ...extra }),
		{ t, route: 'offerte-aanvragen', portal: 'mijn-zuidwaard' },
	)
}

test('a choice with display radios is a fieldset of radio buttons with the option words', async () => {
	const html = await render([HEATING], { verwarming: '' })

	assert.match(html, /<fieldset[^>]*>[\s\S]*<legend[^>]*>\s*Hoe verwarm je nu\?/)
	assert.match(html, /type="radio"[^>]*value="cv-ketel-gas"/)
	assert.match(html, /type="radio"[^>]*value="stadsverwarming"/)
	assert.match(html, /Cv-ketel op gas/)
	assert.doesNotMatch(html, /data-testid="choice-cards"/)
	assert.doesNotMatch(html, /<select[^>]*data-testid="intake-field-verwarming"/)
})

test('a checkbox field is one tick with its sentence as the label and no optional suffix', async () => {
	const html = await render([ISDE], { isde: false })

	assert.match(html, /type="checkbox"[^>]*data-testid="intake-field-isde"/)
	assert.match(html, /utrecht-form-label--checkbox[^>]*>\s*Ik wil ook weten wat ik terugkrijg aan ISDE-subsidie\./)
	assert.doesNotMatch(html, /ISDE-subsidie\.\s*<[^>]*>\s*\(niet verplicht\)/)
})

test('a step note with items shows under the step and not on the review', async () => {
	const onStep = await render([HEATING, ISDE], { verwarming: '', isde: false }, { render: { kind: 'hosted', fields: [HEATING, ISDE], steps: STEPS, settings: {} }, stepIndex: 0 })
	assert.match(onStep, /data-testid="intake-form-step-note"/)
	assert.match(onStep, /Goed om te weten/)
	assert.match(onStep, /Invullen duurt ongeveer vijf minuten\./)

	const onReview = await render([HEATING, ISDE], { verwarming: 'cv-ketel-gas', isde: true }, { render: { kind: 'hosted', fields: [HEATING, ISDE], steps: STEPS, settings: {} }, stepIndex: 1 })
	assert.doesNotMatch(onReview, /data-testid="intake-form-step-note"/)
	assert.match(onReview, /Cv-ketel op gas/)
	assert.match(onReview, />\s*Ja\s*</)
})

test('the helpers and the step note parse', () => {
	assert.equal(showsRadios(HEATING), true)
	assert.equal(showsRadios({ display: 'radios', options: [] }), false)
	assert.equal(isTick(ISDE), true)
	assert.equal(isTick(HEATING), false)
	const flow = flowSteps(STEPS, { other: 'Overige vragen', review: 'Controleren' })
	assert.deepEqual(flow[0].note, { title: 'Goed om te weten', text: '', items: ['Invullen duurt ongeveer vijf minuten.', 'Een adviseur belt je binnen een werkdag.'] })
	assert.equal(flowSteps([{ id: 'a', fields: ['x'], note: { items: ['', 3] } }], { other: 'o', review: 'r' })[0].note, undefined)
})
