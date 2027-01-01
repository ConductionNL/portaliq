/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The support block of the signed-in area (client-support-contract
 * REQ-CSP-005): the support hours and the outage line come from the site's
 * configuration, on every signed-in page, and a site that configures neither
 * draws no block at all.
 *
 * The client signs in through the portal's dev login (debug mode, see
 * tests/e2e/ci-seed.sh). What the scenarios vary is added to the real answers
 * through page.route, in the shapes the server serves them:
 *
 * - the portal record (`/api/content/site`): `support`, the way a site
 *   declares `{hours, outage: {text, href}}`;
 * - the aggregate (`/portal/api/contributions`): two signed-in pages, so the
 *   scenarios do not depend on which other apps are installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-support-hours-from-the-site
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({ storageState: { cookies: [], origins: [] } })

const AUDIENCE = 'client'
const ORGANISATION = 'dev-org'

/** The site's support configuration, as the scenario names it. */
const SUPPORT = {
	hours: 'ma-vr 08:30-17:00',
	outage: { text: 'Storing? Bel 085 303 6840', href: 'tel:+31853036840' },
}

/**
 * Sign a client in with the site's support configuration replaced, and open /mijn.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param support The site's `support`, or null for a site that configures none.
 * @return Nothing.
 */
async function openSignedIn(
	page: Page,
	request: Parameters<typeof devLogin>[0],
	support: Record<string, unknown> | null,
): Promise<void> {
	const stamp = Date.now()
	const token = await devLogin(
		request,
		`subject-support-${stamp}`,
		AUDIENCE,
		ORGANISATION,
	)
	await seedSiteSession(page, token)

	await page.route('**/api/content/site*', async (route) => {
		const response = await route.fetch()
		const json = await response.json()
		const { support: _own, ...rest } = json
		await route.fulfill({
			response,
			json: support === null ? rest : { ...rest, support },
		})
	})
	await page.route('**/portal/api/contributions', async (route) => {
		await route.fulfill({
			status: 200,
			contentType: 'application/json',
			body: JSON.stringify({
				contributions: [
					{
						app: 'portaliq',
						collections: [],
						actions: [],
						pages: [
							{
								id: `overzicht-${stamp}`,
								label: 'Overzicht',
								icon: 'HomeOutline',
								home: true,
								blocks: [{ type: 'greeting' }],
							},
							{ id: 'details', label: 'Uw gegevens', blocks: [] },
						],
					},
				],
			}),
		})
	})

	await page.goto(siteAddress('/mijn'))
	await expect(page.getByTestId('mijn-greeting')).toBeVisible()
}

test.describe('the support block of the signed-in area', () => {
	test('the support hours come from the site', async ({ page, request }) => {
		// @e2e client-support-contract::the-support-hours-come-from-the-site
		await openSignedIn(page, request, SUPPORT)

		const block = page.getByTestId('support-block')
		await expect(block).toHaveCount(1)
		await expect(page.getByTestId('support-hours')).toContainText(SUPPORT.hours)
		const outage = page.getByTestId('support-outage').getByRole('link')
		await expect(outage).toHaveText(SUPPORT.outage.text)
		await expect(outage).toHaveAttribute('href', SUPPORT.outage.href)

		// Any page of the signed-in area, not only the overview.
		await page.goto(siteAddress('/mijn/details'))
		await expect(page.getByTestId('support-hours')).toContainText(SUPPORT.hours)
		await expect(page.getByTestId('support-outage')).toContainText(
			SUPPORT.outage.text,
		)
	})

	test('without configuration nothing is shown', async ({ page, request }) => {
		// @e2e client-support-contract::without-configuration-nothing-is-shown
		await openSignedIn(page, request, null)

		await expect(page.getByTestId('support-block')).toHaveCount(0)
		await expect(page.getByTestId('support-hours')).toHaveCount(0)
		await expect(page.getByTestId('support-outage')).toHaveCount(0)
	})
})
