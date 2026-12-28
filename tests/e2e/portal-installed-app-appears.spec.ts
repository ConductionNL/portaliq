/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A newly installed app appears in the portal (portal-contribution-contract):
 * an app that ships a portal contribution provider at the conventional class
 * name, installed and enabled next to portaliq, shows its pages and actions
 * to the audiences it names, with no change in portaliq or in that app.
 * tests/e2e/portal-cross-app-contributions.spec.ts proves the aggregate over
 * the API; this spec proves the resident sees it in the site.
 *
 * Everything is real: dossiq installed and enabled on the test instance
 * (its provider is `OCA\Dossiq\Portal\PortalContributionProvider`), the
 * zuiddrecht site and the dev sign-in as a citizen. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test portal-installed-app-appears
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'

/**
 * Open a route of the signed-in area.
 *
 * @param page The page.
 * @param route The route.
 */
async function open(page: Page, route: string): Promise<void> {
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(route)}`,
	)
}

test.describe('a newly installed app appears in the portal', () => {
	test("dossiq's pages and its start form reach a signed-in citizen", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-newly-installed-app-appears-in-the-portal
		const token = await devLogin(
			request,
			`subject-installed-${Date.now()}`,
			'citizen',
			ORGANISATION,
		)
		await seedSiteSession(page, token)

		// The aggregate the site reads names dossiq, under the citizen audience.
		const answer = page.waitForResponse(
			(r) =>
				/\/portal\/api\/contributions(\?|$)/.test(r.url())
				&& r.request().method() === 'GET',
		)
		await open(page, '/mijn/dossiq/verzoeken')
		const aggregate = await (await answer).json()
		const dossiq = (aggregate.contributions ?? []).find(
			(c: { app: string }) => c.app === 'dossiq',
		)
		expect(dossiq, 'dossiq must be installed and enabled').toBeTruthy()

		// The resident menu carries a group named as dossiq names itself.
		const menu = page.getByTestId('site-resident-menu')
		await expect(menu).toContainText(dossiq.label as string)

		// Its own page renders in the site, under the label dossiq gives it.
		const label = dossiq.pages.find((p: { id: string }) => p.id === 'verzoeken')
			.label as string
		await expect(
			page.getByRole('heading', { level: 1, name: label }),
		).toBeVisible()

		// Its action's start page opens its form.
		const start = dossiq.pages.find(
			(p: { id: string }) => p.id === 'startWooVerzoekAlgemeen',
		).label as string
		await open(page, '/mijn/dossiq/startWooVerzoekAlgemeen')
		await expect(
			page.getByRole('heading', { level: 1, name: start }),
		).toBeVisible()
		await expect(page.locator('main form').first()).toBeVisible()
	})
})
