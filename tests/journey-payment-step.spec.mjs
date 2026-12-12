#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// journey-payment-step.spec.mjs: the portal's renderer of a journey's
// `payment` step asks the portal's own row-action forward for the written
// application's fee (never the provider, never an amount), and only one of
// the four outcomes becomes the step's outcome (leges-step-in-the-portal-
// journey REQ-IPS-008).
//
// Usage:
//   node --test tests/journey-payment-step.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { PORTAL_PAYMENT_PROVIDERS as BOOT_PROVIDERS } from '../src/site/journey/paymentProviders.js'
import {
	askPaymentStep,
	paymentOutcomeOf,
	paymentStepRequest,
	paymentStepTarget,
	paymentStepView,
	PORTAL_PAYMENT_PROVIDERS,
} from '../src/site/journey/paymentStep.js'

globalThis.window = {
	location: {
		hash: '',
		pathname: '/',
		search: '',
		origin: 'https://portal.example',
	},
	localStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	sessionStorage: { getItem: () => null, setItem() {}, removeItem() {} },
	history: { replaceState() {} },
}
const { instance } = await import('./support/page-instance.mjs')
const { loadSfc, renderComponent } = await import('./support/render-sfc.mjs')
const STEP_COMPONENT = await loadSfc('src/site/journey/PortalPaymentStep.vue')

const STEP = {
	type: 'payment',
	provider: 'shillinq',
	subject: 'application',
	gate: 'required',
}
const SUBJECT = {
	as: 'application',
	id: '6b1c-uuid',
	register: 'zaken',
	schema: 'parkeervergunning',
}

test("the step asks about the written row with the step's action, or the default one", () => {
	assert.deepEqual(paymentStepTarget(STEP, SUBJECT), {
		register: 'zaken',
		schema: 'parkeervergunning',
		id: '6b1c-uuid',
		action: 'journeyPaymentStep',
		collection: '',
		actionApp: 'shillinq',
	})
	assert.equal(
		paymentStepTarget({ ...STEP, action: 'leges', collection: 'mine' }, SUBJECT)
			.action,
		'leges',
	)
})

test('a subject without a plain register, schema or id is no target', () => {
	assert.equal(paymentStepTarget(STEP, null), null)
	assert.equal(paymentStepTarget(STEP, { ...SUBJECT, id: '' }), null)
	assert.equal(paymentStepTarget(STEP, { ...SUBJECT, register: '../x' }), null)
	assert.equal(paymentStepTarget(STEP, { ...SUBJECT, schema: 'a/b' }), null)
	assert.equal(paymentStepTarget({ ...STEP, collection: '?x=1' }, SUBJECT), null)
	assert.equal(paymentStepTarget({ ...STEP, provider: '' }, SUBJECT), null)
	assert.equal(paymentStepTarget({ ...STEP, provider: 'a&b' }, SUBJECT), null)
})

test('the request goes to the portal forward and carries the run, never an amount', () => {
	const target = paymentStepTarget({ ...STEP, collection: 'mine' }, SUBJECT)
	const { url, body } = paymentStepRequest(
		'/index.php/apps/portaliq/portal/api',
		target,
		{
			runId: 'run-1',
			previous: { outcome: 'blocked', requestId: 'req-9' },
		},
	)
	assert.equal(
		url,
		'/index.php/apps/portaliq/portal/api/collections/zaken/parkeervergunning/6b1c-uuid/actions/journeyPaymentStep?actionApp=shillinq&collection=mine',
	)
	assert.deepEqual(body, { runId: 'run-1', requestId: 'req-9' })
	assert.ok(!url.includes('/apps/shillinq/'))
	assert.deepEqual(
		paymentStepRequest('/api', paymentStepTarget(STEP, SUBJECT)).body,
		{},
	)
})

test('only a 2xx answer with one of the four outcomes is an outcome', () => {
	assert.deepEqual(
		paymentOutcomeOf({
			ok: true,
			body: { outcome: 'complete', requestId: 'r1' },
		}),
		{ outcome: 'complete', requestId: 'r1' },
	)
	assert.deepEqual(paymentOutcomeOf({ ok: true, body: { outcome: 'noFee' } }), {
		outcome: 'noFee',
		requestId: null,
	})
	assert.equal(
		paymentOutcomeOf({ ok: false, body: { outcome: 'complete' } }),
		null,
	)
	assert.equal(paymentOutcomeOf({ ok: true, body: { outcome: 'paid' } }), null)
	assert.equal(paymentOutcomeOf({ ok: true, body: {} }), null)
	assert.equal(paymentOutcomeOf(null), null)
})

