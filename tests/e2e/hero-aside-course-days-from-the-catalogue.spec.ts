/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "The academy's course days fill themselves" and "The
 * academy's next course days": a hero whose `aside` is an `nlEventList` with
 * `source: {types: ["course"]}` and no `portal` in its props. The hero hands
 * the host's portal to the list, the list asks that portal's catalogue for
 * the upcoming courses, and draws them, earliest first, in place of its
 * authored items.
 *
 * WHAT IS REAL. The page (this file's own route on the seeded portal,
 * ci-seed.sh), created through OpenRegister's object API as the admin and
 * deleted afterwards; the site, the hero, the list and the request it makes.
 *
 * WHAT IS STUBBED, AND WHY. The answer of the content API's `/catalogue`:
 * the dated items it federates come from a provider app (learniq's courses)
 * that is not on the test instance. The stub records the request, so what
 * this file proves is that the list asked THIS portal's catalogue for the
 * course type and drew what came back.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test hero-aside-course-days-from-the-catalogue
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-hero-hands-its-portal-to-the-block-beside-it-and-draws-its-search-on-the-band
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-dated-list-may-fill-itself-from-the-catalogue
 */

import type { APIRequestContext, Request, Route } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { SITE_PORTAL } from './portal-nav.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const ROUTE = `/e2e-academie-${STAMP}`
const AUTHORED = `Een geschreven cursusdag ${STAMP}`

/** Two courses still to come, answered out of order. */
const COURSES = [
	{
		id: 'c2',
		title: 'Hybride warmtepompen in bestaande bouw',
		date: '2027-03-18',
		type: 'course',
		meta: ['Utrecht'],
	},
	{
		id: 'c1',
		title: 'Basiscursus warmtepomp installeren',
		date: '2027-02-04',
		type: 'course',
		meta: ['Houten'],
	},
]

/** What this run created, as `schema/id`, deleted afterwards. */
const created: string[] = []

/**
 * An admin API context; seeding and cleanup only.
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

test.beforeAll(async () => {
	const api = await adminApi()
	const res = await api.post(`${OBJECTS}/page`, {
		data: {
			title: `Academie ${STAMP}`,
			route: ROUTE,
			portal: SITE_PORTAL,
			status: 'published',
			locale: 'nl',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'academie-hero',
						widgetKey: 'hero',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 12,
						gridHeight: 4,
						props: {
							title: 'Leer werken met warmtepompen',
							headingVisible: true,
							aside: {
								widgetKey: 'nlEventList',
								props: {
									heading: 'Volgende cursusdagen',
									source: { types: ['course'] },
									items: [{ date: '2027-01-10', title: AUTHORED }],
								},
							},
						},
					},
				],
			},
		},
	})
	expect(
		res.ok(),
		`creating the page failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	created.push(`page/${row['@self']?.id ?? row.id}`)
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
	viewport: { width: 1440, height: 1000 },
})

test("the hero's course list reads its portal's catalogue and shows the courses still to come, earliest first", async ({
	page,
}) => {
	// @e2e portaliq-cms::the-academys-course-days-fill-themselves
	// @e2e portaliq-cms::the-academys-next-course-days
	// @e2e portaliq-cms::the-academys-course-days-fill-from-the-catalogue
	const asked: Request[] = []
	await page.route(/\/catalogue(\?|$)/, async (route: Route) => {
		asked.push(route.request())
		await route.fulfill({
			json: {
				items: COURSES,
				total: COURSES.length,
				page: 1,
				pages: 1,
				facets: [],
			},
		})
	})

	await page.goto(
		`${SITE}?portal=${SITE_PORTAL}&route=${encodeURIComponent(ROUTE)}`,
	)
	const hero = page.getByTestId('widget-academie-hero')
	await expect(
		hero.getByRole('heading', { name: 'Leer werken met warmtepompen' }),
	).toBeVisible()

	const list = hero.getByTestId('nl-event-list')
	await expect(
		list.getByRole('heading', { name: 'Volgende cursusdagen' }),
	).toBeVisible()
	const rows = list.getByTestId('nl-event-row')
	await expect(rows).toHaveCount(2)
	await expect(rows.locator('.nl-event-list__title')).toHaveText([
		'Basiscursus warmtepomp installeren',
		'Hybride warmtepompen in bestaande bouw',
	])
	// The catalogue's courses in place of the authored item.
	await expect(list).not.toContainText(AUTHORED)
	// Each with its first day: 4 February and 18 March.
	await expect(rows.nth(0)).toContainText('4 februari 2027')
	await expect(rows.nth(1)).toContainText('18 maart 2027')

	// The list asked the catalogue of the portal the host handed the hero,
	// although its own props name none, for the upcoming courses.
	expect(asked.length).toBeGreaterThan(0)
	const url = new URL(asked[0].url())
	expect(url.searchParams.get('portal')).toBe(SITE_PORTAL)
	expect(url.searchParams.get('types')).toBe('course')
})

test('when the catalogue read fails, the authored item stays', async ({ page }) => {
	await page.route(/\/catalogue(\?|$)/, async (route: Route) => {
		await route.fulfill({ status: 500, json: { error: 'down' } })
	})
	await page.goto(
		`${SITE}?portal=${SITE_PORTAL}&route=${encodeURIComponent(ROUTE)}`,
	)
	const list = page
		.getByTestId('widget-academie-hero')
		.getByTestId('nl-event-list')
	await expect(list.getByTestId('nl-event-row')).toHaveCount(1)
	await expect(list).toContainText(AUTHORED)
})
