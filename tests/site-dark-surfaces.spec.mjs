#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
//
// site-dark-surfaces.spec.mjs — may this portal link its set's dark variant
// yet? (nldesign-theme-integration, REQ "A portal MUST paint its surfaces from
// tokens before it serves a dark variant").
//
// For every page it opens the site as a signed-out visitor whose browser
// prefers dark, adds the theme app's generated `css/tokens/dark/<set>.css`
// for the set the page links, and reports two things:
//
//   surfaces  every box of 2000 px² or more that still paints a LIGHT
//             background (relative luminance above 0.6). On a page whose
//             surfaces read their tokens only the set's own light accents
//             remain (primary buttons, a light footer band).
//   contrast  every text node below 4.5:1 (3:1 when large) against the first
//             ancestor that paints, by the same rule as site-surfaces.spec.mjs.
//
// The dark file as generated scopes its values to `body`, while the theme
// bridge maps them onto the component roles on `:root`. An alias declared on
// `:root` resolves there, so with the file as shipped the bridge's roles keep
// their LIGHT values. `DARK_SCOPE=root` rewrites the file's selector to
// `:root` before adding it, which separates what the site paints (this app)
// from that scoping question (the theme app). Measured on the Zuiddrecht
// example site, 30 Nov 2026, the six default pages at 1440px:
//
//   as shipped (body)   html, body, both header bands, the navigation, the
//                       breadcrumb, the hero and the cards stay light; 25
//                       text nodes below AA.
//   DARK_SCOPE=root     the page, every band and every card follow the dark
//                       set; left light: the primary buttons and the footer
//                       content band, both painted from the set's primary
//                       (and the skip link, ButtonFace, off screen until
//                       focused). 16 text nodes below AA, 13 once the three
//                       sign-in links in the browser's default #0000ee read
//                       the link colour (ContactForm.vue). The 13 are pairs of
//                       the generated palette: hero type #111 on the darkened
//                       hero, #111 on the primary hover #234a78, footer text
//                       #2e2e2e on the legal band the bridge darkens toward
//                       black.
//
// Before judging a page it proves it can fail: it injects a white box and
// low-contrast text and refuses to report anything when either goes unseen.
//
// Usage:
//   PLAYWRIGHT_BASE_URL=http://localhost:8080 [DARK_SCOPE=root] npm run check:dark-surfaces
//
// PORTALIQ_SURFACE_PAGES="zuiddrecht:/,zuiddrecht:/afval" names the pages, as
// for site-surfaces.spec.mjs. With no base URL it measures nothing and says so.
// Exit 0 only when no page has a contrast failure.

import { chromium } from '@playwright/test'
import { auditContrast } from '../src/site/lib/contrast.js'

const BASE = (
	process.env.PLAYWRIGHT_BASE_URL
	?? process.env.NEXTCLOUD_URL
	?? process.env.NC_BASE_URL
	?? process.env.BASE_URL
	?? ''
).replace(/\/+$/, '')

const SCOPE = process.env.DARK_SCOPE === 'root' ? 'root' : 'body'

const DEFAULT_PAGES = [
	'zuiddrecht:/',
	'zuiddrecht:/afval',
	'zuiddrecht:/contact',
	'zuiddrecht:/contact/vraag',
	'zuiddrecht:/bestuur',
	'zuiddrecht:/onderwerpen',
]

const PAGES = (process.env.PORTALIQ_SURFACE_PAGES || DEFAULT_PAGES.join(','))
	.split(',')
	.map((pair) => pair.trim())
	.filter(Boolean)
	.map((pair) => {
		const at = pair.indexOf(':')
		return [pair.slice(0, at), pair.slice(at + 1) || '/']
	})

/**
 * The light boxes on the page. Runs in the browser.
 *
 * @return {Array<string>} One line per light box: tag, classes, colour, size.
 */
function lightSurfaces() {
	const luminance = (colour) => {
		const parts = (colour.match(/[\d.]+/g) || []).map(Number)
		if (parts.length < 3 || parts[3] === 0) {
			return null
		}
		// color(srgb r g b) reports channels in 0..1, rgb() in 0..255.
		const scale = colour.startsWith('color(') ? 1 : 255
		return (0.2126 * parts[0] + 0.7152 * parts[1] + 0.0722 * parts[2]) / scale
	}
	const found = []
	for (const el of document.querySelectorAll('body, body *')) {
		if (el.getClientRects().length === 0) {
			continue
		}
		const box = el.getBoundingClientRect()
		if (box.width * box.height < 2000) {
			continue
		}
		const style = getComputedStyle(el)
		const value = luminance(style.backgroundColor)
		if (value !== null && value > 0.6) {
			const classes = [...el.classList].slice(0, 3).join('.')
			found.push(`${el.tagName.toLowerCase()}${classes ? '.' + classes : ''} ${style.backgroundColor} ${Math.round(box.width)}x${Math.round(box.height)}`)
		}
	}
	return found
}

