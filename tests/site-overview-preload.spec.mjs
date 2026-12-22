// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The signed-in overview's module loads beside the account reads, not after
// the signed-in area mounts (lane portal-signed-in-load, task 1): one serial
// chunk tier less before the first signed-in frame of `/mijn`.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const app = readFileSync(new URL('../src/site/App.vue', import.meta.url), 'utf8')

test('a route lands on the overview, also through the start redirect', async () => {
	const { opensOnOverview } = await import('../src/site/lib/accountArea.js')
	assert.equal(opensOnOverview({ closed: true }, '/'), true)
	assert.equal(opensOnOverview({ startsInOwnArea: true }, ''), true)
	assert.equal(opensOnOverview({}, '/mijn'), true)
	assert.equal(opensOnOverview(null, '/mijn'), true)
	assert.equal(opensOnOverview({}, '/'), false)
	assert.equal(opensOnOverview({ closed: true }, '/mijn/tickets'), false)
	assert.equal(opensOnOverview({ closed: true }, '/team'), false)
})

test('the shell loads the overview module when the session is read', () => {
	const read = app.slice(app.indexOf('async readSession()'))
	const body = read.slice(0, read.indexOf('this.session = session'))
	assert.match(body, /opensOnOverview\(this\.site, this\.route\)/)
	assert.match(body, /preloadOverview\(\)/)
	// Before the portal API wait, so it does not queue behind that chunk.
	assert.ok(
		body.indexOf('preloadOverview()')
			< body.indexOf('await this.portalApiReady()'),
		'the overview preload waits on the portal API',
	)
})

test('the preload imports the module the signed-in area renders', () => {
	const area = readFileSync(
		new URL('../src/site/components/AccountArea.vue', import.meta.url),
		'utf8',
	)
	assert.match(area, /import\('\.\/mijn\/MijnHome\.vue'\)/)
	assert.match(app, /import\('\.\/components\/mijn\/MijnHome\.vue'\)/)
})
