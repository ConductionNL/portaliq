/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look, "An article that is not found": `/nieuws/<id>` where the id is
 * no public item of the portal. The article block says it found nothing,
 * names no subject (no title of its own, nothing handed to the shell), and the
 * breadcrumb keeps the route's own words: the menu's "Nieuws", and the id
 * segment as the route gives it, never a subject's title.
 *
 * The portal, its menu and the news page are this file's own, created
 * through OpenRegister's object API as the Nextcloud admin and deleted
 * afterwards. The visitor reads anonymously; nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-news-article-not-found
 *
 * @spec openspec/specs/site-look/spec.md#requirement-a-news-article-reads-like-the-article-board
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-geen-bericht-${STAMP}`
/** An id no public item carries. */
const UNKNOWN = `onbekend-${STAMP}`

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

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		slug: PORTAL,
		title: 'Basisschool Geen Bericht',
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
			{ order: 2, name: 'Nieuws', link: '/nieuws' },
		],
	})
	await seed(
		api,
		'page',
		gridPage('/', 'Home', [
			placed('tekst', 'markdown', 0, { markdown: 'Welkom.' }),
		]),
	)
	await seed(
		api,
		'page',
		gridPage('/nieuws', 'Nieuws', [
			placed('artikel', 'nlNewsArticle', 0, {
				backLabel: 'Terug naar het nieuws',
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

test("an unknown article names no subject and the trail keeps the route's words", async ({
	page,
}) => {
	// @e2e site-look::an-article-that-is-not-found
	await page.goto(
		`/index.php/apps/portaliq/site?portal=${PORTAL}&route=${encodeURIComponent(`/nieuws/${UNKNOWN}`)}`,
	)
	await expect(page.getByTestId('site-header')).toBeVisible()
	await expect(page.getByTestId('nl-news-article-missing')).toBeVisible()
	const article = page.getByTestId('nl-news-article')
	await expect(article.getByRole('heading')).toHaveCount(0)
	const crumbs = page.getByRole('navigation', { name: 'Kruimelpad' })
	await expect(crumbs).toBeVisible()
	// The menu's word for the section, the page's own title for the route
	// on screen: no subject's title, and not the unknown id dressed up.
	await expect
		.poll(async () =>
			(await crumbs.innerText())
				.split(/[\n›>]+/)
				.map((word) => word.trim())
				.filter(Boolean),
		)
		.toEqual(['Home', 'Nieuws', 'Nieuws'])
	await expect(crumbs).not.toContainText(UNKNOWN)
})
