/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A collection block may link to another page beside its heading
 * (portal-contribution-contract, "A collection block may link to another page
 * beside its heading"): a rows block "Geld en subsidie" with `headLink
 * {label: Facturen, page: facturen}` draws "Facturen" beside its heading, and
 * a click opens the invoices page inside the site. A block whose `headLink`
 * has no label draws its heading alone.
 *
 * The scenario names planninq's project money linking to shillinq's invoices;
 * the same declarations are made here on a portalPage stored in OpenRegister
 * (run through the server's normaliser) over portaliq's own portalCase, both
 * pages in one contribution. What is real: the zuiddrecht site, the dev
 * sign-in, the contribution, the reads, the rows and the link. Nothing is
 * routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test rows-head-link-beside-the-heading
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-link-to-another-page-beside-its-heading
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
const SUBJECT = `subject-head-link-${STAMP}`
const PAGES = { project: `Mijn project ${STAMP}`, invoices: `Facturen ${STAMP}` }
const HEADINGS = { money: `Geld en subsidie ${STAMP}`, plain: `Planning ${STAMP}` }
const INVOICE = `Factuur 2026-118 ${STAMP}`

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
 * A cases collection on portalCase narrowed to one kind of case.
 *
 * @param id The collection id.
 * @param caseType The kind of case.
 * @return The collection.
 */
function collection(id: string, caseType: string): Record<string, unknown> {
	return {
		id: `${id}-${STAMP}`,
		kind: 'cases',
		label: id,
		register: 'portaliq',
		schema: 'portalCase',
		scopeField: 'subjectRef',
		fields: ['reference', 'caseType'],
		filter: { caseType },
	}
}

test.describe("a link beside a rows block's heading", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('"Facturen" stands beside "Geld en subsidie" and opens the invoices', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-projects-money-links-to-the-invoices
		const rows = (
			id: string,
			label: string,
			headLink: Record<string, unknown>,
		) => ({
			type: 'collection',
			collection: `${id}-${STAMP}`,
			label,
			display: 'rows',
			titleFields: ['reference'],
			headLink,
		})
		await seed(request, 'portalPage', {
			label: `Project ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				collection('geld', 'geld'),
				collection('facturen', 'factuur'),
			],
			pages: [
				{
					id: `project-${STAMP}`,
					label: PAGES.project,
					blocks: [
						rows('geld', HEADINGS.money, {
							label: 'Facturen',
							page: `facturen-${STAMP}`,
						}),
						// No label: the heading stands alone.
						rows('geld', HEADINGS.plain, { page: `facturen-${STAMP}` }),
					],
				},
				{
					id: `facturen-${STAMP}`,
					label: PAGES.invoices,
					blocks: [
						{
							type: 'collection',
							collection: `facturen-${STAMP}`,
							label: 'Facturen',
						},
					],
				},
			],
		})
		const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
		await seed(request, 'portalCase', {
			...base,
			reference: `Subsidie warmtepomp ${STAMP}`,
			caseType: 'geld',
		})
		await seed(request, 'portalCase', {
			...base,
			reference: INVOICE,
			caseType: 'factuur',
		})

		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())
		const link = page
			.getByTestId('site-resident-menu-link')
			.filter({ hasText: PAGES.project })
			.first()
		await expect(link).toBeVisible({ timeout: 30_000 })
		await link.click()

		// "Facturen" beside "Geld en subsidie"; the block without a label has no link.
		const money = page
			.locator('.pq-date-rows__head')
			.filter({ hasText: HEADINGS.money })
		await expect(
			money.getByRole('heading', { name: HEADINGS.money }),
		).toBeVisible({ timeout: 30_000 })
		await expect(money.getByTestId('mijn-date-rows-head-link')).toHaveText(
			'Facturen',
		)
		await expect(
			page.getByRole('heading', { name: HEADINGS.plain }),
		).toBeVisible()
		await expect(page.getByTestId('mijn-date-rows-head-link')).toHaveCount(1)

		// A click opens the invoices page inside the site.
		const before = page.url().split('?')[0]
		await money.getByTestId('mijn-date-rows-head-link').click()
		await expect(page.getByRole('heading', { level: 1 })).toHaveText(
			PAGES.invoices,
			{ timeout: 30_000 },
		)
		await expect(page.getByTestId('contribution-page')).toContainText(INVOICE)
		expect(page.url().split('?')[0]).toBe(before)
	})
})
