/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A collection field reads under its schema title when the app gave no label
 * (portal-contribution-contract, "A collection field must read under its
 * schema title when the app gave no label"):
 *
 * - a table without declared columns heads `plannedDecisionDate` with the
 *   schema's title "Expected decision" and `againstCaseId` with "Against
 *   case", never the raw key or the key written as words ("Planned decision
 *   date", "Against case id");
 * - a field the app labelled keeps the app's label: `reference`, titled
 *   "Reference" in the schema, reads "Onderwerp".
 *
 * The scenarios name learniq's grades on `grade-entry`; the same declarations
 * are made here on a portalPage stored in OpenRegister (run through the
 * server's normaliser, which reads portaliq's own portalCase schema). What is
 * real: the zuiddrecht site, the dev sign-in, the contribution, the schema
 * titles, the read and the table. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test collection-headers-read-schema-titles
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-field-must-read-under-its-schema-title-when-the-app-gave-no-label
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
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
const SUBJECT = `subject-headers-${STAMP}`
const PAGE_LABEL = `Overzicht ${STAMP}`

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

test.describe("table headers from the schema's titles", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('a table without columns reads the schema titles, and an app label stays', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-table-without-declared-columns
		// @e2e portal-contribution-contract::the-app-labelled-the-field
		await seed(request, 'portalPage', {
			label: `Titels ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: `zaken-${STAMP}`,
					kind: 'cases',
					label: 'Zaken',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'plannedDecisionDate', 'againstCaseId'],
					fieldConfigs: { reference: { label: 'Onderwerp' } },
				},
			],
			pages: [
				{
					id: `overzicht-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [{ type: 'collection', collection: `zaken-${STAMP}` }],
				},
			],
		})
		await seed(request, 'portalCase', {
			subjectRef: SUBJECT,
			organisation: ORGANISATION,
			reference: `Dakkapel ${STAMP}`,
			plannedDecisionDate: '2027-01-15',
			againstCaseId: `zaak-${STAMP}`,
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

		const table = page.locator('main table')
		await expect(table).toContainText(`Dakkapel ${STAMP}`, { timeout: 30_000 })
		const headers = (await table.locator('thead th').allInnerTexts())
			.map((text) => text.trim())
			.filter(Boolean)
		expect(headers).toEqual(['Onderwerp', 'Expected decision', 'Against case'])
	})
})
