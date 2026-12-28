/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * operate-show-per-case-type: the resident portal names the portal it is
 * served as on every read, so the server applies that portal's hidden case
 * types and not another portal's of the same organisation.
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { createPortalApi } from '../src/shared/portalApi.js'

// The caller hands the adapter the store that keeps the bearer (the site keeps
// it per tab); the adapter has no default store since the legacy localStorage
// bearer was removed. This one reads the window stub each test sets up.
const bearerStore = {
	getToken: () => globalThis.window.localStorage.getItem('portaliq_token'),
	setToken: (token) => (token
		? globalThis.window.localStorage.setItem('portaliq_token', token)
		: globalThis.window.localStorage.removeItem('portaliq_token')),
}

/**
 * Stub the browser: a stored bearer and a recording fetch.
 *
 * @return {Array<object>} The recorded calls.
 */
function stubBrowser() {
	const calls = []
	globalThis.window = {
		localStorage: { getItem: () => 'token-1', setItem() {}, removeItem() {} },
	}
	globalThis.fetch = async (url, init = {}) => {
		calls.push({ url: String(url), headers: init.headers || {} })
		return {
			ok: true,
			status: 200,
			json: async () => ({ objects: [], object: {} }),
		}
	}
	return calls
}

const CASES = { id: 'cases', register: 'dossiq', schema: 'case' }

test('a list and a case page name the serving portal', async () => {
	const calls = stubBrowser()
	const api = createPortalApi({
		apiBase: '/api',
		organisationSlug: 'mijn-alkmaar',
	}, bearerStore)

	await api.fetchCollection(CASES)
	await api.fetchObject(CASES, 'case-1')

	assert.equal(calls.length, 2)
	for (const call of calls) {
		assert.equal(call.headers['X-Portaliq-Portal'], 'mijn-alkmaar')
		assert.equal(call.headers.Authorization, 'Bearer token-1')
	}
})

test('a portal that resolved to none sends no portal header', async () => {
	const calls = stubBrowser()
	const api = createPortalApi({ apiBase: '/api', organisationSlug: '' }, bearerStore)

	await api.fetchCollection(CASES)

	assert.equal('X-Portaliq-Portal' in calls[0].headers, false)
})

// The Vue port on the site (site-reaches-portal-parity T21, REQ-SRP-042): the
// citizen case block reads through the same adapter, so it names the portal too.

test('site: the citizen case block reads the case through the adapter, which names the serving portal', async () => {
	const calls = stubBrowser()
	const api = createPortalApi({
		apiBase: '/api',
		organisationSlug: 'mijn-alkmaar',
	}, bearerStore)
	await api.fetchCitizenCase(CASES, 'case-1')
	assert.equal(calls[0].url, '/api/citizen/cases/dossiq/case/case-1')
	assert.equal(calls[0].headers['X-Portaliq-Portal'], 'mijn-alkmaar')

	const { loadSfc } = await import('./support/render-sfc.mjs')
	const screen = await loadSfc('src/site/components/e/CitizenCase.vue')
	await screen.methods.load.call({
		caseId: 'case-2',
		loadTasks() {},
		mandateId: '',
		collection: CASES,
		api,
	})
	assert.equal(calls[1].url, '/api/citizen/cases/dossiq/case/case-2')
	assert.equal(
		calls[1].headers['X-Portaliq-Portal'],
		'mijn-alkmaar',
		'the block reads through the adapter',
	)
})

// shared-plans-with-a-caseworker T10: the own-area pages read through the
// generic request, and the plan templates are the serving portal's. Without
// the header the site asked without a portal and offered no template.

test('the generic request names the serving portal too, so Plannen offers its templates', async () => {
	const calls = stubBrowser()
	const api = createPortalApi({ apiBase: '/api', organisationSlug: 'zuiddrecht' }, bearerStore)
	await api.request('GET', '/plans/templates')
	await api.request('POST', '/plans', { templateId: 't1' })
	assert.equal(calls.length, 2)
	for (const call of calls) {
		assert.equal(call.headers['X-Portaliq-Portal'], 'zuiddrecht')
		assert.equal(call.headers.Authorization, 'Bearer token-1')
	}

	const none = stubBrowser()
	await createPortalApi({ apiBase: '/api', organisationSlug: '' }, bearerStore).request('GET', '/plans/templates')
	assert.equal('X-Portaliq-Portal' in none[0].headers, false)
})
