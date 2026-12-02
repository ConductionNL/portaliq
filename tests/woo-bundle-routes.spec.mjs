// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// retire-the-vendored-woo-bundle: every route the vendored WOO bundle
// answered has a place now the bundle is gone. The record was read out of the
// bundle's own build output before it left; the bundle staying gone is held
// here too, so a silent return of it fails.
//
//   - a public page lands on a page of the authored site (open-publicaties);
//   - sign-in, registration, reminder and authorisation go to the portal's
//     own auth edge, and the authored site reproduces none of them as a page;
//   - "Mijn omgeving" is the authenticated portal at /mijn;
//   - every form and administration route that is not carried over says why.
//
// Usage:
//   node --test tests/woo-bundle-routes.spec.mjs
//
// @spec openspec/changes/retire-the-vendored-woo-bundle/specs/portaliq-cms/spec.md#requirement-the-bundled-auth-and-forms-screens-must-not-be-reimplemented-as-content

import assert from 'node:assert/strict'
import { existsSync, readdirSync, readFileSync } from 'node:fs'
import { test } from 'node:test'

const root = new URL('../', import.meta.url)
const read = (path) => readFileSync(new URL(path, root), 'utf8')

const changes = 'openspec/changes/'
const archived = readdirSync(new URL(`${changes}archive/`, root)).find((name) => name.endsWith('-retire-the-vendored-woo-bundle'))
const change = existsSync(new URL(`${changes}retire-the-vendored-woo-bundle/`, root))
	? `${changes}retire-the-vendored-woo-bundle`
	: `${changes}archive/${archived}`
const record = JSON.parse(read(`${change}/bundle-routes.json`))
const site = JSON.parse(read(`lib/Settings/sites/${record.site}.json`))
const pageRoutes = new Set(site.pages.map((page) => page.route))
const KINDS = new Set(['page', 'auth', 'own-area', 'action', 'out-of-scope'])

test('the bundle and its host are gone, and the record still holds the whole set', () => {
	assert.ok(!existsSync(new URL('build/woo/', root)), 'build/woo is back')
	assert.ok(!existsSync(new URL('lib/Controller/BundledSiteController.php', root)), 'BundledSiteController is back')
	assert.ok(!read('appinfo/routes.php').includes('bundledSite#'), 'a bundledSite route is back')
	const recorded = record.routes.map((route) => route.path)
	assert.equal(new Set(recorded).size, recorded.length, 'a route is recorded twice')
	assert.equal(recorded.length, 47, 'the record lost routes')
	assert.ok(recorded.includes('/zoeken') && recorded.includes('/publicatie/:id'))
})

test('each route has a known kind, and a page route lands on a page of the authored site', () => {
	for (const route of record.routes) {
		assert.ok(KINDS.has(route.kind), `${route.path}: unknown kind ${route.kind}`)
		if (route.kind === 'page' && route.to !== '*') {
			assert.ok(pageRoutes.has(route.to), `${route.path} -> ${route.to} is not a page of ${record.site}`)
		}
	}
	for (const surface of ['/', '/zoeken', '/publicatie', '/onderwerpen']) {
		assert.ok(record.routes.some((route) => route.kind === 'page' && route.to === surface), `nothing lands on ${surface}`)
	}
})

test('sign-in enters the portal auth edge, and no bundled auth screen is a page', () => {
	const auth = record.routes.filter((route) => route.kind === 'auth').map((route) => route.path)
	assert.deepEqual(auth.sort(), ['/authorization', '/login', '/logout', '/register', '/reminder'])
	for (const path of auth) {
		assert.ok(!pageRoutes.has(path), `${path} is reproduced as a page`)
	}
	const modes = site.portal.authentication.modes
	assert.ok(modes.includes('digid') && modes.includes('eherkenning'), 'the portal offers DigiD and eHerkenning')
})

test('"Mijn omgeving" is the authenticated portal, reachable from the menu', () => {
	for (const route of record.routes.filter((r) => r.kind === 'own-area')) {
		assert.equal(route.to, '/mijn', route.path)
	}
	const links = site.menus.flatMap((menu) => menu.items.map((item) => item.link))
	assert.ok(links.includes('/mijn'), 'the menu leads to the own area')
})

test('every form and administration route not carried over says why', () => {
	const forms = record.routes.filter((route) => route.path === '/forms' || route.path.startsWith('/forms/'))
	assert.ok(forms.length >= 10, 'the form routes are enumerated')
	for (const route of record.routes.filter((r) => r.kind === 'out-of-scope')) {
		assert.ok(typeof route.reason === 'string' && route.reason.length >= 20, `${route.path} has no reason`)
	}
	for (const route of forms) {
		assert.ok(route.kind === 'out-of-scope' || route.kind === 'action', `${route.path} is dropped in silence`)
	}
})
