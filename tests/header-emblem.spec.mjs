#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// header-emblem.spec.mjs: the header shape `emblem` (board rijkshuisstijl/PtHeader):
// the logo on a band in the primary colour, in the middle for a visitor and at
// the start beside the name for a signed-in resident; the other language and
// the sign-out at the end; a utility line with a bold label above it.
//
// Usage:
//   node --test tests/header-emblem.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { HEADER_VARIANTS, headerVariantOf } from '../src/site/lib/shellData.js'
import { renderSfc } from './support/render-sfc.mjs'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

const STUBS = {
	'@conduction/nextcloud-vue/public':
		"import { h } from 'vue'\nexport const CnSiteIcon = { props: ['name', 'size'], render() { return h('svg', { 'aria-hidden': 'true' }) } }\n",
	'../widgets/nlLanguageNav/NlLanguageNav.vue':
		"import { h } from 'vue'\nexport default { props: ['locales', 'current', 'label'], render() { return h('nav', { 'data-testid': 'nl-language-nav' }) } }\n",
}

const BOARD = {
	title: 'MijnOverheid (voorbeeld)',
	accountLabel: 'MijnOverheid',
	variant: 'emblem',
	menus: [{ title: 'Hoofdmenu', items: [{ name: 'Overzicht', link: '/mijn', href: '/site/mijn' }] }],
	signOutLabel: 'Uitloggen',
	utilityLabel: { nl: 'Voorbeeld', en: 'Example' },
	utilityLine: { nl: 'Een voorbeeld van Conduction.', en: 'An example by Conduction.' },
	languages: {
		locales: [
			{ locale: 'nl', label: 'Nederlands', href: '/site?lang=nl' },
			{ locale: 'en', label: 'English', href: '/site?lang=en' },
		],
		current: 'nl',
	},
	hrefFor: (route) => `/site${route}`,
}

test('the header shapes include emblem, and an unknown one is double', () => {
	assert.deepEqual(HEADER_VARIANTS, ['double', 'single', 'emblem'])
	assert.equal(headerVariantOf({ headerVariant: 'emblem' }), 'emblem')
	assert.equal(headerVariantOf({ headerVariant: 'lint' }), 'double')
})

test('a visitor sees the emblem in the middle, the other language, the note, and no menu bar', async () => {
	const html = await renderSfc('src/site/components/BrandHeader.vue', BOARD, STUBS)
	assert.match(html, /pq-site__header--emblem/)
	assert.match(html, /data-testid="site-header-emblem"/)
	assert.match(html, /<div class="pq-site__emblem-middle"><a class="pq-site__emblem-band" href="\/site\/"/)
	assert.match(html, /aria-label="MijnOverheid \(voorbeeld\)"/)
	assert.match(html, /hreflang="en" lang="en"[^>]*>\s*English\s*</)
	assert.doesNotMatch(html, /hreflang="nl"/, 'the page language is not offered again')
	assert.match(html, /data-testid="site-header-utility-label">Voorbeeld<\/strong>\s*Een voorbeeld van Conduction\./)
	assert.doesNotMatch(html, /ac-header__navigation-secondary/, 'no menu bar before sign-in')
	assert.doesNotMatch(html, /ac-header__navigation-main/)
	assert.doesNotMatch(html, /site-signout/)
})

test('a signed-in resident sees the emblem beside the name, their initials, the sign-out and the menu bar', async () => {
	const html = await renderSfc(
		'src/site/components/BrandHeader.vue',
		{
			...BOARD,
			session: { displayName: 'Esther van Dam' },
			accountLink: { route: '/mijn', href: '/site/mijn', label: 'MijnOverheid' },
			languages: { ...BOARD.languages, current: 'en' },
		},
		STUBS,
	)
	assert.match(html, /pq-site__emblem-row--signed-in/)
	assert.match(html, /<a class="pq-site__emblem-home" href="\/site\/mijn"/)
	assert.match(html, /pq-site__emblem-band--small/)
	assert.match(html, /aria-hidden="true">ED<\/span>/)
	assert.match(html, /Esther van Dam/)
	assert.match(html, /data-testid="site-signout"[^>]*>\s*Uitloggen\s*</)
	assert.match(html, /hreflang="nl"[^>]*>\s*Nederlands\s*</)
	assert.match(html, /data-testid="site-header-utility-label">Example<\/strong>/)
	assert.match(html, /ac-header__navigation-secondary/)
})

