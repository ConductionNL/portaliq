/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The full-bleed sign-in of mijn-conduction (board conduction/PtSignIn on
 * the layout of conduction/SignInAnimated, change sign-in-full-bleed): the
 * panel's ground fills the page with the light logo top left and the form
 * card on it, and the block on how to get an account stands under the form.
 * mijn-commonground keeps its half panel and carries its own account help.
 *
 * Everything is real: the example sites (`occ portaliq:example-site:install
 * mijn-conduction` / `mijn-commonground`, tests/e2e/ci-seed.sh). Skips when a
 * site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test sign-in-full-bleed
 *
 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-split-sign-in-may-fill-the-page-with-its-panel
 * @spec openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#requirement-the-sign-in-may-say-how-to-get-an-account
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 900 },
	locale: 'nl-NL',
})

/**
 * Opens a portal's sign-in as a visitor without a session; skips when the
 * example site is not on the instance.
 *
 * @param page the test's page
 * @param slug the portal's slug
 */
async function openSignIn(page: Page, slug: string): Promise<void> {
	const site = `/index.php/apps/portaliq/site?portal=${slug}`
	const answer = await page.request.get(site)
	test.skip(!answer.ok(), `The ${slug} example site is not installed.`)
	await page.goto(`${site}&route=${encodeURIComponent('/mijn')}`)
	await expect(page.getByTestId('site-signin-page')).toBeVisible()
}

test.describe('the full-bleed sign-in', () => {
	test('mijn-conduction fills the page with its panel and logo', async ({
		page,
	}) => {
		// @e2e openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#mijn-conduction-signed-out
		await openSignIn(page, 'mijn-conduction')

		const signIn = page.getByTestId('site-signin-page')
		await expect(signIn).toHaveClass(/pq-signin--full-bleed/)
		await expect(page.getByTestId('site-signin-lockup')).toBeVisible()
		// The ground of the whole sign-in is the panel's, not the light page ground.
		const box = await signIn.boundingBox()
		expect(box?.width).toBeGreaterThanOrEqual(1400)
	})

	test('mijn-conduction says how to get an account', async ({ page }) => {
		// @e2e openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#nog-geen-account
		await openSignIn(page, 'mijn-conduction')

		const help = page.getByTestId('site-signin-account-help')
		await expect(help).toContainText('Nog geen account?')
		await expect(
			page.getByTestId('site-signin-account-help-link'),
		).toHaveAttribute('href', 'https://www.conduction.nl/contact/')
	})

	test('mijn-commonground keeps its half panel', async ({ page }) => {
		// @e2e openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#an-unknown-layout
		await openSignIn(page, 'mijn-commonground')

		await expect(page.getByTestId('site-signin-page')).not.toHaveClass(
			/pq-signin--full-bleed/,
		)
		await expect(page.getByTestId('site-signin-account-help')).toBeVisible()
	})

	test('mijn-commonground shows its light logo on the panel', async ({ page }) => {
		// @e2e openspec/changes/sign-in-full-bleed/specs/portaliq-cms/spec.md#mijn-commonground-shows-its-light-logo
		await openSignIn(page, 'mijn-commonground')

		const logo = page.getByTestId('site-signin-panel-logo')
		await expect(logo).toBeVisible()
		await expect(logo).toHaveAttribute('aria-label', 'Common Ground')
	})

	test('mijn-commonground keeps its footer-column legal links on the sign-in', async ({
		page,
	}) => {
		// @e2e openspec/changes/closed-portal/specs/portal-scoping-and-auth/spec.md#legal-links-that-live-in-a-footer-column-reach-the-sign-in-row
		await openSignIn(page, 'mijn-commonground')

		const legal = page.getByTestId('site-signin-foot-legal')
		await expect(legal.filter({ hasText: 'Toegankelijkheid' })).toHaveCount(1)
		await expect(legal.filter({ hasText: 'Privacy' })).toHaveCount(1)
	})

	test('a legal link to another site keeps its address on the sign-in', async ({ page }) => {
		// @e2e openspec/changes/signin-legal-links-keep-external/specs/site-navigation/spec.md#the-full-page-sign-ins-legal-links
		await openSignIn(page, 'mijn-commonground')

		const legal = page.getByTestId('site-signin-foot-legal')
		await expect(legal.filter({ hasText: 'Privacy' })).toHaveAttribute(
			'href',
			'https://www.conduction.nl/privacy/',
		)
		await expect(legal.filter({ hasText: 'Toegankelijkheid' })).toHaveAttribute(
			'href',
			/route=%2Ftoegankelijkheid/,
		)
	})
})
