// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The ways into the site for a visitor without an account
// (identity-ways-in-screens): the mailed links' fragments, the proof of work
// the registration form solves in the browser, the identity routes, and the
// sentence for each outcome. Framework-free: tests/ways-in-screens.spec.mjs
// imports it in node, and every network call takes its `fetch` as a
// parameter.

// The translator of the ways in and its strings are in waysInTranslator.js,
// which loads with the screens that use it: the site entry carries only what
// boot needs (captureEmailLink, the doors) (public-bundle-budget, S18).

// What boot needs (the mailed link taken off the address bar, the doors) is in
// waysInBoot.js, so the site entry carries it without the rest of this file
// (public-bundle-budget, site-content S18).
export {
	captureEmailLink,
	hasWayInLink,
	keptContactInvitation,
	takeWayInLink,
	waysInFrom,
} from './waysInBoot.js'

/**
 * How many leading zero bits a digest carries.
 *
 * @param {Uint8Array} bytes The digest.
 * @return {number}
 */

import { withPagePortal } from '../../shared/pagePortal.js'
/**
 *
 * @param bytes
 */
export function leadingZeroBits(bytes) {
	let bits = 0
	for (const byte of bytes) {
		if (byte === 0) {
			bits += 8
			continue
		}
		return bits + Math.clz32(byte) - 24
	}
	return bits
}

/**
 * The fields of a registration, with their defaults.
 *
 * @param {object} request The registration (`email`, `displayName`, `challenge`, `solution`, `contactInvitation`).
 * @return {object} The fields, in the order the server reads them.
 */
function registrationFields(request) {
	const { email, displayName = '', solution = '' } = request
	const { challenge = {}, contactInvitation = '' } = request
	return {
		email,
		displayName,
		contactInvitation,
		...challengeProof(challenge),
		solution,
	}
}

/**
 * Solve the portal's challenge: the first counter whose
 * `sha256(nonce + ':' + counter)` carries `difficulty` leading zero bits, the
 * check PortalChallengeService::solves() makes on the server.
 *
 * @param {string} nonce The issued nonce.
 * @param {number} difficulty The leading zero bits required.
 * @param {SubtleCrypto} subtle The browser's digest.
 * @return {Promise<string>} The solution, or '' when none was found in reach.
 *
 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/tasks.md#T02
 */
export async function solveChallenge(
	nonce,
	difficulty,
	subtle = globalThis.crypto?.subtle,
) {
	if (!subtle || !nonce) {
		return ''
	}
	return searchCounter({ nonce, difficulty, subtle })
}

/**
 * The first counter that solves the challenge, within reach.
 *
 * @param {{nonce: string, difficulty: number, subtle: SubtleCrypto}} challenge The challenge and the digest.
 * @return {Promise<string>} The solution, or '' when none was found in reach.
 */
async function searchCounter({ nonce, difficulty, subtle }) {
	const encoder = new TextEncoder()
	const limit = 2 ** Math.min(30, Math.max(1, difficulty) + 8)
	for (let counter = 0; counter < limit; counter++) {
		const digest = new Uint8Array(
			await subtle.digest('SHA-256', encoder.encode(`${nonce}:${counter}`)),
		)
		if (leadingZeroBits(digest) >= difficulty) {
			return String(counter)
		}
	}
	return ''
}

/**
 * The sentence for a refusal the ways-in routes answer, as an English
 * source key.
 *
 * @param {string} code The refusal code.
 * @return {string} The sentence key.
 *
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-you-can-create-an-account-where-the-portal-allows-it-req-iwi-002
 */
export function wayInRefusalText(code) {
	const texts = {
		registration_off: 'This portal does not take new accounts.',
		domain_not_allowed:
			'This portal takes accounts for some e-mail domains only, and yours is not one of them.',
		invalid_email: 'Check the address and try again.',
		challenge_failed:
			'The check against automated sign-ups did not pass. Try again.',
		activation_not_valid: 'This link is no longer valid.',
		link_not_valid: 'This link is no longer valid.',
		invitation_not_valid: 'This invitation is no longer valid.',
		route_not_offered:
			'Cases of this kind cannot be followed with a case number.',
		link_used: 'This link has already been used. Ask for a new link.',
		address_wrong:
			'That is not the address this link was sent to. Check it and try again.',
		mode_not_offered: 'This portal does not offer sign-in with an e-mail link.',
	}
	return texts[code] || 'That did not work. Try again later.'
}

