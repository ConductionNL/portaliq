#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// journey-page.spec.mjs: a portal page runs a published journey through the
// portal's own proxy: the menu entry names the journey, CnJourney's run store
// is pointed at /portal/api/journeys/{id}/runs, cnFetch carries the portal
// bearer and no Nextcloud request token, and only a journey with steps is
// rendered (leges-step-in-the-portal-journey REQ-IPS-009).
//
// Usage:
//   node --test tests/journey-page.spec.mjs

import { createJourneyRunStore } from '@conduction/nextcloud-vue/dist/esm/store/journeyRun.js'
import { configureCnFetch } from '@conduction/nextcloud-vue/dist/esm/utils/cnFetch.js'
import assert from 'node:assert/strict'
import { createRequire } from 'node:module'
import { test } from 'node:test'
import {
	journeyIdOf,
	journeyRunEndpoint,
	loadJourney,
	portalJourneyTransport,
} from '../src/site/journey/journeyPage.js'
import { besideSiteBundle } from '../src/site/journey/loadJourneyBundle.js'

const BASE = '/apps/portaliq/portal/api'

/**
 * A fetch that records its calls and answers one response.
 *
 * @param {number} status The status.
 * @param {object} body The body.
 * @return {Function & {calls: Array}} The fetch.
 */
function answering(status, body) {
	const calls = []
	const impl = async (url, init) => {
		calls.push({ url, init })
		return {
			ok: status >= 200 && status < 300,
			status,
			json: async () => body,
			text: async () => JSON.stringify(body),
			headers: { get: () => 'application/json' },
		}
	}
	impl.calls = calls
	return impl
}

test('the menu entry names the journey as page.journey, one plain segment', () => {
	assert.equal(journeyIdOf({ page: { journey: 'b6f1-uuid' } }), 'b6f1-uuid')
	assert.equal(journeyIdOf({ page: { journey: ' j-1 ' } }), 'j-1')
	assert.equal(journeyIdOf({ page: { journey: '../objects' } }), '')
	assert.equal(journeyIdOf({ page: {} }), '')
	assert.equal(journeyIdOf(null), '')
})

test('the run store is pointed at the portal proxy, never at OpenRegister', () => {
	assert.equal(
		journeyRunEndpoint(`${BASE}/`, 'j 1'),
		`${BASE}/journeys/j%201/runs`,
	)
})

test('the journey is read through the proxy with the bearer', async () => {
	const steps = [
		{ id: 'form', writes: [{ as: 'application' }] },
		{ id: 'pay', type: 'payment', provider: 'shillinq' },
	]
	const fetchImpl = answering(200, {
		journey: { id: 'other', title: 'Aanvraag', steps },
	})
	const loaded = await loadJourney(
		{ authBase: BASE, journeyId: 'j-1', token: 'tok' },
		fetchImpl,
	)

	assert.equal(loaded.state, 'ready')
	assert.equal(loaded.journey.id, 'j-1')
	assert.deepEqual(loaded.journey.steps, steps)
	assert.equal(fetchImpl.calls[0].url, `${BASE}/journeys/j-1`)
	assert.equal(fetchImpl.calls[0].init.headers.Authorization, 'Bearer tok')
})

test('no bearer, 401, 403, 404, a failure and a journey without steps are no journey', async () => {
	const unread = answering(200, {})
	assert.equal(
		(
			await loadJourney(
				{ authBase: BASE, journeyId: 'j-1', token: null },
				unread,
			)
		).state,
		'signIn',
	)
	assert.equal(unread.calls.length, 0)
	assert.equal(
		(
			await loadJourney(
				{ authBase: BASE, journeyId: 'j-1', token: 't' },
				answering(401, {}),
			)
		).state,
		'signIn',
	)
	assert.equal(
		(
			await loadJourney(
				{ authBase: BASE, journeyId: 'j-1', token: 't' },
				answering(403, {}),
			)
		).state,
		'missing',
	)
	assert.equal(
		(
			await loadJourney(
				{ authBase: BASE, journeyId: 'j-1', token: 't' },
				answering(404, {}),
			)
		).state,
		'missing',
	)
	assert.equal(
		(
			await loadJourney(
				{ authBase: BASE, journeyId: 'j-1', token: 't' },
				answering(503, {}),
			)
		).state,
		'failed',
	)
	assert.equal(
		(
			await loadJourney(
				{ authBase: BASE, journeyId: 'j-1', token: 't' },
				answering(200, { journey: { steps: [] } }),
			)
		).state,
		'failed',
	)
	const thrown = async () => {
		throw new Error('offline')
	}
	assert.equal(
		(await loadJourney({ authBase: BASE, journeyId: 'j-1', token: 't' }, thrown))
			.state,
		'failed',
	)
	assert.equal(
		(await loadJourney({ authBase: BASE, journeyId: '', token: 't' }, unread))
			.state,
		'missing',
	)
})

