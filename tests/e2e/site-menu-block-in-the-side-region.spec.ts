/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms: the menu block (`siteNavigation`) in a page's side region.
 *
 *   - a signed-in resident on such a page sees a header without its menu
 *     links, but with "Ingelogd" and "Uitloggen", and a block that lists her
 *     own items in the groups of the menu beside /mijn, then the site's
 *     pages under the menu's title, with the page on screen marked current;
 *   - at phone width the block folds its groups behind a "Menu" button that
 *     reports whether it is expanded.
 *
 * The fixture is this file's own: a portal with a stamped slug, a header
 * menu and a page whose aside holds the block, written through
 * OpenRegister's object API as the Nextcloud admin and deleted afterwards.
 * The resident signs in through the dev login. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-menu-block-in-the-side-region
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { devLogin, seedSiteSession } from './portal-nav.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'citizen'

/** This run's own portal, so a dead earlier run cannot collide with it. */
const STAMP = Date.now()
const PORTAL = `e2e-menublok-${STAMP}`
const ROUTE = '/informatie'
const TEXT = `Informatie voor ouders ${STAMP}.`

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

test.beforeAll(async () => {
	const api = await adminApi()
	await make(api, 'portal', {
		title: `Menublok ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		locales: ['nl'],
	})
	await make(api, 'menu', {
		title: 'Onze school',
		position: 0,
		portal: PORTAL,
		locale: 'nl',
		items: [
			{ name: 'Informatie', link: ROUTE },
			{ name: 'Schooltijden', link: '/schooltijden' },
		],
	})
	await make(api, 'page', {
		title: 'Informatie',
		route: ROUTE,
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'menu',
					widgetKey: 'siteNavigation',
					slot: 'aside',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 4,
					// A placement may rename the landmark, nothing more.
					props: { label: 'Navigatie van de school' },
				},
				{
					id: 'tekst',
					widgetKey: 'markdown',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 2,
					props: { markdown: TEXT },
				},
			],
		},
	})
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
 * Open the page with the block and wait for its text.
 *
 * @param page the browser page
 */
async function open(page: Page): Promise<void> {
	await page.goto(`${SITE}?portal=${PORTAL}&route=${encodeURIComponent(ROUTE)}`)
	await expect(page.getByText(TEXT)).toBeVisible()
}

test('a signed-in resident on a page with the menu block sees no header menu, but the pill and sign-out', async ({
	page,
	request: req,
}) => {
	// @e2e portaliq-cms::the-header-without-its-menu
	// @e2e portaliq-cms::a-parent-scans-the-side-menu
	const token = await devLogin(
		req,
		`subject-menublok-${STAMP}`,
		AUDIENCE,
		ORGANISATION,
	)
	await seedSiteSession(page, token)
	await open(page)

	const header = page.getByTestId('site-header')
	await expect(header).toHaveCount(1)
	const block = page.getByTestId('site-navigation')
	await expect(block.getByRole('link', { name: 'Schooltijden' })).toBeVisible()

	// The header leaves its menu out: the block carries it.
	await expect(page.getByTestId('site-header-nav')).toHaveCount(0)
	await expect(header.getByRole('link', { name: 'Schooltijden' })).toHaveCount(0)
	// The account controls stay.
	await expect(header.getByTestId('site-auth-subject')).toHaveText('Ingelogd')
	await expect(header.getByTestId('site-signout')).toHaveText('Uitloggen')

	// The block: her own items first, in the groups of the menu beside
	// /mijn, then the site's pages under the menu's title, and the page on
	// screen marked as the current page.
	const headings = block.getByRole('heading')
	await expect(headings.first()).toHaveText('Mijn omgeving')
	await expect(headings.last()).toHaveText('Onze school')
	await expect(block.getByRole('link', { name: 'Mijn gegevens' })).toBeVisible()
	await expect(block.getByRole('link', { name: 'Informatie' })).toHaveAttribute(
		'aria-current',
		'page',
	)
	await expect(
		block.getByRole('link', { name: 'Schooltijden' }),
	).not.toHaveAttribute('aria-current', 'page')
	await expect(block).toHaveAttribute('aria-label', 'Navigatie van de school')
})

test('at phone width the groups fold behind a Menu button that reports its state', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-phone
	await page.setViewportSize({ width: 390, height: 844 })
	await open(page)

	const block = page.getByTestId('site-navigation')
	const toggle = block.getByRole('button', { name: 'Menu' })
	await expect(toggle).toBeVisible()
	await expect(toggle).toHaveAttribute('aria-expanded', 'false')
	await expect(block.getByRole('link', { name: 'Schooltijden' })).toBeHidden()

	await toggle.click()
	await expect(toggle).toHaveAttribute('aria-expanded', 'true')
	await expect(block.getByRole('heading', { name: 'Onze school' })).toBeVisible()
	await expect(block.getByRole('link', { name: 'Schooltijden' })).toBeVisible()
	// The page on screen is the current page in the block.
	await expect(block.getByRole('link', { name: 'Informatie' })).toHaveAttribute(
		'aria-current',
		'page',
	)

	await toggle.click()
	await expect(toggle).toHaveAttribute('aria-expanded', 'false')
	await expect(block.getByRole('link', { name: 'Schooltijden' })).toBeHidden()
})
