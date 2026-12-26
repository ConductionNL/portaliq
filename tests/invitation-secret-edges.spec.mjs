/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The edges of the shared invitation secret: a fragment that does not decode,
 * storage that refuses, an address bar that cannot be rewritten, what a held
 * invitation tells a visitor, and which answers settle an invitation.
 */

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	acceptedNotice,
	decodedSecret,
	forgetSecret,
	heldInvitation,
	keepInvitationSecret,
	keptSecret,
	noLongerValid,
	refusedNotice,
	settlesInvitation,
} from '../src/shared/invitationSecret.js'

const LINK = { pattern: /#claim=([^&]+)/, key: 'portaliq.claim' }
const t = (text) => `[${text}]`

/**
 * Storage that throws on every call.
 *
 * @return {object} The storage.
 */
function refusingStorage() {
	const refuse = () => {
		throw new Error('SecurityError')
	}
	return { getItem: refuse, setItem: refuse, removeItem: refuse }
}

test('a fragment that does not decode is no secret, and nothing is stored', () => {
	assert.equal(decodedSecret('%E0%A4%A'), '')
	const stored = []
	const page = {
		location: { hash: '#claim=%E0%A4%A', pathname: '/p', search: '' },
		history: { replaceState: () => {} },
		storage: { setItem: (...a) => stored.push(a) },
	}

	assert.equal(keepInvitationSecret(LINK, page), '')
	assert.deepEqual(stored, [])
})

test('the secret is kept even when the address bar cannot be rewritten or storage refuses', () => {
	const page = {
		location: { hash: '#claim=abc%20def', pathname: '/p', search: '?x=1' },
		history: {
			replaceState: () => {
				throw new Error('denied')
			},
		},
		storage: refusingStorage(),
	}

	assert.equal(keepInvitationSecret(LINK, page), 'abc def')
})

test('an address without the fragment keeps nothing and leaves the address alone', () => {
	let rewritten = false
	const page = {
		location: { hash: '#other=1' },
		history: { replaceState: () => (rewritten = true) },
	}

	assert.equal(keepInvitationSecret(LINK, page), '')
	assert.equal(rewritten, false)
})

test('reading and forgetting refused storage answers nothing and never throws', () => {
	assert.equal(keptSecret(refusingStorage(), 'k'), '')
	assert.equal(keptSecret(undefined, 'k'), '')
	assert.doesNotThrow(() => forgetSecret(refusingStorage(), 'k'))
})

test('a held invitation asks a signed-out visitor to sign in, and says nothing to a signed-in one', () => {
	const storage = { getItem: () => 's3cret' }

	assert.deepEqual(heldInvitation({ storage, session: null, t }, 'k'), {
		secret: 's3cret',
		notice: {
			role: 'status',
			text: '[Sign in to accept your invitation.]',
			claimed: false,
		},
	})
	assert.deepEqual(heldInvitation({ storage, session: { uid: 'u' }, t }, 'k'), {
		secret: 's3cret',
		notice: false,
	})
	assert.deepEqual(
		heldInvitation({ storage: { getItem: () => null }, session: null, t }, 'k'),
		{
			secret: '',
			notice: null,
		},
	)
})

test('the notices carry their role and whether the invitation was claimed', () => {
	assert.deepEqual(acceptedNotice('Ok'), {
		role: 'status',
		text: 'Ok',
		claimed: true,
	})
	assert.deepEqual(refusedNotice('No'), {
		role: 'alert',
		text: 'No',
		claimed: false,
	})
	assert.deepEqual(noLongerValid(t), {
		role: 'alert',
		text: '[This invitation is no longer valid. Ask for a new one.]',
		claimed: false,
	})
})

test('a success or a refusal settles an invitation; a server error does not', () => {
	assert.equal(settlesInvitation({ ok: true, status: 200 }), true)
	assert.equal(settlesInvitation({ ok: false, status: 400 }), true)
	assert.equal(settlesInvitation({ ok: false, status: 499 }), true)
	assert.equal(settlesInvitation({ ok: false, status: 500 }), false)
	assert.equal(settlesInvitation({ ok: false, status: 0 }), false)
})