test('a subtitle sets the masthead name over it on two lines', async () => {
	const signedIn = {
		...BOARD,
		session: { displayName: 'Esther van Dam' },
		accountLink: { route: '/mijn', href: '/site/mijn', label: 'MijnOverheid' },
	}
	const html = await renderSfc(
		'src/site/components/BrandHeader.vue',
		{
			...signedIn,
			mastheadName: 'MijnOverheid',
			subtitle: { nl: 'voorbeeld', en: 'example' },
			languages: { ...BOARD.languages, current: 'en' },
		},
		STUBS,
	)
	assert.match(
		html,
		/pq-site__emblem-stack"><span class="pq-site__emblem-name" data-testid="site-title">MijnOverheid<\/span><span class="pq-site__emblem-subtitle" data-testid="site-header-subtitle">example<\/span>/,
	)
	const plain = await renderSfc('src/site/components/BrandHeader.vue', signedIn, STUBS)
	assert.doesNotMatch(plain, /pq-site__emblem-stack/)
	assert.match(plain, /data-testid="site-title">MijnOverheid \(voorbeeld\)</)
	const site = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/mijnoverheid-voorbeeld.json'), 'utf8'))
	const header = site.portal.regions.header[0]
	assert.equal(header.props.mastheadName, 'MijnOverheid')
	assert.deepEqual(header.props.subtitle, { nl: 'voorbeeld', en: 'example' })
})

test('the other shapes keep their masthead', async () => {
	const html = await renderSfc('src/site/components/BrandHeader.vue', { ...BOARD, variant: 'double', utilityLabel: '' }, STUBS)
	assert.match(html, /ac-header__navigation-main/)
	assert.doesNotMatch(html, /pq-site__emblem/)
	assert.doesNotMatch(html, /site-header-utility-label/)
})

test('the ministry portal hangs its own crown on the band, under the example note', () => {
	const site = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/mijnoverheid-voorbeeld.json'), 'utf8'))
	assert.equal(site.portal.headerVariant, 'emblem')
	assert.equal(site.portal.logoAsset, 'example-sites/mijnoverheid-voorbeeld-kroon.svg')
	const header = site.portal.regions.header[0]
	assert.equal(header.widgetKey, 'brandHeader')
	assert.equal(header.props.utilityLabel.nl, 'Voorbeeld')
	assert.equal(header.props.utilityLabel.en, 'Example')
	const crown = readFileSync(join(ROOT, 'img/example-sites/mijnoverheid-voorbeeld-kroon.svg'), 'utf8')
	assert.match(crown, /Kroon, voorbeeldmerk/)
	const register = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/portaliq_register.json'), 'utf8'))
	assert.ok(register.components.schemas.portal.properties.headerVariant.enum.includes('emblem'))
})

test('the emblem header names no colour of its own', () => {
	const css = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')
	const block = css.slice(css.indexOf('THE EMBLEM HEADER'))
	assert.match(block, /\.pq-site__emblem-band \{[^}]*background-color: var\(--nldesign-color-primary\)/)
	assert.doesNotMatch(block.replace(/\/\*[\s\S]*?\*\//g, ''), /#[0-9a-f]{3,8}\b/i)
})

test('a lockup sets the masthead name over its subtitle', async () => {
	const lockup = { ...BOARD, title: 'Mijn commonground.nu', variant: 'single', lockup: true, lockupWithoutRule: true }
	const html = await renderSfc(
		'src/site/components/BrandHeader.vue',
		{ ...lockup, mastheadName: 'commonground.nu', subtitle: { nl: 'DAWO, zelf gehost', en: 'DAWO, self-hosted' } },
		STUBS,
	)
	assert.match(html, /data-testid="site-title">\s*commonground\.nu\s*</)
	assert.match(html, /data-testid="site-header-subtitle">DAWO, zelf gehost</)
	const plain = await renderSfc('src/site/components/BrandHeader.vue', { ...lockup, subtitle: 'DAWO, zelf gehost' }, STUBS)
	assert.match(plain, /data-testid="site-title">\s*Mijn commonground\.nu\s*</)
})

test('mijn-commonground names its masthead commonground.nu over DAWO', () => {
	const site = JSON.parse(readFileSync(join(ROOT, 'lib/Settings/sites/mijn-commonground.json'), 'utf8'))
	const header = site.portal.regions.header[0]
	assert.equal(header.props.mastheadName, 'commonground.nu')
	assert.deepEqual(header.props.subtitle, { nl: 'DAWO, zelf gehost', en: 'DAWO, self-hosted' })
})
