/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for portal-notifications-and-preferences REQ-NAP-009, "Another
 * resident's notice never appears": a notice written for one resident is in
 * their inbox and in nobody else's.
 */

import { expect, test } from '@playwright/test'
import {
	accountLink,
	devLogin,
	seedSiteSession,
	siteAddress,
} from './portal-nav.ts'

const ORGANISATION = 'dev-org'
const OR_OBJECTS_BASE = '/apps/openregister/api/objects'

test.describe('portal-notifications-and-preferences: own notices only', () => {
	// @e2e portal-notifications-and-preferences::another-residents-notice-never-appears
	test("a notice for one resident is not in another resident's inbox", async ({
		browser,
		request,
	}) => {
		const stamp = Date.now()
		const owner = `e2e-inbox-owner-${stamp}`
		const other = `e2e-inbox-other-${stamp}`
		const admin = Buffer.from('admin:admin').toString('base64')
		const seed = async (subjectRef: string, subject: string) => {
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
						subject,
						body: `Tekst van ${subject}`,
						read: false,
						receivedAt: '2026-07-23T10:00:00Z',
					},
				},
			)
			expect(res.ok(), `seeding ${subject}`).toBeTruthy()
		}
		await seed(owner, 'Alleen voor de eigenaar')
		await seed(other, 'Voor de andere inwoner')

		const openInbox = async (subjectRef: string) => {
			const context = await browser.newContext()
			const page = await context.newPage()
			await seedSiteSession(
				page,
				await devLogin(request, subjectRef, 'client', ORGANISATION),
			)
			await page.goto(siteAddress())
			await accountLink(page, 'inbox').click()
			return { context, page }
		}

		const mine = await openInbox(owner)
		await expect(mine.page.locator('.pq-inbox-row')).toHaveCount(1)
		await expect(mine.page.locator('.pq-inbox-row')).toContainText(
			'Alleen voor de eigenaar',
		)
		await mine.context.close()

		const theirs = await openInbox(other)
		const rows = theirs.page.locator('.pq-inbox-row')
		await expect(rows).toHaveCount(1)
		await expect(rows.first()).toContainText('Voor de andere inwoner')
		await expect(theirs.page.locator('body')).not.toContainText(
			'Alleen voor de eigenaar',
		)
		await theirs.context.close()
	})
})
