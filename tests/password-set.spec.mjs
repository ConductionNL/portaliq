// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// portal-own-sign-in-page: the new-password step of the portal's own reset.
// A mailed link carries the account and the token in the page's address; the
// page posts the new password and tells a bad link from a refused password.
//
// Usage:
//   node --test tests/password-set.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import {
	resetLinkOf,
	setNewPassword,
	takeResetLink,
} from '../src/site/lib/passwordSignIn.js'

const ask = {
	url: '/index.php/apps/portaliq/portal/api/identity/password-reset',
	portal: 'mijn-conduction',
	userId: 'fenna',
	token: 'tok',
	password: 'new-secret',
}

test('a link needs both the account and the token', () => {
	assert.deepEqual(resetLinkOf('#resetUser=fenna&resetToken=tok'), {
		userId: 'fenna',
		token: 'tok',
	})
	assert.equal(resetLinkOf('#resetUser=fenna'), null)
	assert.equal(resetLinkOf('#resetToken=tok'), null)
	assert.equal(resetLinkOf(''), null)
})

test('the new password is posted to the set route with the link and the portal', async () => {
	let seen
	const fetchImpl = async (url, init) => {
		seen = { url, init }
		return { ok: true, status: 200 }
	}
	assert.equal(await setNewPassword(ask, fetchImpl), 'done')
	assert.equal(seen.url, `${ask.url}/set`)
	assert.equal(seen.init.method, 'POST')
	assert.deepEqual(JSON.parse(seen.init.body), {
		portal: 'mijn-conduction',
		userId: 'fenna',
		token: 'tok',
		password: 'new-secret',
	})
})

test('a bad link, a refused password and a failed request are told apart', async () => {
	const answer = (status) => async () => ({ ok: false, status })
	assert.equal(await setNewPassword(ask, answer(400)), 'invalid')
	assert.equal(await setNewPassword(ask, answer(422)), 'refused')
	assert.equal(await setNewPassword(ask, answer(500)), 'failed')
	assert.equal(
		await setNewPassword(ask, async () => {
			throw new Error('offline')
		}),
		'failed',
	)
})

test('the mailed link is read from the fragment and taken out of the address bar', () => {
	const replaced = []
	const win = {
		location: {
			hash: '#resetUser=fenna&resetToken=tok',
			pathname: '/mijn',
			search: '?a=1',
		},
		history: { replaceState: (...args) => replaced.push(args) },
	}
	assert.deepEqual(takeResetLink(win), { userId: 'fenna', token: 'tok' })
	assert.deepEqual(replaced, [[null, '', '/mijn?a=1']])
})

test('a page opened without the link keeps its address', () => {
	const replaced = []
	const win = {
		location: { hash: '', pathname: '/mijn', search: '' },
		history: { replaceState: (...args) => replaced.push(args) },
	}
	assert.equal(takeResetLink(win), null)
	assert.deepEqual(replaced, [])
	assert.equal(takeResetLink(undefined), null)
})
