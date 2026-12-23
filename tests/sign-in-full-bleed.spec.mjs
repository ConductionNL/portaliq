#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// sign-in-full-bleed.spec.mjs: the split sign-in may fill the page with its
// panel (panel.layout "fullBleed", board conduction/PtSignIn on the layout of
// conduction/SignInAnimated) and may say how to get an account
// (signInPage.accountHelp, "Nog geen account?"). Change sign-in-full-bleed.
//
// Usage:
//   node --test tests/sign-in-full-bleed.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { renderSfc } from './support/render-sfc.mjs'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const SFC = 'src/site/components/chrome/SignInPage.vue'
const routes = [
	{
		mode: 'nextcloud',
		label: 'Inloggen',
		href: '/a',
		card: { title: 'Met je e-mailadres' },
	},
]
const panel = {
	eyebrow: 'Mijn Conduction',
	title: 'Je omgeving op één plek.',
	items: [{ title: 'Vraag hulp.', text: 'Een ticket.' }],
	motif: 'hex-wave',
}

/**
 * A site definition from lib/Settings/sites.
 *
 * @param {string} slug The site's slug.
 * @return {object} The parsed site.
 */
function site(slug) {
	return JSON.parse(
		readFileSync(join(ROOT, 'lib/Settings/sites', `${slug}.json`), 'utf8'),
	)
}

test('a full-bleed panel fills the page and shows the light logo top left', async () => {
	const html = await renderSfc(SFC, {
		routes,
		page: {
			layout: 'split',
			panel: { ...panel, layout: 'fullBleed', wordmark: 'Conduction' },
		},
	})
	assert.match(html, /pq-signin--split/)
	assert.match(html, /pq-signin--full-bleed/)
	assert.match(
		html,
		/class="pq-signin__lockup"[^>]*role="img"[^>]*aria-label="Conduction"|aria-label="Conduction"[^>]*data-testid="site-signin-lockup"/,
	)
})

test('another panel layout keeps the panel as one half', async () => {
	for (const layout of [undefined, 'grid']) {
		const html = await renderSfc(SFC, {
			routes,
			page: { layout: 'split', panel: { ...panel, layout } },
		})
		assert.match(html, /pq-signin--split/)
		assert.doesNotMatch(html, /pq-signin--full-bleed/, String(layout))
		assert.doesNotMatch(html, /site-signin-lockup/, String(layout))
	}
	const unsplit = await renderSfc(SFC, {
		routes,
		page: { panel: { ...panel, layout: 'fullBleed' } },
	})
	assert.doesNotMatch(unsplit, /pq-signin--full-bleed/, 'only in the split layout')
})

test('the account help stands under the form with its link', async () => {
	const html = await renderSfc(SFC, {
		routes,
		page: {
			accountHelp: {
				title: 'Nog geen account?',
				text: 'De beheerder van je organisatie zet je erbij.',
				link: {
					text: 'Nog geen klant?',
					label: 'Neem contact met ons op',
					href: 'https://www.conduction.nl/contact/',
				},
			},
		},
	})
	assert.match(html, /data-testid="site-signin-account-help"/)
	assert.match(html, /Nog geen account\?/)
	assert.match(html, /De beheerder van je organisatie zet je erbij\./)
	assert.match(
		html,
		/href="https:\/\/www\.conduction\.nl\/contact\/"[^>]*data-testid="site-signin-account-help-link"/,
	)

	const none = await renderSfc(SFC, {
		routes,
		page: { accountHelp: { text: 'Alleen tekst.' } },
	})
	assert.doesNotMatch(none, /site-signin-account-help/, 'no block without a title')
})

test('mijn-conduction draws the full-bleed sign-in with account help in both languages', () => {
	const auth = site('mijn-conduction').portal.authentication
	for (const page of [auth.signInPage, auth.translations.en.signInPage]) {
		assert.equal(page.layout, 'split')
		assert.equal(page.panel.layout, 'fullBleed')
		assert.equal(page.panel.motif, 'hex-wave')
		assert.ok(page.accountHelp.title)
		assert.equal(
			page.accountHelp.link.href,
			'https://www.conduction.nl/contact/',
		)
	}
	assert.equal(auth.signInPage.accountHelp.title, 'Nog geen account?')
	assert.equal(
		auth.translations.en.signInPage.accountHelp.title,
		'No account yet?',
	)
})

test('mijn-commonground keeps its own half panel, no hexes, with its own account help', () => {
	const auth = site('mijn-commonground').portal.authentication
	for (const page of [auth.signInPage, auth.translations.en.signInPage]) {
		assert.notEqual(page.panel?.layout, 'fullBleed')
		assert.notEqual(page.panel?.motif, 'hex-wave')
		assert.equal(page.accountHelp.link.href, 'https://commonground.nu/contact')
	}
})

test('the full-bleed layout has its rules in the site stylesheet', () => {
	const css = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')
	assert.match(css, /\.pq-signin--full-bleed \{/)
	assert.match(
		css,
		/\.pq-signin__lockup \{[\s\S]*?var\(--nldesign-logo-inverse-url/,
	)
	assert.match(css, /\.pq-signin__account-help \{/)
})

test('on a full-bleed sign-in the foot row sits under the card column, on the ground', () => {
	const css = readFileSync(
		new URL('../css/site-theme.css', import.meta.url),
		'utf8',
	)
	const at = css.indexOf(
		'.pq-site--full-page-signin:has(.pq-signin--full-bleed) .pq-site__signin-foot {\n\t\tinset-inline-end',
	)
	assert.ok(at > 0, 'the full-bleed foot rule exists')
	const rule = css.slice(at, css.indexOf('}', at))
	assert.match(rule, /background-color: transparent/)
	assert.match(rule, /inline-size: calc\(\(100% - 168px\) \* 5 \/ 12\)/)
	assert.match(
		css,
		/\.pq-signin--split\.pq-signin--full-bleed\s+\.pq-signin__main \{\s+margin-block: 56px 88px;/,
	)
	assert.match(
		css,
		/\.pq-site--full-page-signin \.pq-signin--full-bleed \{\s+overflow: clip;/,
	)
})

test("a panel may show the portal's light logo over its words", async () => {
	const html = await renderSfc(SFC, {
		routes,
		page: {
			layout: 'split',
			panel: {
				...panel,
				motif: undefined,
				logo: 'inverse',
				wordmark: 'Common Ground',
			},
		},
	})
	assert.match(
		html,
		/class="pq-signin__panel-logo"[^>]*role="img"[^>]*aria-label="Common Ground"/,
	)
	const plain = await renderSfc(SFC, { routes, page: { layout: 'split', panel } })
	assert.doesNotMatch(plain, /pq-signin__panel-logo/)
})

test('mijn-commonground shows its light logo on the panel and ships the file', () => {
	const portal = site('mijn-commonground').portal
	assert.equal(
		portal.logoInverseAsset,
		'example-sites/commonground-logo-light.svg',
	)
	const svg = readFileSync(join(ROOT, 'img', portal.logoInverseAsset), 'utf8')
	assert.doesNotMatch(
		svg,
		/#143462/i,
		'the navy parts are white on the light logo',
	)
	for (const page of [
		portal.authentication.signInPage,
		portal.authentication.translations.en.signInPage,
	]) {
		assert.equal(page.panel.logo, 'inverse')
		assert.equal(page.panel.wordmark, 'Common Ground')
	}
})
