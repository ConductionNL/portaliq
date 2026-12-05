// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Signing in and security on My details (board zuidwaard/PtAccount,
// sign-out-on-a-device): device names and lines, the three portal API calls,
// and every string the card uses in Dutch and English.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { createPortalApi } from '../src/shared/portalApi.js'
import { deviceMeta, deviceTitle, signedInByEmailLink } from '../src/site/pages/e/signInDevices.js'
import strings from '../src/site/pages/e/strings.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
function nl (key, vars = {}) {
  return (strings.nl[key] ?? key).replace(/\{(\w+)\}/g, (_, name) => vars[name] ?? `{${name}}`)
}

test('the board names: a phone by its system, a computer and a tablet by their browser', () => {
	assert.equal(deviceTitle({ kind: 'phone', system: 'Android', browser: 'Chrome' }, nl), 'Telefoon, Android')
	assert.equal(deviceTitle({ kind: 'computer', system: 'Linux', browser: 'Firefox' }, nl), 'Computer, Firefox')
	assert.equal(deviceTitle({ kind: 'tablet', system: 'iPadOS', browser: 'Safari' }, nl), 'Tablet, Safari')
	assert.equal(deviceTitle({ kind: '', system: '', browser: '' }, nl), 'Onbekend apparaat')
	assert.equal(deviceTitle(null, nl), 'Onbekend apparaat')
})

test('the line: today with its time, an earlier day without the year, and when it signed in', () => {
	const today = new Date(2026, 11, 2, 12, 0)
	const row = {
		lastActive: new Date(2026, 11, 2, 7, 58).toISOString(),
		signedIn: new Date(2026, 10, 24, 9, 0).toISOString(),
	}
	assert.equal(deviceMeta(row, nl, 'nl', today), 'Laatst actief vandaag 07:58 · ingelogd op 24 november')
	const older = { lastActive: new Date(2026, 10, 28, 20, 12).toISOString(), signedIn: '' }
	assert.equal(deviceMeta(older, nl, 'nl', today), 'Laatst actief 28 november 20:12')
	assert.equal(deviceMeta({}, nl, 'nl', today), '')
})

test('the portal API reads the devices and signs one or all out with the bearer', async () => {
	const calls = []
	globalThis.fetch = async (url, init = {}) => {
		calls.push([init.method || 'GET', url, init.headers?.Authorization])
		const body = (init.method || 'GET') === 'GET'
			? { devices: [{ id: 'a', current: true }] }
			: { revoked: 2, complete: true }
		return { ok: true, status: 200, json: async () => body }
	}
	const api = createPortalApi({ apiBase: '/apps/portaliq/portal/api' }, { getToken: () => 'tok', setToken: () => {} })
	assert.deepEqual(await api.fetchSignInDevices(), [{ id: 'a', current: true }])
	assert.equal((await api.signOutDevice('x/y')).ok, true)
	const all = await api.signOutEverywhere()
	assert.equal(all.data.complete, true)
	assert.deepEqual(calls, [
		['GET', '/apps/portaliq/portal/api/session/devices', 'Bearer tok'],
		['DELETE', '/apps/portaliq/portal/api/session/devices/x%2Fy', 'Bearer tok'],
		['DELETE', '/apps/portaliq/portal/api/session/devices', 'Bearer tok'],
	])
})

test('a refused read is no list, so the card says it could not load them', async () => {
	globalThis.fetch = async () => ({ ok: false, status: 503, json: async () => ({}) })
	const api = createPortalApi({ apiBase: '/x' }, { getToken: () => 'tok', setToken: () => {} })
	assert.equal(await api.fetchSignInDevices(), null)
})

test('every string of the card is in Dutch and English, the Dutch differs, no em-dash', () => {
	const sources = ['SignInSecurity.vue', 'signInDevices.js']
		.map((name) => readFileSync(join(ROOT, 'src', 'site', 'pages', 'e', name), 'utf8'))
		.join('\n')
	const keys = new Set()
	for (const match of sources.matchAll(/\bt\(\s*'((?:[^'\\]|\\.)+)'/g)) {
		keys.add(match[1].replace(/\\'/g, "'"))
	}
	for (const kind of ['Phone', 'Tablet', 'Computer']) {
		keys.add(kind)
	}
	assert.ok(keys.size > 10)
	for (const key of keys) {
		assert.ok(strings.nl[key], `nl: ${key}`)
		assert.ok(strings.en[key], `en: ${key}`)
		assert.ok(!strings.nl[key].includes('—'), key)
	}
	assert.equal(strings.nl['Sign out everywhere'], 'Overal uitloggen')
	assert.equal(strings.nl['This device'], 'Dit apparaat')
})

test('Mijn Zuidwaard says it with je', () => {
	const site = JSON.parse(readFileSync(join(ROOT, 'lib', 'Settings', 'sites', 'mijn-zuidwaard.json'), 'utf8'))
	const texts = site.portal.texts.nl
	assert.equal(texts["Is there a device you do not recognise? Sign out everywhere and call us."], 'Herken je een apparaat niet? Log overal uit en bel ons.')
})

test('a device that came in by an e-mail link says so, and the card explains the link', () => {
	const today = new Date(2026, 11, 2, 12, 0)
	const row = {
		lastActive: new Date(2026, 11, 2, 7, 58).toISOString(),
		signedIn: new Date(2026, 10, 24, 9, 0).toISOString(),
		way: 'email-link',
	}
	assert.equal(deviceMeta(row, nl, 'nl', today), 'Laatst actief vandaag 07:58 · ingelogd via de link van 24 november')
	assert.equal(signedInByEmailLink([{ current: true, way: 'email-link' }]), true)
	assert.equal(signedInByEmailLink([{ current: false, way: 'email-link' }, { current: true, way: '' }]), false)
	assert.equal(signedInByEmailLink(null), false)
})
