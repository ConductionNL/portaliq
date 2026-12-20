#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// site-shell-blocks.spec.mjs: the portal's header and footer as blocks
// (portal-theme-blocks-and-contributed-pages tasks 4 and 5, REQ-PTB-004,
// REQ-PTB-005, REQ-PTB-007). The blocks are rendered in plain node, with no
// DOM and no Nextcloud globals, which is itself the "mounts without
// Nextcloud" scenario.
//
// Usage:
//   node --test tests/site-shell-blocks.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { authoredLink } from '../src/site/components/mijn/links.js'
import { heroWithPortalImage, withoutStyling } from '../src/site/lib/blockProps.js'
import {
	footerContentOf,
	footerMenusOf,
	headerMenusOf,
	headerVariantOf,
	isSiteRoute,
	legalLinksOf,
	linkAddress,
	menusWithAddresses,
	registerRouteOf,
	subFooterMenuOf,
} from '../src/site/lib/shellData.js'
import { addressOfRoute } from '../src/site/lib/siteAddress.js'
import { renderSfc } from './support/render-sfc.mjs'
import { hostProps } from './support/widget-grid-props.mjs'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')

// The library's public entry imports `.vue` files node cannot load; the
// footer only needs the icon, which renders an aria-hidden svg.
const LIBRARY = {
	'@conduction/nextcloud-vue/public':
		"import { h } from 'vue'\nexport const CnSiteIcon = { props: ['name', 'size'], render() { return h('svg', { 'aria-hidden': 'true', 'data-icon': this.name }) } }\n",
}

const MENUS = [
	{
		title: 'Hoofdmenu',
		position: 0,
		items: [
			{ name: 'Home', link: '/' },
			{ name: 'Zoeken', link: '/zoeken' },
		],
	},
	{
		title: 'Over ons',
		position: 1,
		items: [{ name: 'Contact', link: '/contact' }],
	},
	{
		title: 'Juridisch',
		position: 2,
		items: [{ name: 'Privacy', link: '/privacy' }],
	},
]

const CRUMBS = [
	{ route: '/', label: 'Home', href: '?' },
	{ route: '/zoeken', label: 'Zoeken', href: '?route=%2Fzoeken' },
]

const SIGN_IN = [{ mode: 'digid', label: 'Inloggen met DigiD', href: '/auth/digid' }]

/**
 * Count the occurrences of a substring.
 *
 * @param {string} html   The rendered HTML.
 * @param {string} needle What to count.
 * @return {number} How often it occurs.
 */
function count(html, needle) {
	return html.split(needle).length - 1
}

test('an existing portal keeps its header: same markup as the hard-coded header, except the site name is not a heading', async () => {
	const baseline = await renderSfc('tests/fixtures/ShellHeaderBaseline.vue', {
		site: { title: 'Open Tilburg' },
		headerMenus: headerMenusOf(MENUS),
		route: '/zoeken',
		breadcrumbs: CRUMBS,
		signInRoutes: SIGN_IN,
		signinFailed: true,
		signinFailedMessage: 'Inloggen is niet gelukt.',
	})
	const block = await renderSfc('src/site/components/BrandHeader.vue', {
		title: 'Open Tilburg',
		variant: headerVariantOf({}),
		menus: headerMenusOf(MENUS),
		currentRoute: '/zoeken',
		breadcrumbs: CRUMBS,
		signInRoutes: SIGN_IN,
		signinFailedMessage: 'Inloggen is niet gelukt.',
	})

	// The one intended difference (REQ-PTB-004: the site name is not a heading).
	// `<!---->` is the empty anchor Vue leaves for a false `v-if`, a comment
	// node rather than markup, and the block has two more of them (the
	// single-bar navigation and the register control).
	const markup = (html) => html.replaceAll('<!---->', '')
	const expected = markup(baseline)
		.replace(
			'<h1 class="logo-text" data-testid="site-title">',
			'<span class="logo-text" data-testid="site-title">',
		)
		.replace('</h1>', '</span>')
	assert.equal(markup(block), expected)
	assert.equal(count(block, '<h1'), 0, 'the page content owns the h1')
})

