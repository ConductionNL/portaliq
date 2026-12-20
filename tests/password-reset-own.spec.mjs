// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// "Vergeten?" on the portal's own sign-in page starts the portal's own reset,
// never the platform's lost-password page (client-password-reset-in-the-portal).

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { requestReset, resetAddress } from '../src/site/lib/passwordSignIn.js'

test('the reset sits beside the account route, for the portal it names', () => {
	assert.deepEqual(
		resetAddress('/index.php/apps/portaliq/portal/api/session/nextcloud?portal=mijn-conduction&returnTo=%2F'),
		{ url: '/index.php/apps/portaliq/portal/api/identity/password-reset', portal: 'mijn-conduction' },
	)
	assert.deepEqual(resetAddress('/apps/portaliq/portal/api/session/nextcloud'), {
		url: '/apps/portaliq/portal/api/identity/password-reset',
		portal: '',
	})
})

test('another host or another route has no own reset', () => {
	assert.equal(resetAddress('https://evil.example/apps/portaliq/portal/api/session/nextcloud').url, '')
	assert.equal(resetAddress('//evil.example/x/session/nextcloud').url, '')
	assert.equal(resetAddress('/apps/portaliq/portal/api/session/oidc/start').url, '')
	assert.equal(resetAddress('').url, '')
})

test('the request posts the portal and the address, and only a refusal fails', async () => {
	const calls = []
	const ok = await requestReset({ url: '/r', portal: 'p', email: 'a@b.nl' }, async (url, init) => {
		calls.push([url, init.method, JSON.parse(init.body)])
		return { ok: true }
	})
	assert.equal(ok, true)
	assert.deepEqual(calls, [['/r', 'POST', { portal: 'p', email: 'a@b.nl' }]])
	assert.equal(await requestReset({ url: '/r', portal: 'p', email: 'x' }, async () => ({ ok: false })), false)
	assert.equal(
		await requestReset({ url: '/r', portal: 'p', email: 'x' }, async () => {
			throw new Error('offline')
		}),
		false,
	)
})

test('the form offers the own reset before the platform link', () => {
	const source = readFileSync(new URL('../src/site/components/chrome/PasswordSignIn.vue', import.meta.url), 'utf8')
	assert.ok(source.indexOf('v-if="ownReset"') < source.indexOf('v-else-if="lostPasswordUrl"'))
	assert.ok(source.includes('data-testid="site-signin-reset-form"'))
	assert.ok(source.includes('role="status"'))
})
