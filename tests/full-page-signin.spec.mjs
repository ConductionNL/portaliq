#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// full-page-signin.spec.mjs: a closed portal shows its signed-out sign-in as
// the whole page (closed-portal T06, boards conduction/PtSignIn and
// commonground/PtSignIn): no header, hero or footer region, the split
// filling the viewport, the languages and legal links in a row inside it.
// An open portal, a signed-in client and a one-off screen keep the chrome.
//
// Usage:
//   node --test tests/full-page-signin.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const app = readFileSync(join(ROOT, 'src/site/App.vue'), 'utf8')
const css = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')

/**
 * The body of one computed in App.vue, as a function of `this`.
 *
 * @param {string} name The computed's name.
 * @return {Function} The computed, callable with a stand-in `this`.
 */
function computedOf(name) {
	const start = app.indexOf(`\t\t${name}() {\n`)
	assert.ok(start > 0, `${name} is a computed in App.vue`)
	const open = app.indexOf('{', start)
	const end = app.indexOf('\n\t\t},\n', open)
	return new Function(app.slice(open + 1, end))
}

const computed = {
	fullPageSignIn: computedOf('fullPageSignIn'),
	signedOutOnSignIn: computedOf('signedOutOnSignIn'),
	signInReplaced: computedOf('signInReplaced'),
}

/**
 * fullPageSignIn over a stand-in shell, with the computeds it reads.
 *
 * @param {object} state The shell's data.
 * @return {boolean} The answer.
 */
const fullPageSignIn = {
	call(state) {
		const shell = { ...state }
		shell.signedOutOnSignIn = computed.signedOutOnSignIn.call(shell)
		shell.signInReplaced = computed.signInReplaced.call(shell)
		return computed.fullPageSignIn.call(shell)
	},
}

const signedOutClosed = {
	site: { closed: true },
	sessionKnown: true,
	session: null,
	guestLink: false,
	wayInLink: false,
	linkSentShown: false,
	editMode: false,
	accountRoute: true,
	signInNeeded: false,
}

test('a closed portal signed out on its sign-in is the whole page', () => {
	assert.equal(fullPageSignIn.call(signedOutClosed), true)
	assert.equal(
		fullPageSignIn.call({
			...signedOutClosed,
			accountRoute: false,
			signInNeeded: true,
		}),
		true,
	)
})

test('an open portal, a session or a public page keep the chrome', () => {
	for (const change of [
		{ site: {} },
		{ site: { closed: 'yes' } },
		{ session: { name: 'Jan' } },
		{ sessionKnown: false },
		{ accountRoute: false, signInNeeded: false },
		{ guestLink: true },
		{ wayInLink: true },
		{ linkSentShown: true },
		{ editMode: true },
	]) {
		assert.equal(
			fullPageSignIn.call({ ...signedOutClosed, ...change }),
			false,
			JSON.stringify(change),
		)
	}
})

test('the header, hero and footer regions stay out of a full-page sign-in', () => {
	assert.match(app, /v-for="block in fullPageSignIn \? \[\] : regions\.header"/)
	assert.match(app, /v-for="block in fullPageSignIn \? \[\] : regions\.footer"/)
	assert.match(app, /!guestLink\s+&& !fullPageSignIn\s+&& !loading/)
	assert.match(app, /'pq-site--full-page-signin': fullPageSignIn/)
})

test('the languages and legal links stay reachable inside the page', () => {
	const foot = app.slice(app.indexOf('class="pq-site__signin-foot"') - 200)
	assert.match(foot, /fullPageSignIn && \(signInLanguages\.length > 1/)
	assert.match(foot, /data-testid="site-signin-foot-language"/)
	assert.match(foot, /data-testid="site-signin-foot-legal"/)
	assert.match(foot, /@click="onSignInFootLink\(\$event, item\.href\)"/)
})

test('the split fills the viewport and lets go of the reading width', () => {
	assert.match(
		css,
		/\.pq-site--full-page-signin\s+\.pq-site__main\s+\.container\.pq-account:has\(\.pq-signin--split\) \{[^}]*max-inline-size: none;[^}]*margin: 0;[^}]*padding: 0;/,
	)
	assert.match(
		css,
		/\.pq-site--full-page-signin \.pq-signin--split \{[^}]*min-block-size: 100dvh;/,
	)
})

test('both client portals are closed with a split sign-in', () => {
	for (const slug of ['mijn-conduction', 'mijn-commonground']) {
		const site = JSON.parse(
			readFileSync(join(ROOT, `lib/Settings/sites/${slug}.json`), 'utf8'),
		)
		assert.equal(site.portal.closed, true, slug)
		assert.equal(site.portal.authentication.signInPage.layout, 'split', slug)
	}
})

const signIn = readFileSync(
	join(ROOT, 'src/site/components/chrome/SignInPage.vue'),
	'utf8',
)

test('only a split panel that names the hex-wave motif beats', () => {
	const start = signIn.indexOf('\t\twaveWanted() {\n')
	assert.ok(start > 0)
	const open = signIn.indexOf('{', start)
	const waveWanted = new Function(
		signIn.slice(open + 1, signIn.indexOf('\n\t\t},\n', open)),
	)
	assert.equal(
		waveWanted.call({ split: true, panel: { motif: 'hex-wave' } }),
		true,
	)
	assert.equal(
		waveWanted.call({ split: false, panel: { motif: 'hex-wave' } }),
		false,
	)
	assert.equal(waveWanted.call({ split: true, panel: {} }), false)
	assert.equal(waveWanted.call({ split: true, panel: null }), false)
})

test("the wave is nextcloud-vue's mountHexWave, loaded on demand", () => {
	assert.match(
		signIn,
		/import\(\s*\/\* webpackChunkName: "hex-wave" \*\/ '@conduction\/nextcloud-vue\/src\/utils\/hexWave\.js'/,
	)
	assert.match(signIn, /'@conduction\/nextcloud-vue\/src\/css\/hex-wave\.css'/)
	assert.match(signIn, /mountHexWave\(host,/)
	assert.match(signIn, /this\.wave\?\.destroy\(\)/)
	assert.match(signIn, /beforeUnmount\(\) \{\s+this\.dropWave\(\)/)
	assert.match(
		css,
		/\.pq-signin--split \.pq-signin__panel--hex-wave \{[^}]*position: relative;/,
	)
})

test('mijn-conduction names the hex wave, mijn-commonground does not', () => {
	const read = (slug) =>
		JSON.parse(
			readFileSync(join(ROOT, `lib/Settings/sites/${slug}.json`), 'utf8'),
		).portal.authentication.signInPage.panel
	assert.equal(read('mijn-conduction').motif, 'hex-wave')
	assert.equal(read('mijn-commonground').motif, undefined)
})
