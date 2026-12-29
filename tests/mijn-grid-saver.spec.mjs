#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// mijn-grid-saver.spec.mjs: a Mijn page's grid saved through the shared editor
// core (mijn-pages-on-grid task 6, REQ-MPG-002, REQ-MPG-005, REQ-MPG-006).
//
// The saver reads the grid through the editing context and writes it through
// the object API with the conflict check of the page saver. A grid removed
// since it was loaded is a conflict with its own sentence, never "This page
// no longer exists."
//
// Usage:
//   node --test tests/mijn-grid-saver.spec.mjs

import assert from 'node:assert/strict'
import { test } from 'node:test'
import { createGridSaver, GridGoneError, gridObject, isGridExists, isGridGone } from '../src/editor/gridSaver.js'
import { conflictFailure, createPageEditor, isConflict } from '../src/editor/index.js'

const TARGET = { portal: 'kvk', app: 'dossiq', page: 'zaken', title: 'Mijn zaken' }
const FIRST = { type: 'grid', widgets: [{ id: 'mijnCases-1', widgetKey: 'mijnCases', slot: 'body', gridX: 0, gridY: 0, gridWidth: 12, gridHeight: 4, props: { block: { app: 'dossiq', page: 'zaken', type: 'cases', collection: 'cases' } } }] }

/**
 * A saver over a fake store holding at most one grid.
 *
 * @param {object|null} grid The stored grid.
 * @return {{saver: object, calls: Array<object>, store: {grid: object|null}}} The saver and what it sent.
 */
function fake(grid = null) {
	const store = { grid }
	const calls = []
	const saver = createGridSaver({
		readGrid: async () => (store.grid ? structuredClone(store.grid) : null),
		firstDraft: () => structuredClone(FIRST),
		target: TARGET,
		url: (id) => `/objects/portaliq/portalPageGrid${id ? '/' + id : ''}`,
		post: async (url, payload) => {
			calls.push({ method: 'POST', url, payload })
			store.grid = { id: 'g-1', updated: 'u-1', body: payload.body || null, draftBody: payload.draftBody || null }
		},
		put: async (url, payload, config) => {
			calls.push({ method: 'PUT', url, payload, headers: config.headers })
			store.grid = { ...store.grid, updated: 'u-2', body: payload.body || null, draftBody: payload.draftBody || null }
		},
		del: async (url, config) => {
			calls.push({ method: 'DELETE', url, headers: config.headers })
			store.grid = null
		},
	})
	return { saver, calls, store }
}

test('a page without a grid opens on its first grid as a draft', async () => {
	const { saver } = fake()
	const loaded = await saver.load()
	assert.equal(loaded.version, '')
	assert.equal(saver.converting(), true)
	assert.deepEqual(loaded.page.draftBody, FIRST)
	assert.equal(loaded.page.body, undefined)
	assert.equal(loaded.page.title, 'Mijn zaken')
})

test('the first draft save creates the grid with its own fields only', async () => {
	const { saver, calls } = fake()
	const editor = createPageEditor({ saver, pageId: 'mijn:dossiq/zaken', t: (app, text) => text })
	await editor.load()
	assert.equal(editor.state.widgets.length, 1)
	await editor.saveDraft()
	assert.equal(editor.state.error, '')
	assert.equal(calls.length, 1)
	assert.equal(calls[0].method, 'POST')
	assert.deepEqual(Object.keys(calls[0].payload).sort(), ['app', 'draftBody', 'page', 'portal'])
	assert.equal(calls[0].payload.portal, 'kvk')
	assert.equal(saver.converting(), false)
	assert.equal(editor.state.version, 'u-1')
})

test('publishing writes the body, clears the draft and sends If-Match', async () => {
	const { saver, calls } = fake({ id: 'g-1', updated: 'u-1', body: null, draftBody: FIRST })
	const editor = createPageEditor({ saver, pageId: 'mijn:dossiq/zaken', t: (app, text) => text })
	await editor.load()
	await editor.publish()
	assert.equal(editor.state.error, '')
	assert.equal(calls[0].method, 'PUT')
	assert.equal(calls[0].url, '/objects/portaliq/portalPageGrid/g-1')
	assert.deepEqual(calls[0].headers, { 'If-Match': 'u-1' })
	assert.deepEqual(Object.keys(calls[0].payload).sort(), ['app', 'body', 'page', 'portal'])
	assert.equal(calls[0].payload.status, undefined)
})

