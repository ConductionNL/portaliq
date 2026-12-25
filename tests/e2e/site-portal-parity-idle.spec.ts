/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-portal-parity, the idle window (REQ-SRP-005): a signed-in resident who
 * does nothing past the window is signed out, and the sign-in screen says why.
 *
 * What is real: the seeded portal and a dev-login session.
 *
 * What is routed: the session answer's times. The server's idle window is
 * minutes long; the answer is rewritten so it ends a few seconds from now.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-portal-parity-idle
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-the-idle-window-must-warn-refresh-and-sign-out-req-srp-005
 */

import { expect, test } from '@playwright/test'
import {
	devLogin,
	PORTAL_API,
	readSiteSession,
	seedSiteSession,
	siteAddress,
	someOf,
} from './portal-nav.ts'

test.use({ storageState: { cookies: [], origins: [] } })

test.describe('site-portal-parity: the idle window', () => {
	test('a resident who does nothing past the window is signed out and told why', async ({
		page,
		request,
	}) => {
		// @e2e site-portal-parity::signed-out-for-inactivity
		const token = await devLogin(request, 'e2e-idle-out', 'client', 'dev-org')
		await seedSiteSession(page, token)

		await page.route(`**${PORTAL_API}/session`, async (route) => {
			if (route.request().method() !== 'GET') {
				return route.fallback()
			}
			const response = await route.fetch()
			const answer = await response.json()
			const now = Math.floor(Date.now() / 1000)
			await route.fulfill({
				response,
				json: {
					...answer,
					expiresAt: now + 12,
					hardExpiresAt: now + 3600,
					idleTimeout: 12,
				},
			})
		})

		await page.goto(siteAddress())

		// Signed in until the window ends...
		await expect(page.getByTestId('site-signout')).toBeVisible()
		// ...then the sign-in screen, with the reason.
		const why = page.getByTestId('site-idle-signed-out')
		await expect(why).toBeVisible({ timeout: 20_000 })
		await expect(why).toHaveText(
			someOf(
				'You were signed out because you were inactive.',
				'U bent uitgelogd omdat u een tijd niets deed.',
			),
		)
		await expect(page.getByTestId('site-signout')).toHaveCount(0)
		expect(await readSiteSession(page)).toBeFalsy()
	})
})
