/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The product measures its own pages on this instance (portaliq-cms,
 * REQ-SAS-001). An administrator opens a portal on theme "vng", adds a page
 * that refuses to be framed, and presses "Measure accessibility": the browser
 * loads every page in a hidden frame, runs axe-core on it and stores one
 * measurement with the axe version, the five tags, the theme and a row per
 * page. The page that refused the frame is stored as not measured, with the
 * reason, and the public statement lists it as such.
 *
 * WHAT IS REAL. The portal is an OpenRegister object this file writes and
 * deletes; the run is the admin widget's own (axe-core in this browser); the
 * one refusal is made by answering that page's frame with
 * `X-Frame-Options: DENY`, which is how a page refuses to be framed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-accessibility-measure
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { openDetailTab } from './detail-tab.ts'

const SITE = '/index.php/apps/portaliq/site'
const OR_OBJECTS = '/index.php/apps/openregister/api/objects/portaliq'
const PORTALS = '/index.php/apps/portaliq/api/portals'
const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const ADMIN = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
const HEADERS = {
	Authorization: `Basic ${ADMIN}`,
	'OCS-APIRequest': 'true',
	Accept: 'application/json',
}
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']

const SLUG = `meten-${Date.now()}`
/** The added page whose frame this test refuses. */
const REFUSED = '/geweigerd'
const state = { portal: '' }

test.describe.configure({ mode: 'serial' })
test.setTimeout(240_000)

/**
 * Sign in to Nextcloud as the administrator.
 *
 * @param page the page
 */
async function signIn(page: Page): Promise<void> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })
}

test.beforeAll(async ({ request }) => {
	const res = await request.post(`${OR_OBJECTS}/portal`, {
		headers: HEADERS,
		data: {
			title: 'Proefgemeente Meten',
			slug: SLUG,
			status: 'published',
			theme: 'vng',
			locales: ['nl'],
		},
	})
	expect(
		res.ok(),
		`seeding the portal: ${res.status()} ${(await res.text()).slice(0, 200)}`,
	).toBeTruthy()
	const body = await res.json()
	state.portal = String(body['@self']?.id ?? body.id ?? body.uuid)
})

test.afterAll(async ({ request }) => {
	if (state.portal) {
		await request.delete(`${OR_OBJECTS}/portal/${state.portal}`, {
			headers: HEADERS,
		})
	}
})

test('"Measure accessibility" stores one run with its evidence, and a page that refuses the frame is not a pass', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::a-run-is-stored-with-its-evidence
	// @e2e portaliq-cms::a-page-that-cannot-be-framed-is-not-a-pass
	// That one page refuses to be framed, as a page with X-Frame-Options does.
	await page.route(
		(url) =>
			url.pathname.endsWith('/apps/portaliq/site')
			&& url.searchParams.get('route') === REFUSED,
		(route) =>
			route.fulfill({
				status: 200,
				contentType: 'text/html',
				headers: { 'X-Frame-Options': 'DENY' },
				body: '<!doctype html><title>Geweigerd</title><main data-testid="site-root">Geweigerd</main>',
			}),
	)

	await signIn(page)
	await page.goto(`/index.php/apps/portaliq/portals/${state.portal}`)
	await openDetailTab(page, /^\s*(Instellingen|Settings)\s*$/)

	const widget = page.getByTestId('portal-accessibility')
	await expect(widget).toBeVisible()
	await expect(widget).toContainText('This portal has not been measured yet.')

	// The administrator adds the page to the list and saves.
	await widget
		.getByRole('textbox', {
			name: 'Other pages to measure, one site route per line',
		})
		.fill(REFUSED)
	await widget.getByTestId('portal-accessibility-save').click()
	await expect(widget).toContainText('The accessibility settings are saved.')

	await widget.getByTestId('portal-accessibility-measure').click()
	await expect(widget.getByTestId('portal-accessibility-last')).toBeVisible({
		timeout: 180_000,
	})

	// One measurement, with the axe version, the five tags, theme vng and a row per page.
	const view = await (
		await request.get(`${PORTALS}/${SLUG}/accessibility`, { headers: HEADERS })
	).json()
	const routes: string[] = view.pages
	expect(routes).toContain('/')
	expect(routes).toContain(REFUSED)
	const list = await request.get(
		`${OR_OBJECTS}/accessibilityMeasurement?portal=${SLUG}&_limit=50`,
		{ headers: HEADERS },
	)
	expect(list.ok()).toBeTruthy()
	const runs = ((await list.json()).results ?? []).filter(
		(row: { portal?: string }) => row.portal === SLUG,
	)
	expect(runs, 'exactly one measurement is stored for this portal').toHaveLength(1)
	const run = runs[0]
	expect(run.axeVersion).toMatch(/^\d+\.\d+\.\d+/)
	expect(run.tags).toEqual(TAGS)
	expect(run.theme).toBe('vng')
	const rows: Array<{ url: string; measured: boolean; reason?: string }> =
		run.pages
	expect(rows.map((row) => row.url).sort()).toEqual([...routes].sort())
	const refused = rows.find((row) => row.url === REFUSED)
	expect(refused?.measured).toBe(false)
	expect(refused?.reason).toBe('The page refused to load in a frame.')
	expect(
		rows.filter((row) => row.url !== REFUSED).every((row) => row.measured),
		'every other page was measured',
	).toBe(true)

	// The stored row per page, read back from the statement the site serves.
	await page.goto(
		`${SITE}?portal=${SLUG}&route=${encodeURIComponent('/toegankelijkheid')}`,
	)
	await expect(page.getByTestId('accessibility-statement')).toBeVisible()
	const notMeasured = page.getByTestId('accessibility-statement-not-measured')
	await expect(notMeasured).toHaveCount(1)
	await expect(notMeasured.locator('li')).toHaveCount(1)
	await expect(notMeasured).toContainText(REFUSED)
	await expect(notMeasured).toContainText('frame')

	expect(view.statement.measurement.pagesNotMeasured).toBe(1)
})
