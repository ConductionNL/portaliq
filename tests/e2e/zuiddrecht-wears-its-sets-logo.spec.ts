/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A portal without a logo of its own wears its set's logo files
 * (portaliq-cms): zuiddrecht shows `zuiddrecht.svg` in the header and
 * `zuiddrecht-dark.svg` in the footer, and its head carries no portal logo
 * style. Mijn KVK, which names its own logo, is the counter-case: its head
 * does carry that style, so the check can fail.
 *
 * Real example sites: `occ portaliq:example-site:install zuiddrecht` and
 * `mijn-kvk` (tests/e2e/ci-seed.sh), the theme app with the zuiddrecht set.
 * Skips when a site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test zuiddrecht-wears-its-sets-logo
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-shows-its-sets-logo-or-none-never-another-organisations-req-nfl-001
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-header-draws-the-portals-own-logo-req-pcms-logo-001
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
})

/**
 * Opens a portal's start page; skips when its example site is not installed.
 *
 * @param page the test's page
 * @param portal the portal's slug
 * @param marker text the installed site's page carries
 */
async function openPortal(
	page: Page,
	portal: string,
	marker: string,
): Promise<void> {
	const site = `/index.php/apps/portaliq/site?portal=${portal}`
	const answer = await page.request.get(site)
	test.skip(
		!(await answer.text()).includes(marker),
		`The ${portal} example site is not installed.`,
	)
	await page.goto(site)
	await expect(page.getByTestId('site-header')).toBeVisible()
}

/**
 * The text of the head's inline style that sets the portal's own logo, or ''.
 *
 * @param page the test's page
 */
function portalLogoStyle(page: Page): Promise<string> {
	return page.evaluate(() =>
		[...document.head.querySelectorAll('style')]
			.map((style) => style.textContent || '')
			.filter((text) =>
				text.includes('--conduction-logo-header-background-image:url('),
			)
			.join('\n'),
	)
}

test("zuiddrecht shows its set's logo in the header and its dark logo in the footer", async ({
	page,
}) => {
	// @e2e portaliq-cms::a-set-with-its-own-logo-file
	// @e2e portaliq-cms::a-portal-without-a-logo-is-unchanged
	await openPortal(page, 'zuiddrecht', 'Zuiddrecht')

	const header = page
		.getByTestId('site-header')
		.locator('.con-logo-container')
		.first()
	await expect(header).toBeVisible()
	expect(
		await header.evaluate(
			(element) => getComputedStyle(element).backgroundImage,
		),
	).toMatch(/\/img\/logos\/zuiddrecht\.svg"?\)$/)

	const footer = page
		.getByTestId('site-footer')
		.locator('.con-logo-container.footer')
	await expect(footer).toBeVisible()
	expect(
		await footer.evaluate(
			(element) => getComputedStyle(element).backgroundImage,
		),
	).toMatch(/\/img\/logos\/zuiddrecht-dark\.svg"?\)$/)

	// No logo of its own, so the head carries no portal logo style.
	expect(await portalLogoStyle(page)).toBe('')
})

test('a portal with its own logo does carry the portal logo style', async ({
	page,
}) => {
	await openPortal(page, 'mijn-kvk', 'Mijn KVK')
	expect(await portalLogoStyle(page)).toContain('example-sites/kvk-logo.svg')
})
