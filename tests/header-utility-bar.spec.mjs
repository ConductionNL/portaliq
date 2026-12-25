#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// header-utility-bar.spec.mjs: the header block's utility bar, its one
// outlined action and the logo-only masthead (header-utility-bar REQ-HUB-001),
// after board zuidwaard/PtHeader.
//
// Usage:
//   node --test tests/header-utility-bar.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { inLanguage } from '../src/site/lib/inLanguage.js'
import { renderSfc } from './support/render-sfc.mjs'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

const STUBS = {
	'@conduction/nextcloud-vue/public':
		"import { h } from 'vue'\nexport const CnSiteIcon = { props: ['name', 'size'], render() { return h('svg', { 'aria-hidden': 'true' }) } }\n",
	'../widgets/nlLanguageNav/NlLanguageNav.vue':
		"import { h } from 'vue'\nexport default { props: ['locales', 'current', 'label'], render() { return h('nav', { 'aria-label': this.label, 'data-testid': 'nl-language-nav' }, this.locales.map((e) => h('a', { hreflang: e.locale }, e.label))) } }\n",
}

const LANGUAGES = {
	locales: [
		{ locale: 'nl', label: 'Nederlands', href: '/site?portal=mijn-zuidwaard&lang=nl' },
		{ locale: 'en', label: 'English', href: '/site?portal=mijn-zuidwaard&lang=en' },
	],
	current: 'en',
}

const BOARD = {
	title: 'Mijn Zuidwaard',
	accountLabel: 'Mijn Zuidwaard',
	accountHref: '/site/mijn?portal=mijn-zuidwaard',
	variant: 'single',
	logoOnly: true,
	utilityLine: { nl: 'Storing? Bel 0800 000 0000', en: 'A fault? Call 0800 000 0000' },
	action: { label: { nl: 'Offerte aanvragen', en: 'Request a quote' }, route: '/offerte-aanvragen' },
	hrefFor: (route) => `/site${route}?portal=mijn-zuidwaard`,
}

/**
 * The header's action: its classes in any order, its address and its label.
 *
 * @param {string} html The rendered header.
 * @param {string[]} classes The classes the action carries.
 * @param {string} href Its address.
 * @param {string} label Its label.
 */
function assertAction(html, classes, href, label) {
	const tag = html.match(/<a class="([^"]*pq-site__header-action[^"]*)" href="([^"]*)"[^>]*>\s*([^<]*?)\s*<\/a>/)
	assert.ok(tag, 'the header draws its action')
	const drawn = tag[1].split(/\s+/)
	for (const name of classes) {
		assert.ok(drawn.includes(name), name)
	}
	assert.equal(tag[2].replace(/&amp;/g, '&'), href)
	assert.equal(tag[3], label)
}

test('a configured text reads in the page language, else Dutch, else nothing', () => {
	assert.equal(inLanguage(' Bel ons ', 'en'), 'Bel ons')
	assert.equal(inLanguage({ nl: 'Bel ons', en: 'Call us' }, 'en-GB'), 'Call us')
	assert.equal(inLanguage({ nl: 'Bel ons', en: ' ' }, 'en'), 'Bel ons')
	assert.equal(inLanguage({ nl: 'Bel ons' }, 'de'), 'Bel ons')
	assert.equal(inLanguage({ en: 'Call us' }, 'nl'), '')
	assert.equal(inLanguage(['x'], 'nl'), '')
	assert.equal(inLanguage(null), '')
})

test('the header draws the utility bar with the languages and the way in, and the outlined action', async () => {
	const html = await renderSfc('src/site/components/BrandHeader.vue', { ...BOARD, languages: LANGUAGES }, STUBS)

	assert.match(html, /data-testid="site-header-utility"[\s\S]*A fault\? Call 0800 000 0000/)
	// The languages sit in the utility bar, once.
	const utility = html.slice(html.indexOf('site-header-utility'), html.indexOf('ac-header__navigation-main'))
	assert.match(utility, /data-testid="nl-language-nav"/)
	assert.equal(html.split('data-testid="nl-language-nav"').length - 1, 1)
	assertAction(html, ['utrecht-button-link', 'utrecht-button-link--html-a', 'utrecht-button-link--secondary-action'], '/site/offerte-aanvragen?portal=mijn-zuidwaard', 'Request a quote')
	assert.match(html, /class="sr-only logo-text" data-testid="site-title"/)
})

test('without a line or an action the header is drawn as before', async () => {
	const html = await renderSfc(
		'src/site/components/BrandHeader.vue',
		{ title: 'Gemeente Zuiddrecht', searchBox: { enabled: true }, languages: { ...LANGUAGES, current: 'nl' } },
		STUBS,
	)
	assert.doesNotMatch(html, /site-header-utility|site-header-action/)
	assert.doesNotMatch(html, /sr-only logo-text/)
	assert.match(html, /data-testid="nl-language-nav"/)

	const offSite = await renderSfc(
		'src/site/components/BrandHeader.vue',
		{ ...BOARD, utilityLine: '', action: { label: 'Elders', route: 'https://example.org' }, languages: LANGUAGES },
		STUBS,
	)
	assert.doesNotMatch(offSite, /site-header-utility|site-header-action/, 'only an in-site route is an action')
})

