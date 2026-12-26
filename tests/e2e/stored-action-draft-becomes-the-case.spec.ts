/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A draft of a create action becomes the case when it is sent
 * (portal-contribution-contract, REQ-SMF-021, "Sending makes it definitive"):
 * the resident saves half a request, finishes it later from Mijn zaken and
 * sends it; the draft is gone and exactly one case stands in its place.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution (a
 * portalPage stored in OpenRegister, run through the server's normaliser), the
 * draft routes that save the object in status draft, the create and Mijn
 * zaken. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test stored-action-draft-becomes-the-case
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-draft-of-a-create-action-must-be-the-record-itself-in-status-draft-and-only-its-residents-req-smf-021
 */

import type { APIRequestContext, Page } from '@playwright/test'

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
const ACTION_LABEL = `Bouwaanvraag ${STAMP}`
const PAGE_LABEL = `Aanvragen ${STAMP}`
const SUBJECT = `subject-draft-${STAMP}`
const REFERENCE = `Dakkapel ${STAMP}`
const NOTE = `Aan de achterkant ${STAMP}`

const LABELS = {
	reference: 'Waar gaat uw aanvraag over?',
	toelichting: 'Wilt u nog iets toelichten?',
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

/**
 * Open a route of the signed-in area.
 *
 * @param page The page.
 * @param route The in-site route.
 */
async function openRoute(page: Page, route: string): Promise<void> {
	await page.goto(siteAddress(route))
}

test.describe("a stored create action's draft", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
		// The case the resident made.
		const res = await request.get(
			`${OR_OBJECTS}/portalCase?subjectRef=${SUBJECT}&_limit=20`,
			{ headers: ADMIN },
		)
		if (res.ok()) {
			const body = await res.json()
			for (const row of (body.results ?? []) as Array<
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

	test('sending the finished draft makes it the case, once', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::sending-makes-it-definitive
		await seed(request, 'portalPage', {
			label: `Concepten ${STAMP}`,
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
				},
			],
			actions: [
				{
					id: `bouwaanvraag-${STAMP}`,
					type: 'create',
					label: ACTION_LABEL,
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					subjectField: 'subjectRef',
					fields: ['reference', 'toelichting'],
					requiredFields: ['reference'],
					fieldConfigs: {
						reference: { label: LABELS.reference },
						toelichting: { label: LABELS.toelichting, size: 'large' },
					},
					steps: [
						{
							id: 'aanvraag',
							title: 'Uw aanvraag',
							fields: ['reference', 'toelichting'],
						},
					],
					draft: { retentionDays: 30 },
					confirmation: {
						title: `Wij hebben uw aanvraag ontvangen ${STAMP}`,
					},
					submitLabel: 'Aanvraag versturen',
				},
			],
			pages: [
				{
					id: `aanvragen-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [{ type: 'action', action: `bouwaanvraag-${STAMP}` }],
				},
			],
		})

		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await openRoute(page, '/mijn')
		const link = page
			.getByTestId('site-resident-menu-link')
			.filter({ hasText: PAGE_LABEL })
			.first()
		await expect(link).toBeVisible({ timeout: 30_000 })
		await link.click()

		// Half a request: only the note, saved for later.
		let form = page.getByTestId('schema-form')
		await expect(form).toBeVisible({ timeout: 30_000 })
		await form.getByLabel(LABELS.toelichting).fill(NOTE)
		await form.getByTestId('schema-form-save-draft').click()
		await page.getByTestId('form-save-draft-save').click()
		// Once kept, the site leaves the form.
		await expect(page.getByTestId('schema-form')).toHaveCount(0, {
			timeout: 30_000,
		})

		// Mijn zaken holds it as an unfinished form.
		await openRoute(page, '/mijn/zaken')
		const unfinished = page
			.getByTestId('unfinished-form')
			.filter({ hasText: ACTION_LABEL })
		await expect(unfinished).toBeVisible({ timeout: 30_000 })

		// Finish it: the note is still there; the subject is added and it is sent.
		await unfinished.getByTestId('unfinished-form-open').click()
		await page.getByTestId('form-resume-draft-resume').click({ timeout: 30_000 })
		form = page.getByTestId('schema-form')
		await expect(form.getByLabel(LABELS.toelichting)).toHaveValue(NOTE, {
			timeout: 30_000,
		})
		await form.getByLabel(LABELS.reference).fill(REFERENCE)
		await form.getByTestId('schema-form-next').click()
		await form.getByTestId('schema-form-submit').click()
		await expect(page.getByTestId('schema-form-confirmation')).toContainText(
			`Wij hebben uw aanvraag ontvangen ${STAMP}`,
			{ timeout: 30_000 },
		)

		// Mijn zaken: no unfinished form any more, and exactly one case.
		await openRoute(page, '/mijn/zaken')
		const rows = page
			.getByTestId('my-cases-row')
			.filter({ hasText: STAMP.toString() })
		await expect(rows.filter({ hasText: REFERENCE })).toHaveCount(1, {
			timeout: 30_000,
		})
		await expect(rows).toHaveCount(1)
		await expect(rows.first()).not.toContainText('Voorlopig')
		await expect(
			page.getByTestId('unfinished-form').filter({ hasText: ACTION_LABEL }),
		).toHaveCount(0)
	})
})
