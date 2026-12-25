/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * dataset-views-on-the-public-page 4.3 (opencatalogi change, REQ-DSV-003):
 * a reader of a publication page sees each saved view of a published table,
 * and switches a chart to a table that carries the same data.
 *
 * WHAT IS REAL. The site, the `/publicatie/<id>` page with its publication
 * detail block (seeded on the served portal by tests/e2e/fixtures/
 * seed-cms.sh), `PublicationDatasetViews.vue` and `PublicationDatasetView.vue`.
 *
 * WHAT IS STUBBED, AND WHY. opencatalogi is not on the test instance, so its
 * public reads are answered in the browser with `page.route`, in the shapes
 * opencatalogi gives (design D3 of its change; the fixtures of
 * tests/dataset-views.spec.mjs): the publication by id, with `tables[].views`
 * and each view's `dataUrl`; the bar view's data as `points`; the table
 * view's data as a page of rows. Nothing of portaliq is stubbed.
 *
 * NOT COVERED HERE: the map view (pinned by tests/dataset-views.spec.mjs and
 * the portal's map specs) and paging (same unit spec).
 *
 * Every context is an anonymous visitor with an empty storage state. The
 * target comes from BASE_URL (see tests/e2e/base-url.ts); the portal from
 * PORTALIQ_E2E_PORTAL (see tests/e2e/portal-nav.ts).
 *
 * @spec openspec/specs/portal-federated-search/spec.md
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { siteAddress } from './portal-nav.ts'

test.use({ storageState: { cookies: [], origins: [] } })

const FEDERATION = '**/apps/opencatalogi/api/federation/publications**'
const THEMES = '**/apps/opencatalogi/api/themes**'
const VIEW_DATA = '**/apps/opencatalogi/api/woo/*/tables/*/views/*/data**'
const PUBLICATION_ID = '5b0d1e2f-0000-4000-a000-00000000dsv3'
const TABLE_ID = 'tbl-meldingen'
const VIEWS_BASE = `/index.php/apps/opencatalogi/api/woo/${PUBLICATION_ID}/tables/${TABLE_ID}/views`

/** The public read of the publication, with one table carrying two views. */
const PUBLICATION = {
	id: PUBLICATION_ID,
	'@self': {
		id: PUBLICATION_ID,
		name: 'Meldingen openbare ruimte 2026',
		schema: 'publication',
	},
	title: 'Meldingen openbare ruimte 2026',
	summary: 'Het aantal meldingen per wijk.',
	published: '2026-11-02T09:00:00+00:00',
	tables: [
		{
			id: TABLE_ID,
			title: 'Meldingen per wijk',
			rowsUrl: `/index.php/apps/opencatalogi/api/woo/${PUBLICATION_ID}/tables/${TABLE_ID}/rows`,
			views: [
				{
					id: 'view-rows',
					kind: 'table',
					title: 'Alle meldingen',
					position: 1,
					columns: ['wijk', 'soort'],
					dataUrl: `${VIEWS_BASE}/view-rows/data`,
				},
				{
					id: 'view-bar',
					kind: 'bar',
					title: 'Meldingen per wijk',
					position: 0,
					x: 'wijk',
					aggregate: 'count',
					dataUrl: `${VIEWS_BASE}/view-bar/data`,
				},
			],
		},
	],
}

/** The bar view's data: one point per group (design D3). */
const BAR_DATA = {
	kind: 'bar',
	x: 'wijk',
	y: '',
	aggregate: 'count',
	points: [
		{ x: 'Noord', value: 4 },
		{ x: 'Zuid', value: 2 },
		{ x: 'Oost', value: 7 },
	],
	truncated: false,
}

/** The table view's data: one page of rows. */
const TABLE_DATA = {
	kind: 'table',
	columns: ['wijk', 'soort'],
	results: [
		{ wijk: 'Noord', soort: 'Losse stoeptegel' },
		{ wijk: 'Zuid', soort: 'Zwerfafval' },
	],
	total: 2,
	page: 1,
	pages: 1,
}

/**
 * Answer opencatalogi's public reads in the browser.
 *
 * @param page The page, not yet navigated.
 * @return The view data paths the page asked for, in order.
 */
async function routeTheCatalogue(page: Page): Promise<string[]> {
	const asked: string[] = []
	await page.route(VIEW_DATA, async (route) => {
		const path = new URL(route.request().url()).pathname
		asked.push(path)
		if (path.endsWith('/view-bar/data')) {
			await route.fulfill({ json: BAR_DATA })
			return
		}
		if (path.endsWith('/view-rows/data')) {
			await route.fulfill({ json: TABLE_DATA })
			return
		}
		await route.fulfill({ status: 404, json: { error: 'not_found' } })
	})
	await page.route(FEDERATION, async (route) => {
		const path = new URL(route.request().url()).pathname
		if (path.endsWith(`/${PUBLICATION_ID}/attachments`)) {
			await route.fulfill({ json: { results: [], total: 0 } })
			return
		}
		if (path.endsWith(`/${PUBLICATION_ID}`)) {
			await route.fulfill({ json: PUBLICATION })
			return
		}
		await route.fulfill({ status: 404, json: { error: 'not_found' } })
	})
	await page.route(THEMES, (route) =>
		route.fulfill({ json: { results: [], total: 0 } }),
	)
	return asked
}

test.describe('dataset-views-on-the-public-page: the views on the publication page', () => {
	// @e2e portal-federated-search::a-reader-switches-a-chart-to-a-table
	test('REQ-DSV-003: a reader switches a chart to a table', async ({ page }) => {
		const asked = await routeTheCatalogue(page)
		await page.goto(siteAddress(`/publicatie/${PUBLICATION_ID}`))

		await expect(page.getByTestId('publication-detail-title')).toHaveText(
			PUBLICATION.title,
			{ timeout: 30_000 },
		)

		const section = page.getByTestId('publication-dataset-views')
		await expect(section).toBeVisible({ timeout: 30_000 })
		await expect(section).toContainText('Meldingen per wijk')

		// Saved order: the bar view (position 0) comes before the table view.
		const views = section.getByTestId('publication-dataset-view')
		await expect(views).toHaveCount(2)
		await expect(views.nth(0)).toHaveAttribute('data-kind', 'bar')
		await expect(views.nth(1)).toHaveAttribute('data-kind', 'table')

		const chart = views.nth(0)
		await expect(
			chart.getByTestId('publication-dataset-view-chart'),
		).toBeVisible()
		await expect(
			chart.getByTestId('publication-dataset-view-table'),
		).toHaveCount(0)

		const toggle = chart.getByTestId('publication-dataset-view-toggle')
		await expect(toggle).toHaveAttribute('aria-pressed', 'false')
		await toggle.click()
		await expect(toggle).toHaveAttribute('aria-pressed', 'true')

		// The same data, now as a table: one row per group with its value.
		await expect(
			chart.getByTestId('publication-dataset-view-chart'),
		).toHaveCount(0)
		const table = chart.getByTestId('publication-dataset-view-table')
		await expect(table).toBeVisible()
		await expect(table.locator('thead th').first()).toHaveText('wijk')
		const rows = table.locator('tbody tr')
		await expect(rows).toHaveCount(3)
		await expect(rows.nth(0)).toContainText('Noord')
		await expect(rows.nth(0)).toContainText('4')
		await expect(rows.nth(2)).toContainText('Oost')
		await expect(rows.nth(2)).toContainText('7')

		// Back to the chart.
		await toggle.click()
		await expect(
			chart.getByTestId('publication-dataset-view-chart'),
		).toBeVisible()

		// A table view is a table from the start and offers no toggle.
		const rowsView = views.nth(1)
		await expect(
			rowsView.getByTestId('publication-dataset-view-toggle'),
		).toHaveCount(0)
		await expect(
			rowsView.getByTestId('publication-dataset-view-table'),
		).toContainText('Losse stoeptegel')

		expect(
			asked.some((path) => path.endsWith('/view-bar/data')),
			"the chart read its view's data address",
		).toBe(true)
	})
})
