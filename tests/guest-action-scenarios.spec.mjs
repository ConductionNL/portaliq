#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// guest-action-scenarios.spec.mjs: the three REQ-GST-002 and REQ-GST-004
// scenarios of portal-guest-actions, each with the data its scenario names.
//
// Usage:
//   node --test tests/guest-action-scenarios.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { actOutcome, guestStrings, previewState } from '../src/site/lib/guestAction.js'

const strings = guestStrings('en')

test('a guest finds the withdrawal button from the confirmation mail', () => {
	const answer = {
		ok: true,
		status: 200,
		body: {
			action: { label: 'Withdraw from contract here', confirmText: 'Withdraw this booking?', fields: [] },
			preview: { available: true, summary: 'Knippen en kleuren at Kapsalon Knip, M. Visser' },
		},
	}
	const state = previewState(answer, strings)
	assert.equal(state.usable, true)
	assert.equal(state.summary, 'Knippen en kleuren at Kapsalon Knip, M. Visser')
	assert.equal(state.label, 'Withdraw from contract here')
})

test('a customer pays from the invoice mail and is sent to the checkout address', () => {
	const checkout = 'https://pay.example/checkout/2026-0412'
	const outcome = actOutcome({ ok: true, status: 200, body: { redirectUrl: checkout } }, { label: 'Pay invoice' }, strings)
	assert.deepEqual(outcome, { kind: 'redirect', url: checkout, message: 'Taking you to the payment page' })
	// A checkout address that is not https is never followed.
	const insecure = actOutcome({ ok: true, status: 200, body: { redirectUrl: 'http://pay.example/checkout' } }, {}, strings)
	assert.equal(insecure.kind, 'done')
})

test('a booking that can no longer be withdrawn shows the reason and no button', () => {
	const reason = 'A workshop on a fixed date is exempt from withdrawal.'
	const answer = {
		ok: true,
		status: 200,
		body: {
			action: { label: 'Withdraw from contract here', fields: [] },
			preview: { available: false, reason, summary: 'Workshop bloemschikken 12 oktober' },
		},
	}
	const state = previewState(answer, strings)
	assert.equal(state.usable, false)
	assert.equal(state.reason, reason)
	assert.equal(state.summary, 'Workshop bloemschikken 12 oktober')
})
