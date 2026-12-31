#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// document-terms-api.spec.mjs: reading and accepting the terms of a document
// go over the collection's own document route, with every path part encoded,
// and a refusal answers a message instead of throwing (portal-document-signing).
//
// Usage:
//   node --test tests/document-terms-api.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { documentTermsApi } from '../src/shared/documentTermsApi.js'

const COLLECTION = { register: 'cases', schema: 'permit' }
const ENTRY = { id: 'doc 1' }

function fakeApi(answer) {
	const calls = []
	return {
		calls,
		request: async (method, path, body) => {
			calls.push({ method, path, body })
			return answer
		},
	}
}

test('fetchTerms GETs the document terms route with every part encoded', async () => {
	const api = fakeApi({ ok: true, json: { terms: { version: '2' } } })
	const terms = await documentTermsApi(api).fetchTerms({ register: 'a/b', schema: 's' }, 'x?y', ENTRY)
	assert.deepEqual(terms, { version: '2' })
	assert.deepEqual(api.calls, [{
		method: 'GET',
		path: '/collections/a%2Fb/s/x%3Fy/documents/doc%201/terms',
		body: undefined,
	}])
})

test('fetchTerms answers null for a refusal or a body without terms', async () => {
	assert.equal(await documentTermsApi(fakeApi({ ok: false, json: { terms: { v: 1 } } })).fetchTerms(COLLECTION, 1, ENTRY), null)
	assert.equal(await documentTermsApi(fakeApi({ ok: true, json: {} })).fetchTerms(COLLECTION, 1, ENTRY), null)
	assert.equal(await documentTermsApi(fakeApi({ ok: true, json: { terms: 'text' } })).fetchTerms(COLLECTION, 1, ENTRY), null)
	assert.equal(await documentTermsApi(fakeApi(undefined)).fetchTerms(COLLECTION, 1, ENTRY), null)
})

test('acceptTerms POSTs the version and answers ok only when accepted is true', async () => {
	const api = fakeApi({ ok: true, json: { accepted: true } })
	assert.deepEqual(await documentTermsApi(api).acceptTerms(COLLECTION, 5, ENTRY, '2'), { ok: true })
	assert.deepEqual(api.calls[0], {
		method: 'POST',
		path: '/collections/cases/permit/5/documents/doc%201/terms',
		body: { version: '2' },
	})
	const notAccepted = fakeApi({ ok: true, json: { accepted: false } })
	assert.deepEqual(await documentTermsApi(notAccepted).acceptTerms(COLLECTION, 5, ENTRY, '2'), { ok: false, message: '' })
})

test('acceptTerms does not trust accepted when the request itself failed', async () => {
	const api = fakeApi({ ok: false, json: { accepted: true } })
	assert.deepEqual(await documentTermsApi(api).acceptTerms(COLLECTION, 5, ENTRY, '2'), { ok: false, message: '' })
})

test('acceptTerms answers the message of a refusal', async () => {
	const api = fakeApi({ ok: false, json: { message: 'Version is out of date.' } })
	assert.deepEqual(
		await documentTermsApi(api).acceptTerms(COLLECTION, 5, ENTRY, '1'),
		{ ok: false, message: 'Version is out of date.' },
	)
	assert.deepEqual(await documentTermsApi(fakeApi(undefined)).acceptTerms(COLLECTION, 5, ENTRY, '1'), { ok: false, message: '' })
})