test('someone else saved first: no write is sent and the editor says so', async () => {
	const { saver, calls, store } = fake({ id: 'g-1', updated: 'u-1', body: FIRST, draftBody: null })
	const editor = createPageEditor({ saver, pageId: 'mijn:dossiq/zaken', t: (app, text) => text })
	await editor.load()
	store.grid = { ...store.grid, updated: 'u-9' }
	await editor.saveDraft()
	assert.equal(calls.length, 0)
	assert.ok(editor.state.conflict)
	assert.notEqual(editor.state.error, '')
})

test('a grid created by someone else while converting is a conflict', async () => {
	const { saver, calls, store } = fake()
	await saver.load()
	store.grid = { id: 'g-7', updated: 'u-7', body: FIRST, draftBody: null }
	await assert.rejects(saver.save('', { draftBody: FIRST }, ''), (error) => isConflict(error))
	assert.equal(calls.length, 0)
})

test('a 409 from the object API is a conflict', async () => {
	const saver = createGridSaver({
		readGrid: async () => ({ id: 'g-1', updated: 'u-1', body: FIRST }),
		firstDraft: () => FIRST,
		target: TARGET,
		url: (id) => id,
		post: async () => {},
		put: async () => {
			throw Object.assign(new Error('conflict'), { response: { status: 409, data: { currentUpdated: 'u-3' } } })
		},
		del: async () => {},
	})
	const loaded = await saver.load()
	await assert.rejects(saver.save('', loaded.page, loaded.version), (error) => isConflict(error) && error.changedAt === 'u-3')
})

test('a grid created by someone else while converting is refused as a grid that exists', async () => {
	const { saver, calls, store } = fake()
	const editor = createPageEditor({ saver, pageId: 'mijn:dossiq/zaken', t: (app, text) => text })
	await editor.load()
	store.grid = { id: 'g-7', updated: 'u-7', body: FIRST, draftBody: null }
	await editor.saveDraft()
	assert.equal(calls.length, 0)
	assert.deepEqual(editor.state.conflict, { changedAt: 'u-7' })
	assert.match(editor.state.error, /already has a layout/)
})

test('a second grid the server refuses is never stored and the editor says the page has one', async () => {
	const posted = []
	const saver = createGridSaver({
		readGrid: async () => null,
		firstDraft: () => structuredClone(FIRST),
		target: TARGET,
		url: (id) => id,
		post: async (url, payload) => {
			posted.push(payload)
			throw Object.assign(new Error('Unprocessable'), {
				response: { status: 422, data: { error: 'The combination portal and app and page is already in use.', errors: { code: 'unique-constraint-breached', conflictingObject: 'g-1' } } },
			})
		},
		put: async () => {
			throw new Error('a refused create is never retried as an update')
		},
		del: async () => {},
	})
	const editor = createPageEditor({ saver, pageId: 'mijn:dossiq/zaken', t: (app, text) => text })
	await editor.load()
	await editor.saveDraft()
	assert.equal(posted.length, 1)
	assert.ok(editor.state.conflict)
	assert.match(editor.state.error, /already has a layout/)
	assert.equal(saver.converting(), true)
	await assert.rejects(saver.save('', { draftBody: FIRST }, ''), (error) => isGridExists(error) && isConflict(error))
})

test('a 422 that is not a uniqueness refusal stays the failure it is', async () => {
	const refusal = Object.assign(new Error('invalid'), { response: { status: 422, data: { error: 'invalid' } } })
	const saver = createGridSaver({
		readGrid: async () => null,
		firstDraft: () => FIRST,
		target: TARGET,
		url: (id) => id,
		post: async () => {
			throw refusal
		},
		put: async () => {},
		del: async () => {},
	})
	await saver.load()
	await assert.rejects(saver.save('', { draftBody: FIRST }, ''), (error) => error === refusal)
})

test('restoring the standard layout deletes the grid, checked against the version', async () => {
	const { saver, calls, store } = fake({ id: 'g-1', updated: 'u-1', body: FIRST, draftBody: null })
	const loaded = await saver.load()
	assert.equal(loaded.page.draftBody, undefined)
	await saver.remove(loaded.version)
	assert.deepEqual(calls, [{ method: 'DELETE', url: '/objects/portaliq/portalPageGrid/g-1', headers: { 'If-Match': 'u-1' } }])
	assert.equal(store.grid, null)
	assert.equal(saver.converting(), true)
})

