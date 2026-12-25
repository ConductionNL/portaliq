/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * "Wat wilt u regelen?" on the signed-out home (portal-contribution-contract,
 * an action may offer itself as a start tile): a visitor who is not signed in
 * opens a home with a start tiles widget (board Home.dc.html, "Direct
 * regelen") and sees one tile per action that offers itself with a summary;
 * the public endpoint's answer carries the label, the summary, the audiences
 * and the route, never a field name or an app endpoint.
 *
 * What is real: the zuiddrecht site, its home page, and the start tiles
 * endpoint, answered from the dossiq app installed on the test instance
 * (dossiq offers `createBezwaar` on a case page only, so no "Bezwaar maken"
 * tile may show). What is routed: the start tiles widget is put on the home
 * page in place of its own "Direct regelen" list, because no shipped site
 * places it yet. The site draws the grid from `body.regions`, so the swap is
 * made there as well as in `body.widgets`. The last test empties the answer
 * to prove the widget leaves the page without tiles.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test start-tiles-on-the-signed-out-home
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-offer-itself-as-a-start-tile-with-a-summary-and-its-audiences-req-snw-020
 */

import type { Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	// The site's service worker would answer the page read itself, past page.route.
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

type Widget = { widgetKey?: string; [key: string]: unknown }

/**
 * The home's own "Direct regelen" list becomes the start tiles widget.
 *
 * @param list The widgets of one place on the page.
 * @return The same widgets with the swap made.
 */
function swap(list: unknown): unknown {
	if (!Array.isArray(list)) {
		return list
	}
	return list.map((w: Widget) =>
		w?.widgetKey === 'nlQuickTasks'
			? {
					...w,
					id: 'e2e-start-tiles',
					widgetKey: 'nlStartTiles',
					props: { heading: 'Direct regelen', columns: 3 },
				}
			: w,
	)
}

/**
 * Put the start tiles widget on the home page, where its own list stood.
 *
 * @param page The page.
 */
async function withStartTilesOnTheHome(page: Page): Promise<void> {
	await page.route(/\/api\/content\/page\?/, async (route: Route) => {
		const url = new URL(route.request().url())
		if (url.searchParams.get('route') !== '/') {
			return route.fallback()
		}
		const response = await route.fetch()
		const json = await response.json()
		const body = json?.body ?? {}
		const regions = Object.fromEntries(
			Object.entries(body.regions ?? {}).map(([name, list]) => [
				name,
				swap(list),
			]),
		)
		return route.fulfill({
			response,
			json: {
				...json,
				body: { ...body, widgets: swap(body.widgets), regions },
			},
		})
	})
}

test.describe('"Wat wilt u regelen?" on the signed-out home', () => {
	test('Klacht indienen shows as a tile with its summary in the answer, and no Bezwaar maken tile', async ({
		page,
	}) => {
		// @e2e portal-contribution-contract::wat-wilt-u-regelen-on-the-signed-out-home
		await withStartTilesOnTheHome(page)
		const answer = page.waitForResponse((r) =>
			r.url().includes('/api/content/start-tiles'),
		)
		await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
		const response = await answer
		expect(response.status()).toBe(200)
		const body = await response.json()

		// The answer: label, summary, audiences and route, nothing more.
		expect(Array.isArray(body.tiles)).toBe(true)
		for (const tile of body.tiles) {
			expect(Object.keys(tile).sort()).toEqual([
				'audiences',
				'label',
				'route',
				'summary',
			])
			expect(tile.route).toMatch(/^\/mijn\//)
		}
		const raw = JSON.stringify(body)
		for (const leak of [
			'fields',
			'endpoint',
			'register',
			'schema',
			'requiredFields',
			'/apps/',
			'/api/',
		]) {
			expect(raw, `the answer carries no "${leak}"`).not.toContain(leak)
		}
		const complaint = body.tiles.find(
			(t: { label: string }) => t.label === 'Klacht indienen',
		)
		expect(complaint?.summary).toBe('Vertel ons wat er misging.')
		expect(
			body.tiles.find((t: { label: string }) => t.label === 'Bezwaar maken'),
		).toBeUndefined()

		// The page: one link per tile, Klacht indienen among them, no Bezwaar
		// maken, and no summary sentence under a tile (the board draws none).
		const tiles = page.getByTestId('nl-start-tiles')
		await expect(
			tiles.getByRole('heading', { name: 'Direct regelen' }),
		).toBeVisible()
		const links = tiles.getByTestId('nl-quick-task')
		await expect(links).toHaveCount(body.tiles.length)
		await expect(
			tiles.getByRole('link', { name: /Klacht indienen/ }),
		).toBeVisible()
		await expect(tiles.getByRole('link', { name: /Bezwaar maken/ })).toHaveCount(
			0,
		)
		await expect(tiles).not.toContainText('Vertel ons wat er misging.')
		const href = await tiles
			.getByRole('link', { name: /Klacht indienen/ })
			.getAttribute('href')
		expect(decodeURIComponent(href || '')).toContain(complaint.route)
	})

	test('without tiles the widget leaves the home', async ({ page }) => {
		await withStartTilesOnTheHome(page)
		await page.route(/\/api\/content\/start-tiles/, (route: Route) =>
			route.fulfill({ json: { tiles: [] } }),
		)
		const answer = page.waitForResponse((r) =>
			r.url().includes('/api/content/start-tiles'),
		)
		await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
		await answer
		await expect(page.getByTestId('site-page')).toBeVisible()
		await expect(page.getByTestId('nl-start-tiles')).toHaveCount(0)
	})
})
