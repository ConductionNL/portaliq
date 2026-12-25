/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look, "A portal chooses the words of the last crumb": a school
 * portal with `breadcrumb: "page"` whose menu names `/zoeken` "Nieuws"
 * shows the page's own title, "Nieuws en documenten", as the last crumb;
 * the same menu and page on a portal without `breadcrumb` keep the menu's
 * word.
 *
 * The two portals, their menus and pages are this file's own, created
 * through OpenRegister's object API as the Nextcloud admin and deleted
 * afterwards. The visitor reads anonymously; nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-breadcrumb-page-words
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
/** The school portal that names the page by its own title. */
const SCHOOL = `e2e-kruimel-pagina-${STAMP}`
/** The same site without `breadcrumb`: the menu's words. */
const PLAIN = `e2e-kruimel-menu-${STAMP}`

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
 * One portal with its header menu, a home and the search page.
 *
 * @param api the admin context
 * @param slug the portal slug
 * @param extra the portal's own settings
 */
async function seedSite(
	api: APIRequestContext,
	slug: string,
	extra: Record<string, unknown>,
): Promise<void> {
	await seed(api, 'portal', {
		slug,
		title: 'Basisschool De Kruimel',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
		...extra,
	})
	await seed(api, 'menu', {
		portal: slug,
		title: 'Hoofdmenu',
		position: 0,
		items: [
			{ order: 1, name: 'Home', link: '/' },
			{ order: 2, name: 'Nieuws', link: '/zoeken' },
		],
	})
	for (const [route, title] of [
		['/', 'Home'],
		['/zoeken', 'Nieuws en documenten'],
	]) {
		await seed(api, 'page', {
			portal: slug,
			route,
			title,
			status: 'published',
			locale: 'nl',
			body: {
				type: 'markdown',
				markdown: `# ${title}\n\nDe pagina ${title}.`,
			},
		})
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seedSite(api, SCHOOL, { breadcrumb: 'page' })
	await seedSite(api, PLAIN, {})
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
 * The words of the breadcrumb on a portal's `/zoeken`.
 *
 * @param page the test's page
 * @param portal the portal slug
 */
async function crumbsOnSearch(page: Page, portal: string): Promise<string[]> {
	await page.goto(
		`/index.php/apps/portaliq/site?portal=${portal}&route=${encodeURIComponent('/zoeken')}`,
	)
	await expect(page.getByTestId('site-header')).toBeVisible()
	await expect(
		page
			.locator('#pq-main')
			.getByRole('heading', { name: 'Nieuws en documenten' })
			.first(),
	).toBeVisible()
	const crumbs = page
		.locator(
			'nav[aria-label*="ruimel" i], nav.utrecht-breadcrumb-nav, [data-testid="site-breadcrumb"]',
		)
		.first()
	await expect(crumbs).toBeVisible()
	return (await crumbs.innerText())
		.split(/[\n›>/]+/)
		.map((word) => word.trim())
		.filter(Boolean)
}

test('with breadcrumb "page" the last crumb is the page\'s own title, not the menu\'s word', async ({
	page,
}) => {
	// @e2e site-look::nieuws-en-documenten-on-a-school-portal
	expect(await crumbsOnSearch(page, SCHOOL)).toEqual([
		'Home',
		'Nieuws en documenten',
	])
})

test("without breadcrumb the same page keeps the menu's word", async ({ page }) => {
	expect(await crumbsOnSearch(page, PLAIN)).toEqual(['Home', 'Nieuws'])
})
