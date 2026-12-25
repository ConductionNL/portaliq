/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A figure card's unit names its singular and plural
 * (portal-contribution-contract, "A figure card's unit may name its singular
 * and plural"): a card with `unit: {one: "dag", other: "dagen"}` says "1 dag"
 * beside a figure of 1, and "dagen" beside 0, 5 and a row that holds none.
 *
 * Four kpi blocks, each over one row: a portalPage stored in OpenRegister (run
 * through the server's normaliser) over portaliq's own portalCase, the figure
 * in `termNote`. What is real: the zuiddrecht site, the dev sign-in, the
 * contribution, the reads and the cards. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test kpi-unit-singular-and-plural
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-figure-cards-unit-may-name-its-singular-and-plural
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1400 },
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
const SUBJECT = `subject-units-${STAMP}`
const PAGE_LABEL = `Afwezigheid ${STAMP}`
/** The figure of each block's one row; `null` is a row that holds none. */
const FIGURES: Record<string, string | null> = {
	een: '1',
	nul: '0',
	vijf: '5',
	geen: null,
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
 * The value line (figure and unit) of the block labelled with a key.
 *
 * @param page The page.
 * @param key The block's key.
 * @return The value line.
 */
function valueOf(page: Page, key: string): Locator {
	return page
		.getByTestId('kpi-block')
		.filter({ hasText: `Dagen ${key}` })
		.locator('.pq-kpi__value')
}

test.describe("a figure card's unit, one or other", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('"1 dag", and "dagen" beside 0, 5 and no figure', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::one-day-reads-singular
		// @e2e portal-contribution-contract::any-other-figure-reads-plural
		const keys = Object.keys(FIGURES)
		await seed(request, 'portalPage', {
			label: `Eenheden ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: keys.map((key) => ({
				id: `${key}-${STAMP}`,
				kind: 'cases',
				label: key,
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: ['reference', 'termNote'],
				filter: { caseType: `${key}-${STAMP}` },
			})),
			pages: [
				{
					id: `afwezig-${STAMP}`,
					label: PAGE_LABEL,
					blocks: keys.map((key) => ({
						type: 'kpi',
						collection: `${key}-${STAMP}`,
						label: `Dagen ${key}`,
						cards: [
							{
								field: 'termNote',
								label: 'Afwezig',
								unit: { one: 'dag', other: 'dagen' },
							},
						],
					})),
				},
			],
		})
		for (const key of keys) {
			const figure = FIGURES[key]
			await seed(request, 'portalCase', {
				subjectRef: SUBJECT,
				organisation: ORGANISATION,
				reference: `Rij ${key} ${STAMP}`,
				caseType: `${key}-${STAMP}`,
				...(figure === null ? {} : { termNote: figure }),
			})
		}

		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())
		const link = page
			.getByTestId('site-resident-menu-link')
			.filter({ hasText: PAGE_LABEL })
			.first()
		await expect(link).toBeVisible({ timeout: 30_000 })
		await link.click()
		await expect(page.getByTestId('kpi-card')).toHaveCount(keys.length, {
			timeout: 30_000,
		})

		await expect(valueOf(page, 'een')).toHaveText(/^\s*1\s*dag\s*$/)
		await expect(valueOf(page, 'nul')).toHaveText(/^\s*0\s*dagen\s*$/)
		await expect(valueOf(page, 'vijf')).toHaveText(/^\s*5\s*dagen\s*$/)
		await expect(valueOf(page, 'geen').locator('.pq-kpi__unit')).toHaveText(
			'dagen',
		)
	})
})
