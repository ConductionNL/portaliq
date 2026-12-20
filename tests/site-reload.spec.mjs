#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-reload.spec.mjs: the portal detail page offers "Load the shipped
// design again". The handler posts to the reload route, keeps what staff
// changed, and replaces objects installed before changes were recorded only
// after the administrator confirms.
//
// Usage:
//   node --test tests/site-reload.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const { countOf, createSiteReloadHandlers, reloadFailure, reloadPath } = await import(new URL('../src/lib/siteReload.js', import.meta.url))

const manifest = JSON.parse(readFileSync(new URL('../src/manifest.json', import.meta.url), 'utf8'))
const routes = readFileSync(new URL('../appinfo/routes.php', import.meta.url), 'utf8')
const nl = JSON.parse(readFileSync(new URL('../l10n/source/nl.json', import.meta.url), 'utf8')).translations

/**
 * Handlers over recording stand-ins.
 *
 * @param {object} options Answers and the confirm choice.
 * @return {object} The handlers and what they did.
 */
function harness({ answers = [], confirm = false, fail = null } = {}) {
	const seen = { posts: [], notes: [], errors: [], confirms: [], reloads: 0 }
	const handlers = createSiteReloadHandlers({
		post: async (url) => {
			seen.posts.push(url)
			if (fail !== null) {
				throw fail
			}
			return { data: answers.shift() ?? {} }
		},
		generateUrl: (path) => path,
		confirmUnrecorded: async (count) => {
			seen.confirms.push(count)
			return confirm
		},
		notify: (text) => seen.notes.push(text),
		notifyError: (text) => seen.errors.push(text),
		translate: (text, vars = {}) => text.replace(/\{(\w+)\}/g, (_, key) => String(vars[key])),
		reload: () => { seen.reloads++ },
	})
	return { handlers, seen }
}

test('the portal detail page offers the action through the handler', () => {
	const page = manifest.pages.find((candidate) => candidate.id === 'PortalDetail')
	const action = page.config.headerActions.find((candidate) => candidate.id === 'reload-design')
	assert.equal(action.type, 'handler')
	assert.equal(action.handler, 'reloadPortalDesign')
	assert.equal(nl[action.label], 'Ontwerp opnieuw laden')
})

test('the route the handler posts to is declared', () => {
	assert.match(routes, /'siteReload#reload', 'url' => '\/api\/sites\/\{portal\}\/reload'/)
	assert.equal(reloadPath('mijn-conduction'), '/apps/portaliq/api/sites/mijn-conduction/reload')
})

test('a reload with nothing unrecorded posts once and says what it replaced and kept', async () => {
	const { handlers, seen } = harness({ answers: [{ replaced: { page: ['/', '/over'] }, edited: { page: ['/contact'] }, unrecorded: [] }] })

	assert.equal(await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } }), true)
	assert.deepEqual(seen.posts, ['/apps/portaliq/api/sites/mijn-conduction/reload?unrecorded=keep'])
	assert.deepEqual(seen.confirms, [])
	assert.deepEqual(seen.notes, ['Design loaded again: 2 replaced, 1 kept because they were changed.'])
	assert.equal(seen.reloads, 1)
})

test('unrecorded objects are replaced only after the administrator confirms', async () => {
	const first = { replaced: {}, edited: {}, unrecorded: { page: ['/', '/over'], menu: ['main'] } }
	const confirmed = harness({ answers: [first, { replaced: { page: ['/', '/over'], menu: ['main'] }, edited: {}, unrecorded: {} }], confirm: true })
	await confirmed.handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } })
	assert.deepEqual(confirmed.seen.confirms, [3])
	assert.equal(confirmed.seen.posts[1], '/apps/portaliq/api/sites/mijn-conduction/reload?unrecorded=replace')
	assert.deepEqual(confirmed.seen.notes, ['Design loaded again: 3 replaced, 0 kept because they were changed.'])

	const declined = harness({ answers: [first], confirm: false })
	await declined.handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } })
	assert.equal(declined.seen.posts.length, 1)
})

test('a failure names its cause and reloads nothing', async () => {
	const { handlers, seen } = harness({ fail: { response: { status: 403 } } })

	assert.equal(await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } }), false)
	assert.deepEqual(seen.errors, ['Only an administrator may load the shipped design again.'])
	assert.equal(seen.reloads, 0)
	assert.equal(reloadFailure({ response: { status: 404 } }), 'This portal has no shipped design.')
	assert.equal(reloadFailure({ response: { status: 503 } }), 'OpenRegister is not available. Try again later.')
	assert.equal(reloadFailure({}), 'The design could not be loaded again. Try again.')
})

test('a portal without a slug posts nothing', async () => {
	const { handlers, seen } = harness()

	assert.equal(await handlers.reloadPortalDesign({ item: {} }), false)
	assert.deepEqual(seen.posts, [])
})

test('counts add up the keys of every schema', () => {
	assert.equal(countOf({ page: ['a', 'b'], menu: ['c'] }), 3)
	assert.equal(countOf([]), 0)
	assert.equal(countOf(undefined), 0)
})

test('a kept portal names its differing settings and takes them only after the administrator confirms', async () => {
	const kept = { replaced: {}, edited: { portal: ['mijn-conduction'] }, unrecorded: {}, portal: { differs: ['closed', 'residentMenu.onlyDeclared'], applied: [], skipped: [] } }
	const applied = { ...kept, portal: { differs: [], applied: ['closed', 'residentMenu.onlyDeclared'], skipped: [] } }
	const bodies = []
	const asked = []
	const handlers = createSiteReloadHandlers({
		post: async (url, body) => {
			bodies.push({ url, body })
			return { data: bodies.length === 1 ? kept : applied }
		},
		generateUrl: (path) => path,
		confirmUnrecorded: async () => false,
		confirmPortalSettings: async (paths) => {
			asked.push(paths)
			return true
		},
		notify: () => {},
		notifyError: () => {},
		translate: (text) => text,
		reload: () => {},
	})

	assert.equal(await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } }), true)
	assert.deepEqual(asked, [['closed', 'residentMenu.onlyDeclared']])
	assert.equal(bodies.length, 2)
	assert.deepEqual(bodies[0].body, {})
	assert.deepEqual(bodies[1].body, { apply: ['closed', 'residentMenu.onlyDeclared'] })
	assert.match(bodies[1].url, /unrecorded=keep$/)
})

test('a refused settings confirmation applies nothing', async () => {
	const kept = { portal: { differs: ['closed'] } }
	const bodies = []
	const handlers = createSiteReloadHandlers({
		post: async (url, body) => {
			bodies.push(body)
			return { data: kept }
		},
		generateUrl: (path) => path,
		confirmUnrecorded: async () => false,
		confirmPortalSettings: async () => false,
		notify: () => {},
		notifyError: () => {},
		translate: (text) => text,
		reload: () => {},
	})

	await handlers.reloadPortalDesign({ item: { slug: 'mijn-conduction' } })
	assert.equal(bodies.length, 1)
})
