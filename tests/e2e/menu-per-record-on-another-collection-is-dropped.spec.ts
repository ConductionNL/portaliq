/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A contributed page that places itself in the menu per record
 * (portal-contribution-contract, REQ-SMO-020): `perRecord` is kept only on a
 * record page of the same collection.
 *
 * - "Afwezigheid", a record page of the children with `perRecord` on the
 *   children, appears in the menu under Vera and under Sam;
 * - "Cijfers", a record page of the children whose `perRecord` names the
 *   report cards, loses its `perRecord`: it appears once, not per child.
 *
 * The scenario names learniq's parentChildren and parentGrades; the same
 * declarations are made here on a portalPage stored in OpenRegister (run
 * through the server's normaliser) over portaliq's own portalCase. What is
 * real: the zuiddrecht site, the dev sign-in, the contribution, the reads and
 * the resident menu. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test menu-per-record-on-another-collection-is-dropped
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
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
const SUBJECT = `subject-per-record-${STAMP}`
const VERA = `Vera ${STAMP}`
const SAM = `Sam ${STAMP}`
const PAGES = {
	absence: `Afwezigheid ${STAMP}`,
	grades: `Cijfers ${STAMP}`,
	child: `Over het kind ${STAMP}`,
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
 * The menu links with a label.
 *
 * @param page The page.
 * @param label The label.
 * @return The links.
 */
function links(page: Page, label: string): Locator {
	return page.getByTestId('site-resident-menu-link').filter({ hasText: label })
}

/**
 * The menu group titled with a text.
 *
 * @param page The page.
 * @param title The group's title.
 * @return The group.
 */
function group(page: Page, title: string): Locator {
	return page.getByTestId('site-resident-menu-group').filter({
		has: page.locator('.pq-resident-menu__title', { hasText: title }),
	})
}

test.describe('a page per record in the menu', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test("a perRecord on the page's own collection repeats it per child; on another collection it is dropped", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-perrecord-on-another-collection-is-dropped
		// @e2e portal-contribution-contract::a-childs-page-under-mijn-kinderen
		const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
		await seed(request, 'portalCase', {
			...base,
			reference: VERA,
			caseType: 'kind',
		})
		await seed(request, 'portalCase', {
			...base,
			reference: SAM,
			caseType: 'kind',
		})
		const kinderen = `kinderen-${STAMP}`
		const cijfers = `cijfers-${STAMP}`
		await seed(request, 'portalPage', {
			label: `Gezin ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: kinderen,
					kind: 'cases',
					label: 'Kinderen',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'caseType'],
					filter: { caseType: 'kind' },
				},
				{
					id: cijfers,
					kind: 'cases',
					label: 'Cijfers',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'againstCaseId'],
					filter: { caseType: 'cijfer' },
				},
			],
			pages: [
				{
					id: `afwezigheid-${STAMP}`,
					label: PAGES.absence,
					record: { collection: kinderen, titleFields: ['reference'] },
					perRecord: kinderen,
					blocks: [
						{
							type: 'richText',
							markdown: 'Afwezigheid van het gekozen kind.',
						},
					],
				},
				{
					id: `cijfers-${STAMP}`,
					label: PAGES.grades,
					record: { collection: kinderen, titleFields: ['reference'] },
					perRecord: cijfers,
					blocks: [
						{
							type: 'richText',
							markdown: 'Cijfers van het gekozen kind.',
						},
					],
				},
				{
					id: `kind-${STAMP}`,
					label: PAGES.child,
					perRecord: kinderen,
					records: { collection: kinderen, titleFields: ['reference'] },
					blocks: [{ type: 'richText', markdown: 'Alles over dit kind.' }],
				},
			],
		})

		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())

		// The page per child: under Vera and under Sam.
		await expect(links(page, PAGES.absence)).toHaveCount(2, { timeout: 30_000 })
		await expect(
			group(page, VERA)
				.getByTestId('site-resident-menu-link')
				.filter({ hasText: PAGES.absence }),
		).toHaveCount(1)
		await expect(
			group(page, SAM)
				.getByTestId('site-resident-menu-link')
				.filter({ hasText: PAGES.absence }),
		).toHaveCount(1)

		// The perRecord on the report cards was dropped: one link, under no child.
		await expect(links(page, PAGES.grades)).toHaveCount(1)
		await expect(
			group(page, VERA)
				.getByTestId('site-resident-menu-link')
				.filter({ hasText: PAGES.grades }),
		).toHaveCount(0)
		await expect(
			group(page, SAM)
				.getByTestId('site-resident-menu-link')
				.filter({ hasText: PAGES.grades }),
		).toHaveCount(0)

		// Vera's own page from the menu: her name, and no list to choose a child.
		await group(page, VERA)
			.getByTestId('site-resident-menu-link')
			.filter({ hasText: PAGES.child })
			.click()
		const main = page.getByTestId('contribution-page')
		await expect(main).toContainText('Alles over dit kind.', { timeout: 30_000 })
		await expect(main).toContainText(VERA)
		await expect(main).not.toContainText(SAM)
		await expect(page.getByTestId('record-switcher')).toHaveCount(0)
	})
})
