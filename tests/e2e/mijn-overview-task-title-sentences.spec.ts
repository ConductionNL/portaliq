/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A task titled by a sentence on the resident's overview
 * (portal-contribution-contract, "A task may be titled by a sentence with
 * fields" and "A lookup may be keyed on a field of the row"):
 *
 * - a sentence without places is kept and titles every task of its block;
 * - a sentence with a place filled by a lookup keyed on a field of the row
 *   (`rowField`) reads the looked-up value: "Kies een tijd voor het
 *   oudergesprek van Sami";
 * - a reports block (`display: rows`) titled by the same lookup reads "Sami"
 *   for a report whose `caseType` holds Sami's key.
 *
 * The scenarios name learniq's conference tasks; the same declarations are
 * made here on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase: the tasks are cases whose
 * `caseType` holds the child's key, and the "children" are cases of the same
 * resident whose `reference` is that key and whose `omschrijving` is the
 * child's name. What is real: the zuiddrecht site, the dev sign-in, the
 * contribution, the reads and the overview. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-overview-task-title-sentences
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-task-may-be-titled-by-a-sentence-with-fields
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-lookup-may-be-keyed-on-a-field-of-the-row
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
const SUBJECT = `subject-sentences-${STAMP}`
const SENTENCE = 'Je uren van vandaag zijn nog niet geschreven'
const SAMI = `sami-${STAMP}`
const BLOCKS = {
	plain: `Uren ${STAMP}`,
	conference: `Oudergesprek ${STAMP}`,
	reports: `Meldingen ${STAMP}`,
}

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

test.describe('task titles from a sentence on the overview', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('a sentence without places titles every task; a lookup on a row field fills a place', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-sentence-without-fields
		// @e2e portal-contribution-contract::the-parent-teacher-conversation
		// @e2e portal-contribution-contract::an-absence-report-names-the-child
		await seed(request, 'portalPage', {
			label: `Overzicht ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: `taken-${STAMP}`,
					kind: 'cases',
					label: 'Taken',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'caseType'],
				},
				{
					id: `kinderen-${STAMP}`,
					kind: 'cases',
					label: 'Kinderen',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'omschrijving'],
				},
			],
			pages: [
				{
					id: `overzicht-${STAMP}`,
					label: `Overzicht ${STAMP}`,
					home: true,
					menu: false,
					blocks: [
						{
							type: 'tasks',
							collection: `taken-${STAMP}`,
							label: BLOCKS.plain,
							titleTemplate: SENTENCE,
						},
						{
							type: 'tasks',
							collection: `taken-${STAMP}`,
							label: BLOCKS.conference,
							titleTemplate:
								'Kies een tijd voor het oudergesprek van {childName}',
							lookups: [
								{
									collection: `kinderen-${STAMP}`,
									as: 'childName',
									rowField: 'caseType',
									matchField: 'reference',
									valueField: 'omschrijving',
								},
							],
						},
						{
							type: 'collection',
							collection: `taken-${STAMP}`,
							label: BLOCKS.reports,
							display: 'rows',
							titleFields: ['childName'],
							lookups: [
								{
									collection: `kinderen-${STAMP}`,
									as: 'childName',
									rowField: 'caseType',
									matchField: 'reference',
									valueField: 'omschrijving',
								},
							],
						},
					],
				},
			],
		})
		// Two tasks; the first concerns Sami.
		await seed(request, 'portalCase', {
			subjectRef: SUBJECT,
			organisation: ORGANISATION,
			reference: `Gesprek ${STAMP}`,
			caseType: SAMI,
		})
		await seed(request, 'portalCase', {
			subjectRef: SUBJECT,
			organisation: ORGANISATION,
			reference: SAMI,
			omschrijving: 'Sami',
		})

		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())

		const blocks = page.getByTestId('mijn-tasks-block')
		const plain = blocks.filter({ hasText: BLOCKS.plain })
		const conference = blocks.filter({ hasText: BLOCKS.conference })
		await expect(plain).toBeVisible({ timeout: 30_000 })

		// Every task of the block reads the sentence, as written.
		const plainRows = plain.getByTestId('mijn-action-row')
		await expect(plainRows).toHaveCount(2)
		for (const row of await plainRows.all()) {
			await expect(row).toContainText(SENTENCE)
		}

		// The lookup keyed on the row's caseType names Sami.
		await expect(
			conference.getByTestId('mijn-action-row').filter({
				hasText: 'Kies een tijd voor het oudergesprek van Sami',
			}),
		).toHaveCount(1)

		// The reports block, titled by the same lookup: the report reads "Sami".
		const reports = page.getByRole('region', { name: BLOCKS.reports })
		await expect(
			reports.getByRole('listitem').filter({ hasText: /^\s*Sami\s*$/ }),
		).toHaveCount(1)
	})
})
