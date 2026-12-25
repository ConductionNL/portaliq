/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-portal-parity, the ways in and out: a portal behind its sign-in shows
 * the sign-in screen to a signed-out visitor (not the error page), its DigiD
 * link draws as the theme's button, and a sign-out the broker answers with its
 * own address goes there.
 *
 * What is real: the seeded portal (tests/e2e/fixtures/seed-cms.sh), its site
 * record and theme, and the dev-login session.
 *
 * What is routed: the portal's declared ways in (`authentication.modes`, set
 * to DigiD on the real site record), the 401 `authentication_required` a
 * portal behind its sign-in answers for its content, and the broker's
 * sign-out address in the DELETE /session answer, which only a real broker
 * hands back.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-portal-parity-sign-in-and-out
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-signed-out-resident-must-see-a-sign-in-screen-req-srp-003
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-sign-out-must-end-the-session-at-the-edge-and-at-the-broker-req-srp-006
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-button-link-carries-its-stylesheet
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { devLogin, PORTAL_API, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({ storageState: { cookies: [], origins: [] } })

/** What a portal behind its sign-in answers a visitor without a session. */
const GATED = {
	error: 'authentication_required',
	modes: ['digid'],
}

/**
 * Serve the seeded portal as one behind its DigiD sign-in: the site record
 * declares DigiD as its only way in, and every other content read answers 401
 * `authentication_required`, as ContentController does for such a portal.
 *
 * @param page The page, not yet navigated.
 * @return Resolves when the routes are in place.
 */
async function behindDigid(page: Page): Promise<void> {
	await page.route(/\/api\/content\/(?!site(?:\?|$))/, (route) =>
		route.fulfill({ status: 401, json: GATED }),
	)
	await page.route(/\/api\/content\/site(?:\?|$)/, async (route) => {
		const response = await route.fetch()
		const site = await response.json()
		await route.fulfill({
			response,
			json: {
				...site,
				authentication: { ...(site.authentication || {}), modes: ['digid'] },
			},
		})
	})
}

test.describe('site-portal-parity: signing in and out', () => {
	test('a portal behind its sign-in shows the sign-in screen, not an error', async ({
		page,
	}) => {
		// @e2e site-portal-parity::an-auth-gated-portal-signed-out
		await behindDigid(page)
		await page.goto(siteAddress('/'))

		const screen = page.getByTestId('site-account-signin')
		await expect(screen).toBeVisible()
		const digid = screen.getByRole('link', { name: /DigiD/ })
		await expect(digid).toBeVisible()
		await expect(digid).toHaveText(
			/(Inloggen|Log in) met DigiD|Log in with DigiD/,
		)
		await expect(
			page.getByText(/Er ging iets mis|Something went wrong/),
		).toHaveCount(0)
	})

	test('the DigiD link on the themed welcome page draws as the theme button', async ({
		page,
	}) => {
		// @e2e site-portal-parity::the-sign-in-link-on-a-themed-welcome-page
		await behindDigid(page)
		await page.goto(siteAddress('/'))

		const digid = page
			.getByTestId('site-account-signin')
			.getByRole('link', { name: /DigiD/ })
		await expect(digid).toBeVisible()
		await expect(digid).toHaveClass(/utrecht-button-link/)
		// Drawn by @utrecht/button-link-css: a flex box without the underline,
		// in the theme's colour, never the browser's own link blue.
		const drawn = await digid.evaluate((el) => {
			const style = getComputedStyle(el)
			return {
				colour: style.color,
				display: style.display,
				line: style.textDecorationLine,
			}
		})
		expect(drawn.colour).not.toBe('rgb(0, 0, 238)')
		expect(drawn.display).toBe('inline-flex')
		expect(drawn.line).toBe('none')
	})

	test('a sign-out the broker answers with its own address goes there', async ({
		page,
		request,
	}) => {
		// @e2e site-portal-parity::a-broker-sign-out-address-is-followed
		const token = await devLogin(
			request,
			'e2e-broker-signout',
			'client',
			'dev-org',
		)
		await seedSiteSession(page, token)

		const broker = new URL('/e2e-broker/logout?from=site', resolveBaseURL())
		let revokedWith = ''
		await page.route(`**${PORTAL_API}/session`, async (route) => {
			if (route.request().method() !== 'DELETE') {
				return route.fallback()
			}
			revokedWith = route.request().headers().authorization || ''
			const response = await route.fetch()
			const answer = await response.json().catch(() => ({}))
			await route.fulfill({
				response,
				json: { ...answer, logoutUrl: broker.toString() },
			})
		})
		await page.route('**/e2e-broker/logout**', (route) =>
			route.fulfill({
				status: 200,
				contentType: 'text/html',
				body: '<p>broker signed out</p>',
			}),
		)

		await page.goto(siteAddress())
		await page.getByTestId('site-signout').click()

		await page.waitForURL('**/e2e-broker/logout?from=site')
		await expect(page.getByText('broker signed out')).toBeVisible()
		expect(revokedWith).toBe(`Bearer ${token}`)
	})
})
