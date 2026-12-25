/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "An editor changes the navigation without a deploy": the
 * site's header menu is read from the portal's `menu` row on every visit, so
 * an editor who renames an item and adds one sees the served navigation
 * change on the next page load, with no build and no release in between.
 *
 * The portal, its home page and its menu row are this file's own, created
 * and changed through OpenRegister's object API as the Nextcloud admin (the
 * editor) and deleted afterwards. The visitor reads anonymously.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-menu-changes-without-a-deploy
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-woo-public-surface-must-be-authored-as-portal-content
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
const BEFORE = `Afval ${STAMP}`
const AFTER = `Afval en grondstoffen ${STAMP}`
const ADDED = `Parkeren ${STAMP}`
const PORTAL = `e2e-menu-${STAMP}`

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
): Promise<string> {
	const res = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(
		res.ok(),
		`creating a ${schema} failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	const id = row['@self']?.id ?? row.id
	expect(id, `a created ${schema} must report an id`).toBeTruthy()
	created.push(`${schema}/${id}`)
	return String(id)
}

let menuId = ''

/**
 * The portal's one menu row.
 *
 * @param items the menu items
 * @return the row
 */
function menuRow(
	items: Array<{ order: number; name: string; link: string }>,
): Record<string, unknown> {
	return { title: 'Hoofdmenu', position: 0, portal: PORTAL, items }
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Menu ${STAMP}`,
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
		body: { type: 'markdown', markdown: '# Welkom\n\nDe site van de gemeente.' },
	})
	menuId = await seed(
		api,
		'menu',
		menuRow([{ order: 0, name: BEFORE, link: '/afval' }]),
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
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

test('an editor renames a menu item and adds one, and the next visit shows the new navigation', async ({
	page,
	browser,
}) => {
	// @e2e portaliq-cms::an-editor-changes-the-navigation-without-a-deploy
	await page.goto(`${SITE}?portal=${PORTAL}`)
	const header = page.getByTestId('site-header')
	await expect(
		header.getByRole('link', { name: BEFORE, exact: true }),
	).toBeVisible()
	await expect(header.getByRole('link', { name: ADDED })).toHaveCount(0)

	// The editor changes the menu row, nothing else.
	const api = await adminApi()
	const res = await api.put(`${OBJECTS}/menu/${menuId}`, {
		data: menuRow([
			{ order: 0, name: AFTER, link: '/afval' },
			{ order: 1, name: ADDED, link: '/parkeren' },
		]),
	})
	expect(
		res.ok(),
		`updating the menu failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	await api.dispose()

	// The next visitor (a browser without the first one's cached answers,
	// which the public content API lets a browser keep for five minutes)
	// reads the new navigation from the same build.
	const context = await browser.newContext({
		storageState: { cookies: [], origins: [] },
		locale: 'nl-NL',
		serviceWorkers: 'block',
	})
	const next = await context.newPage()
	await next.goto(`${SITE}?portal=${PORTAL}`)
	const nextHeader = next.getByTestId('site-header')
	await expect(nextHeader.getByRole('link', { name: AFTER })).toBeVisible()
	await expect(nextHeader.getByRole('link', { name: ADDED })).toHaveAttribute(
		'href',
		/parkeren/,
	)
	await expect(
		nextHeader.getByRole('link', { name: BEFORE, exact: true }),
	).toHaveCount(0)
	await context.close()
})
