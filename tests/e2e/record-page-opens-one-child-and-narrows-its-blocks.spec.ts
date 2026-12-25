/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A page that is the record page of a collection (portal-contribution-
 * contract, "A page MAY be the record page of a collection"): a guardian with
 * two children opens "Mijn kinderen", picks Vera, and sees a heading with
 * Vera's name, a button back to her children, and Vera's blocks; a block with
 * `recordField` shows only the rows that name Vera, never her brother's.
 *
 * The scenarios name learniq's parentChildren and parentReportCards; the same
 * declarations are made here on a portalPage stored in OpenRegister (run
 * through the server's normaliser) over portaliq's own portalCase: a child is
 * a case of kind `kind`, a report card a case of kind `rapport` whose
 * `againstCaseId` names the child. What is real: the zuiddrecht site, the dev
 * sign-in, the contribution, the reads, the record page and its blocks.
 * Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test record-page-opens-one-child-and-narrows-its-blocks
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-may-be-the-record-page-of-a-collection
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
const SUBJECT = `subject-record-${STAMP}`
const PAGE_LABEL = `Mijn kinderen ${STAMP}`
const VERA = `Vera Hulstkamp ${STAMP}`
const SAM = `Sam Hulstkamp ${STAMP}`
const REPORTS = {
	vera: `Rapport van Vera ${STAMP}`,
	sam: `Rapport van Sam ${STAMP}`,
}

/** What this spec wrote, as `<schema>/<id>`, removed again afterwards. */
const created: string[] = []

/**
 * Create one object through OpenRegister's object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
 * @param data The object.
 * @return The new object's id.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<string> {
	const res = await request.post(`${OR_OBJECTS}/${schema}`, {
		headers: ADMIN,
		data,
	})
	expect(
		res.ok(),
		`OpenRegister must store the ${schema}: ${await res.text()}`,
	).toBeTruthy()
	const body = await res.json()
	const id = (body.id ?? body['@self']?.id) as string
	created.push(`${schema}/${id}`)
	return id
}

test.describe('the record page of the children', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('picking Vera opens her page, with a way back and only her report cards', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-guardian-opens-one-child
		// @e2e portal-contribution-contract::only-veras-report-cards-show-on-veras-page
		const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
		const vera = await seed(request, 'portalCase', {
			...base,
			reference: VERA,
			caseType: 'kind',
		})
		const sam = await seed(request, 'portalCase', {
			...base,
			reference: SAM,
			caseType: 'kind',
		})
		await seed(request, 'portalCase', {
			...base,
			reference: REPORTS.vera,
			caseType: 'rapport',
			againstCaseId: vera,
		})
		await seed(request, 'portalCase', {
			...base,
			reference: REPORTS.sam,
			caseType: 'rapport',
			againstCaseId: sam,
		})
		await seed(request, 'portalPage', {
			label: `Gezin ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: `kinderen-${STAMP}`,
					kind: 'cases',
					label: 'Kinderen',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'caseType'],
					filter: { caseType: 'kind' },
				},
				{
					id: `rapporten-${STAMP}`,
					kind: 'cases',
					label: 'Rapporten',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'againstCaseId'],
					filter: { caseType: 'rapport' },
				},
			],
			pages: [
				{
					id: `kinderen-${STAMP}`,
					label: PAGE_LABEL,
					record: {
						collection: `kinderen-${STAMP}`,
						titleFields: ['reference'],
					},
					blocks: [
						{
							type: 'collection',
							collection: `kinderen-${STAMP}`,
							label: 'Kinderen',
						},
						{
							type: 'collection',
							collection: `rapporten-${STAMP}`,
							label: 'Rapporten',
							recordField: 'againstCaseId',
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

		// Two children: the page asks to open a name.
		await expect(page.getByTestId('record-hint')).toBeVisible({
			timeout: 30_000,
		})
		await page.locator('main table').getByText(VERA, { exact: true }).click()

		// Vera's page: her name, the way back, and her blocks.
		const head = page.getByTestId('record-head')
		await expect(head).toContainText(VERA, { timeout: 30_000 })
		await expect(page.getByTestId('record-back')).toHaveText(
			'Terug naar Kinderen',
		)
		const main = page.locator('main')
		await expect(main).toContainText(REPORTS.vera)
		await expect(main).not.toContainText(REPORTS.sam)
		await expect(page.getByTestId('record-hint')).toHaveCount(0)

		// Back: the children again, and the question which one.
		await page.getByTestId('record-back').click()
		await expect(page.getByTestId('record-hint')).toBeVisible()
	})
})
