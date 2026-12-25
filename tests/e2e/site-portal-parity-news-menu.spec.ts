/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-portal-parity, the News entry (REQ-SRP-033): the resident menu offers
 * News only when the feed holds an item.
 *
 * What is real: the seeded portal and a dev-login session.
 *
 * What is routed: the guardian's news feed (`/api/news/feed`), empty in one
 * test and holding one item in the other.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-portal-parity-news-menu
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-guardian-must-read-school-news-req-srp-033
 */

import type { Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { accountLink, devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({ storageState: { cookies: [], origins: [] } })

const FEED = /\/api\/news\/feed(\?.*)?$/

test.describe('site-portal-parity: the News entry', () => {
	test('an empty news feed leaves News out of the menu', async ({
		page,
		request,
	}) => {
		// @e2e site-portal-parity::no-news
		const token = await devLogin(
			request,
			`e2e-no-news-${Date.now()}`,
			'client',
			'dev-org',
		)
		await seedSiteSession(page, token)
		await page.route(FEED, (route: Route) => route.fulfill({ json: [] }))

		await page.goto(siteAddress())

		await expect(page.getByTestId('site-resident-menu')).toBeVisible()
		await expect(accountLink(page, 'inbox')).toBeVisible()
		await expect(accountLink(page, 'news')).toHaveCount(0)
	})

	test('a feed with one item brings the News entry', async ({ page, request }) => {
		// @e2e site-portal-parity::no-news
		const token = await devLogin(
			request,
			`e2e-with-news-${Date.now()}`,
			'client',
			'dev-org',
		)
		await seedSiteSession(page, token)
		await page.route(FEED, (route: Route) =>
			route.fulfill({
				json: [
					{
						id: 'news-1',
						title: 'Schoolreisje',
						body: 'Dinsdag gaan we op reis.',
						audienceLabel: 'hele school',
						publishedAt: '2026-10-02T08:00:00Z',
					},
				],
			}),
		)

		await page.goto(siteAddress())

		await expect(accountLink(page, 'news')).toBeVisible()
	})
})
