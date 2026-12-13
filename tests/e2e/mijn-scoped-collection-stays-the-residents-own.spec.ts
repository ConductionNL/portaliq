/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A contributed collection without `anonymous` stays scoped to the resident
 * (portal-contribution-contract, "An anonymous collection shows what the
 * public may read": every other collection MUST stay scoped to the subject).
 *
 * Two residents of the same organisation each have a case. The resident who
 * signs in sees her own case on the contributed page and never the other's.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution (a
 * portalPage stored in OpenRegister, run through the server's normaliser),
 * the read through portaliq's collection endpoint and the cases block.
 * Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-scoped-collection-stays-the-residents-own
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-anonymous-collection-shows-what-the-public-may-read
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
const PAGE_LABEL = `Lopende zaken ${STAMP}`
const OWN = `Kapvergunning eigen ${STAMP}`
const OTHER = `Kapvergunning buurman ${STAMP}`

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
	const res = await request.post(`${OR_OBJECTS}/${schema}`, { headers: ADMIN, data })
	expect(res.ok(), `OpenRegister must store the ${schema}: ${await res.text()}`).toBeTruthy()
	const body = await res.json()
	created.push(`${schema}/${(body.id ?? body['@self']?.id) as string}`)
}

test.describe('a collection without anonymous', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('lists only the rows the resident\'s scope field names', async ({ page, request }) => {
		// @e2e portal-contribution-contract::a-residents-own-records-stay-theirs
		const own = `subject-own-${STAMP}`
		const other = `subject-other-${STAMP}`
		await seed(request, 'portalPage', {
			label: `Eigen zaken ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [{
				id: `zaken-${STAMP}`,
				kind: 'cases',
				label: 'Zaken',
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
			}],
			pages: [{
				id: `lopend-${STAMP}`,
				label: PAGE_LABEL,
				blocks: [{ type: 'cases', collection: `zaken-${STAMP}` }],
			}],
		})
		await seed(request, 'portalCase', { subjectRef: own, organisation: ORGANISATION, reference: OWN })
		await seed(request, 'portalCase', { subjectRef: other, organisation: ORGANISATION, reference: OTHER })

		const token = await devLogin(request, own, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())
		const link = page.getByTestId('site-resident-menu-link').filter({ hasText: PAGE_LABEL }).first()
		await expect(link).toBeVisible({ timeout: 30_000 })
		await link.click()

		const main = page.locator('main')
		await expect(main).toContainText(OWN, { timeout: 30_000 })
		await expect(main).not.toContainText(OTHER)
		await expect(main).not.toContainText(`buurman ${STAMP}`)
	})
})
