#!/usr/bin/env node
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The operator's client sign-in links screen (portaliq#5772): the body it
// saves, how it reads the server's answers, and its place on the portal page.
//
// @spec openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	createPortalClientSignin,
	linkBody,
} from '../src/lib/portalClientSignin.js'

/**
 * The api over a transport answering one status and body.
 *
 * @param {number} status The status.
 * @param {object} data The body.
 * @param {Array} calls Records each call.
 * @return {object} The api.
 */
function api(status, data, calls = []) {
	const answer = async (method, url, body) => {
		calls.push({ method, url, body })
		if (status >= 400) {
			const error = new Error('HTTP ' + status)
			error.response = { status, data }
			throw error
		}
		return { data }
	}
	return createPortalClientSignin({
		get: (url) => answer('GET', url),
		put: (url, body) => answer('PUT', url, body),
		url: (path, params) => path.replace('{slug}', params.slug),
	})
}

test('the operator sets a link: the trimmed fields go to the client-signin route', async () => {
	const calls = []
	const links = [{ clientOrganisation: 'zuiddrecht', provider: 'Entra ID', domain: 'zuiddrecht.nl', since: '2024-05-02' }]
	const body = linkBody({ clientOrganisation: ' zuiddrecht ', provider: 'Entra ID ', domain: 'zuiddrecht.nl', since: '2024-05-02' })
	const result = await api(200, { organisation: 'conduction', links }, calls).save('mijn-conduction', body)
	assert.deepEqual(calls, [{ method: 'PUT', url: '/api/portals/mijn-conduction/client-signin', body: { clientOrganisation: 'zuiddrecht', provider: 'Entra ID', domain: 'zuiddrecht.nl', since: '2024-05-02' } }])
	assert.equal(result.outcome, 'saved')
	assert.deepEqual(result.settings.links, links)
})

test('removing a link sends the client with an empty provider, domain and date', () => {
	assert.deepEqual(
		linkBody({ clientOrganisation: 'zuiddrecht', provider: 'Entra ID', domain: 'zuiddrecht.nl', since: '2024-05-02' }, true),
		{ clientOrganisation: 'zuiddrecht', provider: '', domain: '', since: '' },
	)
})

test('a refused field reads as invalid, anything else as failed, and a refused load as an error', async () => {
	assert.deepEqual(await api(422, { error: 'invalid_domain' }).save('p', {}), { outcome: 'invalid', field: 'invalid_domain' })
	assert.deepEqual(await api(404, { error: 'portal_not_found' }).save('p', {}), { outcome: 'failed' })
	assert.deepEqual(await api(502, { error: 'save_failed' }).save('p', {}), { outcome: 'failed' })
	assert.deepEqual(await api(404, { error: 'portal_not_found' }).load('p'), { state: 'error', settings: null })
	assert.deepEqual(await api(200, {}).load(''), { state: 'error', settings: null })
	assert.equal((await api(200, { links: [] }).load('p')).state, 'ready')
})

test('the portal page places the screen after the Sign in settings, and the widget is registered', () => {
	const manifest = JSON.parse(readFileSync(new URL('../src/manifest.json', import.meta.url), 'utf8'))
	const ids = JSON.stringify(manifest).match(/"id":"portal-settings-(signin|client-signin)"/gu)
	assert.deepEqual(ids, ['"id":"portal-settings-signin"', '"id":"portal-settings-client-signin"'])
	const registry = readFileSync(new URL('../src/registry.js', import.meta.url), 'utf8')
	assert.match(registry, /PortalClientSignin: \{/u)
	assert.match(registry, /import\('\.\/widgets\/PortalClientSignin\.vue'\)/u)
})
