/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The page designer preserves the regions it does not edit (portaliq-cms,
 * REQ-PTB-010): a page with a hero widget and three `main` widgets; an editor
 * moves one `main` widget in the designer and publishes. The served page
 * still has the hero with its props and geometry, and the moved widget
 * stands in its new cell.
 *
 * The fixture is this file's own page at its own route on the seeded
 * open-tilburg portal, deleted afterwards. The move is made with the keyboard,
 * the path the designer promises besides GridStack's own pointer drag.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test designer-keeps-the-hero
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-page-designer-must-preserve-regions-it-does-not-edit-req-ptb-010
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const CONTENT = `${BASE}/index.php/apps/portaliq/api/content`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/page`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const PORTAL = 'open-tilburg'
const ROUTE = `/e2e-designer-hero-${Date.now()}`

/** The page's hero, outside `main`: the designer must hand it back as it was. */
const HERO = {
	id: 'hero-fixture',
	widgetKey: 'hero',
	slot: 'hero',
	gridX: 0,
	gridY: 0,
	gridWidth: 12,
	gridHeight: 2,
	props: {
		title: 'Welkom in de wijk',
		subtitle: 'Alles over uw buurt op één plek',
	},
}

/**
 * One `main` widget of the fixture.
 *
 * @param id the widget id
 * @param gridY its row
 */
function mainWidget(id: string, gridY: number): Record<string, unknown> {
	return {
		id,
		widgetKey: 'markdown',
		slot: 'body',
		gridX: 0,
		gridY,
		gridWidth: 6,
		gridHeight: 2,
		props: { markdown: `## ${id}\n\nEen blok.` },
	}
}

let pageId = ''

/**
 * An admin API context with the OCS header, for seeding and cleanup.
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
 * The widgets the public content API serves for the fixture page.
 *
 * @return the served widgets
 */
async function servedWidgets(): Promise<Array<Record<string, any>>> {
	const api = await adminApi()
	const response = await api.get(
		`${CONTENT}/page?route=${encodeURIComponent(ROUTE)}&portal=${PORTAL}`,
	)
	expect(response.status(), 'the fixture page must be publicly readable').toBe(200)
	const body = (await response.json()).body ?? {}
	await api.dispose()
	const regions = Object.values(body.regions ?? {}).flat() as Array<
		Record<string, any>
	>
	const all = [...(body.widgets ?? []), ...regions]
	// One entry per id: the API may serve a widget both flat and by region.
	return [...new Map(all.map((widget) => [widget.id, widget])).values()]
}

/**
 * Sign the browser in to Nextcloud.
 *
 * @param page the test's page
 */
async function login(page: Page): Promise<void> {
	await page.goto(`${BASE}/index.php/login`)
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })
}

test.beforeAll(async () => {
	const api = await adminApi()
	const created = await api.post(OBJECTS, {
		data: {
			title: 'E2E designer hero fixture',
			route: ROUTE,
			portal: PORTAL,
			status: 'published',
			locale: 'nl',
			summary: 'Fixture page: a hero and three main widgets.',
			body: {
				type: 'grid',
				widgets: [
					HERO,
					mainWidget('blok-een', 0),
					mainWidget('blok-twee', 2),
					mainWidget('blok-drie', 4),
				],
			},
		},
	})
	expect(
		created.ok(),
		`creating the fixture page failed: ${created.status()} ${await created.text()}`,
	).toBe(true)
	const row = await created.json()
	pageId = row['@self']?.id ?? row.id
	await api.dispose()
})

test.afterAll(async () => {
	if (pageId !== '') {
		const api = await adminApi()
		await api.delete(`${OBJECTS}/${pageId}`)
		await api.dispose()
	}
})

test('an editor moves a main widget and publishes: the hero is served as it was, the moved widget in its new cell', async ({
	page,
}) => {
	// @e2e portaliq-cms::publishing-a-layout-keeps-the-pages-hero
	const before = await servedWidgets()
	const heroBefore = before.find((widget) => widget.id === HERO.id)
	expect(heroBefore, 'the fixture serves its hero').toBeTruthy()

	await login(page)
	await page.goto(`${BASE}/index.php/apps/portaliq/pages/${pageId}/layout`)
	await expect(page.getByTestId('designer-title')).toBeVisible({ timeout: 30_000 })

	// The designer shows the main region only.
	await expect(page.getByTestId('designer-widget-blok-twee')).toBeVisible()
	await expect(page.getByTestId(`designer-widget-${HERO.id}`)).toHaveCount(0)

	const item = page.locator('.grid-stack-item', {
		has: page.getByTestId('designer-widget-blok-twee'),
	})
	await item.focus()
	await page.keyboard.press('ArrowRight')
	await expect(item).toHaveAttribute('gs-x', '1')

	await page.getByTestId('designer-publish').click()
	await page.getByTestId('cn-publish-page-confirm').click()
	await expect(page.getByTestId('designer-notice')).toBeVisible()

	const after = await servedWidgets()
	const hero = after.find((widget) => widget.id === HERO.id)
	expect(hero, 'the hero is still served').toBeTruthy()
	for (const key of [
		'widgetKey',
		'slot',
		'gridX',
		'gridY',
		'gridWidth',
		'gridHeight',
	]) {
		expect(hero![key], `the hero keeps its ${key}`).toEqual(heroBefore![key])
	}
	expect(hero!.props).toEqual(HERO.props)

	const moved = after.find((widget) => widget.id === 'blok-twee')
	expect(moved!.gridX, 'the moved widget stands in its new column').toBe(1)
	expect(
		after
			.filter((widget) => ['blok-een', 'blok-drie'].includes(widget.id))
			.map((widget) => widget.gridX),
	).toEqual([0, 0])
})
