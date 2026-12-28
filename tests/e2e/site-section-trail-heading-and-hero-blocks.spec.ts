/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look: four things a visitor sees on a page deeper in a site.
 *
 * - "A page inside a section": with "Praktisch" at `/praktisch` in the
 *   menu, `/praktisch/afwezig-melden` marks "Praktisch" as the current
 *   location (`aria-current="true"`, bold with the accent bar); "Home"
 *   carries no mark.
 * - "A service page that no menu names": the trail of
 *   `/verhuizing-doorgeven/aanvragen` reads the title of the page at
 *   `/verhuizing-doorgeven` ("Verhuizing doorgeven"), never the slug.
 * - "A content page that opens with its own heading": a page whose first
 *   block is an `nlHeading` at level 1 shows that heading once, as the
 *   page's only h1.
 * - "A block a hero may not hold": a hero whose blocks name `hero` and
 *   `nlCases` renders neither inside it; an allowed block beside them does.
 *
 * The portal, its menu and pages are this file's own, created through
 * OpenRegister's object API as the Nextcloud admin and deleted afterwards.
 * The visitor reads anonymously; nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-section-trail-heading-and-hero-blocks
 *
 * @spec openspec/specs/site-look/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-sectie-${STAMP}`
const ABSENT = 'Uw kind afwezig melden'

/** What this run created, as `schema/id`, deleted afterwards in reverse. */
const created: string[] = []

/**
 * An admin API context, Basic auth with the OCS header so Nextcloud skips its
 * CSRF check. Seeding and cleanup only; the browser never holds it.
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
 * Create one portaliq object and remember it for cleanup.
 *
 * @param api the admin context
 * @param schema the portaliq schema
 * @param data the object
 */
async function seed(
	api: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(
		res.ok(),
		`creating a ${schema} failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	created.push(`${schema}/${row['@self']?.id ?? row.id}`)
}

/**
 * A grid page of the portal.
 *
 * @param route the route
 * @param title the page title
 * @param widgets the placements
 */
function gridPage(
	route: string,
	title: string,
	widgets: object[],
): Record<string, unknown> {
	return {
		portal: PORTAL,
		route,
		title,
		status: 'published',
		locale: 'nl',
		body: { type: 'grid', widgets },
	}
}

/**
 * One full-width placement.
 *
 * @param id the placement id
 * @param widgetKey the block
 * @param y the grid row
 * @param props the authored props
 */
function placed(id: string, widgetKey: string, y: number, props: object): object {
	return { id, widgetKey, gridX: 0, gridY: y, gridWidth: 12, gridHeight: 1, props }
}

/**
 * A markdown page of the portal.
 *
 * @param route the route
 * @param title the page title
 */
function textPage(route: string, title: string): Record<string, unknown> {
	return {
		portal: PORTAL,
		route,
		title,
		status: 'published',
		locale: 'nl',
		body: { type: 'markdown', markdown: `De pagina ${title}.` },
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		slug: PORTAL,
		title: 'Basisschool De Sectie',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(api, 'menu', {
		portal: PORTAL,
		title: 'Hoofdmenu',
		position: 0,
		items: [
			{ order: 1, name: 'Home', link: '/' },
			{ order: 2, name: 'Praktisch', link: '/praktisch' },
		],
	})
	await seed(api, 'page', textPage('/', 'Home'))
	await seed(api, 'page', textPage('/praktisch', 'Praktisch'))
	await seed(
		api,
		'page',
		gridPage('/praktisch/afwezig-melden', ABSENT, [
			placed('kop', 'nlHeading', 0, { text: ABSENT, level: 1 }),
			placed('tekst', 'markdown', 1, {
				markdown: 'Meld uw kind voor half negen af.',
			}),
		]),
	)
	await seed(
		api,
		'page',
		textPage('/verhuizing-doorgeven', 'Verhuizing doorgeven'),
	)
	await seed(api, 'page', textPage('/verhuizing-doorgeven/aanvragen', 'Aanvragen'))
	await seed(
		api,
		'page',
		gridPage('/held', 'Held met blokken', [
			placed('held', 'hero', 0, {
				title: 'Wat wilt u regelen?',
				blocks: [
					{ widgetKey: 'hero', props: { title: 'Een held in de held' } },
					{ widgetKey: 'nlCases', props: { collection: 'cases' } },
					{
						widgetKey: 'nlParagraph',
						props: { text: 'Deze tekst mag wel in de held.' },
					},
				],
			}),
		]),
	)
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const ref of created.splice(0).reverse()) {
		await api.delete(`${OBJECTS}/${ref}`)
	}
	await api.dispose()
})

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 900 },
	locale: 'nl-NL',
})

