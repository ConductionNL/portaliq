/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A collection's `fieldConfigs` on the table and the detail card
 * (portal-contribution-contract, "A collection MAY label and format its
 * fields"):
 *
 * - a field that is a detail field and no column reads its value labels on
 *   the detail card ("Soort klacht": "Dienstverlening");
 * - a field with a `template` reads its value inside the template's words
 *   ("Betaaltermijn": "14 dagen · iDEAL of overmaken");
 * - an entry whose label is no string is dropped: the field reads the
 *   schema's own title, never the malformed value.
 *
 * The scenarios name pipelinq's complaints and shillinq's billing; the same
 * declarations are made here on a portalPage stored in OpenRegister (run
 * through the server's normaliser), over portaliq's own portalCase, so the
 * test needs no other app. What is real: the zuiddrecht site, the dev
 * sign-in, the contribution, the read, the table and the detail card. Nothing
 * is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test collection-field-configs-on-the-detail-card
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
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
const PAGE_LABEL = `Klachten ${STAMP}`
const REFERENCE = `Klacht ${STAMP}`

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

test.describe("a collection's field configs on the detail card", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('value labels, a template and malformed labels, as the resident reads them', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-complaints-category-reads-in-words-on-the-detail-card
		// @e2e portal-contribution-contract::a-payment-term-reads-in-its-own-words-on-the-detail-card
		// @e2e portal-contribution-contract::malformed-field-configs-are-dropped
		const subjectRef = `subject-configs-${STAMP}`
		await seed(request, 'portalPage', {
			label: `Velden ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: `klachten-${STAMP}`,
					kind: 'cases',
					label: 'Klachten',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'caseType', 'omschrijving', 'toelichting'],
					// The category is a detail field and no column.
					columns: [{ field: 'reference' }],
					fieldConfigs: {
						caseType: {
							label: 'Soort klacht',
							valueLabels: { service: 'Dienstverlening' },
						},
						omschrijving: {
							label: 'Betaaltermijn',
							template: '{value} dagen · iDEAL of overmaken',
						},
						// Malformed: a label that is no string, twice.
						reference: { label: 42 },
						toelichting: { label: { nl: 'Uitleg' } },
					},
				},
			],
			pages: [
				{
					id: `klachten-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [
						{ type: 'collection', collection: `klachten-${STAMP}` },
						{ type: 'detail', collection: `klachten-${STAMP}` },
					],
				},
			],
		})
		await seed(request, 'portalCase', {
			subjectRef,
			organisation: ORGANISATION,
			reference: REFERENCE,
			caseType: 'service',
			omschrijving: '14',
			toelichting: `Te lang gewacht ${STAMP}`,
		})

		const token = await devLogin(request, subjectRef, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())
		const link = page
			.getByTestId('site-resident-menu-link')
			.filter({ hasText: PAGE_LABEL })
			.first()
		await expect(link).toBeVisible({ timeout: 30_000 })
		await link.click()

		// The table shows the one column; the category is not one of them.
		const table = page.locator('main table')
		await expect(table).toContainText(REFERENCE, { timeout: 30_000 })
		await expect(table.locator('thead')).not.toContainText('Soort klacht')

		await table
			.locator('tbody tr')
			.filter({ hasText: REFERENCE })
			.first()
			.click()
		const card = page.getByTestId('detail-card')
		await expect(card).toBeVisible({ timeout: 30_000 })

		// The category in words, the payment term in its own words.
		await expect(card).toContainText(/Soort klacht\s*Dienstverlening/)
		await expect(card).not.toContainText('service')
		await expect(card).toContainText(
			/Betaaltermijn\s*14 dagen · iDEAL of overmaken/,
		)

		// The malformed labels are gone: the schema's titles stand instead.
		await expect(card).toContainText(new RegExp(`Reference\\s*${REFERENCE}`))
		await expect(card).toContainText(
			new RegExp(`Toelichting\\s*Te lang gewacht ${STAMP}`),
		)
		await expect(card).not.toContainText('42')
		await expect(card).not.toContainText('Uitleg')
	})
})
