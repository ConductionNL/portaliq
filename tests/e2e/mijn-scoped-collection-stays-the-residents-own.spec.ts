/*!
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
 * A second page declares itself the record page of a collection the
 * contribution does not have (portal-contribution-contract, "A page may be the
 * record page of a collection"): the normaliser drops its `record`, so it reads
 * as an ordinary page and keeps its blocks.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution (a
 * portalPage stored in OpenRegister, run through the server's normaliser),
 * the read through portaliq's collection endpoint and the cases block.
 * Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-scoped-collection-stays-the-residents-own
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-anonymous-collection-shows-what-the-public-may-read
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-page-may-be-the-record-page-of-a-collection
 */

import type { APIRequestContext, Page } from '@playwright/test'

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
const RECORD_PAGE_LABEL = `Dossierpagina ${STAMP}`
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

test.describe('a collection without anonymous', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test("lists only the rows the resident's scope field names", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-residents-own-records-stay-theirs
		await openPage(page, request, PAGE_LABEL)

		const main = page.locator('main')
		await expect(main).toContainText(OWN, { timeout: 30_000 })
		await expect(main).not.toContainText(OTHER)
		await expect(main).not.toContainText(`buurman ${STAMP}`)
	})

	test('a record page of an unknown collection is an ordinary page with its blocks', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-record-page-whose-collection-is-unknown-keeps-its-blocks-but-loses-record
		await openPage(page, request, RECORD_PAGE_LABEL)

		const main = page.locator('main')
		await expect(main).toContainText(OWN, { timeout: 30_000 })
		await expect(
			page.getByTestId('contribution-page-record-not-found'),
		).toHaveCount(0)
		await expect(page.getByRole('heading', { level: 1 })).toHaveText(
			RECORD_PAGE_LABEL,
		)
	})
})

/**
 * Store the contribution and both residents' cases once, sign the first
 * resident in and open a contributed page from the resident menu.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param label The page's menu label.
 */
async function openPage(
	page: Page,
	request: APIRequestContext,
	label: string,
): Promise<void> {
	const own = `subject-own-${STAMP}`
	const other = `subject-other-${STAMP}`
	if (created.length === 0) {
		await seed(request, 'portalPage', {
			label: `Eigen zaken ${STAMP}`,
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
			pages: [
				{
					id: `lopend-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [{ type: 'cases', collection: `zaken-${STAMP}` }],
				},
				{
					id: `dossier-${STAMP}`,
					label: RECORD_PAGE_LABEL,
					record: { collection: 'unknown' },
					blocks: [{ type: 'cases', collection: `zaken-${STAMP}` }],
				},
			],
		})
		await seed(request, 'portalCase', {
			subjectRef: own,
			organisation: ORGANISATION,
			reference: OWN,
		})
		await seed(request, 'portalCase', {
			subjectRef: other,
			organisation: ORGANISATION,
			reference: OTHER,
		})
	}

	const token = await devLogin(request, own, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	const link = page
		.getByTestId('site-resident-menu-link')
		.filter({ hasText: label })
		.first()
	await expect(link).toBeVisible({ timeout: 30_000 })
	await link.click()
}
