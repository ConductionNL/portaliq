/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A declared cross reference must resolve inside the subject's own scope
 * (portal-contribution-contract, "A declared cross reference must resolve
 * inside the subject's own scope"): a create action declares `againstCaseId`
 * a reference to the resident's own cases. Naming another resident's case is
 * refused and nothing is stored; naming one of her own goes through.
 *
 * One browser and one resident suffice: the other resident's case is seeded
 * through OpenRegister as the admin, so no second citizen session is needed.
 *
 * The scenario names a bezwaar's `tegenZaakId`; the same declaration is made
 * here on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase. What is real: the zuiddrecht
 * site, the dev sign-in, the contribution, the create with its cross-reference
 * guard, and Mijn zaken. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test cross-reference-must-be-the-residents-own
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-declared-cross-reference-must-resolve-inside-the-subjects-own-scope
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1100 },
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
const SUBJECT = `subject-crossref-${STAMP}`
const NEIGHBOUR = `subject-neighbour-${STAMP}`
const PAGES = { object: `Bezwaar maken ${STAMP}`, cases: `Mijn bezwaren ${STAMP}` }
const OBJECTIONS = {
	foreign: `Bezwaar tegen andermans zaak ${STAMP}`,
	own: `Bezwaar tegen eigen zaak ${STAMP}`,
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

/**
 * Fill in and send the objection form against one case.
 *
 * @param page The page.
 * @param reference The objection's own reference.
 * @param caseId The case it objects to.
 * @return The form.
 */
async function object(
	page: Page,
	reference: string,
	caseId: string,
): Promise<Locator> {
	await page.goto(siteAddress())
	const link = page
		.getByTestId('site-resident-menu-link')
		.filter({ hasText: PAGES.object })
		.first()
	await expect(link).toBeVisible({ timeout: 30_000 })
	await link.click()
	const form = page.getByTestId('schema-form')
	await expect(form).toBeVisible({ timeout: 30_000 })
	await form.getByLabel('Uw bezwaar').fill(reference)
	await form.getByLabel('Zaaknummer').fill(caseId)
	await form.getByTestId('schema-form-submit').click()
	return form
}

test.describe("a cross reference names the resident's own case only", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
		const res = await request.get(
			`${OR_OBJECTS}/portalCase?subjectRef=${SUBJECT}&_limit=50`,
			{ headers: ADMIN },
		)
		if (res.ok()) {
			for (const row of ((await res.json()).results ?? []) as Array<
				Record<string, unknown>
			>) {
				const id = (row.id
					?? (row['@self'] as Record<string, unknown> | undefined)
						?.id) as string
				await request.delete(`${OR_OBJECTS}/portalCase/${id}`, {
					headers: ADMIN,
				})
			}
		}
	})

	test("another resident's case is refused and nothing is stored; her own goes through", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-citizen-names-somebody-elses-case
		const own = await seed(request, 'portalCase', {
			subjectRef: SUBJECT,
			organisation: ORGANISATION,
			reference: `Kapvergunning ${STAMP}`,
		})
		const foreign = await seed(request, 'portalCase', {
			subjectRef: NEIGHBOUR,
			organisation: ORGANISATION,
			reference: `Buurmans zaak ${STAMP}`,
		})
		await seed(request, 'portalPage', {
			label: `Bezwaren ${STAMP}`,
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
					fields: ['reference', 'againstCaseId'],
				},
			],
			actions: [
				{
					id: `bezwaar-${STAMP}`,
					type: 'create',
					label: `Bezwaar ${STAMP}`,
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					subjectField: 'subjectRef',
					fields: ['reference', 'againstCaseId'],
					fieldConfigs: {
						reference: { label: 'Uw bezwaar' },
						againstCaseId: { label: 'Zaaknummer' },
					},
					crossRefs: {
						againstCaseId: {
							register: 'portaliq',
							schema: 'portalCase',
							scopeField: 'subjectRef',
							required: true,
						},
					},
					confirmation: { title: `Uw bezwaar is ontvangen ${STAMP}` },
					submitLabel: 'Bezwaar indienen',
				},
			],
			pages: [
				{
					id: `bezwaar-${STAMP}`,
					label: PAGES.object,
					blocks: [{ type: 'action', action: `bezwaar-${STAMP}` }],
				},
				{
					id: `bezwaren-${STAMP}`,
					label: PAGES.cases,
					blocks: [{ type: 'collection', collection: `zaken-${STAMP}` }],
				},
			],
		})

		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)

		// The neighbour's case: refused, no confirmation.
		await object(page, OBJECTIONS.foreign, foreign)
		await expect(
			page.getByTestId('error-summary').or(page.getByRole('alert')).first(),
		).toBeVisible({ timeout: 30_000 })
		await expect(page.getByTestId('schema-form-confirmation')).toHaveCount(0)

		// Her own case: received.
		await object(page, OBJECTIONS.own, own)
		await expect(page.getByTestId('schema-form-confirmation')).toContainText(
			`Uw bezwaar is ontvangen ${STAMP}`,
			{ timeout: 30_000 },
		)

		// Mijn bezwaren: the objection against her own case, and nothing of the refused one.
		await page.goto(siteAddress())
		await page
			.getByTestId('site-resident-menu-link')
			.filter({ hasText: PAGES.cases })
			.first()
			.click()
		const table = page.locator('main table')
		await expect(table).toContainText(OBJECTIONS.own, { timeout: 30_000 })
		await expect(table).not.toContainText(OBJECTIONS.foreign)
		await expect(table).not.toContainText(foreign)
	})
})
