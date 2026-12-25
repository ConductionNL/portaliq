/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "A catalogue block searches and filters the portal's public
 * catalogue": a visitor types words in the header search, the site opens the
 * portal's search page with `_search` on the address, and the `nlCatalogue`
 * block there asks the server for those words and shows the count the
 * server answered.
 *
 * The portal (header search on, search page `/zoeken` with the block) is
 * this file's own, created through OpenRegister's object API as the
 * Nextcloud admin and deleted afterwards. The visitor reads anonymously.
 * Nothing is stubbed: the count is compared with the server's own answer.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-catalogue-header-search
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-catalogue-block-searches-and-filters-the-portals-public-catalogue
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const TERM = 'toetsweek'
const PORTAL = `e2e-zoeken-${STAMP}`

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
	const id = row['@self']?.id ?? row.id
	expect(id, `a created ${schema} must report an id`).toBeTruthy()
	created.push(`${schema}/${id}`)
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Zoeken ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl'],
		authentication: { modes: ['public'] },
		headerSearch: { enabled: true, route: '/zoeken', suggest: false },
	})
	await seed(api, 'page', {
		title: `Welkom ${STAMP}`,
		route: '/',
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: { type: 'markdown', markdown: '# Welkom\n\nDe site van de school.' },
	})
	await seed(api, 'page', {
		title: `Zoeken ${STAMP}`,
		route: '/zoeken',
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'catalogus',
					widgetKey: 'nlCatalogue',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 6,
					props: { heading: 'Zoeken op de site', showSearch: true },
				},
			],
		},
	})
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
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

test('a term typed in the header search is what the catalogue block asks the server for, and it shows the count', async ({
	page,
}) => {
	// @e2e portaliq-cms::searching-from-the-header
	await page.goto(`${SITE}?portal=${PORTAL}`)
	const header = page.getByTestId('site-header')
	const box = header
		.getByRole('searchbox')
		.or(header.locator('.pq-header-tools__search input'))
		.first()
	await expect(box).toBeVisible()

	const asked = page.waitForResponse(
		(res) =>
			/\/catalogue\?/.test(res.url())
			&& new URL(res.url()).searchParams.get('search') === TERM,
	)
	await box.fill(TERM)
	await box.press('Enter')

	// The address carries the term to the search page.
	await expect(page).toHaveURL(new RegExp(`_search=${TERM}`))

	// The block asked the server for exactly those words, and shows the
	// count of what the server answered.
	const answer = await asked
	expect(answer.ok()).toBe(true)
	expect(new URL(answer.url()).searchParams.get('portal')).toBe(PORTAL)
	const total = Number((await answer.json()).total ?? 0)
	const block = page.getByTestId('nl-catalogue')
	await expect(block.getByTestId('nl-catalogue-count')).toHaveText(
		total === 1
			? `1 resultaat voor "${TERM}"`
			: `${total} resultaten voor "${TERM}"`,
	)
	await expect(
		block.getByTestId('nl-catalogue-search').locator('input').first(),
	).toHaveValue(TERM)
})

test("Enter in the catalogue block's own search field searches for the typed words, never for an event", async ({
	page,
}) => {
	// @e2e site-search::enter-in-the-catalogues-search-field
	await page.goto(`${SITE}/zoeken?portal=${PORTAL}`)
	const block = page.getByTestId('nl-catalogue')
	const field = block.getByTestId('nl-catalogue-search').locator('input').first()
	await expect(field).toBeVisible()

	const seen: string[] = []
	page.on('request', (req) => {
		if (/\/catalogue\?/.test(req.url())) {
			seen.push(new URL(req.url()).searchParams.get('search') ?? '')
		}
	})
	const asked = page.waitForResponse(
		(res) =>
			/\/catalogue\?/.test(res.url())
			&& new URL(res.url()).searchParams.get('search') === 'rekenen',
	)
	await field.fill('rekenen')
	await field.press('Enter')

	const answer = await asked
	expect(answer.ok()).toBe(true)
	const total = Number((await answer.json()).total ?? 0)
	await expect(block.getByTestId('nl-catalogue-count')).toHaveText(
		total === 1
			? '1 resultaat voor "rekenen"'
			: `${total} resultaten voor "rekenen"`,
	)
	expect(seen.some((term) => term.includes('[object'))).toBe(false)
})
