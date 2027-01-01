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
import { linkAddress } from '../src/site/lib/shellData.js'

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
		{
			site: {
				closed: true,
				authentication: { signInPage: { chrome: true } },
			},
		},
	]) {
		assert.equal(
			fullPageSignIn.call({ ...signedOutClosed, ...change }),
			false,
			JSON.stringify(change),
		)
	}
})

test('the header, hero and footer regions stay out of a full-page sign-in', () => {
	assert.match(
		app,
		/v-for="block in fullPageSignIn(?: \|\| closedBootHold)? \? \[\] : regions\.header"/,
	)
	assert.match(
		app,
		/v-for="block in fullPageSignIn(?: \|\| closedBootHold)? \? \[\] : regions\.footer"/,
	)
	assert.match(app, /!guestLink\s+&& !fullPageSignIn\s+&& !loading/)
	assert.match(app, /'pq-site--full-page-signin': fullPageSignIn/)
})

test('the languages and legal links stay reachable inside the page', () => {
	const foot = app.slice(app.indexOf('class="pq-site__signin-foot"') - 200)
	assert.match(foot, /fullPageSignIn\s*&&\s*\(signInLanguages\.length > 1/)
	assert.match(foot, /data-testid="site-signin-foot-language"/)
	assert.match(foot, /data-testid="site-signin-foot-legal"/)
	assert.match(foot, /@click="onSignInFootLink\(\$event, item\.href\)"/)
})

test('a legal link to another site keeps its own address on the sign-in', () => {
	const foot = app.slice(app.indexOf('class="pq-site__signin-foot"') - 200)
	const legal = foot.slice(0, foot.indexOf('data-testid="site-signin-foot-legal"'))
	assert.match(legal, /:href="signInFootHref\(item\.href\)"/)
	assert.doesNotMatch(legal.slice(legal.lastIndexOf('<a')), /hrefForRoute\(item\.href\)/)
	assert.match(legal, /:target="isExternalLink\(item\.href\) \? '_blank' : undefined"/)
	assert.match(app, /signInFootHref\(link\) \{\s*return linkAddress\(link, \(route\) => this\.hrefForRoute\(route\)\)/)

	const route = (r) => `/index.php/apps/portaliq/site?portal=mijn-commonground&route=${encodeURIComponent(r)}`
	const here = 'http://127.0.0.1:8080/index.php/apps/portaliq/site?portal=mijn-commonground'
	assert.equal(linkAddress('https://www.conduction.nl/privacy/', route, here), 'https://www.conduction.nl/privacy/')
	assert.equal(linkAddress('/toegankelijkheid', route, here), route('/toegankelijkheid'))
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

// ---------------------------------------------------------------------------
// A closed portal paints once (closed-portal A5): no site chrome, no loading
// line and no sign-in flash before the final layout, and no reads that only
// answer 401 for a signed-out visitor.
// ---------------------------------------------------------------------------

/**
 * A computed that reads `runtimeConfig()`, callable with a stand-in config.
 *
 * @param {string} name The computed's name.
 * @return {Function} `(shell, config) => answer`.
 */
function computedWithConfig(name) {
	const start = app.indexOf(`\t\t${name}() {\n`)
	assert.ok(start > 0, `${name} is a computed in App.vue`)
	const open = app.indexOf('{', start)
	const end = app.indexOf('\n\t\t},\n', open)
	const body = new Function('runtimeConfig', app.slice(open + 1, end))
	return (shell, config) => body.call(shell, () => config)
}

const closedPortal = computedWithConfig('closedPortal')
const closedBootHold = computedOf('closedBootHold')

/**
 * closedBootHold over a stand-in shell.
 *
 * @param {object} state The shell's data.
 * @param {object} config The inlined page config.
 * @return {boolean} The answer.
 */
function holds(state, config) {
	const shell = { ...state }
	shell.closedPortal = closedPortal(shell, config)
	return closedBootHold.call(shell)
}

test('the page config closes the portal before the site record is read', () => {
	assert.equal(closedPortal({ site: {} }, { closed: true }), true)
	assert.equal(closedPortal({ site: { closed: true } }, {}), true)
	assert.equal(closedPortal({ site: {} }, {}), false)
	assert.equal(closedPortal({ site: { closed: 'yes' } }, { closed: 1 }), false)
})

test('a closed portal holds its first paint until the boot settles', () => {
	assert.equal(holds({ site: {}, bootSettled: false }, { closed: true }), true)
	assert.equal(holds({ site: {}, bootSettled: true }, { closed: true }), false)
	// An open portal never holds: its chrome is its first paint.
	assert.equal(holds({ site: {}, bootSettled: false }, {}), false)
})

test('while it holds, the shell draws no header, footer or loading line', () => {
	assert.match(app, /'pq-site--closed-wait': closedBootHold/)
	assert.match(app, /:aria-busy="closedBootHold \? 'true' : null"/)
	assert.match(
		app,
		/v-for="block in fullPageSignIn \|\| closedBootHold \? \[\] : regions\.header"/,
	)
	assert.match(
		app,
		/v-for="block in fullPageSignIn \|\| closedBootHold \? \[\] : regions\.footer"/,
	)
	assert.match(css, /\.pq-site--closed-wait > \* \{\s*visibility: hidden;/)
	// The boot settles in a finally, so a failed read never leaves it blank.
	assert.match(
		app,
		/try \{\s*await this\.loadSite\(\)[\s\S]*?await signInReady\s*\} finally \{\s*this\.bootSettled = true\s*\}/,
	)
})

test('the session is asked first, beside the portal read', () => {
	const loadSite = app.slice(
		app.indexOf('\t\tasync loadSite() {'),
		app.indexOf('\t\t},\n', app.indexOf('\t\tasync loadSite() {')),
	)
	assert.ok(
		loadSite.indexOf('this.sessionRead = fetchSession(')
			< loadSite.indexOf('await this.loadPortal()'),
		'the session read starts before the portal read is awaited',
	)
	assert.match(app, /await \(this\.sessionRead\s*\?\? fetchSession\(/)
})

test('a signed-out visitor of a closed portal causes no 401 reads', () => {
	// The glossary waits for a session on a closed portal.
	assert.match(
		app,
		/this\.closedPortal\s*\? \[\]\s*: this\.unlessSignInNeeded\(\s*fetchGlossary/,
	)
	// The contributions are read only after the session, and only with one.
	assert.match(
		app,
		/if \(this\.closedPortal\) \{[\s\S]*?await this\.readSession\(\)\s*caughtUp = this\.catchUpSignedIn\(\)/,
	)
	assert.match(
		app,
		/async catchUpSignedIn\(\) \{\s*if \(!this\.session\) \{\s*this\.skippedSignedOut = true\s*return/,
	)
	// The editing context is never asked without a session on a closed portal.
	assert.match(
		app,
		/async refreshEditingContext\(\) \{[\s\S]*?if \(this\.closedPortal && !this\.session\) \{\s*return/,
	)
	// A session that arrives later reads what was skipped.
	assert.match(
		app,
		/if \(this\.skippedSignedOut\) \{\s*await this\.catchUpSignedIn\(\)/,
	)
})

const shellTemplate = readFileSync(join(ROOT, 'templates/site.php'), 'utf8')

test("a closed portal's document stands on its sign-in ground from the first frame", () => {
	// The server names the ground on <html> before any script has run.
	assert.match(
		shellTemplate,
		/'pq-closed-boot pq-closed-boot--' \. \$closedGround/,
	)
	assert.match(
		shellTemplate,
		/<html lang="<\?php p\(\$locale\); \?>"<\?php if \(\$htmlClass !== ''\)/,
	)
	// Before the mount, and while the hold lasts, the document takes that ground.
	assert.match(
		css,
		/html\.pq-closed-boot:not\(:has\(\.pq-site\)\),\s*html\.pq-closed-boot:not\(:has\(\.pq-site\)\) body,\s*html\.pq-closed-boot:has\(\.pq-site--closed-wait\),\s*html\.pq-closed-boot:has\(\.pq-site--closed-wait\) body \{\s*background-color: var\(\s*--nldesign-website-signin-ground,/,
	)
	// A full-bleed sign-in's ground is its panel's colour, hold included, so no
	// light page comes before the cobalt one.
	assert.match(
		css,
		/html\.pq-closed-boot--panel \.pq-site--closed-wait \{\s*background-color: var\(\s*--nldesign-website-signin-panel-background,/,
	)
})

test('the skip link stays off screen until focused, before any sheet has loaded', () => {
	const head = shellTemplate.slice(
		0,
		shellTemplate.indexOf('site-stylesheets.php'),
	)
	assert.match(
		head,
		/<style>\.pq-site__skip:not\(:focus\):not\(:focus-within\)\{position:absolute;[^<]*clip-path:inset\(50%\)/,
	)
})
