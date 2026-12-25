/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms: what a grid page looks like when it names nothing, and a
 * portal with a single footer menu.
 *
 *   - a page that declares no `aside` draws every run on the 12-column grid;
 *   - a page that declares no `columnGap` keeps the set's gap between its
 *     columns;
 *   - menus at positions 0 and 2 only: menu 2 is a footer column, and no
 *     menu becomes the legal strip (REQ-CRG-007; the strip keeps only the
 *     accessibility statement link of REQ-SAS-002).
 *
 * Two control pages on the same portal declare `aside` and `columnGap`, so
 * the measurements are shown to see a difference when a page does name one.
 *
 * The fixture is this file's own: a portal with a stamped slug, two menus and
 * three pages, written through OpenRegister's object API as the Nextcloud
 * admin and deleted afterwards. The visitor reads anonymously in a fresh
 * context. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-grid-defaults-and-one-footer-menu
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

/** This run's own portal, so a dead earlier run cannot collide with it. */
const STAMP = Date.now()
const PORTAL = `e2e-raster-${STAMP}`
const PLAIN = '/gewoon-raster'
const ASIDE = '/met-zijkolom'
const GAP = '/met-kolomruimte'

/** Created objects, as `[schema, id]`, removed afterwards. */
const created: Array<[string, string]> = []

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

/**
 * An admin API context, Basic auth with the OCS header so Nextcloud skips
 * its CSRF check. Seeding and cleanup only; the browser never holds it.
 *
 * @return the context; the caller disposes it
 */
async function adminApi(): Promise<APIRequestContext> {
	const basic = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
	return await request.newContext({
		baseURL: BASE,
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: `Basic ${basic}`,
			'Content-Type': 'application/json',
		},
	})
}

/**
 * Create one object and remember it for cleanup.
 *
 * @param api the admin context
 * @param schema the portaliq schema
 * @param data the object
 */
async function make(
	api: APIRequestContext,
	schema: string,
	data: object,
): Promise<void> {
	const response = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(response.ok(), `${schema}: ${await response.text()}`).toBe(true)
	const body = await response.json()
	created.push([schema, body['@self']?.id ?? body.id])
}

/**
 * A menu of two items at one position.
 *
 * @param position the position
 * @param title the title
 * @return the menu record
 */
function menu(position: number, title: string): object {
	return {
		title,
		position,
		portal: PORTAL,
		locale: 'nl',
		items: [
			{ name: `${title} een`, link: `/${title.toLowerCase()}-een` },
			{ name: `${title} twee`, link: `/${title.toLowerCase()}-twee` },
		],
	}
}

/**
 * A markdown widget at a place on the grid.
 *
 * @param id the widget id
 * @param gridX the first column
 * @param gridWidth the width in columns
 * @return the placement
 */
function block(id: string, gridX: number, gridWidth: number): object {
	return {
		id,
		widgetKey: 'markdown',
		slot: 'body',
		gridX,
		gridY: 0,
		gridWidth,
		gridHeight: 2,
		props: { markdown: `Blok ${id}.` },
	}
}

/**
 * A published grid page with a wide block and a narrow one side by side,
 * the shape a main column beside an aside takes.
 *
 * @param route the route
 * @param title the title
 * @param extra extra body fields
 * @return the page record
 */