/**
 * The one sentence after an e-mail link request, known address or not
 * (sign-in-with-an-email-link REQ-IWI-007).
 *
 * @return {string} The sentence key.
 *
 * @spec openspec/changes/archive/2026-11-30-sign-in-with-an-email-link/specs/portal-ways-in/spec.md#requirement-the-e-mail-link-form-reveals-nothing-about-accounts-req-iwi-007
 */
export function emailLinkSentText() {
	return 'If this address is known to us, you will receive a link.'
}

/**
 * What a visitor reads after a registration was accepted.
 *
 * @param {string} awaiting The policy the server answered: `activation` or `approval`.
 * @return {string} The sentence key.
 *
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-you-can-create-an-account-where-the-portal-allows-it-req-iwi-002
 */
export function registrationOutcomeText(awaiting) {
	if (awaiting === 'activation') {
		return 'We sent you an e-mail. Follow the link in it to activate your account.'
	}
	return 'We will let you know when your account is ready.'
}

/**
 * The sentence after an activation or an accepted invitation (design D5).
 *
 * @param {Function} t The translator.
 * @param {string} emailSignIn The label of the e-mail sign-in, or ''.
 * @return {string}
 */
export function readyText(t, emailSignIn) {
	return emailSignIn
		? t('Your account is ready. Sign in with {provider}.', {
				provider: emailSignIn,
			})
		: t('Your account is ready. You can sign in now.')
}

/**
 * The fields of a case a reference session may show: the projected ones,
 * without the record's own bookkeeping.
 *
 * @param {object} record The case as the case app projects it.
 * @return {Array<{key: string, value: string}>}
 *
 * @spec openspec/specs/portal-ways-in/spec.md#requirement-a-case-number-and-an-e-mail-address-open-one-case-req-iwi-003
 */
export function referenceCaseFields(record) {
	return Object.entries(record || {})
		.filter(
			([key]) =>
				!key.startsWith('@')
				&& !key.startsWith('_')
				&& key !== 'id'
				&& key !== 'uuid',
		)
		.map(([key, value]) => ({ key, value: shown(value) }))
}

/**
 * One value as a line of text.
 *
 * @param {*} value The value.
 * @return {string}
 */
function shown(value) {
	if (Array.isArray(value)) {
		return value.map(shown).join(', ')
	}
	if (value !== null && typeof value === 'object') {
		return Object.values(value)
			.filter((part) => part === null || typeof part !== 'object')
			.map((part) => String(part ?? ''))
			.join(' ')
	}
	return String(value ?? '')
}

/**
 * The call that POSTs a JSON body and reads the answer as `{ok, status, error, data}`.
 *
 * @param {Function} fetchImpl `fetch`.
 * @return {function(string, object): Promise<object>} Takes the route and the body.
 */
function poster(fetchImpl) {
	return (url, body) => postJson(fetchImpl, { url, body })
}

/**
 * The browser's fetch, looked up when called so a spec can replace it.
 *
 * @param {...any} args
 */
const browserFetch = (...args) => fetch(...args)

/** The headers of a request that asks for JSON. */
const ACCEPT_JSON = { Accept: 'application/json' }

/** The headers of a request that sends and asks for JSON. */
const JSON_HEADERS = { ...ACCEPT_JSON, 'Content-Type': 'application/json' }

/**
 * The query of a challenge request.
 *
 * @param {string} surface The surface the challenge is for.
 * @param {string|null} portal The portal, if any.
 * @return {string} The query string.
 */
function challengeQuery(surface, portal) {
	return new URLSearchParams({ surface, portal: portal || '' }).toString()
}

/**
 * Read the portal's challenge; null when it cannot be read.
 *
 * @param {Function} fetchImpl The fetch to use.
 * @param {string} url The challenge address.
 * @return {Promise<object|null>} The challenge, or null.
 */
async function readChallenge(fetchImpl, url) {
	try {
		const response = await fetchImpl(url, { headers: ACCEPT_JSON })
		return response.ok ? await response.json() : null
	} catch {
		return null
	}
}

