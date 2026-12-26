/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The site header follows the portal (portaliq-cms): a single-bar header
 * lists each link once, and a portal without a register destination shows
 * only the sign-in control.
 *
 * The fixture is this file's own: two portals, their menus and a page each,
 * created through OpenRegister's object API as the Nextcloud admin and
 * deleted again afterwards. The visitor reads anonymously. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-header-single-bar-and-register
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const TWO = `e2e-twee-balken-${STAMP}`
const SINGLE = `e2e-een-balk-${STAMP}`

/** The ids of the rows this run created, by schema. */
const created: Array<{ schema: string; id: string }> = []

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
 * Create one row in portaliq's register and remember it for cleanup.
 *
 * @param api the admin context
 * @param schema the schema slug
 * @param data the row
 */
async function seed(
	api: APIRequestContext,
	schema: string,
	data: object,
): Promise<void> {
	const answer = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(answer.ok(), `seed ${schema}: ${await answer.text()}`).toBe(true)
	const row = await answer.json()
	created.push({ schema, id: row['@self']?.id ?? row.id })
}

/**
 * One menu of a portal.
 *
 * @param portal the portal's slug
 * @param title the menu's title
 * @param position 0 for the header, higher for the footer
 * @param names the item names; each links to `/<name in lower case>`
 */
function menu(
	portal: string,
	title: string,
	position: number,
	names: string[],
): object {
	return {
		portal,
		title,
		position,
		items: names.map((name, index) => ({
			order: index + 1,
			name,
			link: name === 'Home' ? '/' : `/${name.toLowerCase()}`,
		})),
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		slug: TWO,
		title: 'Gemeente Twee Balken',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public', 'digid'] },
	})
	await seed(api, 'menu', menu(TWO, 'Hoofdmenu', 0, ['Home', 'Afval', 'Parkeren']))
	await seed(api, 'page', {
		portal: TWO,
		route: '/',
		title: 'Home',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'tekst',
					widgetKey: 'markdown',
					gridX: 0,
					gridY: 1,
					gridWidth: 12,
					gridHeight: 2,
					props: { markdown: 'Lees ook over [afval](/afval).' },
				},
			],
		},
	})

	await seed(api, 'portal', {
		slug: SINGLE,
		title: 'Gemeente Een Balk',
		status: 'published',
		locales: ['nl'],
		headerVariant: 'single',
		authentication: {
			modes: ['public', 'digid'],
			register: '/registreren',
			registerLabel: 'Account maken',
		},
	})
	await seed(api, 'menu', menu(SINGLE, 'Hoofdmenu', 0, ['Home', 'Afval']))
	await seed(api, 'page', {
		portal: SINGLE,
		route: '/',
		title: 'Home',
		status: 'published',
		locale: 'nl',
		body: { type: 'markdown', markdown: 'Welkom.' },
	})
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const row of created.reverse()) {
		await api.delete(`${OBJECTS}/${row.schema}/${row.id}`)
	}
	await api.dispose()
})

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
})

/**
 * Open a portal's home page.
 *
 * @param page the test's page
 * @param portal the portal's slug
 * @param query more query parameters, `&`-led
 */
async function open(page: Page, portal: string, query = ''): Promise<void> {
	await page.goto(`/index.php/apps/portaliq/site?portal=${portal}${query}`)
	await expect(page.getByTestId('site-header')).toBeVisible()
}

test('a single-bar header holds exactly one "Home" link', async ({ page }) => {
	// @e2e portaliq-cms::a-single-bar-header-lists-each-link-once
	await open(page, SINGLE)

	await expect(
		page
			.getByTestId('site-header')
			.getByRole('link', { name: 'Afval', exact: true }),
	).toBeVisible()
	await expect(page.getByRole('link', { name: 'Home', exact: true })).toHaveCount(
		1,
	)
	await expect(page.getByTestId('site-header-nav')).toHaveCount(1)

	// The double header of the other portal is the counter-case: the same
	// menu item stands in the navigation bar there too, once.
	await open(page, TWO)
	await expect(
		page
			.getByTestId('site-header')
			.getByRole('link', { name: 'Home', exact: true }),
	).toHaveCount(1)
})

test('a portal without a register destination shows the sign-in control and no register control', async ({
	page,
}) => {
	// @e2e portaliq-cms::no-register-destination-no-register-control
	await open(page, TWO)

	await expect(page.getByTestId('site-signin').first()).toBeVisible()
	await expect(page.getByTestId('site-register')).toHaveCount(0)

	// The counter-case: a portal that declares a destination gets the control.
	await open(page, SINGLE)
	await expect(page.getByTestId('site-register')).toHaveText('Account maken')
})
