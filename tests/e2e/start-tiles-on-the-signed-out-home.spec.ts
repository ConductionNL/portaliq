/*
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
 * What is real: the zuiddrecht site and its home page, and in the second test
 * the start tiles endpoint itself, answered from the dossiq app installed on
 * the test instance. What is routed: the start tiles widget is added to the
 * home page in place of its own "Direct regelen" list (no shipped site places
 * it yet), and in the first test the
 * endpoint answers the scenario's three dossiq actions.
 *
 * Note: dossiq now offers `createBezwaar` on a case page only (a bezwaar is
 * about one case), so the live endpoint carries no "Bezwaar maken" tile; the
 * first test gives the widget the scenario's three tiles.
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

/** The scenario's three dossiq actions, as the endpoint answers them. */
const THREE = [
	{
		label: 'Informatie opvragen (Woo-verzoek)',
		summary:
			'Vraag documenten van de gemeente op. Dit kan dankzij de Wet open overheid (Woo).',
		audiences: ['citizen'],
		route: '/mijn/dossiq/startWooVerzoekAlgemeen',
	},
	{
		label: 'Bezwaar maken',
		summary:
			'Bent u het niet eens met een besluit? Maak binnen zes weken bezwaar.',
		audiences: ['citizen'],
		route: '/mijn/dossiq/createBezwaar',
	},
	{
		label: 'Klacht indienen',
		summary: 'Vertel ons wat er misging.',
		audiences: ['citizen'],
		route: '/mijn/dossiq/verzoeken',
	},
]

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
		// The home's own "Direct regelen" list (nlQuickTasks) becomes the
		// start tiles, in the same place on the grid.
		const widgets = (
			Array.isArray(json?.body?.widgets) ? json.body.widgets : []
		).map((w: { widgetKey?: string }) =>
			w.widgetKey === 'nlQuickTasks'
				? {
						...w,
						id: 'e2e-start-tiles',
						widgetKey: 'nlStartTiles',
						props: { heading: 'Direct regelen', columns: 3 },
					}
				: w,
		)
		return route.fulfill({
			response,
			json: { ...json, body: { ...json.body, widgets } },
		})
	})
}

test.describe('"Wat wilt u regelen?" on the signed-out home', () => {
	test('three tiles show, among them Bezwaar maken, each opening its page in Mijn', async ({
		page,
	}) => {
		// @e2e portal-contribution-contract::wat-wilt-u-regelen-on-the-signed-out-home
		await withStartTilesOnTheHome(page)
		await page.route(/\/api\/content\/start-tiles/, (route: Route) =>
			route.fulfill({ json: { tiles: THREE } }),
		)
		await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
		await expect(
			page
				.getByTestId('site-devlogin')
				.or(page.getByRole('link', { name: /Inloggen/ }))
				.first(),
		).toBeVisible()

		const tiles = page.getByTestId('nl-start-tiles')
		await expect(
			tiles.getByRole('heading', { name: 'Direct regelen' }),
		).toBeVisible()
		const links = tiles.getByTestId('nl-quick-task')
		await expect(links).toHaveCount(3)
		await expect(links).toHaveText([
			/Informatie opvragen \(Woo-verzoek\)/,
			/Bezwaar maken/,
			/Klacht indienen/,
		])
		const href = await tiles
			.getByRole('link', { name: /Bezwaar maken/ })
			.getAttribute('href')
		expect(decodeURIComponent(href || '')).toContain(
			'/mijn/dossiq/createBezwaar',
		)
	})

	test("the live endpoint carries each tile's summary, and no field names or app endpoints", async ({
		page,
	}) => {
		// @e2e portal-contribution-contract::wat-wilt-u-regelen-on-the-signed-out-home
		await withStartTilesOnTheHome(page)
		const answer = page.waitForResponse((r) =>
			r.url().includes('/api/content/start-tiles'),
		)
		await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
		const body = await (await answer).json()

		expect(Array.isArray(body.tiles)).toBe(true)
		expect(body.tiles.length).toBeGreaterThan(0)
		for (const tile of body.tiles) {
			expect(Object.keys(tile).sort()).toEqual([
				'audiences',
				'label',
				'route',
				'summary',
			])
			expect(tile.route).toMatch(/^\/mijn\//)
			expect(typeof tile.summary).toBe('string')
			expect(tile.summary.length).toBeGreaterThan(0)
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

		// The widget draws one link per tile, labelled as the answer says.
		const links = page.getByTestId('nl-start-tiles').getByTestId('nl-quick-task')
		await expect(links).toHaveCount(body.tiles.length)
		await expect(links.filter({ hasText: 'Klacht indienen' })).toHaveCount(1)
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
		await expect(
			page.getByRole('heading', { name: 'Wat wilt u regelen?' }),
		).toBeVisible()
		await expect(page.getByTestId('nl-start-tiles')).toHaveCount(0)
	})
})