/**
 * Add the dark variant of the set this page links, in the requested scope.
 * Runs in the browser.
 *
 * @param {string} scope 'body' (the file as generated) or 'root'.
 * @return {Promise<string>} The dark file's address, or '' when the page links no set.
 */
async function addDarkLayer(scope) {
	const set = [...document.querySelectorAll('link[rel="stylesheet"]')]
		.map((link) => link.getAttribute('href') || '')
		.find((href) => /\/css\/tokens\/[^/]+\.css/.test(href))
	if (!set) {
		return ''
	}
	const href = set.replace(/\/css\/tokens\/([^/?]+\.css)/, '/css/tokens/dark/$1')
	const response = await fetch(href)
	if (!response.ok) {
		return ''
	}
	let css = await response.text()
	if (scope === 'root') {
		css = css.replace(/body(:not\(\[[^\]]+\]\))+/g, ':root')
	}
	const style = document.createElement('style')
	style.dataset.darkLayer = scope
	style.textContent = css
	document.head.append(style)
	return href
}

/**
 * The site URL of one portal route.
 *
 * @param {string} portal The portal slug.
 * @param {string} route  The in-portal route.
 * @return {string} The URL.
 */
function siteUrl(portal, route) {
	return `${BASE}/index.php/apps/portaliq/site?portal=${encodeURIComponent(portal)}&route=${encodeURIComponent(route)}`
}

/**
 * Open one page dark, add the layer, and measure.
 *
 * @param {import('@playwright/test').Browser} browser The browser.
 * @param {string} portal The portal slug.
 * @param {string} route The route.
 * @param {boolean} selfTest Inject a white box and faint text first.
 * @return {Promise<object>} The findings.
 */
async function measure(browser, portal, route, selfTest) {
	const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: 'dark' })
	const page = await context.newPage()
	await page.goto(siteUrl(portal, route), { waitUntil: 'domcontentloaded' })
	await page
		.waitForFunction(() => document.querySelector('[data-testid="site-loading"]') === null, null, { timeout: 60000 })
		.catch(() => {})
	await page.waitForTimeout(1000)
	const dark = await page.evaluate(addDarkLayer, SCOPE)
	if (selfTest) {
		await page.evaluate(() => {
			// A <p>: the contrast rule reads text elements only.
			const box = document.createElement('p')
			box.style.cssText = 'background:#fff;color:#eee;width:200px;height:200px;margin:0'
			box.textContent = 'self-test'
			document.body.prepend(box)
		})
	}
	await page.waitForTimeout(300)
	const light = await page.evaluate(lightSurfaces)
	const audit = await page.evaluate(`(() => { const auditContrast = ${auditContrast.toString()}; return auditContrast(document.body) })()`)
	await context.close()
	return { dark, light, failures: audit.failures, measured: audit.measured }
}

if (BASE === '') {
	console.log('site-dark-surfaces: no PLAYWRIGHT_BASE_URL, NEXTCLOUD_URL, NC_BASE_URL or BASE_URL; nothing measured.')
	process.exit(0)
}

const browser = await chromium.launch(process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {})
let failing = 0
try {
	const [firstPortal, firstRoute] = PAGES[0]
	const probe = await measure(browser, firstPortal, firstRoute, true)
	const caughtBox = probe.light.some((line) => line.startsWith('p rgb(255, 255, 255) 200x200'))
	const caughtText = probe.failures.some((failure) => failure.text === 'self-test')
	if (!caughtBox || !caughtText) {
		console.log(`site-dark-surfaces: SELF-TEST FAILED (white box seen: ${caughtBox}, faint text seen: ${caughtText}); nothing reported.`)
		process.exit(2)
	}

	console.log(`site-dark-surfaces: scope=${SCOPE}`)
	for (const [portal, route] of PAGES) {
		const result = await measure(browser, portal, route, false)
		if (result.dark === '') {
			console.log(`${portal}:${route}  no dark variant for the linked set; nothing to measure`)
			continue
		}
		failing += result.failures.length
		console.log(`${portal}:${route}  light surfaces ${result.light.length}, text below AA ${result.failures.length} of ${result.measured}`)
		result.light.forEach((line) => console.log(`    surface  ${line}`))
		result.failures.forEach((failure) => console.log(`    contrast ${failure.ratio}:1 < ${failure.required} "${failure.text}" ${failure.colour}`))
	}
} finally {
	await browser.close()
}

console.log(failing === 0 ? 'site-dark-surfaces: no text below AA' : `site-dark-surfaces: ${failing} text nodes below AA; the dark variant stays unlinked`)
process.exit(failing === 0 ? 0 : 1)
