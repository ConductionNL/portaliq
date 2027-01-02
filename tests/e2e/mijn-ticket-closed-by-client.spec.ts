/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-support-contract, the ticket page (REQ-CSP-002): the scenario "The
 * client closes their own ticket" of ConductionNL/portaliq#5104, in the
 * browser. Fatima opens a ticket the handler answered, presses "Zet op
 * opgelost" in the record head, and the portal forwards that one action to
 * pipelinq.
 *
 * WHAT IS REAL. The mijn-conduction example site with its ticket page head
 * (the "Zet op opgelost" button the site file declares), the dev sign-in, the
 * head's row-action logic and the site's own forward of the action.
 *
 * WHAT IS ROUTED. pipelinq's contribution (the clientRequests collection with
 * resolveRequest attached), the ticket itself and pipelinq's answer to the
 * action. Setting the status is pipelinq's, tested by its
 * PortalTicketResolutionTest.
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
const TICKET_ID = 'T-2026-0871'
const TICKET = `/mijn/pipelinq/organisationRequests/${TICKET_ID}`

const RESOLVE = {
	app: 'pipelinq',
	id: 'resolveRequest',
	type: 'endpoint',
	label: 'Zet op opgelost',
	successMessage: 'Je ticket staat op opgelost.',
	rowWhen: { field: 'status', in: ['in_progress', 'awaiting_customer'] },
}

const REQUESTS = {
	id: 'clientRequests',
	register: 'pipelinq',
	schema: 'clientRequest',
	scopeField: 'clientId',
	label: 'Tickets',
	listable: true,
	attachedActions: [RESOLVE],
}

const ANSWERED = {
	id: TICKET_ID,
	reference: TICKET_ID,
	title: 'Koppeling met het zaaksysteem valt weg',
	status: 'awaiting_customer',
	priority: 'high',
	category: 'Zaaksysteem',
	reporterName: 'Fatima El-Amrani',
	handlerName: 'Joris Bakker',
}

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
 * Open the answered ticket and record every forward of the resolve action.
 *
 * @param page    The page.
 * @param request The API context.
 * @return The bodies the portal posted to pipelinq's resolveRequest.
 */
async function openTicket(
	page: Page,
	request: APIRequestContext,
): Promise<Array<unknown>> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-ticket-closed-${Date.now()}`,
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
						actions: [RESOLVE],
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
					objects: [ANSWERED],
				},
			}),
	)
	const posted: Array<unknown> = []
	await page.route(
		'**/portal/api/actions/pipelinq/resolveRequest',
		(route: Route) => {
			posted.push(route.request().postDataJSON())
			return route.fulfill({
				json: { ...ANSWERED, status: 'resolved' },
			})
		},
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(TICKET)}`,
	)
	await expect(page.getByTestId('record-head')).toBeVisible({ timeout: 15_000 })

	return posted
}

test.describe('Fatima closes her own ticket', () => {
	test('The client closes their own ticket', async ({ page, request }) => {
		// @e2e client-support-contract::the-client-closes-their-own-ticket
		const posted = await openTicket(page, request)

		const resolve = page
			.getByTestId('record-head')
			.getByRole('button', { name: 'Zet op opgelost' })
		await expect(resolve).toBeVisible()
		await resolve.click()

		// An endpoint row action always takes the plain confirm step
		// (RowActionConfirm, REQ-SRP-026); its "Verder" (Continue) sends the one action.
		await expect(posted).toHaveLength(0)
		await page.getByRole('button', { name: 'Verder' }).click()

		await expect.poll(() => posted.length).toBe(1)
		await expect(page.getByText('Je ticket staat op opgelost.')).toBeVisible()
	})
})