/**
 * POST a JSON body and read the answer as `{ok, status, error, data}`.
 *
 * @param {Function} fetchImpl `fetch`.
 * @param {{url: string, body: object}} request The route and the body.
 * @return {Promise<object>}
 */
async function postJson(fetchImpl, request) {
	const { url, body } = request
	try {
		const response = await fetchImpl(url, {
			method: 'POST',
			headers: JSON_HEADERS,
			body: JSON.stringify(body),
		})
		return await answerOf(response)
	} catch {
		return { ok: false, status: 0, error: '', data: {} }
	}
}

/**
 * The answer of a posted request: its status and its JSON body, if any.
 *
 * @param {Response} response The response.
 * @return {Promise<{ok: boolean, status: number, error: string, data: object}>} The answer.
 */
async function answerOf(response) {
	const data = await response.json().catch(() => ({}))
	return {
		ok: response.ok,
		status: response.status,
		error: (data && data.error) || '',
		data: data || {},
	}
}

/**
 * What a registration sends back of the portal's challenge.
 *
 * @param {{nonce?: string, expiresAt?: number, signature?: string}} challenge The challenge.
 * @return {{nonce: string, expiresAt: number, signature: string}} The proof fields.
 */
function challengeProof(challenge) {
	return {
		nonce: challenge.nonce || '',
		expiresAt: challenge.expiresAt || 0,
		signature: challenge.signature || '',
	}
}

/**
 * Put the honeypot's value under its field, when the form had one.
 *
 * @param {object} body The body, added to.
 * @param {{field: string, value: string}|null} honeypot The honeypot.
 * @return {void}
 */
function fillHoneypot(body, honeypot) {
	if (honeypot && honeypot.field) {
		body[honeypot.field] = honeypot.value || ''
	}
}

/**
 * The identity routes for one portal.
 *
 * @param {string} authBase The portal API base (`.../portal/api`).
 * @param {string} portal The serving portal's slug, or ''.
 * @param {Function} fetchImpl `fetch`, replaceable in tests.
 * @return {object} The calls.
 *
 * @spec openspec/changes/archive/2026-10-02-identity-ways-in-screens/tasks.md#T02
 */
export function waysInApi(authBase, portal, fetchImpl = browserFetch) {
	const post = poster(fetchImpl)
	return {
		async challenge(surface) {
			const query = challengeQuery(surface, portal)
			const url = `${authBase}/identity/challenge?${query}`
			return readChallenge(fetchImpl, url)
		},
		registerAccount(request) {
			const body = { portal: portal || '', ...registrationFields(request) }
			fillHoneypot(body, request.honeypot ?? null)
			return post(`${authBase}/identity/register`, body)
		},
		async contactInvitationEmail(token) {
			const answer = await post(`${authBase}/identity/contact-invitation`, {
				portal: portal || '',
				token,
			})
			return answer.ok ? String(answer.data.email || '') : ''
		},
		activateAccount(token) {
			return post(`${authBase}/identity/activate`, { token })
		},
		requestReferenceLink({ register, schema, caseType, caseReference, email }) {
			return post(`${authBase}/identity/reference-link`, {
				portal: portal || '',
				register,
				schema,
				caseType,
				caseReference,
				email,
			})
		},
		redeemReferenceLink(token) {
			return post(`${authBase}/identity/reference-link/redeem`, { token })
		},
		async referenceCase(bearer) {
			try {
				const response = await fetchImpl(
					`${authBase}/identity/reference-case`,
					{
						headers: withPagePortal({
							Accept: 'application/json',
							Authorization: `Bearer ${bearer}`,
						}),
					},
				)
				return response.ok ? await response.json() : null
			} catch {
				return null
			}
		},
		requestEmailLink(email) {
			return post(`${authBase}/identity/email-link`, {
				portal: portal || '',
				email,
			})
		},
		describeEmailLink(token) {
			return post(`${authBase}/identity/email-link/describe`, { token })
		},
		redeemEmailLink({ token, nonce, email = '' }) {
			return post(`${authBase}/identity/email-link/redeem`, {
				token,
				nonce,
				email,
			})
		},
		acceptInvitation(token) {
			return post(`${authBase}/identity/invitation/accept`, { token })
		},
	}
}
