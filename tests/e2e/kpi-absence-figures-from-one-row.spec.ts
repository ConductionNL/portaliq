/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A kpi block shows figure cards from one row (portal-contribution-contract,
 * "A kpi block MUST show figure cards from one row"): an attendance summary
 * of 5 absent days, 3 with permission and 2 without, and 4 late arrivals of
 * 35 minutes reads "5 days" with "3 with permission, 2 without permission",
 * "4 times" with "35 minutes", and the unexcused card is marked as needing
 * attention, in text. The caption names the school year the cards read.
 *
 * The scenario names learniq's attendance summary; the same declarations are
 * made here on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase, its text fields holding the
 * figures. What is real: the zuiddrecht site, the dev sign-in, the
 * contribution, the read and the kpi cards. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test kpi-absence-figures-from-one-row
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-kpi-block-must-show-figure-cards-from-one-row
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'en-US',
	serviceWorkers: 'block',
})

const OR_OBJECTS = '/apps/openregister/api/objects/portaliq'
const ADMIN = {
	Authorization: `Basic ${Buffer.from('admin:admin').toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

const STAMP = Date.now()
const SUBJECT = `subject-kpi-${STAMP}`
const PAGE_LABEL = `Figures ${STAMP}`
const YEAR = `2026-2027 ${STAMP}`

/** What this spec wrote, as `<schema>/<id>`, removed again afterwards. */
const created: string[] = []

/**
 * Create one object through OpenRegister's object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
 * @param data The object.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await request.post(`${OR_OBJECTS}/${schema}`, {
		headers: ADMIN,
		data,
	})
	expect(
		res.ok(),
		`OpenRegister must store the ${schema}: ${await res.text()}`,
	).toBeTruthy()
	const body = await res.json()
	created.push(`${schema}/${(body.id ?? body['@self']?.id) as string}`)
}

/**
 * The text lines of the card with a label.
 *
 * @param page The page.
 * @param label The card's label.
 * @return The card.
 */
function card(page: Page, label: string): Locator {
	return page
		.getByTestId('kpi-card')
		.filter({ has: page.getByText(label, { exact: true }) })
}

test.describe('the absence figures of one row', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('days, details, times and the card that needs attention', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-guardian-reads-her-childs-absence-figures
		await seed(request, 'portalCase', {
			subjectRef: SUBJECT,
			organisation: ORGANISATION,
			reference: YEAR,
			caseType: '5',
			omschrijving: '3',
			toelichting: '2',
			termNote: '4',
			withdrawalReason: '35',
		})
		await seed(request, 'portalPage', {
			label: `Attendance ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: `attendance-${STAMP}`,
					kind: 'cases',
					label: 'Attendance',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: [
						'reference',
						'caseType',
						'omschrijving',
						'toelichting',
						'termNote',
						'withdrawalReason',
					],
				},
			],
			pages: [
				{
					id: `figures-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [
						{
							type: 'kpi',
							collection: `attendance-${STAMP}`,
							label: 'Absence',
							caption: { field: 'reference', label: 'School year' },
							cards: [
								{
									field: 'caseType',
									label: 'Absent',
									unit: { one: 'day', other: 'days' },
									details: [
										{
											field: 'omschrijving',
											label: 'with permission',
										},
										{
											field: 'toelichting',
											label: 'without permission',
										},
									],
								},
								{
									field: 'toelichting',
									label: 'Unexcused',
									unit: { one: 'day', other: 'days' },
									highlight: true,
								},
								{
									field: 'termNote',
									label: 'Late',
									unit: { one: 'time', other: 'times' },
									details: [
										{
											field: 'withdrawalReason',
											label: 'minutes',
										},
									],
								},
							],
						},
					],
				},
			],
		})

		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())
		const link = page
			.getByTestId('site-resident-menu-link')
			.filter({ hasText: PAGE_LABEL })
			.first()
		await expect(link).toBeVisible({ timeout: 30_000 })
		await link.click()

		await expect(page.getByTestId('kpi-card')).toHaveCount(3, {
			timeout: 30_000,
		})
		await expect(page.getByTestId('kpi-caption')).toContainText(YEAR)

		const absent = card(page, 'Absent')
		await expect(absent.locator('.pq-kpi__value')).toHaveText(/^\s*5\s*days\s*$/)
		await expect(absent.locator('.pq-kpi__details')).toHaveText(
			'3 with permission, 2 without permission',
		)
		await expect(absent.getByTestId('kpi-attention')).toHaveCount(0)

		const late = card(page, 'Late')
		await expect(late.locator('.pq-kpi__value')).toHaveText(/^\s*4\s*times\s*$/)
		await expect(late.locator('.pq-kpi__details')).toHaveText('35 minutes')

		// The unexcused card is marked in text, not by colour alone.
		await expect(
			card(page, 'Unexcused').getByTestId('kpi-attention'),
		).toHaveText('Needs attention')
	})
})
