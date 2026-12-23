/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The order of a grouped table's groups (portal-contribution-contract, "A
 * collection MAY order its groups by their rows"):
 *
 * - with `groupOrder: rows`, sorted on the expiry date, the certificate that
 *   expires first stands on top: F-gassen (2027) above BRL 6000-21 (2028);
 * - without a group order the headings decide: BRL 6000-21 above F-gassen.
 *
 * The scenarios name learniq's employer certificates; the same declarations
 * are made here on a portalPage stored in OpenRegister (run through the
 * server's normaliser) over portaliq's own portalCase: `caseType` is the
 * course name and `legalDecisionDate` the expiry date. What is real: the
 * zuiddrecht site, the dev sign-in, the contribution, the read and the
 * grouped tables. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test collection-group-order-rows-or-headings
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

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
const SUBJECT = `subject-groups-${STAMP}`
const PAGES = { rows: `Certificaten ${STAMP}`, headings: `Op naam ${STAMP}` }
const COURSES = { gas: 'F-gassen', brl: 'BRL 6000-21' }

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
 * The certificates collection, with or without a group order.
 *
 * @param id The collection id.
 * @param extra Keys to add.
 * @return The collection.
 */
function certificates(
	id: string,
	extra: Record<string, unknown>,
): Record<string, unknown> {
	return {
		id: `${id}-${STAMP}`,
		kind: 'cases',
		label: 'Certificaten',
		register: 'portaliq',
		schema: 'portalCase',
		scopeField: 'subjectRef',
		fields: ['reference', 'caseType', 'legalDecisionDate'],
		groupByField: 'caseType',
		defaultSort: { field: 'legalDecisionDate', direction: 'asc' },
		...extra,
	}
}

/**
 * Store the contribution and the certificates, once for the file.
 *
 * @param request The request fixture.
 */
async function seedOnce(request: APIRequestContext): Promise<void> {
	if (created.length > 0) {
		return
	}
	await seed(request, 'portalPage', {
		label: `Werkgever ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		collections: [
			certificates('opvolgorde', { groupOrder: 'rows' }),
			certificates('opnaam', {}),
		],
		pages: [
			{
				id: `rijen-${STAMP}`,
				label: PAGES.rows,
				blocks: [{ type: 'collection', collection: `opvolgorde-${STAMP}` }],
			},
			{
				id: `namen-${STAMP}`,
				label: PAGES.headings,
				blocks: [{ type: 'collection', collection: `opnaam-${STAMP}` }],
			},
		],
	})
	const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
	await seed(request, 'portalCase', {
		...base,
		reference: `Jan ${STAMP}`,
		caseType: COURSES.brl,
		legalDecisionDate: '2028-03-01',
	})
	await seed(request, 'portalCase', {
		...base,
		reference: `Piet ${STAMP}`,
		caseType: COURSES.gas,
		legalDecisionDate: '2027-05-01',
	})
	await seed(request, 'portalCase', {
		...base,
		reference: `Kees ${STAMP}`,
		caseType: COURSES.brl,
		legalDecisionDate: '2028-09-01',
	})
}

/**
 * Sign the employer in, open a page and read its group headings in order.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param label The page's menu label.
 * @return The group headings.
 */
async function groupHeadings(
	page: Page,
	request: APIRequestContext,
	label: string,
): Promise<Locator> {
	await seedOnce(request)
	const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	const link = page
		.getByTestId('site-resident-menu-link')
		.filter({ hasText: label })
		.first()
	await expect(link).toBeVisible({ timeout: 30_000 })
	await link.click()
	const headings = page.getByTestId('contribution-page-group')
	await expect(headings).toHaveCount(2, { timeout: 30_000 })
	return headings
}

test.describe("the order of a grouped table's groups", () => {
	test.describe.configure({ mode: 'serial' })

	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('with groupOrder rows the certificate that expires first stands on top', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-certificate-that-expires-first-stands-on-top
		const headings = await groupHeadings(page, request, PAGES.rows)
		await expect(headings).toHaveText([COURSES.gas, COURSES.brl])
	})

	test('without a group order the headings decide', async ({ page, request }) => {
		// @e2e portal-contribution-contract::without-a-group-order-the-headings-decide
		const headings = await groupHeadings(page, request, PAGES.headings)
		await expect(headings).toHaveText([COURSES.brl, COURSES.gas])
	})
})
