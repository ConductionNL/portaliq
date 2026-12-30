#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// portal-objects.spec.mjs: the editor's client for the portal's objects: what
// it asks for when it lists (portal filter, limit 500), how it reads the id and
// version out of the @self block, and that create, save and remove hit the
// right URLs. The HTTP calls are handed in.
//
// @spec openspec/specs/portal-in-place-editing/spec.md#requirement-pages-must-form-a-tree-an-editor-manages-from-the-portal-req-pie-010
//
// Usage:
//   node --test tests/portal-objects.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { createPortalObjects } from '../src/editor/portalObjects.js'

/**
 * A client over recording fakes.
 *
 * @param {object} answers What the fakes answer: `get`, `post`.
 * @return {{client: object, calls: Array<Array>}} The client and the calls it made, each as [verb, ...args].
 */
function setup(answers = {}) {
	const calls = []
	const client = createPortalObjects({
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
		del: async (...args) => {
			calls.push(['del', ...args])
		},
		url: (schema, id) => `/api/${schema}${id ? `/${id}` : ''}`,
	})
	return { client, calls }
}

test('listing asks for one portal, up to 500 objects', async () => {
	const { client, calls } = setup({ get: { results: [] } })

	await client.list('page', 'burgers')

	assert.deepEqual(calls, [['get', '/api/page', { params: { portal: 'burgers', _limit: 500 } }]])
})

test('each listed object carries its @self id and updated marker as id and version', async () => {
	const { client } = setup({
		get: { results: [{ '@self': { id: 'abc', updated: '2026-12-01T10:00:00Z' }, title: 'Home' }] },
	})

	const [page] = await client.list('page', 'burgers')

	assert.deepEqual(page, { title: 'Home', id: 'abc', version: '2026-12-01T10:00:00Z' })
	assert.equal('@self' in page, false)
})

test('an object without @self falls back to its own id and has an empty version', async () => {
	const { client } = setup({ get: { results: [{ id: 7, title: 'Menu' }, { title: 'No id' }] } })

	const [menu, anon] = await client.list('menu', 'burgers')

	assert.deepEqual(menu, { id: '7', title: 'Menu', version: '' })
	assert.equal(anon.id, '')
})

test('an answer without results lists nothing', async () => {
	assert.deepEqual(await setup({ get: {} }).client.list('page', 'p'), [])
	assert.deepEqual(await setup({ get: undefined }).client.list('page', 'p'), [])
	assert.deepEqual(await setup({ get: { results: 'nope' } }).client.list('page', 'p'), [])
})

test('listing does not change what the server sent', async () => {
	const sent = { '@self': { id: 'abc', updated: 'v1' }, title: 'Home' }
	const { client } = setup({ get: { results: [sent] } })

	await client.list('page', 'p')

	assert.ok('@self' in sent)
})

test('creating posts the payload to the collection and returns the stored object', async () => {
	const { client, calls } = setup({ post: { id: 'new' } })

	const stored = await client.create('page', { title: 'Home' })

	assert.deepEqual(stored, { id: 'new' })
	assert.deepEqual(calls, [['post', '/api/page', { title: 'Home' }]])
})

test('removing deletes the object by its URL', async () => {
	const { client, calls } = setup()

	await client.remove('menu', 'm1')

	assert.deepEqual(calls, [['del', '/api/menu/m1']])
})

test('saving reads the object at its URL before it writes', async () => {
	const { client, calls } = setup({ get: { '@self': { updated: 'v1' } } })

	await client.save('page', 'p1', { title: 'Home' }, 'v1')

	assert.equal(calls[0][0], 'get')
	assert.equal(calls[0][1], '/api/page/p1')
	assert.ok(calls.some((call) => call[0] === 'put' && call[1] === '/api/page/p1'))
})