test('a single-bar header lists each link once, and an unknown variant renders double', async () => {
	const single = await renderSfc('src/site/components/BrandHeader.vue', {
		title: 'Docs',
		variant: headerVariantOf({ headerVariant: 'single' }),
		menus: headerMenusOf(MENUS),
	})
	assert.equal(count(single, '>Home</div>'), 1)
	assert.equal(count(single, 'ac-header__navigation-secondary'), 0)
	assert.equal(count(single, 'data-testid="site-header-nav"'), 1)

	assert.equal(headerVariantOf({ headerVariant: 'x' }), 'double')
	assert.equal(headerVariantOf({}), 'double')
	// Board commonground/PtTickets: signed in, the own-area menu gets its own bar.
	const portal = { headerVariant: 'single', signedInHeaderVariant: 'double' }
	assert.equal(headerVariantOf(portal), 'single')
	assert.equal(headerVariantOf(portal, true), 'double')
	assert.equal(headerVariantOf({ headerVariant: 'single', signedInHeaderVariant: 'x' }, true), 'single')
	const unknown = await renderSfc('src/site/components/BrandHeader.vue', {
		variant: headerVariantOf({ headerVariant: 'x' }),
		menus: headerMenusOf(MENUS),
	})
	assert.equal(count(unknown, '>Home</div>'), 1)
	assert.equal(count(unknown, 'ac-header__navigation-secondary'), 1)
	assert.equal(count(unknown, 'site-header-nav'), 0)
})

test('no register destination, no register control; a declared one renders beside sign-in', async () => {
	assert.equal(registerRouteOf({ authentication: { modes: ['digid'] } }), null)
	const without = await renderSfc('src/site/components/BrandHeader.vue', {
		signInRoutes: SIGN_IN,
		registerRoute: registerRouteOf({ authentication: { modes: ['digid'] } }),
	})
	assert.equal(count(without, 'data-testid="site-signin"'), 1)
	assert.equal(count(without, 'site-register'), 0)

	const route = registerRouteOf({ authentication: { register: '/registreren' } })
	assert.deepEqual(route, { href: '/registreren', label: '' })
	const withRegister = await renderSfc('src/site/components/BrandHeader.vue', {
		signInRoutes: SIGN_IN,
		registerRoute: route,
	})
	assert.match(
		withRegister,
		/href="\/registreren" data-testid="site-register">\s*Registreren\s*</,
	)
})

test('a failed sign-in is said on a portal with only public pages, as an alert and without sign-in links', async () => {
	// REQ-BEL-006: the edge sends a failed attempt back with #signin=failed,
	// also when the portal declares no sign-in mode of its own.
	const failed = await renderSfc('src/site/components/BrandHeader.vue', {
		signInRoutes: [],
		signinFailedMessage: 'Inloggen is niet gelukt.',
	})
	assert.match(
		failed,
		/<p role="alert" data-testid="site-signin-failed">\s*Inloggen is niet gelukt\.\s*<\/p>/,
	)
	assert.equal(count(failed, 'data-testid="site-signin"'), 0)
	assert.equal(count(failed, '<nav'), 0, 'no empty sign-in navigation')

	// Nothing failed and nothing to sign in with: no sign-in area at all.
	const quiet = await renderSfc('src/site/components/BrandHeader.vue', {
		signInRoutes: [],
	})
	assert.equal(count(quiet, 'site-auth'), 0)
	assert.equal(count(quiet, 'site-signin-failed'), 0)

	// With ways in, the sentence stays where it was, once.
	const withRoutes = await renderSfc('src/site/components/BrandHeader.vue', {
		signInRoutes: SIGN_IN,
		signinFailedMessage: 'Inloggen is niet gelukt.',
	})
	assert.equal(count(withRoutes, 'site-signin-failed'), 1)
	assert.equal(count(withRoutes, 'data-testid="site-signin"'), 1)
})

test('a block mounts without Nextcloud and renders its default strings', async () => {
	assert.equal(typeof globalThis.OC, 'undefined')
	assert.equal(typeof globalThis.window, 'undefined')
	const html = await renderSfc('src/site/components/BrandHeader.vue', {
		session: { name: 'Anna' },
		sessionLabel: 'Anna',
		breadcrumbs: CRUMBS,
	})
	assert.match(html, />\s*Uitloggen\s*</)
	assert.match(html, /aria-label="Kruimelpad"/)
	assert.match(html, /<span class="sr-only">Logo<\/span>/)
})

