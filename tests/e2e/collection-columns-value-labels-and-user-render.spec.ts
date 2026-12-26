/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * How a table's columns read their values (portal-contribution-contract):
 *
 * - "A column and a form field may declare how their values read": a status
 *   column with `valueLabels: {approved: Goedgekeurd, submitted: Ingediend}`
 *   reads "Goedgekeurd"; a status without a label reads as stored;
 * - a `render: "user"` column whose value names no user on the instance reads
 *   empty, while one naming a user reads that user's display name.
 *
 * The scenarios name learniq's excuse requests; the same declarations are made
 * here on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase, `termNote` holding a user id.
 * What is real: the zuiddrecht site, the dev sign-in, the contribution, the
 * read (which answers the user column) and the table. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test collection-columns-value-labels-and-user-render
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-column-and-a-form-field-may-declare-how-their-values-read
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
const SUBJECT = `subject-columns-${STAMP}`
const PAGE_LABEL = `Afwezigheidsmeldingen ${STAMP}`
const REPORTS = {
	approved: `Melding goedgekeurd ${STAMP}`,
	unlabelled: `Melding nieuw ${STAMP}`,
}
const NOBODY = `nobody-${STAMP}`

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

test.describe("how a table's columns read their values", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('a status in Dutch, a status as stored, a user and no user', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-guardian-reads-the-status-of-an-absence-report-in-dutch
		// @e2e portal-contribution-contract::a-value-that-names-no-user
		await seed(request, 'portalPage', {
			label: `Kolommen ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: `meldingen-${STAMP}`,
					kind: 'cases',
					label: 'Afwezigheidsmeldingen',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'status', 'termNote'],
					columns: [
						{ field: 'reference', label: 'Melding' },
						{
							field: 'status',
							label: 'Status',
							valueLabels: {
								approved: 'Goedgekeurd',
								submitted: 'Ingediend',
							},
						},
						{ field: 'termNote', label: 'Behandelaar', render: 'user' },
					],
				},
			],
			pages: [
				{
					id: `meldingen-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [
						{ type: 'collection', collection: `meldingen-${STAMP}` },
					],
				},
			],
		})
		const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
		await seed(request, 'portalCase', {
			...base,
			reference: REPORTS.approved,
			status: 'approved',
			termNote: 'admin',
		})
		await seed(request, 'portalCase', {
			...base,
			reference: REPORTS.unlabelled,
			status: 'received',
			termNote: NOBODY,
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

		const cells = async (title: string): Promise<string[]> => {
			const row = page
				.locator('main table tbody tr')
				.filter({ hasText: title })
			await expect(row).toBeVisible({ timeout: 30_000 })
			return (await row.locator('td, th').allInnerTexts()).map((text) =>
				text.trim(),
			)
		}

		// The approved report reads its label; its handler, a user, reads by name.
		expect(await cells(REPORTS.approved)).toEqual([
			REPORTS.approved,
			'Goedgekeurd',
			'admin',
		])
		// A status without a label reads as stored; a value naming no user reads empty.
		expect(await cells(REPORTS.unlabelled)).toEqual([
			REPORTS.unlabelled,
			'received',
			'',
		])
		await expect(page.locator('main table')).not.toContainText(NOBODY)
	})
})