test('a step answered on the page goes to the proxy with the bearer and no request token', async () => {
	const calls = []
	const previous = globalThis.fetch
	globalThis.fetch = async (url, init) => {
		calls.push({ url, init })
		return {
			ok: true,
			status: 200,
			text: async () =>
				JSON.stringify({
					step: 'form',
					next: 'pay',
					committed: {
						objects: [
							{
								as: 'application',
								id: 'app-1',
								register: 'r',
								schema: 's',
							},
						],
					},
				}),
			headers: { get: () => 'application/json' },
		}
	}
	try {
		configureCnFetch(portalJourneyTransport(() => 'tok'))
		const journey = {
			id: 'j-1',
			steps: [
				{ id: 'form', writes: [{ as: 'application' }] },
				{ id: 'pay', type: 'payment', provider: 'shillinq' },
			],
		}
		const store = createJourneyRunStore({
			endpoint: journeyRunEndpoint(BASE, 'j-1'),
			journey,
		})
		await store.save('form', { name: 'An' }, 'pay')

		assert.equal(calls.length, 1)
		assert.equal(calls[0].url, `${BASE}/journeys/j-1/runs/answer`)
		assert.equal(calls[0].init.headers.Authorization, 'Bearer tok')
		assert.equal(calls[0].init.headers.requesttoken, undefined)
		assert.deepEqual(JSON.parse(calls[0].init.body), {
			step: 'form',
			answers: { name: 'An' },
		})
		assert.equal(store.state.written.application.id, 'app-1')
	} finally {
		configureCnFetch()
		globalThis.fetch = previous
	}
})

test('an unreadable bearer is no credential', () => {
	const transport = portalJourneyTransport(() => {
		throw new Error('storage blocked')
	})
	assert.equal(transport.host, 'public')
	assert.equal(transport.credential(), '')
})

test('the journey bundle is loaded from beside the site bundle', () => {
	const doc = (src) => ({ querySelector: () => (src ? { src } : null) })
	assert.equal(
		besideSiteBundle(
			'portaliq-journey.js',
			doc('https://portal.example/apps/portaliq/js/portaliq-site.js?v=1'),
		),
		'https://portal.example/apps/portaliq/js/portaliq-journey.js',
	)
	assert.equal(
		besideSiteBundle('portaliq-journey.js', doc(null)),
		'/apps/portaliq/js/portaliq-journey.js',
	)
})

test('the journey is its own bundle: own chunk prefix and runtime, no service worker of its own', () => {
	const configs = createRequire(import.meta.url)('../webpack.site.js')
	const journey = configs.find(
		(config) => config.entry && config.entry['portaliq-journey'],
	)
	const site = configs.find(
		(config) => config.entry && config.entry['portaliq-site'],
	)

	assert.ok(journey, 'webpack.site.js builds portaliq-journey')
	assert.equal(journey.output.chunkFilename, 'portaliq-journey-[name].js')
	assert.equal(journey.output.uniqueName, 'portaliqJourney')
	assert.equal(
		journey.plugins.some(
			(plugin) => plugin.constructor.name === 'ServiceWorkerAsset',
		),
		false,
	)
	assert.equal(
		site.plugins.some(
			(plugin) => plugin.constructor.name === 'ServiceWorkerAsset',
		),
		true,
	)
	assert.equal(site.performance.maxAssetSize, 433 * 1024)
})
