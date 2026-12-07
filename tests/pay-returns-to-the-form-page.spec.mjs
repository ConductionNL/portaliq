#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// pay-returns-to-the-form-page.spec.mjs: "Pay now" names the site page the
// resident pays from, so the payment brings them back to that page
// (pay-returns-to-the-form-page T02).
//
// Usage:
//   node --test tests/pay-returns-to-the-form-page.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { payIntake } from '../src/site/lib/intakeApi.js'

/**
 * A fetch that keeps every body it was sent and answers a checkout.
 *
 * @param {Array<object>} bodies Where the sent bodies go.
 * @return {Function} The fetch.
 */
function keeping(bodies) {
	return async (url, init) => {
		bodies.push({ url, body: JSON.parse(init.body) })
		return { ok: true, status: 200, json: async () => ({ checkoutUrl: 'https://pay.example/c' }) }
	}
}

test('the page route rides along with the reference, and no amount is sent', async () => {
	const bodies = []
	const result = await payIntake({ base: '/x', portal: 'open-tilburg', fetchImpl: keeping(bodies) }, '2026-0042', '/e2e/evenement')
	assert.deepEqual(result, { ok: true, checkoutUrl: 'https://pay.example/c', status: 200 })
	assert.equal(bodies.length, 1)
	assert.ok(bodies[0].url.endsWith('/intake/pay'))
	assert.deepEqual(bodies[0].body, { reference: '2026-0042', returnRoute: '/e2e/evenement', portal: 'open-tilburg' })
})

test('without a page route the body is as before', async () => {
	const bodies = []
	await payIntake({ base: '/x', fetchImpl: keeping(bodies) }, '2026-0042')
	await payIntake({ base: '/x', fetchImpl: keeping(bodies) }, '2026-0042', '')
	assert.deepEqual(bodies.map((sent) => sent.body), [{ reference: '2026-0042' }, { reference: '2026-0042' }])
})
