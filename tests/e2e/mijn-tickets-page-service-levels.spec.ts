/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-support-contract, the month against the service levels
 * (REQ-CSP-004): the scenario "The month against the targets" of
 * ConductionNL/portaliq#5104, in the browser, on pipelinq's tickets page
 * (board conduction/PtTickets, "De maand tegen de afspraken").
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution page,
 * the block normaliser's handling of `eachRecord`, the ServiceLevelsBlock, its
 * reader and its Dutch wording.
 *
 * What is routed, because pipelinq is not on the test instance: pipelinq's
 * contribution (`/portal/api/contributions`) with the tickets page as
 * pipelinq#5924 declares it, the organisation and ticket rows, and the
 * `clientServiceLevels` answer for the organisation.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-tickets-page-service-levels
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

/** The seeded organisation Fatima signs in for (ci-seed.sh), as Gemeente Zuiddrecht. */
const ORGANISATION_ID = 'dev-org'

/** pipelinq's organisation collection, with its service-levels provider. */
const ORGANISATION = {
	id: 'clientOrganisation',
	register: 'pipelinq',
	schema: 'client',
	scopeField: 'id',
	scopeClaim: 'clientId',
	label: 'Organisatie',
	listable: true,
	fields: ['name'],
	serviceLevels: {
		label: 'De maand tegen de afspraken',
		provider: 'clientServiceLevels',
	},
}

/** pipelinq's organisation tickets, as far as this page needs them. */
const REQUESTS = {
	id: 'clientRequests',
	register: 'pipelinq',
	schema: 'ticket',
	scopeField: 'client',
	scopeClaim: 'clientId',
	label: 'Verzoeken van je organisatie',
	listable: true,
	fields: ['reference', 'title', 'status'],
	columns: [
		{ field: 'reference', label: 'Nummer' },
		{ field: 'title', label: 'Onderwerp' },
	],
}

/** The tickets page as pipelinq declares it (pipelinq#5924). */
const TICKETS_PAGE = {
	id: 'organisationRequests',
	label: 'Verzoeken van je organisatie',
	record: {
		collection: 'clientRequests',
		titleFields: ['title'],
		heading: 'record',
	},
	blocks: [
		{ type: 'collection', collection: 'clientRequests' },
		{
			type: 'serviceLevels',
			collection: 'clientOrganisation',
			eachRecord: true,
		},
	],
}

/** Gemeente Zuiddrecht's December: under 4 hours promised, 1 hour 40 measured. */
const THE_MONTH = {
	label: 'De maand tegen de afspraken',
	serviceLevels: [
		{
			kind: 'firstResponse',
			label: 'Eerste reactie',
			month: '2026-12',
			target: 'PT4H',
			average: 'PT1H40M',
			measured: 12,
			margin: 'PT2H20M',
		},
	],
}

/**
 * Sign Fatima in with pipelinq routed and open the tickets page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @return the service-levels paths the page asked for
 */
async function openTicketsPage(
	page: Page,
	request: APIRequestContext,
): Promise<string[]> {
	const asked: string[] = []
	const token = await devLogin(
		request,
		`subject-fatima-${Date.now()}`,
		'client',
		ORGANISATION_ID,
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'pipelinq',
						collections: [ORGANISATION, REQUESTS],
						actions: [],
						pages: [TICKETS_PAGE],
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
					objects: [{ id: ORGANISATION_ID, name: 'Gemeente Zuiddrecht' }],
				},
			}),
	)
	await page.route(
		/\/portal\/api\/collections\/pipelinq\/ticket(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [
						{
							id: 't-0871',
							reference: 'T-2026-0871',
							title: 'Koppeling met het zaaksysteem valt uit',
							status: 'in_progress',
							client: ORGANISATION_ID,
						},
					],
				},
			}),
	)
	await page.route(
		/\/portal\/api\/collections\/pipelinq\/client\/[^/]+\/service-levels(\?.*)?$/,
		(route: Route) => {
			asked.push(new URL(route.request().url()).pathname)
			return route.fulfill({ json: THE_MONTH })
		},
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/pipelinq/organisationRequests')}`,
	)
	return asked
}

test.describe('the tickets page shows the month against the service levels', () => {
	test('The month against the targets: she reads the target, the average and how far within it is', async ({
		page,
		request,
	}) => {
		// @e2e client-support-contract::the-month-against-the-targets
		// @e2e portal-contribution-contract::the-tickets-page-shows-the-organisations-month
		const asked = await openTicketsPage(page, request)

		const block = page.getByTestId('mijn-service-levels-block')
		await expect(block.getByTestId('mijn-service-level-row')).toHaveCount(1, {
			timeout: 15_000,
		})
		await expect(block.getByTestId('mijn-service-levels-heading')).toHaveText(
			'De maand tegen de afspraken',
		)
		const row = block.getByTestId('mijn-service-level-row')
		await expect(row).toContainText('Eerste reactie')
		await expect(row).toContainText('Binnen 4 uur')
		await expect(row).toContainText('Deze maand gemiddeld 1 uur 40 min')
		await expect(row.getByTestId('mijn-service-level-margin')).toHaveText(
			'2 uur 20 min binnen de afspraak',
		)

		// The block read its own collection's row, not the page's ticket record.
		expect(
			asked.some((path) =>
				path.endsWith(
					`/portal/api/collections/pipelinq/client/${ORGANISATION_ID}/service-levels`,
				),
			),
		).toBe(true)
		// The page's own record, the ticket, stays on the page beside it.
		await expect(
			page.getByRole('heading', {
				name: 'Koppeling met het zaaksysteem valt uit',
			}),
		).toBeVisible()
	})
})
