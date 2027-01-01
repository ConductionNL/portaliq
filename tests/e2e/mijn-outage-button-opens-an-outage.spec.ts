/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The outage button (client-support-contract REQ-CSP-005): on Mijn
 * Conduction's tickets page the side-column note "Storing? Bel direct." has a
 * button "Meld een storing". Pressing it opens the new-ticket form with the
 * type Storing filled in, and the ticket the form sends carries that type and
 * no field the form does not ask. The P1 itself is set by pipelinq.
 *
 * What is real: the mijn-conduction example site (installed by
 * tests/e2e/ci-seed.sh) with its outage note, and the form that renders the
 * action. What is routed, because pipelinq is not on the test instance: the
 * contributions list (pipelinq's tickets page, its collection and its
 * `createRequest` action), the ticket read, and the create the form posts.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-outage-button-opens-an-outage
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONDUCTION_PORTAL || 'mijn-conduction'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'

/** pipelinq's organisation tickets, as far as this page needs them. */
const REQUESTS = {
	id: 'clientRequests',
	register: 'pipelinq',
	schema: 'ticket',
	scopeField: 'client',
	scopeClaim: 'clientId',
	label: 'Tickets',
	listable: true,
	fields: ['reference', 'title', 'status'],
}

/** pipelinq's request action, with the request type the outage preset fills in. */
const CREATE_REQUEST = {
	id: 'createRequest',
	type: 'create',
	label: 'Nieuw ticket',
	register: 'pipelinq',
	schema: 'ticket',
	scopeField: 'client',
	scopeClaim: 'clientId',
	fields: ['title', 'description', 'requestType'],
	fieldConfigs: {
		title: { label: 'Onderwerp', required: true },
		description: { label: 'Omschrijving', required: true },
		requestType: { label: 'Soort' },
	},
	optionsProviders: {
		requestType: {
			type: 'static',
			options: [
				{ value: 'vraag', label: 'Vraag' },
				{ value: 'storing', label: 'Storing' },
				{ value: 'wens', label: 'Wens' },
			],
		},
	},
	submitLabel: 'Ticket indienen',
}

/** The tickets page: the list, and the new-ticket form behind its button. */
const TICKETS_PAGE = {
	id: 'organisationRequests',
	label: 'Tickets',
	blocks: [
		{ type: 'collection', collection: 'clientRequests' },
		{
			type: 'action',
			action: 'createRequest',
			behindButton: true,
			label: 'Nieuw ticket',
		},
	],
}

/**
 * Sign a client in with pipelinq routed, open the tickets page, and collect
 * every ticket the page creates.
 *
 * @param page The page.
 * @param request The request fixture.
 * @return The tickets sent so far, filled as they arrive.
 */
async function openTicketsPage(
	page: Page,
	request: APIRequestContext,
): Promise<Array<Record<string, unknown>>> {
	const token = await devLogin(
		request,
		`subject-outage-${Date.now()}`,
		'client',
		ORGANISATION,
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'pipelinq',
						collections: [REQUESTS],
						actions: [CREATE_REQUEST],
						pages: [TICKETS_PAGE],
					},
				],
			},
		}),
	)
	const sent: Array<Record<string, unknown>> = []
	await page.route(
		/\/portal\/api\/collections\/pipelinq\/ticket(\?.*)?$/,
		async (route: Route) => {
			if (route.request().method() === 'POST') {
				sent.push(route.request().postDataJSON() as Record<string, unknown>)
				await route.fulfill({
					status: 201,
					json: { object: { id: `t-${sent.length}`, title: 'ticket' } },
				})
				return
			}
			await route.fulfill({ json: { objects: [] } })
		},
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/pipelinq/organisationRequests')}`,
	)
	return sent
}

test.describe('the outage button on the tickets page', () => {
	test('The outage button opens the request as an outage', async ({
		page,
		request,
	}) => {
		// @e2e client-support-contract::the-outage-button-opens-the-request-as-an-outage
		const sent = await openTicketsPage(page, request)

		const note = page
			.getByTestId('mijn-block-note')
			.filter({ hasText: 'Storing? Bel direct.' })
		await expect(note).toBeVisible()
		await note
			.getByTestId('mijn-block-note-action')
			.filter({ hasText: 'Meld een storing' })
			.click()

		const form = page.getByTestId('schema-form')
		await expect(form).toBeVisible()
		await form.getByLabel('Onderwerp').fill('De werkplek is niet bereikbaar')
		// The site words the description as its own question; fill what it asks.
		await form
			.getByRole('textbox')
			.nth(1)
			.fill('Sinds 09.10 geeft de werkplek een 502.')
		const next = form.getByRole('button', { name: 'Volgende stap' })
		if (await next.isVisible()) {
			await next.click()
		}
		await form.getByTestId('schema-form-submit').click()

		await expect.poll(() => sent.length).toBe(1)
		expect(sent[0].requestType).toBe('storing')
		const asked = new Set([...CREATE_REQUEST.fields, 'client'])
		for (const field of Object.keys(sent[0])) {
			expect(
				asked.has(field),
				`the portal sends no field the form does not ask: ${field}`,
			).toBe(true)
		}
	})
})
