/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Each client portal shows its own overview tiles (client-environment-status,
 * REQ-CES-013): mijn-conduction draws environment, tickets, invoices and the
 * next update; mijn-commonground draws availability, users, storage, apps and
 * tickets, each tile linking to its page, and a tile whose source does not
 * answer says "Nu niet beschikbaar".
 *
 * What is real: the example sites (`occ portaliq:example-site:install
 * mijn-conduction` / `mijn-commonground`, tests/e2e/ci-seed.sh), the dev
 * sign-in and the site's own figures block. What is routed: the contributions
 * (stackiq collections) and their rows. Skips when a site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test overview-tiles-per-site
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-overview-shows-one-tile-per-subject-each-from-its-own-source-req-ces-013
 */

import type { Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1000 },
	locale: 'nl-NL',
})

const STACKIQ = {
	app: 'stackiq',
	collections: [
		{
			id: 'clientEnvironmentAvailability',
			register: 'stackiq',
			schema: 'availability',
			kind: 'list',
			label: 'Beschikbaarheid',
			fields: ['uptimePercent'],
		},
		{
			id: 'clientEnvironments',
			register: 'stackiq',
			schema: 'environment',
			kind: 'list',
			label: 'Omgevingen',
			fields: ['usersTotal'],
		},
	],
	pages: [],
}

/**
 * Sign in on a portal and open /mijn; skips when its example site is absent.
 *
 * @param page The page.
 * @param slug The portal's slug.
 * @param failing Schemas (the last segment of the read's URL) whose read fails.
 */
async function openOverview(
	page: Page,
	slug: string,
	failing: string[] = [],
): Promise<void> {
	const answer = await page.request.get(`/index.php${SITE_PATH}?portal=${slug}`)
	test.skip(!answer.ok(), `The ${slug} example site is not installed.`)
	const token = await devLogin(
		page.request,
		`subject-tiles-${Date.now()}`,
		'citizen',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({ json: { contributions: [STACKIQ] } }),
	)
	await page.route('**/portal/api/collections/stackiq/**', (route: Route) => {
		const schema = route.request().url().split('/').pop()?.split('?')[0] ?? ''
		if (failing.includes(schema)) {
			return route.fulfill({ status: 503, json: { error: 'down' } })
		}
		return route.fulfill({
			json: { objects: [{ uptimePercent: 99.96, usersTotal: 412 }] },
		})
	})
	const params = new URLSearchParams({ portal: slug, route: '/mijn' })
	await page.goto(`${SITE_PATH}?${params.toString()}`)
	await expect(page.getByTestId('mijn-figures')).toBeVisible()
}

test.describe('overview tiles per portal', () => {
	test('mijn-conduction shows its four tiles in order, each linking to its page', async ({
		page,
	}) => {
		// @e2e client-environment-status::two-portals-two-rows-of-tiles-one-code-path
		await openOverview(page, 'mijn-conduction')
		const tiles = page.getByTestId('mijn-figure')
		await expect(tiles.locator('dt')).toHaveText([
			'Omgeving',
			'Tickets',
			'Facturen',
			'Volgende update',
		])
		await expect(page.getByTestId('mijn-figure-link').first()).toHaveAttribute(
			'href',
			/\/mijn\/stackiq\/clientEnvironments$/,
		)
		await expect(tiles.first()).toContainText('99,96%')
	})

	test('mijn-commonground shows its five tiles in its own order', async ({
		page,
	}) => {
		// @e2e client-environment-status::two-portals-two-rows-of-tiles-one-code-path
		await openOverview(page, 'mijn-commonground')
		await expect(page.getByTestId('mijn-figure').locator('dt')).toHaveText([
			'Beschikbaarheid',
			'Gebruikers',
			'Opslag',
			'Apps',
			'Tickets',
		])
	})

	test('a tile whose source does not answer says so', async ({ page }) => {
		// @e2e client-environment-status::two-portals-two-rows-of-tiles-one-code-path
		// The read's URL ends in the collection's schema, not its id.
		await openOverview(page, 'mijn-conduction', ['availability'])
		const first = page.getByTestId('mijn-figure').first()
		await expect(first).toContainText('Nu niet beschikbaar')
		await expect(first).not.toContainText('Nog niet gemeten')
	})
})
