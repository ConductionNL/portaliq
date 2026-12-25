/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A news block on an account page shows rows, not bodies
 * (portal-contribution-contract): on the guardian overview each news item
 * reads as one row with who it is for, its date in the page language and its
 * title, which opens the news screen; no part of the item's body shows.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution page
 * and its news block.
 *
 * What is routed, because learniq is not on the test instance: learniq's
 * contribution (`/portal/api/contributions`) and the guardian's news feed
 * (`/api/news/feed`).
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-news-block-rows
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

const TITLE = 'De Kinderboekenweek is begonnen'
const BODY =
	'Deze week lezen alle **groepen** samen voor. Neem uw [favoriete boek](https://example.org) mee.'

test.describe('a news block on the guardian overview', () => {
	test('each item is a row of audience, date and title, without its body', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-guardian-overview
		const token = await devLogin(
			request,
			`subject-guardian-${Date.now()}`,
			'client',
			'dev-org',
		)
		await seedSiteSession(page, token)
		await page.route('**/portal/api/contributions', (route: Route) =>
			route.fulfill({
				json: {
					contributions: [
						{
							app: 'learniq',
							collections: [],
							actions: [],
							pages: [
								{
									id: 'overzicht',
									label: 'Overzicht',
									blocks: [{ type: 'news', label: 'Nieuws' }],
								},
							],
						},
					],
				},
			}),
		)
		await page.route(/\/api\/news\/feed(\?.*)?$/, (route: Route) =>
			route.fulfill({
				json: [
					{
						id: 'news-1',
						title: TITLE,
						body: BODY,
						audienceLabel: 'hele school',
						publishedAt: '2026-10-02T08:00:00Z',
					},
				],
			}),
		)
		await page.goto(
			`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/learniq/overzicht')}`,
		)

		const block = page.getByTestId('news-block')
		const rows = block.getByTestId('news-block-row')
		await expect(rows).toHaveCount(1, { timeout: 15_000 })
		const row = rows.first()
		await expect(row).toContainText('hele school')
		await expect(row).toContainText('2 oktober 2026')
		await expect(row.getByRole('button', { name: TITLE })).toBeVisible()
		for (const fragment of [
			'Deze week lezen',
			'groepen',
			'favoriete boek',
			'**',
		]) {
			await expect(block).not.toContainText(fragment)
		}
	})
})
