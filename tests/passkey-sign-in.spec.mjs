// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A resident signs in with a passkey on the account card
// (passkey-sign-in-on-the-card): the portal drives the instance's own
// passwordless sign-in and every failure is the password form's message.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	base64url,
	bytesFrom,
	credentialJson,
	passkeySupported,
	requestOptions,
	signInWithPasskey,
	webauthnAddresses,
} from '../src/site/lib/passkeySignIn.js'

const ADDRESSES = {
	start: '/index.php/login/webauthn/start',
	finish: '/index.php/login/webauthn/finish',
}

/**
 * A fetch that answers each address in turn and records what was sent.
 *
 * @param {Record<string, {ok: boolean, body?: object}>} answers Address to answer.
 * @return {{fetchImpl: (url: string, init: object) => Promise<object>, calls: Array<{url: string, init: object}>}}
 */
function fakeFetch(answers) {
	const calls = []
	const fetchImpl = async (url, init) => {
		calls.push({ url, init })
		const answer = answers[url] || { ok: false }
		return { ok: answer.ok, json: async () => answer.body || {} }
	}
	return { fetchImpl, calls }
}

const CREDENTIAL = {
	id: 'cred-1',
	rawId: Uint8Array.from([1, 2, 255]).buffer,
	type: 'public-key',
	response: {
		authenticatorData: Uint8Array.from([9]).buffer,
		clientDataJSON: new TextEncoder().encode('{"c":1}').buffer,
		signature: Uint8Array.from([250, 251]).buffer,
		userHandle: null,
	},
	getClientExtensionResults: () => ({}),
}

test('the passkey sign-in sits next to the instance sign-in, under the same sub-folder', () => {
	assert.deepEqual(webauthnAddresses('/index.php/login'), ADDRESSES)
	assert.deepEqual(webauthnAddresses('/cloud/login'), {
		start: '/cloud/login/webauthn/start',
		finish: '/cloud/login/webauthn/finish',
	})
})

test('bytes travel as base64url both ways, and base64 with padding is read too', () => {
	assert.equal(base64url(Uint8Array.from([251, 255, 191])), '-_-_')
	assert.equal(base64url(null), '')
	assert.deepEqual([...bytesFrom('-_-_')], [251, 255, 191])
	assert.deepEqual([...bytesFrom('+/+/')], [251, 255, 191])
	assert.deepEqual([...bytesFrom('AQ==')], [1])
})

test('the request options carry the challenge and the allowed credentials as bytes', () => {
	const options = requestOptions({
		challenge: 'AQI',
		rpId: 'example.org',
		allowCredentials: [{ type: 'public-key', id: 'AwQ' }],
	})
	assert.deepEqual([...options.challenge], [1, 2])
	assert.deepEqual([...options.allowCredentials[0].id], [3, 4])
	assert.equal(options.rpId, 'example.org')
})

test('the passkey answer goes to the instance as base64url text', () => {
	const json = credentialJson(CREDENTIAL)
	assert.equal(json.rawId, 'AQL_')
	assert.equal(json.response.signature, '-vs')
	assert.equal(json.response.userHandle, null)
	assert.equal(json.type, 'public-key')
})

test('Scenario: a resident signs in with a passkey', async () => {
	const { fetchImpl, calls } = fakeFetch({
		[ADDRESSES.start]: {
			ok: true,
			body: { challenge: 'AQI', allowCredentials: [] },
		},
		[ADDRESSES.finish]: { ok: true },
	})
	let asked = null
	const credentials = {
		get: async (opts) => {
			asked = opts
			return CREDENTIAL
		},
	}
	const signedIn = await signInWithPasskey({
		loginName: 'anna@example.org',
		token: 'tok',
		addresses: ADDRESSES,
		fetchImpl,
		credentials,
	})
	assert.equal(signedIn, true)
	assert.deepEqual(
		calls.map((c) => c.url),
		[ADDRESSES.start, ADDRESSES.finish],
	)
	assert.deepEqual(JSON.parse(calls[0].init.body), {
		loginName: 'anna@example.org',
	})
	assert.equal(calls[0].init.headers.requesttoken, 'tok')
	assert.equal(calls[1].init.headers.requesttoken, 'tok')
	assert.equal(JSON.parse(JSON.parse(calls[1].init.body).data).id, 'cred-1')
	assert.deepEqual([...asked.publicKey.challenge], [1, 2])
})

test('Scenario: a failed passkey sign-in says so plainly, whatever ended it', async () => {
	const started = { [ADDRESSES.start]: { ok: true, body: { challenge: 'AQI' } } }
	const cancel = {
		get: async () => {
			throw new DOMException('cancelled', 'NotAllowedError')
		},
	}
	const known = { get: async () => CREDENTIAL }
	const ask = { loginName: 'anna', token: 't', addresses: ADDRESSES }
	// The resident cancels on their device.
	assert.equal(
		await signInWithPasskey({
			...ask,
			...fakeFetch(started),
			credentials: cancel,
		}),
		false,
	)
	// The instance does not know the passkey.
	assert.equal(
		await signInWithPasskey({
			...ask,
			...fakeFetch({ ...started, [ADDRESSES.finish]: { ok: false } }),
			credentials: known,
		}),
		false,
	)
	// The instance offers no passwordless sign-in.
	const refused = fakeFetch({})
	assert.equal(
		await signInWithPasskey({ ...ask, ...refused, credentials: known }),
		false,
	)
	assert.equal(refused.calls.length, 1, 'no device prompt after a refused start')
	// The browser gives no credential.
	assert.equal(
		await signInWithPasskey({
			...ask,
			...fakeFetch(started),
			credentials: { get: async () => null },
		}),
		false,
	)
})

test('Scenario: no passkey support offers no button', () => {
	assert.equal(passkeySupported(undefined), false)
	assert.equal(
		passkeySupported({ navigator: { credentials: { get() {} } } }),
		false,
	)
	assert.equal(
		passkeySupported({ PublicKeyCredential: function () {}, navigator: {} }),
		false,
	)
	assert.equal(
		passkeySupported({
			PublicKeyCredential: function () {},
			navigator: { credentials: { get() {} } },
		}),
		true,
	)

	const card = readFileSync(
		new URL('../src/site/components/chrome/PasswordSignIn.vue', import.meta.url),
		'utf8',
	)
	assert.match(card, /v-if="showPasskey"/)
	assert.match(card, /return this\.passkeyLabel !== '' && passkeySupported\(\)/)
	assert.match(card, /passkeyLabel: \{ type: String, default: '' \}/)
	// The failure is the password form's own message, the same `failed` flag.
	assert.match(
		card,
		/this\.sending = false\n\t\t\tthis\.failed = true\n\t\t\},\n\n\t\t\/\*\*\n\t\t \* Fetch the request token, then drive/,
	)

	const page = readFileSync(
		new URL('../src/site/components/chrome/SignInPage.vue', import.meta.url),
		'utf8',
	)
	assert.ok(
		page.includes(':passkeyLabel="way.card.passkey || \'\'"'),
		'the card turns it on with `passkey`',
	)
	const words = readFileSync(
		new URL('../lib/Service/Cms/PortalSignInText.php', import.meta.url),
		'utf8',
	)
	assert.ok(words.includes("'passkey',"), 'the card key reaches the page')
})
