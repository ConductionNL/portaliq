/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for portal-notifications-and-preferences, requirement "The inbox
 * shows other site addresses as named links (REQ-NAP-013)": an address into
 * the site shows as a named link, an address elsewhere stays plain text.
 *
 * Seeds portaliq `portalMessage` rows for a throw-away subject through
 * OpenRegister's object API and signs in with the dev-login endpoint, as
 * portal-inbox.spec.ts does.
 */

import { expect, test } from '@playwright/test'
import {
	accountLink,
	devLogin,
	oneOf,
	seedSiteSession,
	siteAddress,
	someOf,
} from './portal-nav.ts'

const ORGANISATION = 'dev-org'
const OR_OBJECTS_BASE = '/apps/openregister/api/objects'

test.describe('portal-notifications-and-preferences: named links in notices', () => {
	// @e2e portal-notifications-and-preferences::a-published-decision
	// @e2e portal-notifications-and-preferences::an-address-outside-this-site
	test('a site address becomes a named link, another origin stays text', async ({
		page,
		request,
		baseURL,
	}) => {
		const subjectRef = `e2e-inbox-links-${Date.now()}`
		const admin = Buffer.from('admin:admin').toString('base64')
		const seed = async (subject: string, body: string, receivedAt: string) => {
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
						body,
						read: false,
						receivedAt,
					},
				},
			)
			expect(res.ok(), `seeding ${subject}`).toBeTruthy()
		}
		const siteAddressOfDecision = `${baseURL}/apps/portaliq/site?route=/publicatie/abc-123`
		const elsewhere = 'https://example.org/besluit/42'
		await seed(
			'Besluit gepubliceerd',
			`Wij hebben het besluit gepubliceerd. Lees het besluit hier: ${siteAddressOfDecision}`,
			'2026-07-23T11:00:00Z',
		)
		await seed(
			'Extern bericht',
			`Meer informatie staat op ${elsewhere}`,
			'2026-07-23T10:00:00Z',
		)

		await seedSiteSession(
			page,
			await devLogin(request, subjectRef, 'client', ORGANISATION),
		)
		await page.goto(siteAddress())
		await accountLink(page, 'inbox').click()

		const rows = page.locator('.pq-inbox-row')
		await expect(rows).toHaveCount(2)

		// The decision: a link named for the publication, no raw address.
		const decision = rows.filter({ hasText: 'Besluit gepubliceerd' })
		await expect(
			decision.getByRole('link', {
				name: oneOf('Bekijk de publicatie', 'View the publication'),
			}),
		).toBeVisible()
		await expect(decision.locator('.pq-inbox-row__body')).not.toContainText(
			someOf('/publicatie/abc-123', 'Lees het besluit hier'),
		)

		// Another origin: the address stays text and is not turned into a link.
		const external = rows.filter({ hasText: 'Extern bericht' })
		await expect(external.locator('.pq-inbox-row__body')).toContainText(
			elsewhere,
		)
		await expect(
			external.locator('.pq-inbox-row__body').getByRole('link'),
		).toHaveCount(0)
	})
})
