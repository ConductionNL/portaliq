/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A create action may declare a follow-up (portal-contribution-contract, "A
 * create action may run a follow-up on the record it made"):
 *
 * a create that declares `followUp: {action, collection, skipLabel, note}`
 * carries it to the form unchanged: the form offers the second button
 * "Bewaren als concept" and the note under it. (An update's `followUp` is
 * dropped by the normaliser, but the site never offers a follow-up on an
 * update either, so a browser cannot tell the two apart; that half stays
 * with PHPUnit.)
 *
 * The scenarios name learniq's `createSubmission`; the same declarations are
 * made here on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase. What is real: the zuiddrecht
 * site, the dev sign-in, the contribution, the read, the forms and the table's
 * row action. Nothing is routed and nothing is sent.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test action-follow-up-on-create-only
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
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
const SUBJECT = `subject-follow-up-${STAMP}`
const PAGES = { create: `Werk inleveren ${STAMP}` }
const SKIP = 'Bewaren als concept'
const NOTE = `Je docent ziet het pas als je het inlevert ${STAMP}.`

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
 * Store the contribution, once.
 *
 * @param request The request fixture.
 */
async function seedOnce(request: APIRequestContext): Promise<void> {
	if (created.length > 0) {
		return
	}
	const work = `werk-${STAMP}`
	const common = {
		register: 'portaliq',
		schema: 'portalCase',
		scopeField: 'subjectRef',
	}
	await seed(request, 'portalPage', {
		label: `Inleveren ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		collections: [
			{
				id: work,
				kind: 'cases',
				label: 'Werk',
				...common,
				fields: ['reference', 'toelichting'],
			},
		],
		actions: [
			{
				id: `inleveren-${STAMP}`,
				type: 'create',
				label: `Nieuw werk ${STAMP}`,
				...common,
				fields: ['reference'],
				fieldConfigs: { reference: { label: 'Titel' } },
				followUp: {
					action: `aanvullen-${STAMP}`,
					collection: work,
					skipLabel: SKIP,
					note: NOTE,
				},
				submitLabel: 'Inleveren',
			},
		],
		pages: [
			{
				id: `inleveren-${STAMP}`,
				label: PAGES.create,
				blocks: [{ type: 'action', action: `inleveren-${STAMP}` }],
			},
		],
	})
}

/**
 * Sign the student in and open a page from the menu.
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
}

test.describe('a follow-up belongs to a create action only', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('the create carries its follow-up: the second button and its note', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-hand-in-declares-its-follow-up
		await openPage(page, request, PAGES.create)
		const form = page.getByTestId('schema-form')
		await expect(form).toBeVisible({ timeout: 30_000 })
		await expect(form.getByTestId('schema-form-skip-follow-up')).toHaveText(SKIP)
		await expect(form).toContainText(NOTE)
		await expect(form.getByTestId('schema-form-submit')).toHaveText('Inleveren')
	})
})
