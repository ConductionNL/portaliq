/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A contributed table page with a detail and a case block
 * (portal-contribution-contract):
 *
 * - "A field without a declared column must read its value labels": a
 *   collection without `columns` whose `fieldConfigs.status.valueLabels`
 *   maps `approved` to "Goedgekeurd" reads "Goedgekeurd" in the status cell;
 * - "Mijn zaken still asks once": a page with a `collection`, a `detail` and
 *   a `citizenCase` block on one collection asks "Kies een item." once while
 *   no row is chosen.
 *
 * The scenarios name learniq's absences and dossiq's Mijn zaken; the same
 * declarations are made here on a portalPage stored in OpenRegister (run
 * through the server's normaliser) over portaliq's own portalCase. What is
 * real: the zuiddrecht site, the dev sign-in, the contribution, the read, the
 * table and the blocks under it. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test collection-table-value-labels-and-one-choose-prompt
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-field-without-a-declared-column-must-read-its-value-labels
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
const SUBJECT = `subject-table-${STAMP}`
const PAGE_LABEL = `Afwezigheid ${STAMP}`
const REPORT = `Ziekmelding ${STAMP}`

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

test.describe('a table page with a detail and a case block', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('the status cell reads its value label, and the page asks to choose once', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::an-absence-list-without-columns
		// @e2e portal-contribution-contract::mijn-zaken-still-asks-once
		await seed(request, 'portalPage', {
			label: `Tabel ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: `afwezig-${STAMP}`,
					kind: 'cases',
					label: 'Afwezigheid',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'status'],
					fieldConfigs: {
						status: { valueLabels: { approved: 'Goedgekeurd' } },
					},
				},
			],
			pages: [
				{
					id: `afwezig-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [
						{ type: 'collection', collection: `afwezig-${STAMP}` },
						{ type: 'detail', collection: `afwezig-${STAMP}` },
						{ type: 'citizenCase', collection: `afwezig-${STAMP}` },
					],
				},
			],
		})
		await seed(request, 'portalCase', {
			subjectRef: SUBJECT,
			organisation: ORGANISATION,
			reference: REPORT,
			status: 'approved',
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

		// The status cell reads the value label.
		const row = page.locator('main table tbody tr').filter({ hasText: REPORT })
		await expect(row).toBeVisible({ timeout: 30_000 })
		await expect(row).toContainText('Goedgekeurd')
		await expect(row).not.toContainText('approved')

		// No row chosen: the page asks once. The detail card says "Kies een
		// item."; the case block, which would say "Kies een zaak.", stays quiet.
		const main = page.locator('main')
		await expect(main.getByText('Kies een item.', { exact: true })).toHaveCount(
			1,
		)
		await expect(main.getByText(/^Kies een (item|zaak)\.$/)).toHaveCount(1)
	})
})
