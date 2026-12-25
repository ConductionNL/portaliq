/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms: what a page inherits from its portal, and how a portal's
 * menus split over the header and the footer.
 *
 *   - REQ-PTB-009 a page with no header widgets shows the portal's own
 *     `regions.header` (a brand header with a utility line), not the default;
 *   - REQ-PTB-009 a page with `clearedRegions: ["hero"]` draws no hero, while
 *     the portal's `regions.hero` still shows on every other page;
 *   - the menu position contract: menu 0 is the header, menus 1 and 2 are
 *     footer columns, menu 3 is the legal strip.
 *
 * The fixture is this file's own: a portal with a stamped slug, four menus
 * and two pages, written through OpenRegister's object API as the Nextcloud
 * admin and deleted afterwards. The visitor reads anonymously in a fresh
 * context. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-portal-regions-and-footer-menus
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
const PORTAL = `e2e-regio-${STAMP}`
const PLAIN = '/gewoon'
const CLEARED = '/zonder-held'

const UTILITY = `Storing? Bel 0800 ${STAMP % 10000}`
const HERO_TITLE = `Welkom bij regio ${STAMP}`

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
 * A published page with one markdown widget in `main`.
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
			widgets: [
				{
					id: 'tekst',
					widgetKey: 'markdown',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 2,
					props: { markdown: `Tekst van ${title}.` },
				},
			],
		},
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	await make(api, 'portal', {
		title: `Regio ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		locales: ['nl'],
		regions: {
			header: [
				{
					id: 'header',
					widgetKey: 'brandHeader',
					props: { utilityLine: { nl: UTILITY, en: UTILITY } },
				},
			],
			hero: [
				{
					id: 'portaalheld',
					widgetKey: 'hero',
					props: { title: HERO_TITLE },
				},
			],
		},
	})
	await make(api, 'menu', menu(0, 'Kop'))
	await make(api, 'menu', menu(1, 'Diensten'))
	await make(api, 'menu', menu(2, 'Organisatie'))
	await make(api, 'menu', menu(3, 'Juridisch'))
	await make(api, 'page', pageRecord(PLAIN, 'Gewone pagina'))
	await make(
		api,
		'page',
		pageRecord(CLEARED, 'Pagina zonder held', { clearedRegions: ['hero'] }),
	)
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const [schema, id] of created.reverse()) {
		await api.delete(`${OBJECTS}/${schema}/${id}`)
	}
	await api.dispose()
})

/**
 * Open a route of this file's portal and wait for its text.
 *
 * @param page the browser page
 * @param route the route
 * @param title the page's title, to know it rendered
 */
async function open(page: Page, route: string, title: string): Promise<void> {
	await page.goto(`${SITE}?portal=${PORTAL}&route=${encodeURIComponent(route)}`)
	await expect(page.getByText(`Tekst van ${title}.`)).toBeVisible()
}

test('a page without header widgets shows the portal header', async ({ page }) => {
	// @e2e portaliq-cms::a-page-inherits-the-portal-header
	await open(page, PLAIN, 'Gewone pagina')
	const header = page.getByTestId('site-header')
	await expect(header).toHaveCount(1)
	await expect(page.getByTestId('site-header-utility')).toContainText(UTILITY)
})

test('a page that clears the hero draws none, another page keeps the portal hero', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-page-clears-a-region
	await open(page, PLAIN, 'Gewone pagina')
	await expect(page.getByTestId('site-region-hero')).toBeVisible()
	await expect(page.getByTestId('site-region-hero')).toContainText(HERO_TITLE)

	await open(page, CLEARED, 'Pagina zonder held')
	await expect(page.getByTestId('site-region-hero')).toHaveCount(0)
	await expect(page.getByText(HERO_TITLE)).toHaveCount(0)
})

test('menus 0 to 3 are the header, two footer columns and the legal strip', async ({
	page,
}) => {
	// @e2e portaliq-cms::three-footer-menus
	await open(page, PLAIN, 'Gewone pagina')

	const header = page.getByRole('banner')
	await expect(header.getByRole('link', { name: 'Kop een' })).toBeVisible()
	await expect(header.getByText('Diensten een')).toHaveCount(0)
	await expect(header.getByText('Juridisch een')).toHaveCount(0)

	const columns = page.getByTestId('site-footer-menu')
	await expect(columns).toHaveCount(2)
	await expect(columns.nth(0)).toContainText('Diensten')
	await expect(
		columns.nth(0).getByRole('link', { name: 'Diensten een' }),
	).toBeVisible()
	await expect(columns.nth(1)).toContainText('Organisatie')
	await expect(
		columns.nth(1).getByRole('link', { name: 'Organisatie twee' }),
	).toBeVisible()
	await expect(page.getByTestId('site-footer')).not.toContainText('Kop een')

	const strip = page.getByTestId('site-subfooter-menu')
	await expect(strip.getByRole('link', { name: 'Juridisch een' })).toBeVisible()
	await expect(strip.getByRole('link', { name: 'Juridisch twee' })).toBeVisible()
	await expect(columns.getByText('Juridisch een')).toHaveCount(0)
})
