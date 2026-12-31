/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-support-contract, the ticket list (REQ-CSP-001): the scenario "A
 * ticket waits on the client" of ConductionNL/portaliq#5104, in the browser.
 * Ticket T-2026-0871, priority P2, waits on Gemeente Zuiddrecht; Fatima opens
 * the tickets page of Mijn Conduction and the tab "Wacht op jou" counts 1.
 *
 * WHAT IS REAL. The mijn-conduction example site (ci-seed.sh installs it) with
 * the tickets table, its tabs and its value labels as the site file declares
 * them, the dev sign-in, and the site's own drawing of all of it.
 *
 * WHAT IS ROUTED, AND WHY. pipelinq is not on the test instance, so its
 * contribution (`/portal/api/contributions`) and the organisation's ticket
 * rows are answered by the stub.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-ticket-waits-on-the-client
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-a-ticket-waits-on-the-client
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

const PORTAL = 'mijn-conduction'
const ADMIN = Buffer.from(
	`${process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'}:${process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'}`,
).toString('base64')
const TICKETS = '/mijn/pipelinq/organisationRequests'

const REQUESTS = {
	id: 'clientRequests',
	register: 'pipelinq',
	schema: 'clientRequest',
	scopeField: 'clientId',
	label: 'Tickets',
	listable: true,
}

/** One ticket of Gemeente Zuiddrecht. */
function ticket(
	id: string,
	title: string,
	status: string,
	priority: string,
): Record<string, unknown> {
	return {
		id,
		reference: id,
		title,
		status,
		priority,
		category: 'Zaaksysteem',
		reporterName: 'Fatima El-Amrani',
		handlerName: 'Joris Bakker',
	}
}

/**
 * Install the example site through the admin API when it is not there yet.
 *
 * @param request The request fixture.
 */
async function ensureSite(request: APIRequestContext): Promise<void> {
	const site = await request.get(
		`/apps/portaliq/api/content/site?portal=${PORTAL}`,
	)
	if (site.ok() && (await site.json()).slug === PORTAL) {
		return
	}
	const res = await request.post(
		`/apps/portaliq/api/example-sites/${PORTAL}/install`,
		{
			headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		},
	)
	expect(res.ok(), `example site ${PORTAL} must install`).toBeTruthy()
}

/**
 * Sign Fatima in on Mijn Conduction and open the tickets page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param rows The tickets pipelinq answers.
 */
async function openTickets(
	page: Page,
	request: APIRequestContext,
	rows: Array<Record<string, unknown>>,
): Promise<void> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-ticket-waits-${Date.now()}`,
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
						collections: [REQUESTS],
						actions: [],
						pages: [
							{
								id: 'organisationRequests',
								label: 'Tickets',
								blocks: [
									{
										type: 'collection',
										collection: 'clientRequests',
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
		'**/portal/api/collections/pipelinq/clientRequest?*',
		(route: Route) =>
			route.fulfill({
				json: {
					register: 'pipelinq',
					schema: 'clientRequest',
					objects: rows,
				},
			}),
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(TICKETS)}`,
	)
}

test.describe('the tickets of Gemeente Zuiddrecht', () => {
	test('A ticket waits on the client', async ({ page, request }) => {
		// @e2e client-support-contract::a-ticket-waits-on-the-client
		await openTickets(page, request, [
			ticket(
				'T-2026-0871',
				'Koppeling met het zaaksysteem valt weg',
				'awaiting_customer',
				'high',
			),
			ticket('T-2026-0866', 'Rapportage laadt traag', 'in_progress', 'normal'),
		])

		const waiting = page.getByRole('tab', { name: /Wacht op jou/ })
		await expect(waiting).toBeVisible({ timeout: 15_000 })
		await expect(waiting).toContainText('1')
		await waiting.click()

		const row = page.getByRole('row').filter({ hasText: 'T-2026-0871' })
		await expect(row).toHaveCount(1)
		await expect(row).toContainText('P2')
		await expect(page.getByText('Rapportage laadt traag')).toHaveCount(0)
	})
})
