/*!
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
import { widgetMenu } from './kit-page-editor.ts'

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
	await expect(page.locator('#content > *').first()).toBeVisible({
		timeout: 60_000,
	})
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
	expect(created.ok(), `creating the fixture failed: ${created.status()}`).toBe(
		true,
	)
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
	test('the page detail offers an action that opens the designer for that page', async ({
		page,
	}) => {
		await login(page)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}`)

		await expect(
			page.getByRole('heading', { level: 1, name: TITLE }),
		).toBeVisible({ timeout: 60_000 })
		// The header shows its quick action (View) inline and folds the rest,
		// Edit layout among them, into More.
		await page
			.getByRole('main')
			.getByRole('button', { name: 'More', exact: true })
			.click()
		await page.getByRole('menuitem', { name: 'Edit layout' }).click()

		await expect(page).toHaveURL(new RegExp(`/pages/${pageId}/layout$`))
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, {
			timeout: 30_000,
		})
	})

	// @e2e portal-page-designer::the-pages-overview-offers-the-designer-per-row
	test("a row of the pages overview opens the designer for that row's page", async ({
		page,
	}) => {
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
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, {
			timeout: 30_000,
		})
	})

	// @e2e portal-page-designer::the-designer-links-to-the-page-on-the-public-site
	test("the designer's way back carries the page's route and its portal's slug", async ({
		page,
	}) => {
		await login(page)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, {
			timeout: 30_000,
		})

		const link = page.getByTestId('designer-view-on-site')
		await expect(link).toBeVisible()
		await link.click()

		await expect(page).toHaveURL(/\/apps\/portaliq\/site\?/)
		const url = new URL(page.url())
		expect(url.searchParams.get('route')).toBe(ROUTE)
		expect(url.searchParams.get('portal')).toBe(PORTAL)
		// The link resolves: the site serves this page, not a not-found.
		await expect(page.getByText('Een testpagina.').first()).toBeVisible({
			timeout: 30_000,
		})
	})

	// @e2e portal-page-designer::discarding-leaves-the-published-page-intact
	test('discarding a draft keeps the published body and leaves no draft', async ({
		page,
	}) => {
		const api = await adminApi()
		const before = await publishedWidgets(api)
		expect(before[0].gridX).toBe(0)

		await login(page)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, {
			timeout: 30_000,
		})

		const item = page.locator('.grid-stack-item', {
			has: page.getByTestId('designer-widget-entry-intro'),
		})
		await item.focus()
		await page.keyboard.press('ArrowRight')
		await expect(item).toHaveAttribute('gs-x', '1')
		await page.getByTestId('designer-save-draft').click()
		await expect(page.getByTestId('designer-has-draft')).toBeVisible()
		expect(
			hasDraft(await storedPage(api)),
			'the draft must be stored before it is discarded',
		).toBe(true)

		await page.getByTestId('designer-discard-draft').click()
		await expect(page.getByTestId('designer-notice')).toContainText(
			'Draft discarded.',
		)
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
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, {
			timeout: 30_000,
		})
		await expect(page.getByTestId('designer-has-draft')).toHaveCount(0)
		await expect(item).toHaveAttribute('gs-x', '0')

		await api.dispose()
	})
	// @e2e portal-page-designer::a-widget-added-from-the-palette-lands-below-the-page
	test('a widget added from the palette lands at the first free spot below the page, selected', async ({
		page,
	}) => {
		const api = await adminApi()
		const wideRoute = '/e2e-designer-entry-wide'
		const created = await api.post(OBJECTS, {
			data: {
				title: 'E2E designer wide fixture',
				route: wideRoute,
				portal: PORTAL,
				status: 'published',
				locale: 'nl',
				summary: 'One full-width widget on rows 0 to 3.',
				body: {
					type: 'grid',
					widgets: [
						{
							id: 'wide-intro',
							widgetKey: 'markdown',
							slot: 'body',
							gridX: 0,
							gridY: 0,
							gridWidth: 12,
							gridHeight: 4,
							props: { markdown: '## Breed' },
						},
					],
				},
			},
		})
		expect(created.ok()).toBe(true)
		const row = await created.json()
		const wideId = row['@self']?.id ?? row.id

		try {
			await login(page)
			const app = await spaBase(page)
			await page.goto(`${BASE}${app}/pages/${wideId}/layout`)
			await expect(page.getByTestId('designer-title')).toHaveText(
				'E2E designer wide fixture',
				{ timeout: 30_000 },
			)

			await page.getByTestId('designer-add-widget').click()
			const picker = page.getByTestId('cn-widget-picker')
			const card = picker.getByTestId('cn-widget-picker-card-markdown')
			await card.click()
			await expect(card).toHaveAttribute('aria-pressed', 'true')
			await picker.getByTestId('cn-widget-picker-add').click()

			const added = page.getByTestId('designer-widget-markdown-1')
			await expect(added).toBeVisible()
			const item = page.locator('.grid-stack-item', { has: added })
			// Row 4, column 0: the first free spot under the full-width widget.
			await expect(item).toHaveAttribute('gs-x', '0')
			await expect(item).toHaveAttribute('gs-y', '4')
			// The registry's default size (6 x 4), not the neighbour's.
			await expect(item).toHaveAttribute('gs-w', '6')
			await expect(item).toHaveAttribute('gs-h', '4')
			await expect(added).toHaveAttribute('aria-pressed', 'true')
			// The existing widget did not move.
			const intro = page.locator('.grid-stack-item', {
				has: page.getByTestId('designer-widget-wide-intro'),
			})
			await expect(intro).toHaveAttribute('gs-y', '0')
			await expect(intro).toHaveAttribute('gs-w', '12')
		} finally {
			await api.delete(`${OBJECTS}/${wideId}`)
			await api.dispose()
		}
	})

	// @e2e portal-page-designer::remove-asks-first
	test('Remove in the designer asks in the shared dialog before the widget leaves the draft', async ({
		page,
	}) => {
		const api = await adminApi()
		await login(page)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, {
			timeout: 30_000,
		})
		const widget = page.getByTestId('designer-widget-entry-intro')
		await expect(widget).toBeVisible()

		await widgetMenu(page, 'entry-intro', 'remove')
		const dialog = page.getByTestId('cn-remove-widget-dialog')
		await expect(dialog).toBeVisible()
		await expect(dialog).toContainText('Remove widget?')
		// Asking is not removing: the widget is still on the grid behind the dialog.
		await expect(widget).toHaveCount(1)
		// KEYBOARD, not a click: in the designer the widget's "…" menu stays
		// open over the dialog and intercepts the pointer (NOTE queued).
		await dialog.getByTestId('cn-remove-widget-cancel').press('Enter')
		await expect(dialog).toHaveCount(0)
		await expect(widget, 'Cancel keeps the widget').toBeVisible()
		await expect(page.getByTestId('designer-unsaved')).toHaveCount(0)

		// Close the menu the first Remove left open before opening it again.
		const openMenu = page.locator('.v-popper__popper--shown')
		if ((await openMenu.count()) > 0) {
			await page.keyboard.press('Escape')
			await expect(openMenu).toHaveCount(0)
		}
		await widgetMenu(page, 'entry-intro', 'remove')
		await expect(dialog).toBeVisible()
		await dialog.getByTestId('cn-remove-widget-confirm').press('Enter')
		await expect(widget, 'Remove takes it off the grid').toHaveCount(0)
		await page.getByTestId('designer-save-draft').click()
		await expect(page.getByTestId('designer-has-draft')).toBeVisible()
		// The store drops an empty list, so a grid draft with no widgets reads
		// back as `{type: 'grid'}`.
		const stored = (await storedPage(api)) as {
			draftBody: { type: string; widgets?: Array<{ id: string }> }
		}
		expect(stored.draftBody.type).toBe('grid')
		expect(
			(stored.draftBody.widgets ?? []).some((w) => w.id === 'entry-intro'),
		).toBe(false)
		expect((await publishedWidgets(api)).map((w) => w.id)).toEqual([
			'entry-intro',
		])

		// Leave the fixture as it was for the next test.
		await page.getByTestId('designer-discard-draft').click()
		await expect(page.getByTestId('designer-has-draft')).toHaveCount(0)
		await api.dispose()
	})

	// @e2e portal-page-designer::moving-a-widget-changes-only-its-place
	test('moving a widget changes only its place in the draft, and Undo puts it back', async ({
		page,
	}) => {
		const api = await adminApi()
		await login(page)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
		await expect(page.getByTestId('designer-title')).toHaveText(TITLE, {
			timeout: 30_000,
		})

		const item = page.locator('.grid-stack-item', {
			has: page.getByTestId('designer-widget-entry-intro'),
		})
		await item.focus()
		for (let i = 0; i < 6; i++) {
			await page.keyboard.press('ArrowRight')
		}
		await expect(item).toHaveAttribute('gs-x', '6')

		// Undo walks the move back to column 0 ...
		const undo = page.getByTestId('designer-undo')
		for (let i = 0; i < 6 && (await item.getAttribute('gs-x')) !== '0'; i++) {
			await expect(undo).toBeEnabled()
			await undo.click()
		}
		await expect(item).toHaveAttribute('gs-x', '0')
		// ... and Redo brings it to column 6 again, for the draft to be read.
		const redo = page.getByTestId('designer-redo')
		for (let i = 0; i < 6 && (await item.getAttribute('gs-x')) !== '6'; i++) {
			await expect(redo).toBeEnabled()
			await redo.click()
		}
		await expect(item).toHaveAttribute('gs-x', '6')

		await page.getByTestId('designer-save-draft').click()
		await expect(page.getByTestId('designer-has-draft')).toBeVisible()
		const stored = (await storedPage(api)) as {
			draftBody: { widgets: Array<Record<string, unknown>> }
		}
		expect(stored.draftBody.widgets).toHaveLength(1)
		const moved = stored.draftBody.widgets[0]
		expect(moved.id).toBe('entry-intro')
		expect(moved.gridX).toBe(6)
		expect(moved.gridY).toBe(0)
		expect(moved.gridWidth).toBe(6)
		expect(moved.gridHeight).toBe(3)
		expect(moved.widgetKey).toBe('markdown')
		expect(moved.props).toEqual({ markdown: '## Entry\n\nEen testpagina.' })

		await page.getByTestId('designer-discard-draft').click()
		await expect(page.getByTestId('designer-has-draft')).toHaveCount(0)
		await api.dispose()
	})
})