test('askPaymentStep sends the bearer and fails closed on a network error', async () => {
	let seen = null
	const answer = await askPaymentStep(
		{
			authBase: '/api',
			token: 'tok',
			target: paymentStepTarget(STEP, SUBJECT),
			run: { runId: 'run-1' },
		},
		async (url, init) => {
			seen = { url, init }
			return {
				ok: true,
				status: 200,
				json: async () => ({ outcome: 'blocked', requestId: 'r2' }),
			}
		},
	)
	assert.equal(answer.ok, true)
	assert.equal(seen.init.method, 'POST')
	assert.equal(seen.init.headers.Authorization, 'Bearer tok')
	assert.deepEqual(JSON.parse(seen.init.body), { runId: 'run-1' })

	const failed = await askPaymentStep(
		{ authBase: '/api', token: '', target: paymentStepTarget(STEP, SUBJECT) },
		async () => {
			throw new Error('offline')
		},
	)
	assert.deepEqual(failed, { ok: false, status: 0, body: {} })
})

test('the view says what is owed, and only a blocked fee offers to check again', () => {
	const request = {
		amount: 38.5,
		currency: 'EUR',
		description: 'Leges parkeervergunning',
		state: 'pending',
	}
	const blocked = paymentStepView({ outcome: 'blocked', request }, 'nl')
	assert.equal(blocked.key, 'blocked')
	assert.equal(blocked.again, true)
	assert.match(blocked.amount, /^€\s?38,50$/)
	assert.equal(blocked.description, 'Leges parkeervergunning')
	assert.equal(
		paymentStepView({
			outcome: 'complete',
			request: { ...request, state: 'captured' },
		}).key,
		'paid',
	)
	assert.equal(paymentStepView({ outcome: 'complete', request }).key, 'later')
	assert.deepEqual(paymentStepView({ outcome: 'noFee', request: null }), {
		key: 'noFee',
		amount: '',
		description: '',
		again: false,
	})
	assert.equal(paymentStepView({ outcome: 'unpriced' }).key, 'unpriced')
})

test('the portal renders the steps of the providers it proxies', () => {
	assert.deepEqual([...PORTAL_PAYMENT_PROVIDERS], ['shillinq'])
})

test('the boot-time registration reads the providers without the step code', () => {
	// registerPaymentSteps.js runs in the visitor's entry; importing the list
	// from paymentStep.js pulled the step, the row-action forward and the
	// portal API client into every first visit (site-content S18).
	assert.equal(BOOT_PROVIDERS, PORTAL_PAYMENT_PROVIDERS)
	const register = readFileSync(
		new URL('../src/site/journey/registerPaymentSteps.js', import.meta.url),
		'utf8',
	)
	assert.doesNotMatch(register, /from '\.\/paymentStep\.js'/)
	assert.match(register, /from '\.\/paymentProviders\.js'/)
})

test('the component emits the outcome of a good answer and nothing on a refusal', async () => {
	const good = instance(STEP_COMPONENT, {
		step: STEP,
		subject: SUBJECT,
		runId: 'run-1',
		fetchImpl: async () => ({
			ok: true,
			status: 200,
			json: async () => ({
				outcome: 'blocked',
				requestId: 'r3',
				request: { amount: 10, currency: 'EUR', state: 'pending' },
			}),
		}),
	})
	await good.evaluate()
	assert.deepEqual(good.emitted, [
		['outcome', { outcome: 'blocked', requestId: 'r3' }],
	])
	assert.equal(good.canRetry, true)

	const refused = instance(STEP_COMPONENT, {
		step: STEP,
		subject: SUBJECT,
		fetchImpl: async () => ({
			ok: false,
			status: 403,
			json: async () => ({ error: 'forbidden' }),
		}),
	})
	await refused.evaluate()
	assert.deepEqual(refused.emitted, [])
	assert.equal(refused.problem, refused.words.failed)
	assert.equal(refused.canRetry, true)

	const unclear = instance(STEP_COMPONENT, { step: STEP, subject: null })
	await unclear.evaluate()
	assert.deepEqual(unclear.emitted, [])
	assert.equal(unclear.problem, unclear.words.unclear)
	assert.equal(unclear.canRetry, false)
})

test('the rendered step shows the amount and the hold', async () => {
	const html = await renderComponent(
		{
			...STEP_COMPONENT,
			data: () => ({
				busy: false,
				problem: '',
				answer: {
					outcome: 'blocked',
					request: { amount: 38.5, currency: 'EUR', state: 'pending' },
				},
			}),
			mounted() {},
		},
		{ step: STEP, subject: SUBJECT },
	)
	assert.match(html, /data-testid="journey-payment-step-amount"/)
	assert.match(html, /Kosten: €\s?38,50/)
	assert.match(html, /data-testid="journey-payment-step-blocked"/)
	assert.match(html, /Opnieuw kijken/)
})
