/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The open question of this case only (portal-contribution-contract,
 * REQ-SMO-025, "Tasks and inbox blocks MAY narrow to the open record"):
 * dossiq's case page carries a `tasks` block on `vragenAanU` with
 * `recordField: case`. The resident has an open question on each of two
 * cases; opening the first case lists only its own question, and opening the
 * second lists only the other.
 *
 * What is real: the zuiddrecht site, the dev sign-in, dossiq's contribution
 * (dossiq installed on the test instance) with its case page and the tasks
 * block it declares, and the resident's two cases, filed through the
 * portal's own create route for dossiq's Woo request.
 *
 * What is routed: the resident's two open questions
 * (`/portal/api/collections/dossiq/aanvullingsverzoek`), because only a case
 * handler at the desk can ask one; each row names its case as dossiq's
 * `case` field does.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test dossiq-case-tasks-this-case-only
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-tasks-and-inbox-blocks-may-narrow-to-the-open-record-and-leave-rows-out-by-a-lookup-req-smo-025
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, PORTAL_API, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1100 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'citizen'

/**
 * File a Woo request for the resident through the portal's create route.
 *
 * @param request The request fixture.
 * @param token The resident's bearer.
 * @param onderwerp The request's subject.
 * @return The case id.
 */
async function fileAWooRequest(
	request: APIRequestContext,
	token: string,
	onderwerp: string,
): Promise<string> {
	const created = await request.post(
		`${PORTAL_API}/collections/dossiq/case?actionId=startWooVerzoekAlgemeen`,
		{
			headers: {
				Authorization: `Bearer ${token}`,
				Accept: 'application/json',
			},
			data: { onderwerp, omschrijving: `Alle stukken over ${onderwerp}` },
		},
	)
	expect(
		created.status(),
		'dossiq must be installed: the create writes a real case',
	).toBe(200)
	const id = String((await created.json())?.object?.id || '')
	expect(id).not.toBe('')
	return id
}

/**
 * Route the resident's open questions, one on each case.
 *
 * @param page The page.
 * @param first The first case's id.
 * @param second The second case's id.
 */
async function routeQuestions(
	page: Page,
	first: string,
	second: string,
): Promise<void> {
	await page.route(
		/\/portal\/api\/collections\/dossiq\/aanvullingsverzoek(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [
						{
							id: 'q-windparken',
							case: first,
							caseTitle: 'Woo-verzoek Windparken',
							summary: 'Stuur de vergunningkaart van het windpark mee',
							hersteltermijn: '2026-12-30',
							state: 'open',
						},
						{
							id: 'q-zonneparken',
							case: second,
							caseTitle: 'Woo-verzoek Zonneparken',
							summary: 'Noem de jaren waarover u stukken wilt',
							hersteltermijn: '2026-12-31',
							state: 'open',
						},
					],
				},
			}),
	)
}

/**
 * Open one case's page.
 *
 * @param page The page.
 * @param caseId The case.
 */
async function openCase(page: Page, caseId: string): Promise<void> {
	const params = new URLSearchParams({
		portal: PORTAL,
		route: `/mijn/dossiq/mijnZaken/${caseId}`,
	})
	await page.goto(`${SITE_PATH}?${params.toString()}`)
}

test.describe('the open question of this case only', () => {
	test("the case page's tasks list only the question on the open case", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-open-question-of-this-case-only
		const token = await devLogin(
			request,
			`subject-case-tasks-${Date.now()}`,
			AUDIENCE,
			ORGANISATION,
		)
		const first = await fileAWooRequest(request, token, 'Windparken')
		const second = await fileAWooRequest(request, token, 'Zonneparken')
		await routeQuestions(page, first, second)
		await seedSiteSession(page, token)

		await openCase(page, first)
		const tasks = page
			.getByTestId('mijn-tasks-block')
			.filter({ hasText: 'Uw taken bij deze zaak' })
		await expect(tasks).toBeVisible()
		await expect(tasks).toContainText(
			'Stuur de vergunningkaart van het windpark mee',
		)
		await expect(tasks).not.toContainText(
			'Noem de jaren waarover u stukken wilt',
		)

		await openCase(page, second)
		await expect(tasks).toBeVisible()
		await expect(tasks).toContainText('Noem de jaren waarover u stukken wilt')
		await expect(tasks).not.toContainText(
			'Stuur de vergunningkaart van het windpark mee',
		)
	})
})
