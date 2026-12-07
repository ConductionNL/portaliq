#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// signed-in-publication.spec.mjs: a publication for signed-in readers
// (opencatalogi publications-for-signed-in-readers, portal-federated-search
// REQ-PSR-003). A resident with a session is read for through portaliq's own
// route with the bearer; without one, a link the page marks as sign-in asks
// the visitor to log in.
//
// Usage:
//   node --test tests/signed-in-publication.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import {
	asksToSignIn,
	readForSignedInReader,
	signedInUrlFrom,
} from '../src/site/lib/signedInPublication.js'

test('the route sits next to the content API', () => {
	assert.equal(
		signedInUrlFrom('/index.php/apps/portaliq/api/content', 'pub 1'),
		'/index.php/apps/portaliq/api/site/publications/pub%201/signed-in',
	)
})

test('a resident with a session is read for with the bearer', async () => {
	const calls = []
	const fetchImpl = async (url, init) => {
		calls.push({ url, init })
		return { ok: true, json: async () => ({ id: 'pub-1', title: 'Verslag' }) }
	}
	const body = await readForSignedInReader('pub-1', { apiBase: '/api/content', token: 'tok', fetchImpl })
	assert.deepEqual(body, { id: 'pub-1', title: 'Verslag' })
	assert.equal(calls[0].url, '/api/site/publications/pub-1/signed-in')
	assert.equal(calls[0].init.headers.Authorization, 'Bearer tok')
})

test('no session asks nothing; a refusal or failure reads as nothing', async () => {
	let called = false
	const never = async () => {
		called = true
	}
	assert.equal(await readForSignedInReader('pub-1', { apiBase: '', token: '', fetchImpl: never }), null)
	assert.equal(called, false)
	assert.equal(
		await readForSignedInReader('pub-1', { apiBase: '', token: 't', fetchImpl: async () => ({ ok: false }) }),
		null,
	)
	assert.equal(
		await readForSignedInReader('pub-1', {
			apiBase: '',
			token: 't',
			fetchImpl: async () => {
				throw new Error('down')
			},
		}),
		null,
	)
})

test('only a 404 on a sign-in link without a session asks to log in', () => {
	assert.equal(asksToSignIn(404, { signIn: true, hasSession: false }), true)
	assert.equal(asksToSignIn(404, { signIn: false, hasSession: false }), false)
	assert.equal(asksToSignIn(404, { signIn: true, hasSession: true }), false)
	assert.equal(asksToSignIn(500, { signIn: true, hasSession: false }), false)
})

test('the block shows the prompt and has its words in every language', () => {
	const block = readFileSync(new URL('../src/site/components/PublicationDetailBlock.vue', import.meta.url), 'utf8')
	assert.match(block, /v-else-if="signInNeeded"/)
	assert.match(block, /data-testid="publication-sign-in-link"/)
	for (const lang of ['en', 'nl', 'de', 'fr']) {
		const words = JSON.parse(
			readFileSync(new URL(`../src/shared/i18n/${lang}.json`, import.meta.url), 'utf8'),
		)
		for (const key of [
			'Log in to read this publication',
			'This publication is for readers who log in with DigiD or eHerkenning.',
			'Log in',
		]) {
			assert.equal(typeof words[key], 'string', `${lang}: ${key}`)
		}
	}
})
