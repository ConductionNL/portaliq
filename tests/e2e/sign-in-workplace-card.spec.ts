/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The full-bleed sign-in of mijn-conduction keeps its card as plain as the
 * workplace login: eyebrow, title, one line, the fields and the button. The
 * explaining text and "Nog geen account?" stand in the left column
 * (change sign-in-workplace-card). mijn-commonground keeps its half panel and
 * holds the same text there (change sign-in-panel-holds-help).
 *
 * Everything is real: the example sites (`occ portaliq:example-site:install
 * mijn-conduction` / `mijn-commonground`, tests/e2e/ci-seed.sh). Skips when a
 * site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test sign-in-workplace-card
 *
 * @spec openspec/changes/sign-in-workplace-card/specs/portaliq-cms/spec.md#requirement-a-full-bleed-sign-in-keeps-its-card-as-plain-as-the-workplace-login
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

test.describe('the workplace-plain sign-in card', () => {
	test('mijn-conduction keeps only the form in its card', async ({ page }) => {
		// @e2e openspec/changes/sign-in-workplace-card/specs/portaliq-cms/spec.md#mijn-conduction-signed-out
		await openSignIn(page, 'mijn-conduction')

		const card = page.locator('.pq-signin__main')
		await expect(card).toContainText('Log in op Mijn Conduction')
		await expect(card).toContainText('Voor klanten van Conduction.')
		await expect(card).not.toContainText('Met je e-mailadres')
		await expect(card).not.toContainText('Nog geen account?')
		await expect(page.getByTestId('site-signin-lost-password')).toHaveText(
			'Wachtwoord vergeten?',
		)
		await expect(
			page
				.getByTestId('site-signin-panel')
				.getByTestId('site-signin-account-help'),
		).toContainText('Nog geen account?')
	})

	test('mijn-commonground keeps only the form in its card', async ({ page }) => {
		// @e2e openspec/changes/sign-in-panel-holds-help/specs/portaliq-cms/spec.md#mijn-commonground-signed-out
		await openSignIn(page, 'mijn-commonground')

		const card = page.locator('.pq-signin__main')
		await expect(card).toContainText('Inloggen op Mijn commonground.nu')
		await expect(card).not.toContainText('Met je e-mailadres')
		await expect(card).not.toContainText('Nog geen account?')
		const panel = page.getByTestId('site-signin-panel')
		await expect(panel.getByTestId('site-signin-route-help')).toContainText(
			'Met je e-mailadres',
		)
		await expect(panel.getByTestId('site-signin-account-help')).toContainText(
			'Nog geen account?',
		)
		const box = await card.boundingBox()
		const button = await card
			.getByRole('button', { name: 'Inloggen' })
			.boundingBox()
		expect(
			box && button && box.y + box.height - (button.y + button.height),
		).toBeLessThan(48)
	})
})
