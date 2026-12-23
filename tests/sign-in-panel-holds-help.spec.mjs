#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sign-in-panel-holds-help.spec.mjs: a split sign-in whose panel holds the
// help keeps only the form in its card; who the way in is for and how to get
// an account stand in the panel, under the points (change
// sign-in-panel-holds-help, board commonground/PtSignIn). The form card ends
// under its button in both portals.
//
// Usage:
//   node --test tests/sign-in-panel-holds-help.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { renderSfc } from './support/render-sfc.mjs'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const SFC = 'src/site/components/chrome/SignInPage.vue'
const email = {
	mode: 'nextcloud',
	label: 'Inloggen',
	href: '/a',
	card: {
		title: 'Met je e-mailadres',
		text: 'Voor gebruikers die een account kregen.',
		icon: 'none',
		form: 'password',
	},
}
const organisation = {
	mode: 'oidc',
	label: 'Inloggen met je organisatie',
	href: '/b',
	card: { title: 'Met je organisatie' },
}
const accountHelp = {
	title: 'Nog geen account?',
	text: 'De beheerder van je gemeente zet je erbij.',
	link: {
		text: 'Nog geen omgeving?',
		label: 'Neem contact op',
		href: 'https://commonground.nu/contact',
	},
}
const panel = {
	tone: 'accent',
	title: 'Mijn commonground.nu',
	items: [{ title: 'Zie in één oogopslag of alles werkt.' }],
	holds: 'help',
}

/**
 * The html of the form column and of the panel.
 *
 * @param {string} html The rendered page.
 * @return {{main: string, panel: string}} Both parts.
 */
function parts(html) {
	const at = html.indexOf('pq-signin__panel')
	return {
		main: html.slice(html.indexOf('pq-signin__main'), at),
		panel: html.slice(at),
	}
}

test("a panel that holds the help takes the way's words and the account help out of the card", async () => {
	const html = await renderSfc(SFC, {
		routes: [email],
		page: {
			layout: 'split',
			title: 'Inloggen op Mijn commonground.nu',
			intro: 'Voor gebruikers van DAWO.',
			panel,
			accountHelp,
		},
	})
	const { main, panel: side } = parts(html)
	assert.match(html, /pq-signin--holds-help/)
	assert.match(main, /Inloggen op Mijn commonground\.nu/)
	assert.match(main, /Voor gebruikers van DAWO\./)
	assert.doesNotMatch(main, /pq-signin__card-head/)
	assert.doesNotMatch(main, /Met je e-mailadres/)
	assert.doesNotMatch(main, /Nog geen account\?/)
	assert.match(side, /data-testid="site-signin-route-help"/)
	assert.match(side, /Met je e-mailadres/)
	assert.match(side, /Voor gebruikers die een account kregen\./)
	assert.match(side, /Nog geen account\?/)
	assert.match(side, /href="https:\/\/commonground\.nu\/contact"/)
	assert.ok(
		side.indexOf('Met je e-mailadres') < side.indexOf('Nog geen account?'),
		'the way first, then the help',
	)
})

test('with two ways in each keeps its card title and nothing moves to the panel', async () => {
	const html = await renderSfc(SFC, {
		routes: [email, organisation],
		page: { layout: 'split', panel, accountHelp },
	})
	const { main, panel: side } = parts(html)
	assert.match(main, /Met je e-mailadres/)
	assert.match(main, /Met je organisatie/)
	assert.doesNotMatch(side, /site-signin-route-help/)
})

test('a panel without holds keeps the card head and the help under the form', async () => {
	const { holds, ...plain } = panel
	assert.equal(holds, 'help')
	const html = await renderSfc(SFC, {
		routes: [email],
		page: { layout: 'split', panel: plain, accountHelp },
	})
	const { main } = parts(html)
	assert.match(main, /Met je e-mailadres/)
	assert.match(main, /Nog geen account\?/)
	assert.doesNotMatch(html, /pq-signin--holds-help/)
})

test('mijn-commonground holds its help in the panel, in both languages, with one short line', () => {
	const auth = JSON.parse(
		readFileSync(
			join(ROOT, 'lib/Settings/sites/mijn-commonground.json'),
			'utf8',
		),
	).portal.authentication
	assert.equal(auth.signInPage.panel.holds, 'help')
	assert.equal(auth.translations.en.signInPage.panel.holds, 'help')
	assert.equal(auth.signInPage.intro, 'Voor gebruikers van DAWO.')
	assert.equal(auth.translations.en.signInPage.intro, 'For DAWO users.')
	assert.equal(auth.modeLabels.nextcloud.lostPasswordLabel, 'Wachtwoord vergeten?')
})

test('the split form card ends under its button and a phone shows the form first', () => {
	const css = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')
	assert.match(
		css,
		/\.pq-signin--split \.pq-signin__main > :last-child,\s*\.pq-signin--split \.pq-signin__card > :last-child \{\s*margin-block-end: 0;/,
	)
	assert.match(
		css,
		/\.pq-signin--split\.pq-signin--holds-help \.pq-signin__panel \{\s*order: 1;/,
	)
	assert.doesNotMatch(
		css.match(/\.pq-signin--split \.pq-signin__main \{[^}]*\}/)[0],
		/min-(block-size|height)/,
		'no fixed height on the card',
	)
})
