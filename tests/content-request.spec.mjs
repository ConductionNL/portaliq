#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// content-request.spec.mjs: the one GET over the headless content contract
// builds its address from the API base and the query, sends the headers,
// rejects with the status on a refusal, and a missing read can be answered
// with null (portal-headless-content-api).
//
// Usage:
//   node --test tests/content-request.spec.mjs

import assert from 'node:assert/strict'
import { afterEach, test } from 'node:test'
import { getContent, unlessMissing } from '../src/site/lib/contentRequest.js'

const realFetch = globalThis.fetch
const realWindow = globalThis.window

function stubBrowser(response) {
	const seen = []
	globalThis.window = {
		location: { origin: 'https://portal.example' },
		PORTALIQ_SITE_CONFIG: { apiBase: 'https://portal.example/apps/portaliq/api/content/site' },
	}
	globalThis.fetch = async (url, init) => {
		seen.push({ url, init })
		return response
	}
	return seen
}

afterEach(() => {
	globalThis.fetch = realFetch
	if (realWindow === undefined) {
		delete globalThis.window
	} else {
		globalThis.window = realWindow
	}
})

test('getContent reads the configured base plus the path and sends the headers', async () => {
	const seen = stubBrowser({ ok: true, json: async () => ({ items: [1] }) })
	const body = await getContent({ path: '/faq', query: {}, headers: { Authorization: 'Bearer t' } })
	assert.deepEqual(body, { items: [1] })
	assert.equal(seen[0].url, 'https://portal.example/apps/portaliq/api/content/faq')
	assert.deepEqual(seen[0].init.headers, { Authorization: 'Bearer t' })
})

test('getContent puts only the filled query values on the address', async () => {
	const seen = stubBrowser({ ok: true, json: async () => ({}) })
	await getContent({
		path: '/news',
		query: { page: 2, search: '', tag: null, since: undefined, limit: 0 },
		headers: {},
	})
	const url = new URL(seen[0].url)
	assert.equal(url.searchParams.get('page'), '2')
	assert.equal(url.searchParams.get('limit'), '0')
	assert.equal(url.searchParams.has('search'), false)
	assert.equal(url.searchParams.has('tag'), false)
	assert.equal(url.searchParams.has('since'), false)
})

test('getContent rejects with the status and the path on a refusal', async () => {
	stubBrowser({ ok: false, status: 503 })
	await assert.rejects(
		getContent({ path: '/faq', query: {}, headers: {} }),
		(error) => error.status === 503 && error.message === 'content api 503 for /faq',
	)
})

test('unlessMissing answers null for a 404 and the value otherwise', async () => {
	assert.equal(await unlessMissing(async () => 'kept'), 'kept')
	const missing = Object.assign(new Error('gone'), { status: 404 })
	assert.equal(await unlessMissing(async () => { throw missing }), null)
})

test('unlessMissing lets any other failure through', async () => {
	const broken = Object.assign(new Error('down'), { status: 500 })
	await assert.rejects(unlessMissing(async () => { throw broken }), (error) => error === broken)
})
