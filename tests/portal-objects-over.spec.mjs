#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// portal-objects-over.spec.mjs: portalObjectsOver wires the editor's portal
// objects client to an HTTP client. Every call goes to the portaliq register in
// OpenRegister, through the toUrl the caller hands in, with the object id
// URL-encoded.
//
// @spec openspec/specs/portal-in-place-editing/spec.md#requirement-pages-must-form-a-tree-an-editor-manages-from-the-portal-req-pie-010
//
// Usage:
//   node --test tests/portal-objects-over.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { portalObjectsOver } from '../src/editor/portalObjects.js'

/**
 * A client over a recording HTTP fake, with a toUrl that marks what it built.
 *
 * @param {object} answers What the fake answers to `get` and `post`.
 * @return {{client: object, calls: Array<Array>}} The client and the HTTP calls, each as [verb, ...args].
 */
function setup(answers = {}) {
	const calls = []
	const http = {
		get: async (...args) => {
			calls.push(['get', ...args])
			return { data: answers.get }
		},
		post: async (...args) => {
			calls.push(['post', ...args])
			return { data: answers.post }
		},
		put: async (...args) => {
			calls.push(['put', ...args])
			return { data: {} }
		},
		delete: async (...args) => {
			calls.push(['delete', ...args])
		},
	}
	const client = portalObjectsOver(http, (path) => `https://nc.example${path}`)
	return { client, calls }
}

const BASE = 'https://nc.example/apps/openregister/api/objects/portaliq'

test('listing reads the schema collection of the portaliq register', async () => {
	const { client, calls } = setup({ get: { results: [] } })

	await client.list('page', 'burgers')

	assert.deepEqual(calls, [['get', `${BASE}/page`, { params: { portal: 'burgers', _limit: 500 } }]])
})

test('creating posts to the collection, without an id in the address', async () => {
	const { client, calls } = setup({ post: { id: 'new' } })

	assert.deepEqual(await client.create('menu', { title: 'Top' }), { id: 'new' })
	assert.deepEqual(calls, [['post', `${BASE}/menu`, { title: 'Top' }]])
})

test('removing deletes the object address, with the id URL-encoded', async () => {
	const { client, calls } = setup()

	await client.remove('page', 'a/b c')

	assert.deepEqual(calls, [['delete', `${BASE}/page/a%2Fb%20c`]])
})

test('removing passes only the address to the HTTP delete', async () => {
	const { client, calls } = setup()

	await client.remove('page', 'p1')

	assert.equal(calls[0].length, 2)
})

test('saving reads and writes the encoded object address', async () => {
	const { client, calls } = setup({ get: { '@self': { updated: 'v1' } } })

	await client.save('page', 'x/y', { title: 'Home' }, 'v1')

	assert.equal(calls[0][0], 'get')
	assert.equal(calls[0][1], `${BASE}/page/x%2Fy`)
	assert.ok(calls.some((call) => call[0] === 'put' && call[1] === `${BASE}/page/x%2Fy`))
})
