/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The ways into the page layout designer and the way back out, and the
 * discard half of the draft lifecycle (portal-page-designer).
 *
 * THE FIXTURE IS THIS FILE'S OWN: a published page at `/e2e-designer-entry`
 * in the seeded `open-tilburg` portal, created before and deleted after, so a
 * failed discard here never leaves a draft on a page another spec reads.
 * site-page-editing.spec.ts owns the save-draft and publish halves.
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const CONTENT = `${BASE}/index.php/apps/portaliq/api/content`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/page`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const ROUTE = '/e2e-designer-entry'
const PORTAL = 'open-tilburg'
const TITLE = 'E2E designer entry fixture'

let pageId = ''

/**
 * An admin API context authenticated with Basic auth.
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
 * Sign the browser in as the admin.
 *
 * @param page the page to sign in
 */
async function login(page: Page): Promise<void> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })
	expect(/\/login(\?|$|\/)/.test(page.url()), `still on ${page.url()}`).toBe(false)
}

/**
 * The router base the SPA settles in (`/apps/portaliq` or
 * `/index.php/apps/portaliq`), measured rather than guessed.
 *
 * @param page the signed-in page
 * @return the base path without a trailing slash
 */
async function spaBase(page: Page): Promise<string> {
	await page.goto(`${BASE}/index.php/apps/portaliq/`)
	await expect(page.locator('#content > *').first()).toBeVisible({ timeout: 60_000 })
	const settled = new URL(page.url()).pathname
	expect(settled).toContain('/apps/portaliq')

	return settled.replace(/\/+$/, '')
}

/**
 * The stored page object, as the object API returns it.
 *
 * @param api the admin context
 * @return the page object
 */
async function storedPage(api: APIRequestContext): Promise<Record<string, unknown>> {
	const response = await api.get(`${OBJECTS}/${pageId}`)
	expect(response.status()).toBe(200)

	return await response.json()
}

/**
 * The published widgets of the fixture, through the public content API.
 *
 * @param api the admin context
 * @return the placements
 */
async function publishedWidgets(
	api: APIRequestContext,
): Promise<Array<Record<string, number | string>>> {
	const response = await api.get(
		`${CONTENT}/page?route=${encodeURIComponent(ROUTE)}&portal=${PORTAL}`,
	)
	expect(response.status()).toBe(200)

	return (await response.json()).body?.widgets ?? []
}

/**
 * Whether a stored draft is present on the page object.
 *
 * @param stored the page object
 * @return true when a non-empty draftBody is stored
 */
function hasDraft(stored: Record<string, unknown>): boolean {
	const draft = stored.draftBody as Record<string, unknown> | null | undefined
	if (draft === null || draft === undefined) {
		return false
	}
	if (typeof draft !== 'object') {
		return String(draft) !== ''
	}

	return Object.keys(draft).length > 0
}

test.beforeAll(async () => {
	const api = await adminApi()
	const existing = await api.get(`${OBJECTS}?_limit=500`)
	if (existing.ok()) {
		for (const row of (await existing.json()).results ?? []) {
			if (row.route === ROUTE) {
				await api.delete(`${OBJECTS}/${row['@self']?.id ?? row.id}`)
			}
		}
	}

	const created = await api.post(OBJECTS, {
		data: {
			title: TITLE,
			route: ROUTE,
			portal: PORTAL,
			status: 'published',
			locale: 'nl',
			summary: 'Fixture page for the designer entry-point e2e.',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'entry-intro',
						widgetKey: 'markdown',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 6,
						gridHeight: 3,
						props: { markdown: '## Entry\n\nEen testpagina.' },
					},
				],
			},
		},
	})
	expect(created.ok(), `creating the fixture failed: ${created.status()}`).toBe(true)
	const row = await created.json()
	pageId = row['@self']?.id ?? row.id
	expect(pageId).toBeTruthy()
	await api.dispose()
})

test.afterAll(async () => {
	if (pageId === '') {
		return
	}
	const api = await adminApi()
	await api.delete(`${OBJECTS}/${pageId}`)
	await api.dispose()
})

test.describe('the layout designer: entry points, way back, discard', () => {
	// @e2e portal-page-designer::the-page-detail-offers-the-designer
	test('the page detail offers an action that opens the designer for that page', async ({ page }) => {
		await login(page)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}`)

		await expect(page.getByRole('heading', { level: 1, name: TITLE })).toBeVisible({ timeout: 60_000 })
		// The header shows its quick action (View) inline and folds the rest,
		// Edit layout among them, into More.
		await page.getByRole('main').getByRole('button', { name: 'More', exact: true }).click()
		await page.getByRole('menuitem', { name: 'Edit layout' }).click()

		await expect(page).toHaveURL(new RegExp(`/pages/${pageId}/layout$`))
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, { timeout: 30_000 })
	})

	// @e2e portal-page-designer::the-pages-overview-offers-the-designer-per-row
	test('a row of the pages overview opens the designer for that row\'s page', async ({ page }) => {
		await login(page)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages`)

		// Narrow the list to the fixture: the seeded sites fill the first page.
		const search = page.getByRole('searchbox', { name: 'Search in this list' })
		await expect(search).toBeVisible({ timeout: 60_000 })
		await search.fill(TITLE)
		const row = page.getByRole('row').filter({ hasText: TITLE })
		await expect(row).toHaveCount(1, { timeout: 30_000 })
		await row.getByRole('button', { name: `Actions for ${TITLE}` }).click()
		await page.getByRole('menuitem', { name: 'Layout' }).click()

		await expect(page).toHaveURL(new RegExp(`/pages/${pageId}/layout$`))
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, { timeout: 30_000 })
	})

	// @e2e portal-page-designer::the-designer-links-to-the-page-on-the-public-site
	test('the designer\'s way back carries the page\'s route and its portal\'s slug', async ({ page }) => {
		await login(page)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, { timeout: 30_000 })

		const link = page.getByTestId('designer-view-on-site')
		await expect(link).toBeVisible()
		await link.click()

		await expect(page).toHaveURL(/\/apps\/portaliq\/site\?/)
		const url = new URL(page.url())
		expect(url.searchParams.get('route')).toBe(ROUTE)
		expect(url.searchParams.get('portal')).toBe(PORTAL)
		// The link resolves: the site serves this page, not a not-found.
		await expect(page.getByText('Een testpagina.').first()).toBeVisible({ timeout: 30_000 })
	})

	// @e2e portal-page-designer::discarding-leaves-the-published-page-intact
	test('discarding a draft keeps the published body and leaves no draft', async ({ page }) => {
		const api = await adminApi()
		const before = await publishedWidgets(api)
		expect(before[0].gridX).toBe(0)

		await login(page)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, { timeout: 30_000 })

		const item = page.locator('.grid-stack-item', {
			has: page.getByTestId('designer-widget-entry-intro'),
		})
		await item.focus()
		await page.keyboard.press('ArrowRight')
		await expect(item).toHaveAttribute('gs-x', '1')
		await page.getByTestId('designer-save-draft').click()
		await expect(page.getByTestId('designer-has-draft')).toBeVisible()
		expect(hasDraft(await storedPage(api)), 'the draft must be stored before it is discarded').toBe(true)

		await page.getByTestId('designer-discard-draft').click()
		await expect(page.getByTestId('designer-notice')).toContainText('Draft discarded.')
		await expect(page.getByTestId('designer-has-draft')).toHaveCount(0)
		await expect(page.getByTestId('designer-discard-draft')).toHaveCount(0)
		// The designer shows the published layout again.
		await expect(item).toHaveAttribute('gs-x', '0')

		// No draft remains, and the body is the one it had.
		const stored = await storedPage(api)
		expect(hasDraft(stored), 'no draft may remain after a discard').toBe(false)
		const after = await publishedWidgets(api)
		expect(after).toHaveLength(1)
		expect(after[0].id).toBe('entry-intro')
		expect(after[0].gridX).toBe(0)

		// A reload reads the same from the server, not from the editor's memory.
		await page.reload()
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, { timeout: 30_000 })
		await expect(page.getByTestId('designer-has-draft')).toHaveCount(0)
		await expect(item).toHaveAttribute('gs-x', '0')

		await api.dispose()
	})
})
