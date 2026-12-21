#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// form-step-fetch-down.spec.mjs: when a step's fetch from a connection does
// not answer, the form says "Er is een storing" and "Uw concept blijft
// bewaard" (portal-form-data REQ-DIF-005, scenario "The connection is down").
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

test('while the connection answers, no fault is shown', async () => {
	const html = await render(false)

	assert.doesNotMatch(html, /Er is een storing/)
	assert.doesNotMatch(html, /Uw concept blijft bewaard/)
})
