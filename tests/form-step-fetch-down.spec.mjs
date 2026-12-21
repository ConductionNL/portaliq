#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// form-step-fetch-down.spec.mjs: when a step's fetch from a connection does
// not answer, the form says "Er is een storing" and "Uw concept blijft
// bewaard" (portal-form-data REQ-DIF-005, scenario "The connection is down"),
// and the step after an answered fetch shows its check line (scenario
// "Ownership from the Kadaster").
// That the step and the answers stay is form-step-fetch.spec.mjs.
//
// @spec openspec/specs/portal-form-data/spec.md#requirement-a-step-can-fetch-data-from-a-connection-req-dif-005
//
// Usage:
//   node --test tests/form-step-fetch-down.spec.mjs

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

const FIELD = { name: 'postcode', label: 'Postcode', type: 'string' }

async function render(fetchDown) {
	return renderComponent(
		inState(BLOCK, {
			state: 'form',
			render: { kind: 'hosted', fields: [FIELD], steps: [], settings: {} },
			values: { postcode: '3311AB' },
			errors: {},
			fetchDown,
		}),
		{ t, route: 'verbouwing-melden', portal: 'mijn-zuidwaard' },
	)
}

test('a connection that does not answer says there is a fault and that the draft is kept', async () => {
	const html = await render(true)

	assert.match(html, /Er is een storing/)
	assert.match(html, /Uw concept blijft bewaard/)
})

const STEPS = [
	{ id: 'adres', title: 'Adres', fields: ['postcode'] },
	{
		id: 'pand',
		title: 'Pand',
		fields: ['eigenaar'],
		fetch: [
			{
				id: 'eigenaar',
				fields: ['eigenaar'],
				checkLabel: 'Wij controleren of u eigenaar bent',
			},
		],
	},
]

async function renderOwnerStep(fetchedChecks) {
	return renderComponent(
		inState(BLOCK, {
			state: 'form',
			render: {
				kind: 'hosted',
				fields: [
					FIELD,
					{
						name: 'eigenaar',
						label: 'Eigenaar',
						type: 'string',
						readOnly: true,
					},
				],
				steps: STEPS,
				settings: {},
			},
			values: { postcode: '3311AB', eigenaar: 'S. de Vries' },
			errors: {},
			stepIndex: 1,
			fetchedChecks,
		}),
		{ t, route: 'verbouwing-melden', portal: 'mijn-zuidwaard' },
	)
}

// Scenario "Ownership from the Kadaster": the source answered, so the next
// step shows its check line.
test('the step after the fetch shows the check line the source answered', async () => {
	const html = await renderOwnerStep({
		eigenaar: 'Volgens het Kadaster staat dit pand op uw naam.',
	})

	assert.match(html, /data-testid="intake-form-check-eigenaar"/)
	assert.match(html, /Volgens het Kadaster staat dit pand op uw naam\./)
})

test('without an answer from the source the step shows no check line', async () => {
	const html = await renderOwnerStep({})

	assert.doesNotMatch(html, /intake-form-check-eigenaar/)
})

test('while the connection answers, no fault is shown', async () => {
	const html = await render(false)

	assert.doesNotMatch(html, /Er is een storing/)
	assert.doesNotMatch(html, /Uw concept blijft bewaard/)
})
