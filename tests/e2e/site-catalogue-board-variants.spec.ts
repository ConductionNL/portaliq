/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "The catalogue block reads like the search boards": the
 * school's "Nieuws en documenten" page (De Wilgenboom: the kind as
 * checkboxes, "Voor wie" as radios, the field's label for screen readers
 * only, a chevron after every linked result) and the academy's
 * "Cursusaanbod" (Warmtepompacademie: the field and a magnifier button in
 * the rail above the facets, dated cards with no fact above the title).
 *
 * The portal, its two pages and three news items are this file's own,
 * created through OpenRegister's object API as the Nextcloud admin and
 * deleted afterwards. The visitor reads anonymously; nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-catalogue-board-variants
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-catalogue-block-reads-like-the-search-boards
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-wilgenboom-${STAMP}`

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

/**
 * A published, public news item of the portal.
 *
 * @param title the title
 * @param audienceLabel who it is for
 * @param publishedAt when it was published
 */
function news(
	title: string,
	audienceLabel: string,
	publishedAt: string,
): Record<string, unknown> {
	return {
		title,
		intro: `${title}: de eerste alinea.`,
		body: `${title}: de eerste alinea.\n\nDe rest van het bericht.`,
		status: 'published',
		public: true,
		portal: PORTAL,
		publishedAt,
		audienceLabel,
		authorRef: 'e2e-redactie',
		target: { schoolRef: PORTAL },
	}
}

/**
 * A grid page holding one catalogue block.
 *
 * @param route the page's route
 * @param props the block's props
 */
function cataloguePage(
	route: string,
	props: Record<string, unknown>,
): Record<string, unknown> {
	return {
		title: `Zoeken ${route}`,
		route,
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
					props,
				},
			],
		},
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `De Wilgenboom ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(api, 'page', {
		title: `Welkom ${STAMP}`,
		route: '/',
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: { type: 'markdown', markdown: '# Welkom\n\nDe site van de school.' },
	})
	await seed(
		api,
		'page',
		cataloguePage('/nieuws-en-documenten', {
			heading: 'Nieuws en documenten',
			showSearch: true,
			kindFacet: 'Soort',
			audienceFacet: 'Voor wie',
			facetDisplay: { 'Voor wie': 'radio' },
			labelHidden: true,
		}),
	)
	await seed(
		api,
		'page',
		cataloguePage('/cursusaanbod', {
			heading: 'Cursusaanbod',
			showSearch: true,
			searchPlacement: 'rail',
			display: 'dated',
			audienceFacet: 'Voor wie',
		}),
	)
	await seed(
		api,
		'newsItem',
		news('Ouderavond groep 8', 'Ouders', '2026-10-01T09:00:00+02:00'),
	)
	await seed(
		api,
		'newsItem',
		news(
			'Ouderavond voor de onderbouw',
			'Ouders en leerlingen',
			'2026-10-02T09:00:00+02:00',
		),
	)
	await seed(
		api,
		'newsItem',
		news('Nieuwe gymzaal', 'Iedereen', '2026-10-03T09:00:00+02:00'),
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
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

/**
 * Opens one of the portal's pages and waits for the catalogue's results.
 *
 * @param page the test's page
 * @param route the site route
 */
async function openCatalogue(page: Page, route: string): Promise<void> {
	await page.goto(`${SITE}?portal=${PORTAL}&route=${encodeURIComponent(route)}`)
	await expect(page.getByTestId('nl-catalogue-item').first()).toBeVisible()
}

test('"Nieuws en documenten": the kind as checkboxes, "Voor wie" as radios, no visible field label, a chevron after each linked result', async ({
	page,
}) => {
	// @e2e portaliq-cms::nieuws-en-documenten-on-de-wilgenboom
	await openCatalogue(page, '/nieuws-en-documenten')

	const search = page.getByTestId('nl-catalogue-search')
	await search.getByRole('searchbox').fill('ouderavond')
	await search.getByRole('button').click()
	const items = page.getByTestId('nl-catalogue-item')
	await expect(items).toHaveCount(2)
	await expect(items.filter({ hasText: 'Nieuwe gymzaal' })).toHaveCount(0)

	// "Filters" over the facets, the kind as checkboxes and "Voor wie" as radios.
	await expect(page.locator('.nl-catalogue__filters')).toBeVisible()
	const kind = page
		.getByTestId('nl-catalogue-facet')
		.filter({ has: page.locator('legend', { hasText: 'Soort' }) })
	const audience = page
		.getByTestId('nl-catalogue-facet')
		.filter({ has: page.locator('legend', { hasText: 'Voor wie' }) })
	await expect(kind.locator('input[type="checkbox"]').first()).toBeVisible()
	await expect(kind.locator('input[type="radio"]')).toHaveCount(0)
	await expect(audience.locator('input[type="radio"]')).toHaveCount(2)
	await expect(audience.locator('input[type="checkbox"]')).toHaveCount(0)

	// The field keeps its label for a screen reader, but nobody sees it.
	const field = search.getByRole('searchbox')
	await expect(field).toHaveAccessibleName(/.+/)
	const label = search.locator('label')
	await expect(label).toHaveClass(/nl-catalogue__hidden/)
	const labelBox = await label.boundingBox()
	expect(
		labelBox === null || labelBox.width <= 1 || labelBox.height <= 1,
		'the label is not visible',
	).toBe(true)

	// Each linked result ends in a chevron, after its text.
	for (const item of await items.all()) {
		await expect(item.locator('a.nl-catalogue__title')).toBeVisible()
		const chevron = item.locator('svg.nl-catalogue__chevron')
		await expect(chevron).toBeVisible()
		const isLast = await chevron.evaluate(
			(svg) => svg.parentElement?.lastElementChild === svg,
		)
		expect(isLast, 'the chevron closes the card').toBe(true)
	}

	// A radio picks one audience at a time.
	await audience
		.locator('label', { hasText: /^\s*Ouders \(1\)\s*$/ })
		.locator('input')
		.check()
	await expect(items).toHaveCount(1)
	await expect(items.first()).toContainText('Ouderavond groep 8')
})

test('"Cursusaanbod": the field and a magnifier button above the facets, no fact repeated above a dated title', async ({
	page,
}) => {
	// @e2e portaliq-cms::cursusaanbod-on-the-warmtepompacademie
	await openCatalogue(page, '/cursusaanbod')

	const rail = page.locator('aside.nl-catalogue__facets')
	const search = rail.getByTestId('nl-catalogue-search')
	await expect(search).toBeVisible()
	// The search is in the rail only: no field above the results.
	await expect(page.getByTestId('nl-catalogue-search')).toHaveCount(1)

	// The button shows only the magnifier, its word for screen readers.
	const button = search.getByRole('button')
	await expect(button.locator('svg')).toBeVisible()
	await expect(button).toHaveAccessibleName(/.+/)
	expect(
		(await button.innerText()).trim() === ''
			|| (await button.locator('.nl-catalogue__hidden').count()) === 1,
	).toBe(true)

	// The field stands above the first facet.
	const facet = rail.getByTestId('nl-catalogue-facet').first()
	await expect(facet).toBeVisible()
	const field = await search.getByRole('searchbox').boundingBox()
	const facetBox = await facet.boundingBox()
	expect(
		field && facetBox && field.y + field.height <= facetBox.y,
		'the field stands above the facets',
	).toBe(true)

	// Dated cards: a date tile, the title first in the text, no fact line above it.
	const items = page.getByTestId('nl-catalogue-item')
	await expect(items).toHaveCount(3)
	for (const item of await items.all()) {
		const first = await item
			.locator('.nl-catalogue__text > *')
			.first()
			.evaluate((el) => el.className)
		expect(first, 'nothing stands above the title').toContain(
			'nl-catalogue__title',
		)
	}
})
