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
	assert.match(body, /preloadOverview\(this\.site\)/)
	// Before the portal API wait, so it does not queue behind that chunk.
	assert.ok(
		body.indexOf('preloadOverview(this.site)')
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

test('the preload also loads the block page and, when placed, the widget', async () => {
	const home = readFileSync(
		new URL('../src/site/components/mijn/MijnHome.vue', import.meta.url),
		'utf8',
	)
	const preload = app.slice(app.indexOf('function preloadOverview(site)'))
	const body = preload.slice(0, preload.indexOf('\n}\n'))
	// The same modules the overview imports when it mounts.
	assert.match(
		home,
		/import\('\.\.\/\.\.\/pages\/collections\/ContributionPage\.vue'\)/,
	)
	assert.match(
		home,
		/import\('\.\.\/\.\.\/pages\/collections\/GridFreeWidget\.vue'\)/,
	)
	assert.match(body, /import\('\.\/pages\/collections\/ContributionPage\.vue'\)/)
	assert.match(
		body,
		/overviewPlacesWidget\(site\)[\s\S]*import\('\.\/pages\/collections\/GridFreeWidget\.vue'\)/,
	)

	const { overviewPlacesWidget } = await import('../src/site/lib/accountArea.js')
	assert.equal(
		overviewPlacesWidget({
			overview: [{ type: 'greeting' }, { type: 'widget' }],
		}),
		true,
	)
	assert.equal(
		overviewPlacesWidget({
			overview: [{ type: 'greeting' }, { type: 'tasks' }],
		}),
		false,
	)
	assert.equal(overviewPlacesWidget({ overview: 'widget' }), false)
	assert.equal(overviewPlacesWidget({}), false)
	assert.equal(overviewPlacesWidget(null), false)
})

test('the shell starts the overview tasks read at the session and hands it out once', async () => {
	const read = app.slice(app.indexOf('async readSession()'))
	const body = read.slice(0, read.indexOf('this.session = session'))
	assert.match(body, /this\.overviewTasksRead =[\s\S]*api\.fetchTasks\(\)/)
	assert.ok(
		body.indexOf('api.fetchTasks()')
			> body.indexOf('await this.portalApiReady()'),
		'the tasks read waits for the portal API',
	)
	assert.match(app, /:takeTasks="takeOverviewTasks"/)

	const { instance } = await import('./support/page-instance.mjs')
	const { loadSfc, useVueLoader } = await import('./support/render-sfc.mjs')
	useVueLoader()
	const MijnHome = await loadSfc('src/site/components/mijn/MijnHome.vue')

	let fresh = 0
	let handed = Promise.resolve({ results: [{ uuid: 'boot' }] })
	const take = () => {
		const given = handed
		handed = null
		return given
	}
	const api = {
		fetchTasks: async () => {
			fresh += 1
			return { results: [{ uuid: 'fresh' }] }
		},
	}
	const home = instance(MijnHome, { api, takeTasks: take })
	await home.loadTasks()
	assert.deepEqual(
		home.tasks.map((task) => task.uuid),
		['boot'],
	)
	assert.equal(fresh, 0, 'the shell read is used, no second request')
	await home.loadTasks()
	assert.deepEqual(
		home.tasks.map((task) => task.uuid),
		['fresh'],
		'a later read is fresh',
	)
	assert.equal(fresh, 1)

	const plain = instance(MijnHome, { api })
	await plain.loadTasks()
	assert.deepEqual(
		plain.tasks.map((task) => task.uuid),
		['fresh'],
	)
})
