/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Placed widgets in the page layout designer (portal-page-designer): what
 * their settings offer, how the canvas draws a widget the public site does
 * not show, and what a Configure save and an unedited draft store.
 *
 * THE FIXTURE IS THIS FILE'S OWN: a published page at
 * `/e2e-designer-placed` in the seeded `open-tilburg` portal, created before
 * each test and deleted after.
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { configureWidget } from './kit-page-editor.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/page`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const ROUTE = '/e2e-designer-placed'
const PORTAL = 'open-tilburg'
const TITLE = 'E2E designer placed widgets fixture'

/** A placement in the fixture's body. */
interface Placement {
	id: string
	widgetKey: string
	slot: string
	gridX: number
	gridY: number
	gridWidth: number
	gridHeight: number
	props: Record<string, unknown>
}

/** The placements the fixture's body holds, in the stored order. */
const WIDGETS: Placement[] = [
	{ id: 'nlHeading-1', widgetKey: 'nlHeading', slot: 'body', gridX: 0, gridY: 0, gridWidth: 12, gridHeight: 1, props: { text: 'Afval', level: 2 } },
	{ id: 'placed-counts', widgetKey: 'nlPortalCounts', slot: 'body', gridX: 0, gridY: 1, gridWidth: 6, gridHeight: 3, props: { heading: 'Cijfers' } },
	{ id: 'placed-tiles', widgetKey: 'nlStartTiles', slot: 'body', gridX: 6, gridY: 1, gridWidth: 6, gridHeight: 3, props: { heading: 'Tegels' } },
	{ id: 'placed-languages', widgetKey: 'nlLanguageNav', slot: 'body', gridX: 0, gridY: 4, gridWidth: 3, gridHeight: 1, props: { label: 'Taal' } },
	{ id: 'placed-search', widgetKey: 'federatedSearch', slot: 'body', gridX: 3, gridY: 4, gridWidth: 9, gridHeight: 3, props: { title: 'Zoek' } },
	{ id: 'placed-form', widgetKey: 'form', slot: 'body', gridX: 0, gridY: 7, gridWidth: 6, gridHeight: 3, props: { title: 'Contact' } },
	{ id: 'placed-report', widgetKey: 'report', slot: 'body', gridX: 6, gridY: 7, gridWidth: 6, gridHeight: 3, props: { intro: 'Meld het hier.' } },
	// Nextcloud's own activity widget: the public site mounts nothing for it.
	{ id: 'placed-private', widgetKey: 'activity', slot: 'body', gridX: 0, gridY: 10, gridWidth: 6, gridHeight: 2, props: { limit: 5 } },
]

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
 * The fixture as stored.
 *
 * @param api the admin context
 * @return the page object
 */
async function storedPage(api: APIRequestContext): Promise<Record<string, unknown>> {
	const response = await api.get(`${OBJECTS}/${pageId}`)
	expect(response.ok(), `reading the fixture failed: ${response.status()}`).toBe(true)

	return await response.json()
}

/**
 * Sign in as the admin and open the fixture in the designer.
 *
 * @param page the browser page
 */
async function openDesigner(page: Page): Promise<void> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })

	await page.goto(`${BASE}/index.php/apps/portaliq/`)
	await expect(page.locator('#content > *').first()).toBeVisible({ timeout: 60_000 })
	const app = new URL(page.url()).pathname.replace(/\/+$/, '')
	await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
	await expect(page.getByTestId('designer-title')).toHaveText(TITLE, { timeout: 30_000 })
}

/**
 * Open Configure on a placed widget and close the widget menu it leaves open
 * behind the dialog (nextcloud-vue#3554).
 *
 * @param page the browser page
 * @param id the placement id
 * @return the dialog
 */
async function openConfigure(page: Page, id: string): Promise<Locator> {
	await configureWidget(page, id)
	const dialog = page.getByTestId('designer-configure-dialog')
	await expect(dialog).toBeVisible()
	const leftover = page.locator('.v-popper__popper--shown')
	if (await leftover.count() > 0) {
		await dialog.getByText(TITLE).first().click()
		await expect(leftover).toHaveCount(0)
	}

	return dialog
}

test.beforeEach(async () => {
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
			summary: 'Fixture page for the designer placed-widgets e2e.',
			body: { type: 'grid', widgets: WIDGETS },
		},
	})
	expect(created.ok(), `creating the fixture failed: ${created.status()}`).toBe(true)
	const row = await created.json()
	pageId = row['@self']?.id ?? row.id
	expect(pageId).toBeTruthy()
	await api.dispose()
})

test.afterEach(async () => {
	if (pageId === '') {
		return
	}
	const api = await adminApi()
	await api.delete(`${OBJECTS}/${pageId}`)
	await api.dispose()
	pageId = ''
})

/**
 * Save the designer's draft and read it back.
 *
 * @param page the browser page
 * @return the stored page with its draft
 */
