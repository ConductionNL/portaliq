/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-support-contract, the month against the agreed service levels
 * (REQ-CSP-004): the scenario "The month against the targets" of
 * ConductionNL/portaliq#5104, in the browser.
 *
 * WHAT IS REAL. The site, the dev sign-in, the `serviceLevels` block, its
 * reader and its Dutch wording.
 *
 * WHAT IS ROUTED, AND WHY. pipelinq is not on the test instance, so its
 * contribution (`/portal/api/contributions`), the visitor's organisation row
 * and the figures its service-levels provider answers
 * (`.../service-levels`) are answered by the stub.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-service-levels-this-month
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-sees-how-the-operator-met-the-service-levels-req-csp-004
 */

import type { Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

/** The client organisation, as pipelinq's contribution declares it. */
const ORGANISATION = {
	id: 'clientOrganisation',
	register: 'pipelinq',
	schema: 'client',
	scopeField: 'id',
	label: 'Mijn organisatie',
	listable: true,
	fields: ['name'],
	serviceLevels: { label: 'De maand tegen de afspraken', provider: 'pipelinq' },
}

/** A first-response target under 4 hours and an average of 1 hour 40 this month. */
const FIRST_RESPONSE = {
	kind: 'firstResponse',
	label: 'Eerste reactie',
	month: '2026-12',
	target: 'PT4H',
	average: 'PT1H40M',
	measured: 12,
	margin: 'PT2H20M',
}

/**
 * Sign a client in, answer pipelinq's reads and open the tickets page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param figures What the service-levels provider answers.
 */
async function openTickets(
	page: Page,
	request: Parameters<typeof devLogin>[0],
	figures: object[],
): Promise<void> {
	const token = await devLogin(
		request,
		`subject-service-levels-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'pipelinq',
						collections: [ORGANISATION],
						actions: [],
						pages: [
							{
								id: 'tickets',
								label: 'Tickets',
								blocks: [
									{
										type: 'serviceLevels',
										collection: 'clientOrganisation',
										eachRecord: true,
									},
								],
							},
						],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/pipelinq\/client(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [{ id: 'org-noorderwaard', name: 'Noorderwaard' }],
				},
			}),
	)
	await page.route(
		/\/portal\/api\/collections\/pipelinq\/client\/org-noorderwaard\/service-levels/,
		(route: Route) =>
			route.fulfill({
				json: {
					label: 'De maand tegen de afspraken',
					serviceLevels: figures,
				},
			}),
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/pipelinq/tickets')}`,
	)
}

test.describe('the month against the service levels', () => {
	test('she reads the target, the average and how far within the target it is', async ({
		page,
		request,
	}) => {
		// @e2e client-support-contract::the-month-against-the-targets
		await openTickets(page, request, [FIRST_RESPONSE])

		const block = page.getByTestId('mijn-service-levels-block')
		await expect(block.getByTestId('mijn-service-levels-heading')).toHaveText(
			'De maand tegen de afspraken',
			{ timeout: 15_000 },
		)
		const row = block.getByTestId('mijn-service-level-row')
		await expect(row).toHaveCount(1)
		await expect(row).toContainText('Eerste reactie')
		await expect(row).toContainText('Binnen 4 uur')
		await expect(row).toContainText('Deze maand gemiddeld 1 uur 40 min')
		await expect(block.getByTestId('mijn-service-level-margin')).toHaveText(
			'2 uur 20 min binnen de afspraak',
		)
	})
})
