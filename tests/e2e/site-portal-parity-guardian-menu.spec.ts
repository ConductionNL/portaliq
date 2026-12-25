/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-portal-parity, a guardian's menu (REQ-SRP-007): a signed-in resident
 * with an app contributing pages and one unread message sees the app's pages,
 * the Inbox with "1" and My account, and the resident lands on the overview, not the inbox
 * (the landing is the overview, not the inbox).
 *
 * What is real: the seeded portal, a dev-login session, and the unread
 * message, written to OpenRegister as the notice an app would send.
 *
 * What is routed: the contributions answer, extended with a learniq
 * contribution of two pages, because learniq is not installed here.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-portal-parity-guardian-menu
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-navigation-must-be-built-from-the-pages-contributions-declare-req-srp-007
 */

import type { Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import {
	accountLink,
	devLogin,
	menuBadgeCount,
	seedSiteSession,
	siteAddress,
} from './portal-nav.ts'

test.use({ storageState: { cookies: [], origins: [] } })

const ORGANISATION = 'dev-org'

test.describe('site-portal-parity: a guardian menu', () => {
	test('the menu lists the contributed pages, the inbox count and the account', async ({
		page,
		request,
	}) => {
		// @e2e site-portal-parity::a-guardian-s-menu
		const subjectRef = `e2e-guardian-menu-${Date.now()}`
		const seeded = await request.post(
			'/apps/openregister/api/objects/portaliq/portalMessage',
			{
				headers: {
					Authorization: `Basic ${Buffer.from('admin:admin').toString('base64')}`,
					'OCS-APIRequest': 'true',
				},
				data: {
					subjectRef,
					organisation: ORGANISATION,
					subject: 'Uitnodiging ouderavond',
					body: 'Donderdag om acht uur.',
					read: false,
					receivedAt: '2026-10-02T08:00:00Z',
				},
			},
		)
		expect(seeded.ok(), 'seeding the unread message').toBeTruthy()

		await seedSiteSession(
			page,
			await devLogin(request, subjectRef, 'client', ORGANISATION),
		)
		await page.route('**/portal/api/contributions', async (route: Route) => {
			const response = await route.fetch()
			const answer = await response.json()
			await route.fulfill({
				response,
				json: {
					...answer,
					contributions: [
						{
							app: 'learniq',
							collections: [],
							actions: [],
							pages: [
								{ id: 'overzicht', label: 'Overzicht', blocks: [] },
								{ id: 'rooster', label: 'Rooster', blocks: [] },
							],
						},
						...(answer.contributions || []),
					],
				},
			})
		})

		await page.goto(siteAddress('/mijn'))

		const menu = page.getByTestId('site-resident-menu')
		await expect(menu).toBeVisible()
		await expect(accountLink(page, 'learniq/overzicht')).toBeVisible()
		await expect(accountLink(page, 'learniq/rooster')).toBeVisible()
		await expect(menuBadgeCount(accountLink(page, 'inbox'))).toHaveText('1')
		await expect(accountLink(page, 'account')).toBeVisible()

		// The resident lands on the overview, never on the inbox.
		await expect(accountLink(page, 'inbox')).not.toHaveAttribute(
			'aria-current',
			'page',
		)
		await expect(page.locator('.pq-inbox-row')).toHaveCount(0)
	})
})