test('authored style and class never reach a block', () => {
	assert.deepEqual(
		withoutStyling({
			title: 'Welkom',
			style: 'position:absolute;top:0',
			class: 'evil',
		}),
		{ title: 'Welkom' },
	)
	assert.deepEqual(withoutStyling(undefined), {})
})

test('menus split by position: 0 header, 1 footer column, 2 or higher the legal strip', () => {
	assert.deepEqual(
		headerMenusOf(MENUS).map((m) => m.title),
		['Hoofdmenu'],
	)
	assert.deepEqual(
		footerMenusOf(MENUS).map((m) => m.title),
		['Over ons'],
	)
	assert.equal(subFooterMenuOf(MENUS).title, 'Juridisch')
	assert.equal(subFooterMenuOf(MENUS.slice(0, 2)), null)
	// One footer menu stays a column, even at position 2 (REQ-CRG-007).
	const lone = [MENUS[0], { ...MENUS[1], position: 2 }]
	assert.equal(subFooterMenuOf(lone), null)
	assert.deepEqual(footerMenusOf(lone).map((m) => m.title), ['Over ons'])
	assert.deepEqual(legalLinksOf({}, MENUS), [
		{ label: 'Privacy', href: '/privacy' },
	])
	assert.deepEqual(
		legalLinksOf(
			{ footer: { legalLinks: [{ label: 'Cookies', href: '/cookies' }] } },
			MENUS,
		),
		[{ label: 'Cookies', href: '/cookies' }],
	)
	assert.deepEqual(footerContentOf({}), {
		description: '',
		colophon: '',
		socials: [],
		legalLinks: [],
		badges: [],
		cta: null,
		contact: null,
	})
})

test('the legal bar always names someone: the colophon, else the portal title', async () => {
	const fallback = await renderSfc(
		'src/site/components/FooterColumns.vue',
		{
			title: 'Open Tilburg',
			legalLinks: legalLinksOf({}, MENUS),
			menus: footerMenusOf(MENUS),
		},
		LIBRARY,
	)
	assert.match(fallback, /data-testid="site-footer-colophon">\s*Open Tilburg\s*</)
	assert.match(fallback, /href="\/privacy">Privacy</)

	const named = await renderSfc(
		'src/site/components/FooterColumns.vue',
		{ title: 'Open Tilburg', footer: { colophon: 'Gemeente Tilburg, KvK 123' } },
		LIBRARY,
	)
	assert.match(
		named,
		/data-testid="site-footer-colophon">\s*Gemeente Tilburg, KvK 123\s*</,
	)
	assert.equal(count(named, 'site-subfooter-menu'), 0)
})

// portal-identity-from-the-admin 3.2 (REQ-PIA-003): the footer names whose
// website this is: the content API's line, none without one.
test('the footer names the organisation type: een website van het waterschap', async () => {
	const typed = await renderSfc(
		'src/site/components/FooterColumns.vue',
		{ title: 'Mijn Rivierenland', kindLine: 'Een website van het waterschap' },
		LIBRARY,
	)
	assert.match(typed, /data-testid="site-footer-kind">\s*Een website van het waterschap\s*</)
	assert.doesNotMatch(typed, /gemeente/i)

	const untyped = await renderSfc(
		'src/site/components/FooterColumns.vue',
		{ title: 'Open Tilburg' },
		LIBRARY,
	)
	assert.equal(count(untyped, 'site-footer-kind'), 0)
})

test('every footer band names its role, and socials carry a screen-reader label', async () => {
	const html = await renderSfc(
		'src/site/components/FooterColumns.vue',
		{
			title: 'Open Tilburg',
			footer: {
				socials: [
					{
						label: 'Mastodon',
						href: 'https://social.example',
						icon: 'mastodon',
					},
				],
				badges: [{ label: 'ISO 27001', href: 'https://cert.example' }],
			},
		},
		LIBRARY,
	)
	assert.equal(count(html, '<section'), 2)
	assert.match(html, /<section class="pq-footer__band pq-footer__band--content">/)
	assert.match(
		html,
		/<section class="ac-footer__sub-footer pq-footer__band pq-footer__band--legal">/,
	)
	assert.match(html, /<span class="sr-only">Mastodon<\/span>/)
	assert.match(html, /href="https:\/\/cert.example"[^>]*>ISO 27001</)
})