test('Mijn Zuidwaard configures the board header in both languages, the quote out of the menu', () => {
	const site = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/mijn-zuidwaard.json'), 'utf8'))
	assert.equal(site.portal.headerVariant, 'single')
	const header = site.portal.regions.header
	assert.equal(header.length, 1)
	assert.equal(header[0].widgetKey, 'brandHeader')
	assert.equal(header[0].props.action.route, '/offerte-aanvragen')
	assert.ok(header[0].props.utilityLine.nl && header[0].props.utilityLine.en)
	for (const menu of site.menus.filter((m) => m.position === 0)) {
		assert.ok(!menu.items.some((item) => item.link === '/offerte-aanvragen'), menu.locale)
	}
	const app = readFileSync(join(ROOT, 'src/site/App.vue'), 'utf8')
	assert.match(app, /:hrefFor="hrefForRoute"/)
})

test('a label stands over the portal name, and the lockup may drop its rule', async () => {
	// board conduction/PtHeader: a small 'Conduction' over 'Mijn Conduction', no rule.
	const props = {
		title: 'Mijn Conduction',
		variant: 'single',
		lockup: true,
		lockupWithoutRule: true,
		eyebrow: { nl: 'Conduction', en: 'Conduction' },
		languages: LANGUAGES,
	}
	const html = await renderSfc('src/site/components/BrandHeader.vue', props, STUBS)
	assert.match(
		html,
		/<span class="(pq-site__title-stack(--eyebrow)? ?){2}"><span class="pq-site__eyebrow" data-testid="site-header-eyebrow">Conduction<\/span><span class="logo-text" data-testid="site-title">\s*Mijn Conduction\s*<\/span>/,
	)
	assert.doesNotMatch(html, /site-header-lockup-rule/)
	const ruled = await renderSfc('src/site/components/BrandHeader.vue', { ...props, lockupWithoutRule: false }, STUBS)
	assert.match(ruled, /site-header-lockup-rule/)
	const plain = await renderSfc('src/site/components/BrandHeader.vue', { ...props, eyebrow: '' }, STUBS)
	assert.doesNotMatch(plain, /site-header-eyebrow|pq-site__title-stack/)
	const wordmark = await renderSfc('src/site/components/BrandHeader.vue', { ...props, logoOnly: true }, STUBS)
	assert.doesNotMatch(wordmark, /site-header-eyebrow/)
})

test('a subtitle stands under the portal name in the page language, never with a wordmark', async () => {
	// board frankendesk/PtHeader: 'Ministerie van Burgerzaken en Binnenland' under 'Mijn Lindenmark'.
	const props = {
		title: 'Mijn Lindenmark',
		variant: 'single',
		subtitle: { nl: 'Ministerie van Burgerzaken en Binnenland', en: 'Ministry of Civil Affairs and the Interior' },
		languages: LANGUAGES,
	}
	const html = await renderSfc('src/site/components/BrandHeader.vue', props, STUBS)
	assert.match(
		html,
		/<span class="pq-site__title-stack">(<!---->)?<span class="logo-text" data-testid="site-title">\s*Mijn Lindenmark\s*<\/span><span class="pq-site__subtitle" data-testid="site-header-subtitle">Ministry of Civil Affairs and the Interior<\/span>/,
	)
	const nl = await renderSfc('src/site/components/BrandHeader.vue', { ...props, languages: { ...LANGUAGES, current: 'nl' } }, STUBS)
	assert.match(nl, /site-header-subtitle">Ministerie van Burgerzaken en Binnenland</)
	const wordmark = await renderSfc('src/site/components/BrandHeader.vue', { ...props, logoOnly: true }, STUBS)
	assert.doesNotMatch(wordmark, /site-header-subtitle/)
	assert.match(wordmark, /class="sr-only logo-text" data-testid="site-title"/)
})

// Board commonground/PtHeader: "Omgeving aanvragen" is a filled button to the
// public site's request form, and only a visitor sees it (PtStart draws none).
test('an action may lead to another site over https, filled, for visitors only', async () => {
	const action = {
		label: { nl: 'Omgeving aanvragen', en: 'Request an environment' },
		href: 'https://commonground.nu/aanvragen',
		appearance: 'primary',
		signedOutOnly: true,
	}
	const html = await renderSfc('src/site/components/BrandHeader.vue', { ...BOARD, utilityLine: '', action, languages: LANGUAGES }, STUBS)
	assertAction(html, ['utrecht-button-link', 'utrecht-button-link--html-a', 'utrecht-button-link--primary-action'], 'https://commonground.nu/aanvragen', 'Request an environment')

	const signedIn = await renderSfc('src/site/components/BrandHeader.vue', { ...BOARD, utilityLine: '', action, session: { displayName: 'Sanne' }, languages: LANGUAGES }, STUBS)
	assert.doesNotMatch(signedIn, /site-header-action/, 'a visitor action is gone once signed in')

	for (const href of ['http://commonground.nu/aanvragen', 'javascript:alert(1)', '//commonground.nu', 'https://']) {
		const off = await renderSfc('src/site/components/BrandHeader.vue', { ...BOARD, utilityLine: '', action: { ...action, href }, languages: LANGUAGES }, STUBS)
		assert.doesNotMatch(off, /site-header-action/, href)
	}
})

test('Mijn commonground.nu draws the board header on one row', () => {
	const site = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/mijn-commonground.json'), 'utf8'))
	assert.equal(site.portal.headerVariant, 'single')
	const [header] = site.portal.regions.header
	assert.equal(header.widgetKey, 'brandHeader')
	assert.deepEqual(header.props.subtitle, { nl: 'DAWO, zelf gehost', en: 'DAWO, self-hosted' })
	assert.equal(header.props.action.href, 'https://commonground.nu/aanvragen')
	assert.equal(header.props.action.appearance, 'primary')
	assert.equal(header.props.action.signedOutOnly, true)
})
