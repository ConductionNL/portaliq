/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-resident-menu: where the resident menu shows and where it does not.
 * Signed out, `/mijn` offers the ways to sign in and no menu (REQ-SRM-002);
 * signed in, the account pill in the header leads from a public page to the
 * own area with the menu (REQ-SRM-003), and on a 390 px screen the menu folds
 * behind one button that says what it opens, without sideways scrolling
 * (REQ-SRM-004).
 *
 * Signs in through the debug-gated dev-login (see tests/e2e/ci-seed.sh), as
 * the other Mijn omgeving specs do.
 *
 * @spec openspec/specs/site-resident-menu/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

// The organisation the admin works in (ci-seed.sh 5b) and the audience the
// seeded Mijn omgeving pages are for, as in site-mijn-action-rows.spec.ts.
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

test.use({
	storageState: { cookies: [], origins: [] },
	serviceWorkers: 'block',
})

/**
 * Sign a fresh resident in on the site before it boots.
 *
 * @param request The request fixture.
 * @param page The page, not yet navigated.
 * @return Nothing.
 */
async function signIn(request: APIRequestContext, page: Page): Promise<void> {
	const token = await devLogin(
		request,
		`e2e-menu-${Date.now()}`,
		AUDIENCE,
		ORGANISATION,
	)
	await seedSiteSession(page, token)
}

test.describe('site-resident-menu signed in and out', () => {
	// @e2e site-resident-menu::a-visitor-who-is-not-signed-in
	test('a visitor on /mijn sees the ways to sign in and no resident menu', async ({
		page,
	}) => {
		await page.goto(siteAddress())

		await expect(page.getByTestId('site-account-signin')).toBeVisible()
		await expect(page.getByTestId('site-resident-menu')).toHaveCount(0)
	})

	// @e2e site-resident-menu::the-resident-goes-to-their-own-area
	test('the account pill opens the own area with the resident menu', async ({
		page,
		request,
	}) => {
		await signIn(request, page)
		await page.goto(siteAddress('/'))
		await expect(page.getByTestId('site-resident-menu')).toHaveCount(0)

		await page.getByTestId('site-own-area').first().click()

		await expect(page).toHaveURL(/route=%2Fmijn/)
		await expect(page.getByTestId('site-resident-menu')).toBeVisible()
	})

	// @e2e site-resident-menu::a-resident-on-a-phone
	test('on a phone the menu folds behind one button and nothing scrolls sideways', async ({
		page,
		request,
	}) => {
		await page.setViewportSize({ width: 390, height: 844 })
		await signIn(request, page)
		await page.goto(siteAddress())

		const menu = page.getByTestId('site-resident-menu')
		const toggle = menu.getByTestId('site-resident-menu-toggle')
		const groups = menu.getByTestId('site-resident-menu-groups')
		await expect(toggle).toBeVisible()
		await expect(toggle).toHaveAttribute('aria-expanded', 'false')
		const controls = await toggle.getAttribute('aria-controls')
		expect(controls).toBeTruthy()
		await expect(groups).toHaveAttribute('id', controls as string)
		await expect(groups).toBeHidden()

		const sideways = await page.evaluate(
			() =>
				document.documentElement.scrollWidth
				- document.documentElement.clientWidth,
		)
		expect(sideways).toBeLessThanOrEqual(0)

		await toggle.click()
		await expect(toggle).toHaveAttribute('aria-expanded', 'true')
		await expect(groups).toBeVisible()
	})
})