function pageRecord(route: string, title: string, extra: object = {}): object {
	return {
		title,
		route,
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			...extra,
			widgets: [block('breed', 0, 8), block('smal', 8, 4)],
		},
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	await make(api, 'portal', {
		title: `Raster ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		locales: ['nl'],
	})
	await make(api, 'menu', menu(0, 'Kop'))
	await make(api, 'menu', menu(2, 'Organisatie'))
	await make(api, 'page', pageRecord(PLAIN, 'Gewoon raster'))
	await make(
		api,
		'page',
		pageRecord(ASIDE, 'Met zijkolom', { aside: { width: 300, gap: 50 } }),
	)
	await make(api, 'page', pageRecord(GAP, 'Met kolomruimte', { columnGap: 40 }))
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const [schema, id] of created.reverse()) {
		await api.delete(`${OBJECTS}/${schema}/${id}`)
	}
	await api.dispose()
})

/** What the grid of the page's run measures in the browser. */
interface Layout {
	tracks: number
	columnGap: number
	setGap: number
	wideWidth: number
	narrowWidth: number
	between: number
}

/**
 * Open a route of this file's portal and measure its grid.
 *
 * @param page the browser page
 * @param route the route
 * @return the measured layout
 */
async function measure(page: Page, route: string): Promise<Layout> {
	await page.goto(`${SITE}?portal=${PORTAL}&route=${encodeURIComponent(route)}`)
	await expect(page.getByText('Blok breed.')).toBeVisible()
	await expect(page.getByText('Blok smal.')).toBeVisible()
	return await page.evaluate(() => {
		const wide = document.querySelector(
			'[data-testid="widget-breed"]',
		) as HTMLElement
		const narrow = document.querySelector(
			'[data-testid="widget-smal"]',
		) as HTMLElement
		const grid = wide.closest('.pq-grid') as HTMLElement
		const style = getComputedStyle(grid)
		// The set's own gap, resolved where the grid resolves it.
		const probe = document.createElement('div')
		probe.style.width = 'var(--nldesign-website-grid-gap, 8px)'
		probe.style.position = 'absolute'
		grid.parentElement!.appendChild(probe)
		const setGap = probe.getBoundingClientRect().width
		probe.remove()
		const a = wide.getBoundingClientRect()
		const b = narrow.getBoundingClientRect()
		return {
			tracks: style.gridTemplateColumns.trim().split(/\s+/).length,
			columnGap: parseFloat(style.columnGap),
			setGap,
			wideWidth: a.width,
			narrowWidth: b.width,
			between: b.left - a.right,
		}
	})
}

test('a page without an aside draws its run on the 12-column grid', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-page-without-an-aside
	const plain = await measure(page, PLAIN)
	expect(plain.tracks).toBe(12)
	// Eight columns beside four: the wide block is twice the narrow one,
	// give or take the gaps the wide one spans.
	const column = (plain.narrowWidth - 3 * plain.columnGap) / 4
	expect(plain.wideWidth).toBeCloseTo(8 * column + 7 * plain.columnGap, 0)
	expect(plain.narrowWidth).not.toBeCloseTo(300, 0)

	// Control: the same widgets on a page that names an aside do draw as a
	// main column and a 300px aside, 50px apart.
	const aside = await measure(page, ASIDE)
	expect(aside.tracks).toBe(2)
	expect(aside.narrowWidth).toBeCloseTo(300, 0)
	expect(aside.between).toBeCloseTo(50, 0)
})

test('a page without a column gap keeps the set gap between its columns', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-page-without-a-column-gap
	const plain = await measure(page, PLAIN)
	expect(plain.columnGap).toBeCloseTo(plain.setGap, 1)
	expect(plain.between).toBeCloseTo(plain.setGap, 0)

	// Control: a page that names 40 puts 40 between the same columns.
	const gap = await measure(page, GAP)
	expect(gap.tracks).toBe(12)
	expect(gap.between).toBeCloseTo(40, 0)
	expect(plain.setGap).not.toBe(40)
})

test('a portal with menus 0 and 2 has one footer column and no legal strip', async ({
	page,
}) => {
	// @e2e portaliq-cms::one-footer-menu
	await page.goto(`${SITE}?portal=${PORTAL}&route=${encodeURIComponent(PLAIN)}`)
	await expect(page.getByText('Blok breed.')).toBeVisible()

	const header = page.getByRole('banner')
	await expect(header.getByRole('link', { name: 'Kop een' })).toBeVisible()
	await expect(header.getByText('Organisatie een')).toHaveCount(0)

	const columns = page.getByTestId('site-footer-menu')
	await expect(columns).toHaveCount(1)
	await expect(columns.first()).toContainText('Organisatie')
	await expect(
		columns.first().getByRole('link', { name: 'Organisatie een' }),
	).toBeVisible()
	await expect(
		columns.first().getByRole('link', { name: 'Organisatie twee' }),
	).toBeVisible()

	// No menu becomes the legal strip. What is left under the footer is the
	// accessibility statement link every portal carries (REQ-SAS-002), and
	// nothing of menu 2.
	const strip = page.getByTestId('site-subfooter-menu')
	await expect(strip.getByRole('link')).toHaveCount(1)
	await expect(
		strip.getByRole('link', { name: /toegankelijkheid|accessibility/i }),
	).toBeVisible()
	await expect(strip.getByText('Organisatie een')).toHaveCount(0)
	await expect(strip.getByText('Organisatie twee')).toHaveCount(0)
	await expect(page.getByTestId('site-footer')).not.toContainText('Kop een')
})
