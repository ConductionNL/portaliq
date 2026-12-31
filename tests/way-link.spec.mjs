// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A client never meets the platform's staff login: a way whose fields sit in
// the portal's own sign-in page is linked to that page from every card,
// prompt and header list (env-portal-match-1220, board conduction/PtSignIn).

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { signInRoutes } from '../src/site/lib/authApi.js'
import { wayLinkHref } from '../src/site/lib/wayLink.js'
import { signInWays } from '../src/site/widgets/ownData.js'

function site(name) {
	return JSON.parse(readFileSync(new URL(`../lib/Settings/sites/${name}.json`, import.meta.url), 'utf8')).portal
}

test('a way with its fields in the page links to the sign-in page', () => {
	assert.equal(wayLinkHref({ href: '/api/session/nextcloud', inPage: true }, '/?route=%2Fmijn'), '/?route=%2Fmijn')
})

test('any other way keeps its own address', () => {
	assert.equal(wayLinkHref({ href: '/api/session/oidc/start' }, '/?route=%2Fmijn'), '/api/session/oidc/start')
	assert.equal(wayLinkHref({ href: '/api/session/nextcloud', inPage: true }, ''), '/api/session/nextcloud')
	assert.equal(wayLinkHref(null, '/p'), '')
})

for (const name of ['mijn-conduction', 'mijn-commonground', 'zuiddrecht']) {
	test(`${name}: the account way is marked as in the page`, () => {
		const routes = signInRoutes(site(name), { authBase: '/apps/portaliq/portal/api' })
		const account = routes.find((route) => route.mode === 'nextcloud')
		assert.equal(account.inPage, true)
		assert.match(account.href, /session\/nextcloud/)
	})

	test(`${name}: no card or prompt links to the platform's login`, () => {
		const routes = signInRoutes(site(name), { authBase: '/apps/portaliq/portal/api' })
		for (const way of signInWays(routes)) {
			assert.doesNotMatch(way.href, /session\/nextcloud/, way.id)
			if (way.id === 'nextcloud') {
				assert.equal(way.href, '/mijn')
			}
		}
	})
}

test('a way without the in-page form is not marked', () => {
	const routes = signInRoutes(
		{ slug: 'x', authentication: { modes: ['nextcloud'], modeLabels: { nextcloud: { button: 'Inloggen' } } } },
		{ authBase: '/x' },
	)
	assert.equal(routes[0].inPage, undefined)
})

test('the header list and the widget grid link through wayLinkHref', () => {
	const header = readFileSync(new URL('../src/site/components/BrandHeader.vue', import.meta.url), 'utf8')
	assert.ok(header.includes(':href="entryHref(entry)"'))
	const grid = readFileSync(new URL('../src/site/components/WidgetGrid.vue', import.meta.url), 'utf8')
	assert.ok(grid.includes("href: wayLinkHref(r, sitePath('/mijn'))"))
})

test('commonground offers no organisation sign-in it has not configured', () => {
	const text = JSON.stringify(site('mijn-commonground'))
	assert.ok(!text.includes('Inloggen met je organisatie'))
	assert.ok(!text.includes('Log in with your organisation'))
	assert.ok(!text.includes('Werkt inloggen met je organisatie niet'))
})