test('restoring refuses when the grid changed since it was loaded', async () => {
	const { saver, calls, store } = fake({ id: 'g-1', updated: 'u-1', body: FIRST, draftBody: null })
	const loaded = await saver.load()
	store.grid = { ...store.grid, updated: 'u-5' }
	await assert.rejects(saver.remove(loaded.version), (error) => isConflict(error))
	assert.equal(calls.length, 0)
})

test('the written object keeps the grid fields of its own page, never another', () => {
	assert.deepEqual(
		gridObject({ portal: 'other', app: 'x', page: 'y', title: 'T', status: 'published', body: FIRST, draftBody: null }, TARGET),
		{ portal: 'kvk', app: 'dossiq', page: 'zaken', body: FIRST },
	)
})

/** The sentence for a grid removed since it was opened. */
const GONE = 'This layout was removed after you opened it, for example by restoring the standard layout. Reload the page to continue from the standard layout.'

/**
 * A saver whose stored grid answers its writes with a 404.
 *
 * @return {object} The saver.
 */
function goneOnWrite() {
	const notFound = () => Object.assign(new Error('Not Found'), { response: { status: 404, data: {} } })
	return createGridSaver({
		readGrid: async () => ({ id: 'g-1', updated: 'u-1', body: null, draftBody: FIRST }),
		firstDraft: () => structuredClone(FIRST),
		target: TARGET,
		url: (id) => id,
		post: async () => {
			throw new Error('a stored grid is never created again')
		},
		put: async () => {
			throw notFound()
		},
		del: async () => {
			throw notFound()
		},
	})
}

test('a 404 on saving the grid says the layout was removed, not that the page is gone', async () => {
	const editor = createPageEditor({ saver: goneOnWrite(), pageId: 'mijn:dossiq/zaken', t: (app, text) => text })
	await editor.load()
	await editor.publish()
	assert.equal(editor.state.error, GONE)
	assert.ok(editor.state.conflict)
	assert.notEqual(editor.state.error, 'This page no longer exists.')
})

test('a 404 on restoring the standard layout is a removed grid', async () => {
	const saver = goneOnWrite()
	await saver.load()
	await assert.rejects(saver.remove('u-1'), (error) => isGridGone(error) && isConflict(error))
})

test('a grid removed before the write is refused without writing', async () => {
	const { saver, calls, store } = fake({ id: 'g-1', updated: 'u-1', body: null, draftBody: FIRST })
	const editor = createPageEditor({ saver, pageId: 'mijn:dossiq/zaken', t: (app, text) => text })
	await editor.load()
	store.grid = null
	await editor.saveDraft()
	assert.equal(editor.state.error, GONE)
	assert.equal(calls.length, 0)
})

test('the removed-grid sentence is translated through portaliq', () => {
	const seen = []
	const t = (app, text) => {
		seen.push(app)
		return `t:${text}`
	}
	const failure = conflictFailure(t, new GridGoneError())
	assert.equal(failure.error, `t:${GONE}`)
	assert.deepEqual(seen, ['portaliq'])
	assert.deepEqual(failure.conflict, { changedAt: '' })
})

test('a draft of a published grid holds the change beside the body, and writes only the grid', async () => {
	const { saver, calls } = fake({ id: 'g-1', updated: 'u-1', body: FIRST, draftBody: null })
	const editor = createPageEditor({ saver, pageId: 'mijn:dossiq/zaken', t: (app, text) => text })
	await editor.load()
	editor.applyLayout([{ id: 'mijnCases-1', gridX: 0, gridY: 0, gridWidth: 8, gridHeight: 4 }])
	await editor.saveDraft()
	assert.equal(editor.state.error, '')
	assert.equal(calls.length, 1)
	assert.equal(calls[0].method, 'PUT')
	assert.equal(calls[0].url, '/objects/portaliq/portalPageGrid/g-1', 'the grid object, never the portalPage or the portal')
	assert.deepEqual(calls[0].payload.body, FIRST, 'the published body is unchanged')
	assert.equal(calls[0].payload.draftBody.widgets[0].gridWidth, 8, 'the change is in the draft')
	assert.deepEqual(Object.keys(calls[0].payload).sort(), ['app', 'body', 'draftBody', 'page', 'portal'])
})