/**
 * The declarations of every rule whose selector contains `needle`, keyed by
 * the rule's conditional context (`@media`, `@container` or `@supports`) and
 * the selector's tail after the band. A rule inside a container style query
 * is an opt-in variant, not the restatement itself, so it keeps its own key.
 *
 * @param {string} css    A stylesheet.
 * @param {string} needle The band selector, e.g. `section:first-of-type`.
 * @return {Map<string, string>} `media | tail` to the sorted declarations.
 */
function bandRules(css, needle) {
	const rules = new Map()
	const pattern = /(@(?:media|container|supports)[^{]*)\{|([^{}@]+)\{([^{}]*)\}|\}/g
	let media = ''
	let depth = 0
	const source = css.replace(/\/\*[\s\S]*?\*\//g, '')
	let match
	while ((match = pattern.exec(source)) !== null) {
		if (match[1] !== undefined) {
			media = match[1].replace(/\s+/g, '')
			depth = 1
			continue
		}
		if (match[2] === undefined) {
			if (depth === 1) {
				media = ''
				depth = 0
			}
			continue
		}
		for (const selector of match[2].split(',')) {
			const at = selector.indexOf(needle)
			if (at === -1) {
				continue
			}
			const tail = selector.slice(at + needle.length).trim()
			const declarations = match[3]
				.split(';')
				.map((d) => d.replace(/\s+/g, '').trim())
				// `grid-gap` is the deprecated alias of `gap`; the vendored
				// rule declares both with one value.
				.map((d) => d.replace(/^grid-gap:/, 'gap:'))
				.filter((d, i, all) => d !== '' && all.indexOf(d) === i)
				.sort()
				.join(';')
			rules.set(`${media}|${tail}`, declarations)
		}
	}
	return rules
}

test('a third band changes nothing about the first two: every positional footer rule is restated by role', () => {
	const vendored = readFileSync(join(ROOT, 'css/nlds/nlds-app.css'), 'utf8')
	const site = readFileSync(join(ROOT, 'css/site-theme.css'), 'utf8')

	for (const [position, role] of [
		[
			'section:first-of-type',
			'section.pq-footer__band.pq-footer__band--content',
		],
		[
			'section:last-of-type:not(:only-of-type)',
			'section.pq-footer__band.pq-footer__band--legal',
		],
	]) {
		const expected = bandRules(vendored, position)
		const actual = bandRules(site, role)
		assert.ok(expected.size > 0, `the vendored sheet still styles ${position}`)
		for (const [key, declarations] of expected) {
			assert.equal(
				actual.get(key),
				declarations,
				`${role} restates ${position} ${key}`,
			)
		}
	}
	const rulesOnly = site.replace(/\/\*[\s\S]*?\*\//g, '')
	assert.doesNotMatch(rulesOnly, /#[0-9a-f]{3,8}\b/i, 'no colour literal')
	assert.doesNotMatch(
		rulesOnly,
		/of-type/,
		'no rule in site-theme.css selects a band by position',
	)
})

// A shell helper App.vue calls without importing it throws a ReferenceError
// in the browser the moment the footer computes, and the node renders above
// never mount App.vue, so they cannot see it. Found live on 29 Sep 2026: a
// merge of development kept the calls and dropped two names from the import.
test('App.vue imports every shell and block-prop helper it calls', () => {
	const app = readFileSync(join(ROOT, 'src/site/App.vue'), 'utf8')
	const script = app.slice(app.indexOf('<script'))
	const helpers = {
		'./lib/shellData.js': readFileSync(
			join(ROOT, 'src/site/lib/shellData.js'),
			'utf8',
		),
		'./lib/blockProps.js': readFileSync(
			join(ROOT, 'src/site/lib/blockProps.js'),
			'utf8',
		),
	}
	for (const [path, source] of Object.entries(helpers)) {
		const exported = [...source.matchAll(/^export function (\w+)/gm)].map(
			(m) => m[1],
		)
		const importLine = script.match(
			new RegExp(
				`import\\s*\\{([^}]*)\\}\\s*from\\s*'${path.replace(/\./g, '\\.')}'`,
			),
		)
		const imported = importLine
			? importLine[1]
					.split(',')
					.map((s) => s.trim())
					.filter(Boolean)
			: []
		for (const name of exported) {
			if (new RegExp(`\\b${name}\\(`).test(script)) {
				assert.ok(
					imported.includes(name),
					`App.vue calls ${name}() but does not import it from ${path}`,
				)
			}
		}
	}
})

// site-links-follow-the-site-address: a menu or footer link to a site page
// opens that page where the site is served under the app path, not only on a
// portal domain.
const UNDER_APP =
	'http://localhost:8196/index.php/apps/portaliq/site?portal=zuiddrecht'
const LONG_ADDRESSING = { addressing: { root: false } }
const ON_DOMAIN = { addressing: { root: true } }
function addressUnderApp(route) {
	return addressOfRoute(route, UNDER_APP, LONG_ADDRESSING).toString()
}

test('a site route is a path on this site; another site, mail or phone is not', () => {
	assert.equal(isSiteRoute('/zoeken'), true)
	assert.equal(isSiteRoute('/'), true)
	assert.equal(isSiteRoute('//cdn.example/x'), false)
	assert.equal(isSiteRoute('https://example.nl/zoeken'), false)
	assert.equal(isSiteRoute('mailto:info@example.nl'), false)
	assert.equal(isSiteRoute(''), false)
})

test('under the app path a menu link carries the site address; its route stays the click target', () => {
	const menus = menusWithAddresses(
		[
			{
				title: 'Hoofdmenu',
				items: [
					{ name: 'Woo-publicaties', link: '/zoeken' },
					{
						name: 'Bestuur',
						link: '/bestuur',
						items: [{ name: 'Raad', link: '/bestuur/raad' }],
					},
					{ name: 'Elders', link: 'https://example.nl/' },
					{ name: 'Mijn', link: '/mijn', href: '/kept' },
				],
			},
		],
		addressUnderApp,
	)
	const [woo, bestuur, elders, mijn] = menus[0].items
	assert.equal(
		woo.href,
		'http://localhost:8196/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2Fzoeken',
	)
	assert.equal(woo.link, '/zoeken')
	assert.equal(
		bestuur.items[0].href,
		'http://localhost:8196/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2Fbestuur%2Fraad',
	)
	assert.equal(elders.href, undefined)
	assert.equal(mijn.href, '/kept')
})

test('on a portal domain the menu link stays the short address', () => {
	const [item] = menusWithAddresses(
		[{ items: [{ name: 'Zoeken', link: '/zoeken' }] }],
		(route) =>
			addressOfRoute(route, 'https://zuiddrecht.nl/', ON_DOMAIN).toString(),
	)[0].items
	assert.equal(item.href, 'https://zuiddrecht.nl/zoeken')
})

test('the site menu and the footer write a site route in the site address', async () => {
	const header = await renderSfc('src/site/components/SiteMenu.vue', {
		menu: menusWithAddresses(
			[{ title: 'Hoofdmenu', items: [{ name: 'Zoeken', link: '/zoeken' }] }],
			addressUnderApp,
		)[0],
	})
	assert.match(header, /href="[^"]*site\?portal=zuiddrecht&amp;route=%2Fzoeken"/)

	const footer = await renderSfc(
		'src/site/components/FooterColumns.vue',
		{
			title: 'Gemeente Zuiddrecht',
			menus: [
				{
					title: 'Snel naar',
					position: 1,
					items: [{ name: 'Afval', link: '/afval' }],
				},
			],
			legalLinks: [{ label: 'Privacy', href: '/privacy' }],
			footer: {
				cta: { label: 'Contact', href: '/contact' },
				socials: [{ label: 'Mastodon', href: 'https://social.example' }],
			},
			addressOf: addressUnderApp,
		},
		LIBRARY,
	)
	assert.match(footer, /href="[^"]*route=%2Fafval"/)
	assert.match(footer, /href="[^"]*route=%2Fprivacy"[^>]*>Privacy</)
	assert.match(footer, /href="[^"]*route=%2Fcontact"/)
	assert.match(footer, /href="https:\/\/social.example"/)
	assert.doesNotMatch(footer, /href="\/(afval|privacy|contact)"/)
})

// hero-links-follow-the-site-address: the home page's "Veel gezocht" links
// read `/afval` under the app path, a page Nextcloud does not serve.
test('a block link to a site route takes the site address; another link stays as authored', () => {
	assert.equal(
		linkAddress('/afval', addressUnderApp),
		'http://localhost:8196/index.php/apps/portaliq/site?portal=zuiddrecht&route=%2Fafval',
	)
	assert.equal(linkAddress('https://example.nl/', addressUnderApp), 'https://example.nl/')
	assert.equal(linkAddress('tel:140999', addressUnderApp), 'tel:140999')
	assert.equal(linkAddress('/afval', null), '/afval', 'without an address the route as it is')
})

test('the hero writes its popular links and actions in the site address', async () => {
	const savedWindow = globalThis.window
	globalThis.window = { location: { href: UNDER_APP } }
	try {
		const html = await renderSfc(
			'src/site/components/HeroBlock.vue',
			{
				title: 'Wat wilt u regelen?',
				variant: 'plain',
				popularLabel: 'Veel gezocht:',
				popularLinks: [
					{ label: 'Grof afval', href: '/afval' },
					{ label: 'Elders', href: 'https://example.nl/' },
				],
				actions: [{ label: 'Contact', href: '/contact' }],
			},
			{
				'@conduction/nextcloud-vue/public': [
					"import { h } from 'vue'",
					"export const CnSiteIcon = { render() { return h('svg') } }",
					"export const CnSiteSearch = { render() { return h('form') } }",
					"export const CnSiteSection = { render() { return h('section', this.$slots.default ? this.$slots.default() : []) } }",
				].join('\n'),
				'../widgets/loaders.js': 'export const loaders = {}',
				'../lib/contentApi.js':
					'export function runtimeConfig() { return { addressing: { root: false } } }',
			},
		)
		assert.match(html, /href="[^"]*site\?portal=zuiddrecht&amp;route=%2Fafval"[^>]*>Grof afval</)
		assert.match(html, /href="https:\/\/example.nl\/"[^>]*>Elders</)
		assert.match(html, /href="[^"]*route=%2Fcontact"/)
		assert.doesNotMatch(html, /href="\/(afval|contact)"/)
	} finally {
		globalThis.window = savedWindow
	}
})

test('a block link with a query keeps the query beside the route in the site address', () => {
	const savedWindow = globalThis.window
	globalThis.window = { location: { href: UNDER_APP } }
	try {
		const link = authoredLink('/zoeken?f.wooCategory=c1')
		assert.equal(link.route, '/zoeken?f.wooCategory=c1')
		const url = new URL(link.href)
		assert.equal(url.searchParams.get('route'), '/zoeken')
		assert.equal(url.searchParams.get('f.wooCategory'), 'c1')
		assert.equal(url.searchParams.get('portal'), 'zuiddrecht')
	} finally {
		globalThis.window = savedWindow
	}
	assert.equal(
		authoredLink('/zoeken?q=a').href,
		'/zoeken?q=a',
		'outside a browser the route and its query',
	)
})

// portal-identity-from-the-admin REQ-PIA-002: the portal's hero image fills a
// hero block that sets none of its own; the block's own image always wins.
test('a hero without its own image uses the portal\'s', async () => {
	const portalImage = 'https://zuid.nl/apps/portaliq/api/content/media/hero?portal=zuid'
	assert.equal(heroWithPortalImage({ title: 'Welkom' }, portalImage).backgroundImage, portalImage)
	assert.equal(heroWithPortalImage({ title: 'Welkom', backgroundImage: '  ' }, portalImage).backgroundImage, portalImage)
	assert.equal(heroWithPortalImage({ backgroundImage: '/eigen.jpg' }, portalImage).backgroundImage, '/eigen.jpg')
	assert.deepEqual(heroWithPortalImage({ title: 'Welkom' }, ''), { title: 'Welkom' })

	const hero = await hostProps('hero', { title: 'Welkom' }, { heroImage: portalImage, portal: 'zuid' })
	assert.deepEqual(hero, { title: 'Welkom', backgroundImage: portalImage, portal: 'zuid' })
	const app = readFileSync(join(ROOT, 'src/site/App.vue'), 'utf8')
	assert.match(app, /heroImage: this\.site\.heroImage \|\| ''/, 'the shell hands the site payload\'s hero image to every grid')
})