async function saveDraft(page: Page): Promise<{ body: { widgets: Placement[] }, draftBody: { type: string, widgets: Placement[] } }> {
	await page.getByTestId('designer-save-draft').click()
	await expect(page.getByTestId('designer-has-draft')).toBeVisible()
	const api = await adminApi()
	const stored = await storedPage(api) as unknown as { body: { widgets: Placement[] }, draftBody: { type: string, widgets: Placement[] } }
	await api.dispose()
	expect(stored.draftBody, 'the draft is stored').toBeTruthy()

	return stored
}

/**
 * A placement as the editor stores it, compared on what the page format
 * holds.
 *
 * @param w the placement
 * @return its id, key, slot, geometry and props
 */
function shape(w: Placement): Placement {
	return {
		id: w.id,
		widgetKey: w.widgetKey,
		slot: w.slot,
		gridX: w.gridX,
		gridY: w.gridY,
		gridWidth: w.gridWidth,
		gridHeight: w.gridHeight,
		props: w.props,
	}
}

test.describe('placed widgets in the designer', () => {
	// @e2e portal-page-designer::a-sample-is-never-a-setting
	test('the settings of a placed widget offer no sample field', async ({ page }) => {
		await openDesigner(page)
		let offered = 0
		// The form, the report and the search in publications each take a
		// sample prop for their picker miniature (sampleFields, sampleReport,
		// sampleAnswer); the counts and the tiles take sampleCounts and
		// sampleTiles. None of them is a setting.
		for (const w of WIDGETS.filter((x) => x.widgetKey !== 'activity')) {
			const dialog = await openConfigure(page, w.id)
			await expect(dialog.getByTestId('field-list-form')).toBeVisible()
			const names = await dialog.locator('[data-testid^="field-list-form-"]').evaluateAll(
				(els) => els.map((e) => (e.getAttribute('data-testid') ?? '').replace('field-list-form-', '')),
			)
			offered += names.length
			expect(names.filter((n) => /^sample/i.test(n)), `${w.widgetKey} offers a sample field`).toEqual([])
			await expect(dialog.getByTestId('field-list-form'), `${w.widgetKey} labels a sample field`).not.toContainText(/\bsample/i)
			await dialog.getByTestId('cn-widget-style-cancel').click()
			await expect(dialog).toHaveCount(0)
		}
		// The dialogs do offer settings: the check above is not vacuous.
		expect(offered, 'settings offered across the placed widgets').toBeGreaterThan(20)
	})

	// @e2e portal-page-designer::the-preview-stays-the-public-one
	test('a widget the public site does not show says so in its cell; a public one draws itself', async ({ page }) => {
		await openDesigner(page)
		const cell = page.getByTestId('designer-widget-placed-private')
		await expect(cell).toBeVisible()
		await expect(page.getByTestId('designer-placeholder-placed-private')).toHaveText(
			/^\s*(This widget is not shown on a public page\.|Deze widget wordt niet getoond op een openbare pagina\.)\s*$/,
		)
		// The public heading draws what the visitor sees, not the placeholder.
		const heading = page.getByTestId('designer-widget-nlHeading-1')
		await expect(heading.getByRole('heading', { name: 'Afval', level: 2 })).toBeVisible()
		await expect(page.getByTestId('designer-placeholder-nlHeading-1')).toHaveCount(0)
	})

	// @e2e portal-page-designer::a-headings-text-changes-and-nothing-else
	test('changing a heading\'s text in Configure changes its text in the draft and nothing else', async ({ page }) => {
		await openDesigner(page)
		const dialog = await openConfigure(page, 'nlHeading-1')
		const text = dialog.getByTestId('field-list-form-text')
		await expect(text).toHaveValue('Afval')
		await text.fill('Afval scheiden')
		await dialog.getByTestId('cn-widget-style-save').click()
		await expect(dialog).toHaveCount(0)
		await expect(page.getByTestId('designer-widget-nlHeading-1').getByRole('heading', { name: 'Afval scheiden', level: 2 })).toBeVisible()

		const stored = await saveDraft(page)
		expect(stored.draftBody.type).toBe('grid')
		const heading = stored.draftBody.widgets.find((w) => w.id === 'nlHeading-1')
		expect(heading, 'nlHeading-1 is in the draft').toBeTruthy()
		expect(shape(heading as Placement)).toEqual({
			...shape(WIDGETS[0]),
			props: { text: 'Afval scheiden', level: 2 },
		})
		// Every other placement is as it was.
		expect(stored.draftBody.widgets.filter((w) => w.id !== 'nlHeading-1').map(shape)).toEqual(WIDGETS.slice(1).map(shape))
		// The published body is untouched.
		expect(stored.body.widgets.map(shape)).toEqual(WIDGETS.map(shape))
	})

	// @e2e portal-page-designer::an-older-page-opens-unchanged
	test('a page saved before the shared editor opens and saves as a draft without a change', async ({ page }) => {
		await openDesigner(page)
		// Every placement of the stored body is on the canvas.
		for (const w of WIDGETS) {
			await expect(page.getByTestId(`designer-widget-${w.id}`)).toBeVisible()
		}
		const stored = await saveDraft(page)
		expect(stored.draftBody.widgets).toEqual(stored.body.widgets)
		expect(stored.draftBody.widgets.map(shape)).toEqual(WIDGETS.map(shape))
	})
})