/**
 * Open one route of the portal and wait for the shell.
 *
 * @param page the test's page
 * @param route the route
 */
async function open(page: Page, route: string): Promise<void> {
	await page.goto(
		`/index.php/apps/portaliq/site?portal=${PORTAL}&route=${encodeURIComponent(route)}`,
	)
	await expect(page.getByTestId('site-header')).toBeVisible()
}

test('a page inside a section marks the section in the menu, and Home not', async ({
	page,
}) => {
	// @e2e site-look::a-page-inside-a-section
	await open(page, '/praktisch/afwezig-melden')
	const nav = page.getByRole('navigation', { name: 'Hoofdmenu' })
	const section = nav.getByRole('link', { name: 'Praktisch', exact: true })
	const home = nav.getByRole('link', { name: 'Home', exact: true })
	await expect(section).toHaveAttribute('aria-current', 'true')
	await expect(home).not.toHaveAttribute('aria-current', /.+/)
	// Bold words, and the accent bar under the item (its ::after).
	const look = async (
		link: typeof home,
	): Promise<{ weight: number; bar: string }> =>
		await link.evaluate((el) => ({
			weight: Number(
				getComputedStyle(el.querySelector('.ac-c-navigation__label') ?? el)
					.fontWeight,
			),
			bar: getComputedStyle(el, '::after').content,
		}))
	const marked = await look(section)
	const plain = await look(home)
	expect(marked.weight).toBeGreaterThanOrEqual(700)
	expect(plain.weight).toBeLessThan(700)
	expect(marked.bar).not.toBe('none')
	expect(plain.bar).toBe('none')
})

test("a crumb above the page that no menu names reads that page's title", async ({
	page,
}) => {
	// @e2e site-look::a-service-page-that-no-menu-names
	await open(page, '/verhuizing-doorgeven/aanvragen')
	const crumbs = page
		.locator('nav.utrecht-breadcrumb-nav, [data-testid="site-breadcrumb"]')
		.first()
	await expect(crumbs).toBeVisible()
	// The parent's title arrives after the page itself: wait for it.
	await expect
		.poll(async () =>
			(await crumbs.innerText())
				.split(/[\n›>/]+/)
				.map((word) => word.trim())
				.filter(Boolean),
		)
		.toEqual(['Home', 'Verhuizing doorgeven', 'Aanvragen'])
})

test('a page that opens with an nlHeading at level 1 has that heading as its only h1', async ({
	page,
}) => {
	// @e2e site-look::a-content-page-that-opens-with-its-own-heading
	await open(page, '/praktisch/afwezig-melden')
	await expect(page.getByText('Meld uw kind voor half negen af.')).toBeVisible()
	const h1 = page.locator('h1')
	await expect(h1).toHaveCount(1)
	await expect(h1).toHaveText(ABSENT)
	await expect(
		page.locator('#pq-main').getByText(ABSENT, { exact: true }),
	).toHaveCount(1)
})

test('a hero leaves out a hero and nlCases among its blocks', async ({ page }) => {
	// @e2e site-look::a-block-a-hero-may-not-hold
	await open(page, '/held')
	const blocks = page.getByTestId('hero-blocks')
	await expect(blocks.getByText('Deze tekst mag wel in de held.')).toBeVisible()
	await expect(page.getByText('Een held in de held')).toHaveCount(0)
	await expect(page.getByTestId('nl-cases')).toHaveCount(0)
})
