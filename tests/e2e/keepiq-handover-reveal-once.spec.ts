/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * keepiq portal-handover, the client's one-time reveal on Toegangsgegevens:
 * the scenario "Fatima shows the API key once" of ConductionNL/keepiq#2456,
 * in the browser.
 *
 * WHAT IS REAL. The dev sign-in, the site, the account menu, the collection
 * page a contributed `source` collection renders, the row action dialog and
 * the shared reveal block (SensitiveReveal.vue) with its copy buttons and its
 * countdown.
 *
 * WHAT IS ROUTED, AND WHY. keepiq is not on the test instance, so its
 * contribution (`/portal/api/contributions`), the list it answers through its
 * `listCredentialHandovers` action and the reveal it answers through
 * `revealCredential` are answered by the stub, in the shapes keepiq's
 * PortalContributionProvider and PortalHandoverController send. The reveal
 * answers once; a second press would get the 404 keepiq answers for an item
 * that is no longer `sent`. The clock is fixed on 12 December 2026, 09:48:12.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test keepiq-handover-reveal-once
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { accountLink, devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const ITEM_ID = 'item-api-openregister'
const KEY = 'or_live_7f3c9a2e5d1b4f60a8c2'
const BASE_URL = 'https://zuiddrecht.conduction.cloud/apps/openregister/api'

/** keepiq's contribution, as PortalContributionProvider declares it for a client. */
const CONTRIBUTION = {
	app: 'keepiq',
	label: 'Keepiq',
	collections: [
		{
			id: 'credentialHandovers',
			label: 'Toegangsgegevens',
			source: { app: 'keepiq', action: 'listCredentialHandovers' },
			fields: ['label', 'type', 'status', 'expiresAt'],
			columns: [
				{ field: 'label', label: 'Naam' },
				{ field: 'status', label: 'Status' },
			],
			rowActions: ['revealCredential'],
		},
	],
	actions: [
		{
			id: 'listCredentialHandovers',
			type: 'endpoint-forward',
			endpoint: '/apps/keepiq/api/portal/handovers',
			method: 'POST',
			fields: ['environmentRef'],
			minTrust: 'low',
			sensitive: false,
		},
		{
			id: 'revealCredential',
			type: 'endpoint-forward',
			label: 'Tonen',
			endpoint: '/apps/keepiq/api/portal/handovers/reveal',
			method: 'POST',
			fields: ['itemId'],
			rowField: 'itemId',
			minTrust: 'substantial',
			sensitive: true,
			hideAfterSeconds: 60,
			confirmText:
				'Lees eerst de notitie van Noor. Je ziet de sleutel één keer.',
		},
	],
	pages: [
		{
			id: 'credentialHandovers',
			label: 'Toegangsgegevens',
			blocks: [{ type: 'collection', collection: 'credentialHandovers' }],
		},
	],
}

/** The item Noor sent on 12 December, waiting for Fatima. */
const ROW = {
	id: ITEM_ID,
	itemId: ITEM_ID,
	label: 'API-sleutel OpenRegister',
	type: 'api_key',
	status: 'sent',
	expiresAt: '2026-12-19T09:12:00+00:00',
	canReveal: true,
}

/**
 * Sign Fatima in, answer keepiq's reads and open Toegangsgegevens.
 *
 * @param page The page.
 * @param request The request fixture.
 * @return The item ids the portal asked keepiq to reveal, one per request.
 */
async function openHandovers(
	page: Page,
	request: APIRequestContext,
): Promise<string[]> {
	await page.clock.install({ time: new Date('2026-12-12T09:48:12Z') })
	const token = await devLogin(
		request,
		`subject-fatima-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({ json: { contributions: [CONTRIBUTION] } }),
	)
	await page.route(
		'**/portal/api/actions/keepiq/listCredentialHandovers',
		(route: Route) => route.fulfill({ json: { items: [ROW] } }),
	)
	const reveals: string[] = []
	await page.route(
		'**/portal/api/actions/keepiq/revealCredential',
		(route: Route) => {
			reveals.push(String(route.request().postDataJSON()?.itemId ?? ''))
			if (reveals.length > 1) {
				return route.fulfill({ status: 404, json: { message: 'Not found' } })
			}
			return route.fulfill({
				json: {
					fields: [
						{ label: 'API-sleutel', value: KEY },
						{ label: 'Basis-URL', value: BASE_URL },
					],
					shownAt: '2026-12-12T09:48:12+00:00',
					hideAfterSeconds: 60,
				},
			})
		},
	)
	await page.goto(siteAddress())
	await accountLink(page, 'keepiq/credentialHandovers').first().click()
	await expect(page.getByText('API-sleutel OpenRegister')).toBeVisible()
	return reveals
}

test.describe('keepiq portal handover: the one-time reveal', () => {
	// @e2e portal-handover::fatima-shows-the-api-key-once
	test('Fatima shows the API key once', async ({ page, request }) => {
		const reveals = await openHandovers(page, request)

		await page.getByTestId('collection-table-action').first().click()
		const dialog = page.getByTestId('rowaction-confirm')
		await expect(dialog.getByTestId('rowaction-confirm-text')).toContainText(
			'notitie van Noor',
		)
		await dialog.getByTestId('rowaction-continue').click()

		const reveal = dialog.getByTestId('sensitive-reveal')
		const values = reveal.getByTestId('sensitive-reveal-value')
		await expect(values).toHaveText([KEY, BASE_URL])
		// Each value has its own copy button, and the values stand in a monospace face.
		await expect(reveal.locator('.pq-reveal__value button')).toHaveCount(2)
		const face = await values
			.first()
			.evaluate((el) => getComputedStyle(el).fontFamily)
		expect(face).toMatch(/mono/i)
		// The countdown starts from a minute.
		await expect(reveal.getByRole('status')).toContainText('1:00')
		// The portal asked once, for this item only.
		expect(reveals).toEqual([ITEM_ID])

		// After the minute the values are gone and are not shown again here.
		// runFor fires every tick of the one-second countdown; fastForward would fire it once.
		await page.clock.runFor(61_000)
		await expect(reveal.getByTestId('sensitive-reveal-hidden')).toBeVisible()
		await expect(values).toHaveCount(0)
		await expect(page.getByText(KEY)).toHaveCount(0)
	})
})
