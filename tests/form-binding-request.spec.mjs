#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// form-binding-request.spec.mjs: the request a form binding row action sends
// carries the binding fields without the row's bookkeeping, and a failed
// request is said out loud (portal-intake-form REQ-PIFO-001).
//
// Usage:
//   node --test tests/form-binding-request.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { bindingOf, postBinding, postBindingOrSay } from '../src/lib/formBindingRequest.js'

const ROW = { id: 7, uuid: 'u-1', '@self': { id: 'x' }, form: 'f-1', page: 'p-2' }

test('bindingOf keeps the binding fields and drops id, uuid and @-keys', () => {
	assert.deepEqual(bindingOf(ROW), { form: 'f-1', page: 'p-2' })
})

test('bindingOf answers an empty binding for a missing row', () => {
	assert.deepEqual(bindingOf(null), {})
	assert.deepEqual(bindingOf(undefined), {})
})

test('postBinding posts the binding to the generated route and answers the data', async () => {
	const calls = []
	const deps = {
		generateUrl: (path) => `/index.php${path}`,
		post: async (url, body) => {
			calls.push({ url, body })
			return { data: { ok: true } }
		},
	}
	const data = await postBinding(deps, { path: '/apps/portaliq/api/preview', item: ROW })
	assert.deepEqual(data, { ok: true })
	assert.deepEqual(calls, [{ url: '/index.php/apps/portaliq/api/preview', body: { binding: { form: 'f-1', page: 'p-2' } } }])
})

test('postBinding answers an empty object when the response has no data', async () => {
	const deps = { generateUrl: (p) => p, post: async () => undefined }
	assert.deepEqual(await postBinding(deps, { path: '/x', item: ROW }), {})
})

test('postBindingOrSay passes the data of a successful request and stays quiet', async () => {
	const said = []
	const deps = {
		generateUrl: (p) => p,
		post: async () => ({ data: { id: 1 } }),
		notifyError: (text) => said.push(text),
		translate: (text) => text,
	}
	const data = await postBindingOrSay(deps, { path: '/x', item: ROW, failure: () => 'failed' })
	assert.deepEqual(data, { id: 1 })
	assert.deepEqual(said, [])
})

test('postBindingOrSay says the translated failure sentence and answers null', async () => {
	const said = []
	const deps = {
		generateUrl: (p) => p,
		post: async () => {
			throw new Error('boom')
		},
		notifyError: (text) => said.push(text),
		translate: (text) => `NL ${text}`,
	}
	const data = await postBindingOrSay(deps, { path: '/x', item: ROW, failure: (t) => t('Could not send') })
	assert.equal(data, null)
	assert.deepEqual(said, ['NL Could not send'])
})
