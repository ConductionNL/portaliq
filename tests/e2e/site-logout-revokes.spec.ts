/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * supplier-portal, "Logout revokes the session server-side": a resident who is
 * signed in on the site presses the sign-out control, the site drops its
 * bearer, and the SAME bearer is refused by the portal afterwards, long before
 * its natural expiry.
 *
 * WHAT IS REAL: dev-login mints the bearer, the site boots signed in from it,
 * the click goes through the site's own sign-out control and
 * `DELETE /portal/api/session`, and the follow-up `GET /portal/api/session`
 * with the old bearer is the portal's own answer. Nothing is stubbed.
 *
 * @spec openspec/specs/supplier-portal/spec.md
 */

import { expect, test } from '@playwright/test'
import {
	devLogin,
	oneOf,
	PORTAL_API,
	readSiteSession,
	seedSiteSession,
	siteAddress,
} from './portal-nav.ts'

test.use({ storageState: { cookies: [], origins: [] } })

test.describe('site-logout-revokes', () => {
	// Scenario: Logout revokes the session server-side
	// @e2e supplier-portal::logout-revokes-the-session-server-side
	test('signing out drops the site session and the old bearer is refused', async ({
		page,
		request,
	}) => {
		const subjectRef = `e2e-logout-${Date.now()}`
		const token = await devLogin(request, subjectRef, 'supplier', 'e2e-org')
		const bearer = { Authorization: `Bearer ${token}` }

		const before = await request.get(`${PORTAL_API}/session`, {
			headers: bearer,
		})
		expect(before.status()).toBe(200)

		await seedSiteSession(page, token)
		await page.goto(siteAddress())
		expect(await readSiteSession(page)).toBe(token)

		await page
			.getByRole('button', { name: oneOf('Uitloggen', 'Sign out', 'Log out') })
			.or(
				page.getByRole('link', {
					name: oneOf('Uitloggen', 'Sign out', 'Log out'),
				}),
			)
			.first()
			.click()

		await expect.poll(() => readSiteSession(page)).toBeNull()

		const after = await request.get(`${PORTAL_API}/session`, { headers: bearer })
		expect(after.status()).toBe(401)
	})
})
