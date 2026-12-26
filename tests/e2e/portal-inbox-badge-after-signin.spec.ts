/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for portal-notifications-and-preferences, requirement "The inbox
 * badge counts the unread messages the inbox shows (REQ-NAP-011)": notices
 * written after sign-in are counted once the inbox has loaded its rows.
 */

import { expect, test } from '@playwright/test'
import {
	accountLink,
	devLogin,
	menuBadgeCount,
	seedSiteSession,
	siteAddress,
} from './portal-nav.ts'

const ORGANISATION = 'dev-org'
const OR_OBJECTS_BASE = '/apps/openregister/api/objects'

test.describe('portal-notifications-and-preferences: inbox badge', () => {
	// @e2e portal-notifications-and-preferences::notices-written-after-sign-in
	test('notices written after sign-in are counted by the badge', async ({
		page,
		request,
	}) => {
		const subjectRef = `e2e-inbox-badge-${Date.now()}`
		const admin = Buffer.from('admin:admin').toString('base64')
		const seed = async (n: number) => {
			const res = await request.post(
				`${OR_OBJECTS_BASE}/portaliq/portalMessage`,
				{
					headers: {
						Authorization: `Basic ${admin}`,
						'OCS-APIRequest': 'true',
					},
					data: {
						subjectRef,
						organisation: ORGANISATION,
						subject: `Bericht ${n}`,
						body: `Tekst ${n}`,
						read: false,
						receivedAt: `2026-07-23T10:${String(10 + n).padStart(2, '0')}:00Z`,
					},
				},
			)
			expect(res.ok(), `seeding notice ${n}`).toBeTruthy()
		}

		// Two unread messages exist when the resident signs in.
		await seed(1)
		await seed(2)
		await seedSiteSession(
			page,
			await devLogin(request, subjectRef, 'client', ORGANISATION),
		)
		await page.goto(siteAddress())
		const inboxNav = accountLink(page, 'inbox')
		await expect(menuBadgeCount(inboxNav)).toHaveText('2')

		// A background job writes six more while the page is open.
		for (const n of [3, 4, 5, 6, 7, 8]) {
			await seed(n)
		}

		// Opening the inbox loads the rows; the badge counts what it shows.
		await inboxNav.click()
		await expect(page.locator('.pq-inbox-row')).toHaveCount(8)
		await expect(menuBadgeCount(inboxNav)).toHaveText('8')
	})
})
