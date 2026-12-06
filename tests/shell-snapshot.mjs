// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The shell baseline of portal-theme-blocks-and-contributed-pages: the
// computed style of every element of the public site, on both shipped
// example sites, at 1440px and 390px. Capture it on development, make a
// change to the shell, capture again and compare: a change that should not
// move anything must report zero differences.
//
// Usage:
//   BASE_URL=http://localhost:8080 node tests/shell-snapshot.mjs capture <dir>
//   BASE_URL=http://localhost:8080 node tests/shell-snapshot.mjs compare <dir>
//
// `capture` writes <dir>/shell-snapshot.json; `compare` captures again and
// lists every element and property that differs from that file, exiting 1
// when anything does. Keep <dir> outside the repository: the capture is
// instance data, the script is what is committed. Needs both example sites
// installed (`occ portaliq:example-site:install zuiddrecht` and
// `open-publicaties`). PORTALIQ_SNAPSHOT_PAGES="portal:/route,..." replaces
// the page list.
//
// @spec openspec/changes/archive/2026-12-02-portal-theme-blocks-and-contributed-pages/tasks.md#task-1-stop-shipping-the-design-systems-css-twice

import { chromium } from '@playwright/test'
import { mkdirSync, readFileSync, writeFileSync } from 'node:fs'
import { join } from 'node:path'

const BASE = (
	process.env.PLAYWRIGHT_BASE_URL
	?? process.env.NEXTCLOUD_URL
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
	'zuiddrecht:/diensten/portaliq/meldingen',
	'open-publicaties:/',
	'open-publicaties:/zoeken',
	'open-publicaties:/onderwerpen',
]

const PAGES = (process.env.PORTALIQ_SNAPSHOT_PAGES || DEFAULT_PAGES.join(','))
	.split(',')
	.map((pair) => pair.trim())
	.filter(Boolean)

const WIDTHS = [1440, 390]

/** The properties a visitor sees; enough to catch any rule that starts or stops matching. */
const PROPS = [
	'display', 'position', 'font-family', 'font-size', 'font-weight',
	'font-style', 'line-height', 'letter-spacing', 'text-transform',
	'text-decoration-line', 'color', 'background-color', 'background-image',
	'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
	'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
	'border-top-width', 'border-top-style', 'border-top-color',
	'border-bottom-width', 'border-bottom-color', 'border-radius', 'width',
	'height', 'list-style-type', 'gap', 'opacity', 'box-shadow',
	'outline-style',
]

/**
 * The computed style of every element of one rendered page, in document order.
 *
 * @param {Array<string>} props The properties to read.
 * @return {Array<[string, object]>} Per element its tag and classes, and the values.
 */
function readPage(props) {
	const skip = ['SCRIPT', 'STYLE', 'LINK', 'META', 'NOSCRIPT']
	const elements = [document.documentElement, document.body, ...document.querySelectorAll('body *')]
	return elements
		.filter((element) => !skip.includes(element.tagName))
		.map((element) => {
			const style = getComputedStyle(element)
			const values = {}
			for (const prop of props) {
				values[prop] = style.getPropertyValue(prop)
			}
			const classes = typeof element.className === 'string' && element.className.trim() !== ''
				? '.' + element.className.trim().split(/\s+/).join('.')
				: ''
			return [element.tagName.toLowerCase() + classes, values]
		})
}

/**
 * Capture every page at every width, each in a fresh signed-out context.
 *
 * @return {Promise<object>} The snapshot, keyed by "<width> <portal>:<route>".
 */
async function capture() {
	const browser = await chromium.launch()
	const snapshot = {}
	try {
		for (const width of WIDTHS) {
			for (const pair of PAGES) {
				const at = pair.indexOf(':')
				const portal = pair.slice(0, at)
				const route = pair.slice(at + 1) || '/'
				const context = await browser.newContext({ viewport: { width, height: 900 } })
				const page = await context.newPage()
				await page.goto(`${BASE}/index.php/apps/portaliq/site?portal=${encodeURIComponent(portal)}&route=${encodeURIComponent(route)}`)
				// The site keeps a beacon open, so networkidle never comes; the
				// lazy widgets have settled well within this.
				await page.waitForTimeout(5000)
				snapshot[`${width} ${pair}`] = await page.evaluate(readPage, PROPS)
				await context.close()
			}
		}
	} finally {
		await browser.close()
	}
	return snapshot
}

/**
 * Every difference between two snapshots.
 *
 * @param {object} before The baseline.
 * @param {object} after The new capture.
 * @return {Array<string>} One line per difference.
 */
export function differences(before, after) {
	const lines = []
	for (const key of Object.keys(before)) {
		const was = before[key]
		const now = after[key] || []
		if (was.length !== now.length) {
			lines.push(`${key}: ${was.length} elements, now ${now.length}`)
			continue
		}
		was.forEach(([name, values], index) => {
			const [, nowValues] = now[index]
			for (const prop of Object.keys(values)) {
				if (values[prop] !== nowValues[prop]) {
					lines.push(`${key} | ${name} | ${prop}: ${values[prop]} -> ${nowValues[prop]}`)
				}
			}
		})
	}
	return lines
}

const [mode, dir] = process.argv.slice(2)
if (import.meta.url === `file://${process.argv[1]}`) {
	if (!['capture', 'compare'].includes(mode) || !dir || BASE === '') {
		console.error('usage: BASE_URL=<nextcloud> node tests/shell-snapshot.mjs capture|compare <dir>')
		process.exit(2)
	}
	const file = join(dir, 'shell-snapshot.json')
	const snapshot = await capture()
	const count = Object.values(snapshot).reduce((sum, page) => sum + page.length, 0)
	if (mode === 'capture') {
		mkdirSync(dir, { recursive: true })
		writeFileSync(file, JSON.stringify(snapshot))
		console.log(`captured ${Object.keys(snapshot).length} pages, ${count} elements -> ${file}`)
	} else {
		const lines = differences(JSON.parse(readFileSync(file, 'utf8')), snapshot)
		lines.slice(0, 200).forEach((line) => console.log(line))
		console.log(`${Object.keys(snapshot).length} pages, ${count} elements: ${lines.length} difference(s)`)
		process.exit(lines.length === 0 ? 0 : 1)
	}
}
