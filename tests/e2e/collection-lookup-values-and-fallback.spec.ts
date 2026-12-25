/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A collection block labels its rows from a second collection
 * (portal-contribution-contract, "A collection block MAY label its rows from
 * a second collection"): three assignments and submissions for two of them;
 * the homework table, with a lookup `as: 'status'` over the submissions, reads
 * "Ingeleverd", "Te laat ingeleverd" and, for the one without a submission,
 * the fallback "Open".
 *
 * The scenario names learniq's homework; the same declarations are made here
 * on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase: an assignment is a case of kind
 * `opdracht`, a submission a case of kind `inlevering` whose `againstCaseId`
 * names the assignment and whose `termNote` says how it was handed in. What is
 * real: the zuiddrecht site, the dev sign-in, the contribution, both reads and
 * the table. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test collection-lookup-values-and-fallback
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-label-its-rows-from-a-second-collection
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
const SUBJECT = `subject-homework-${STAMP}`
const PAGE_LABEL = `Huiswerk ${STAMP}`
const ASSIGNMENTS = {
	onTime: `Spreekbeurt ${STAMP}`,
	late: `Werkstuk ${STAMP}`,
	open: `Leesverslag ${STAMP}`,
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

test.describe('a homework table labelled from the submissions', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('handed in, handed in late, and open', async ({ page, request }) => {
		// @e2e portal-contribution-contract::homework-shows-whether-the-child-handed-it-in
		const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
		const assignment = (reference: string) =>
			seed(request, 'portalCase', { ...base, reference, caseType: 'opdracht' })
		const onTime = await assignment(ASSIGNMENTS.onTime)
		const late = await assignment(ASSIGNMENTS.late)
		await assignment(ASSIGNMENTS.open)
		const submission = (forAssignment: string, how: string) =>
			seed(request, 'portalCase', {
				...base,
				reference: `Inlevering ${STAMP}`,
				caseType: 'inlevering',
				againstCaseId: forAssignment,
				termNote: how,
			})
		await submission(onTime, 'on_time')
		await submission(late, 'late')

		await seed(request, 'portalPage', {
			label: `School ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: `opdrachten-${STAMP}`,
					kind: 'cases',
					label: 'Opdrachten',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'caseType'],
					filter: { caseType: 'opdracht' },
					columns: [
						{ field: 'reference', label: 'Opdracht' },
						{ field: 'status', label: 'Ingeleverd?' },
					],
				},
				{
					id: `inleveringen-${STAMP}`,
					kind: 'cases',
					label: 'Inleveringen',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'againstCaseId', 'termNote'],
					filter: { caseType: 'inlevering' },
				},
			],
			pages: [
				{
					id: `huiswerk-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [
						{
							type: 'collection',
							collection: `opdrachten-${STAMP}`,
							lookups: [
								{
									as: 'status',
									collection: `inleveringen-${STAMP}`,
									matchField: 'againstCaseId',
									valueField: 'termNote',
									values: {
										on_time: 'Ingeleverd',
										late: 'Te laat ingeleverd',
									},
									fallback: 'Open',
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

		const rows = page.locator('main table tbody tr')
		await expect(rows).toHaveCount(3, { timeout: 30_000 })
		await expect(rows.filter({ hasText: ASSIGNMENTS.onTime })).toContainText(
			/Ingeleverd$/,
		)
		await expect(rows.filter({ hasText: ASSIGNMENTS.late })).toContainText(
			'Te laat ingeleverd',
		)
		await expect(rows.filter({ hasText: ASSIGNMENTS.open })).toContainText(
			'Open',
		)
		await expect(page.locator('main table')).not.toContainText('on_time')
	})
})
