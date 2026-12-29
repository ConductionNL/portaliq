// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// Signing in with a passkey on the account card (passkey-sign-in-on-the-card).
// The portal drives the instance's own passwordless sign-in
// (`/login/webauthn/start` and `/login/webauthn/finish`), with the same
// request token the password form posts, and on success sends the browser to
// the account route, which mints the portal session as after the password
// form. Imports nothing, so node specs run it as is.

/**
 * Whether this browser can sign in with a passkey at all.
 *
 * @param {object} [win] The window; the global one when left out.
 * @return {boolean} True when WebAuthn is there.
 * @spec openspec/changes/passkey-sign-in-on-the-card/specs/portal-ways-in/spec.md#scenario-no-passkey-support-offers-no-button
 */
export function passkeySupported(
	win = typeof window === 'undefined' ? undefined : window,
) {
	return Boolean(
		win
		&& typeof win.PublicKeyCredential === 'function'
		&& win.navigator
		&& win.navigator.credentials
		&& typeof win.navigator.credentials.get === 'function',
	)
}

/**
 * The instance's passwordless sign-in, next to its password sign-in.
 *
 * @param {string} login The instance's sign-in (`<root>/login`), from platformAddresses().
 * @return {{start: string, finish: string}} Where the passkey sign-in starts and finishes.
 * @spec openspec/changes/passkey-sign-in-on-the-card/specs/portal-ways-in/spec.md#scenario-a-resident-signs-in-with-a-passkey
 */
export function webauthnAddresses(login) {
	const root = String(login || '').replace(/\/login$/, '')
	return {
		start: `${root}/login/webauthn/start`,
		finish: `${root}/login/webauthn/finish`,
	}
}

/**
 * Bytes from base64 or base64url text, as the instance writes a challenge and a credential id.
 *
 * @param {string} text The encoded bytes.
 * @return {Uint8Array} The bytes.
 */
export function bytesFrom(text) {
	const plain = String(text || '')
		.replace(/-/g, '+')
		.replace(/_/g, '/')
		.replace(/=+$/, '')
	const binary = atob(plain + '='.repeat((4 - (plain.length % 4)) % 4))
	return Uint8Array.from(binary, (c) => c.charCodeAt(0))
}

/**
 * Base64url text of bytes, as the instance reads a passkey's answer.
 *
 * @param {ArrayBuffer|ArrayBufferView|null|undefined} bytes The bytes.
 * @return {string} The text, '' for none.
 */
export function base64url(bytes) {
	if (!bytes) {
		return ''
	}
	const view = ArrayBuffer.isView(bytes)
		? new Uint8Array(bytes.buffer, bytes.byteOffset, bytes.byteLength)
		: new Uint8Array(bytes)
	let binary = ''
	for (const byte of view) {
		binary += String.fromCharCode(byte)
	}
	return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
}

/**
 * The options the browser asks the passkey with, from the instance's answer to start.
 *
 * @param {object} json The request options as the instance sends them.
 * @return {object} The same options, with the challenge and credential ids as bytes.
 */
export function requestOptions(json) {
	const options = { ...(json || {}) }
	options.challenge = bytesFrom(options.challenge)
	if (Array.isArray(options.allowCredentials)) {
		options.allowCredentials = options.allowCredentials.map((credential) => ({
			...credential,
			id: bytesFrom(credential.id),
		}))
	}
	return options
}

/**
 * The passkey's answer as the instance's finish reads it.
 *
 * @param {object} credential The credential `navigator.credentials.get` gave.
 * @return {object} The answer, every byte field as base64url text.
 */
export function credentialJson(credential) {
	const response = credential.response || {}
	return {
		id: credential.id,
		rawId: base64url(credential.rawId),
		type: credential.type,
		response: {
			authenticatorData: base64url(response.authenticatorData),
			clientDataJSON: base64url(response.clientDataJSON),
			signature: base64url(response.signature),
			userHandle: base64url(response.userHandle) || null,
		},
		clientExtensionResults:
			typeof credential.getClientExtensionResults === 'function'
				? credential.getClientExtensionResults()
				: {},
	}
}

/**
 * Sign in with a passkey. Every way it can end other than signed in (the
 * resident cancels, the passkey is not known, the instance refuses) is the
 * same false, so the card shows the password form's own failure message.
 *
 * @param {object} ask What the sign-in needs.
 * @param {string} ask.loginName The login name as typed on the card.
 * @param {string} ask.token The instance's request token.
 * @param {{start: string, finish: string}} ask.addresses From webauthnAddresses().
 * @param {typeof fetch} [ask.fetchImpl] The fetch to use.
 * @param {{get: (options: object) => Promise<object|null>}} [ask.credentials] The browser's credentials container.
 * @return {Promise<boolean>} True when the instance signed the resident in.
 * @spec openspec/changes/passkey-sign-in-on-the-card/specs/portal-ways-in/spec.md#scenario-a-resident-signs-in-with-a-passkey
 * @spec openspec/changes/passkey-sign-in-on-the-card/specs/portal-ways-in/spec.md#scenario-a-failed-passkey-sign-in-says-so-plainly
 */
export async function signInWithPasskey({
	loginName,
	token,
	addresses,
	fetchImpl = fetch,
	credentials,
}) {
	const post = (url, body) =>
		fetchImpl(url, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				Accept: 'application/json',
				'Content-Type': 'application/json',
				requesttoken: token,
			},
			body: JSON.stringify(body),
		})
	try {
		const started = await post(addresses.start, { loginName })
		if (!started.ok) {
			return false
		}
		const container = credentials || globalThis.navigator?.credentials
		const credential = await container.get({
			publicKey: requestOptions(await started.json()),
		})
		if (!credential) {
			return false
		}
		const finished = await post(addresses.finish, {
			data: JSON.stringify(credentialJson(credential)),
		})
		return finished.ok
	} catch {
		return false
	}
}
