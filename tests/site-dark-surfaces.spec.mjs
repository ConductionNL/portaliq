#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
//
// site-dark-surfaces.spec.mjs: does a visitor who prefers dark get the set's
// dark variant, and does the page read in it? (nldesign-theme-integration 2.4)
//
// For every page it opens the site as a signed-out visitor twice, once with a
// browser that prefers light and once with one that prefers dark, and checks:
//
//   linked    the page links the theme app's `css/tokens/dark/<set>.css`
//             next to the set (the theme app's dark variants switch is on)
//   applied   on `:root`, where the theme bridge maps the roles, the page
//             background (`--utrecht-document-background-color`) is dark for
//             the dark visitor and light for the light one
//   surfaces  every box of 2000 px² or more that still paints a LIGHT
//             background (relative luminance above 0.6), for the record:
//             what a set paints from its primary may stay light
//   contrast  every text node below 4.5:1 (3:1 when large) against the first
//             ancestor that paints, by the same rule as site-surfaces.spec.mjs
//
// Measured on the Zuiddrecht example site, 30 Nov 2026, before the theme app
// scoped its dark variants to `:root` as well and repaired the hero, hover and
// legal band pairs (thematiq dark-variants-on-root): 25 text nodes below AA.
//
// Before judging a page it proves it can fail: it injects a white box and
// low-contrast text and refuses to report anything when either goes unseen.
//
// Usage:
//   PLAYWRIGHT_BASE_URL=http://localhost:8080 npm run check:dark-surfaces
//
// PORTALIQ_SURFACE_PAGES="zuiddrecht:/,zuiddrecht:/afval" names the pages, as
// for site-surfaces.spec.mjs. With no base URL it measures nothing and says so.
// Exit 0 only when every page links the variant, applies it to the dark
// visitor only, and has no contrast failure.

import { chromium } from '@playwright/test'
import { auditContrast } from '../src/site/lib/contrast.js'

const BASE = (
	process.env.PLAYWRIGHT_BASE_URL
	?? process.env.NEXTCLOUD_URL
	?? process.env.NC_BASE_URL
	?? process.env.BASE_URL
	?? ''
).replace(/\/+$/, '')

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
 * The dark variant the page links and the page background on `:root`. Runs in the browser.
 *
 * @return {{dark: string, set: string, ground: string}} The dark sheet's address ('' when none), the set's, and the resolved background.
 */
function themeState() {
	const hrefs = [...document.querySelectorAll('link[rel="stylesheet"]')].map((link) => link.getAttribute('href') || '')
	const set = hrefs.find((href) => /\/css\/tokens\/[^/]+\.css/.test(href)) || ''
	const dark = hrefs.find((href) => /\/css\/tokens\/dark\/[^/]+\.css/.test(href)) || ''
	const ground = getComputedStyle(document.documentElement).getPropertyValue('--utrecht-document-background-color').trim()
	return { dark, set, ground }
}

/**
 * The relative luminance of a CSS colour, or null. Runs in node on a value read from the page.
 *
 * @param {string} colour A hex or rgb() colour.
 * @return {number|null} 0 (black) to 1 (white).
 */
function luminanceOf(colour) {
	let channels
	const hex = colour.match(/^#([0-9a-f]{3}|[0-9a-f]{6})$/i)
	if (hex) {
		const digits = hex[1].length === 3 ? hex[1].split('').map((d) => d + d) : hex[1].match(/../g)
		channels = digits.map((d) => parseInt(d, 16))
	} else {
		const parts = colour.match(/[\d.]+/g)
		channels = parts && parts.length >= 3 ? parts.slice(0, 3).map(Number) : null
	}
	if (channels === null) {
		return null
	}
	const [r, g, b] = channels.map((c) => {
		const v = c / 255
		return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4
	})
	return 0.2126 * r + 0.7152 * g + 0.0722 * b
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
 * Open one page in a colour scheme and measure.
 *
 * @param {import('@playwright/test').Browser} browser The browser.
 * @param {string} portal The portal slug.
 * @param {string} route The route.
 * @param {'light'|'dark'} scheme The scheme the browser prefers.
 * @param {boolean} selfTest Inject a white box and faint text first.
 * @return {Promise<object>} The findings.
 */
async function measure(browser, portal, route, scheme, selfTest) {
	const context = await browser.newContext({ viewport: { width: 1440, height: 900 }, colorScheme: scheme })
	const page = await context.newPage()
	await page.goto(siteUrl(portal, route), { waitUntil: 'domcontentloaded' })
	await page
		.waitForFunction(() => document.querySelector('[data-testid="site-loading"]') === null, null, { timeout: 60000 })
		.catch(() => {})
	await page.waitForTimeout(1000)
	const state = await page.evaluate(themeState)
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
	return { ...state, light, failures: audit.failures, measured: audit.measured }
}

if (BASE === '') {
	console.log('site-dark-surfaces: no PLAYWRIGHT_BASE_URL, NEXTCLOUD_URL, NC_BASE_URL or BASE_URL; nothing measured.')
	process.exit(0)
}

const browser = await chromium.launch(process.env.CHROMIUM_PATH ? { executablePath: process.env.CHROMIUM_PATH } : {})
let failing = 0
try {
	const [firstPortal, firstRoute] = PAGES[0]
	const probe = await measure(browser, firstPortal, firstRoute, 'dark', true)
	const caughtBox = probe.light.some((line) => line.startsWith('p rgb(255, 255, 255) 200x200'))
	const caughtText = probe.failures.some((failure) => failure.text === 'self-test')
	if (!caughtBox || !caughtText) {
		console.log(`site-dark-surfaces: SELF-TEST FAILED (white box seen: ${caughtBox}, faint text seen: ${caughtText}); nothing reported.`)
		process.exit(2)
	}

	for (const [portal, route] of PAGES) {
		const dark = await measure(browser, portal, route, 'dark', false)
		if (dark.set === '') {
			console.log(`${portal}:${route}  links no set; nothing to measure`)
			continue
		}
		const light = await measure(browser, portal, route, 'light', false)
		const darkGround = luminanceOf(dark.ground)
		const lightGround = luminanceOf(light.ground)
		const problems = []
		if (dark.dark === '') {
			problems.push('the dark variant is not linked')
		}
		if (darkGround === null || darkGround > 0.2) {
			problems.push(`the dark visitor's page background is ${dark.ground || 'unset'}`)
		}
		if (lightGround === null || lightGround < 0.6) {
			problems.push(`the light visitor's page background is ${light.ground || 'unset'}`)
		}
		failing += problems.length + dark.failures.length + light.failures.length
		console.log(`${portal}:${route}  ground dark ${dark.ground} / light ${light.ground}, light surfaces ${dark.light.length}, text below AA dark ${dark.failures.length} of ${dark.measured}, light ${light.failures.length} of ${light.measured}`)
		problems.forEach((problem) => console.log(`    FAIL     ${problem}`))
		dark.light.forEach((line) => console.log(`    surface  ${line}`))
		dark.failures.forEach((failure) => console.log(`    dark contrast ${failure.ratio}:1 < ${failure.required} "${failure.text}" ${failure.colour}`))
		light.failures.forEach((failure) => console.log(`    light contrast ${failure.ratio}:1 < ${failure.required} "${failure.text}" ${failure.colour}`))
	}
} finally {
	await browser.close()
}

console.log(failing === 0 ? 'site-dark-surfaces: the dark visitor gets the dark variant, no text below AA' : `site-dark-surfaces: ${failing} findings`)
process.exit(failing === 0 ? 0 : 1)
