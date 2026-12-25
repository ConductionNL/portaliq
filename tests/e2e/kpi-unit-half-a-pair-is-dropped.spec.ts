/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A figure card's unit given as half a pair is dropped
 * (portal-contribution-contract, "A figure card's unit may name its singular
 * and plural"): a card with `unit: {one: "dag"}` has no `other` form, so the
 * normaliser keeps no unit and the card shows the bare figure, where a whole
 * pair beside it keeps its unit.
 *
 * Two kpi blocks, each over one row with the figure 5: a portalPage stored in
 * OpenRegister (run through the server's normaliser) over portaliq's own
 * portalCase, the figure in `termNote`. What is real: the zuiddrecht site, the
 * dev sign-in, the contribution, the reads and the cards. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test kpi-unit-half-a-pair-is-dropped
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-figure-cards-unit-may-name-its-singular-and-plural
 */

import type { APIRequestContext } from '@playwright/test'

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
const SUBJECT = `subject-half-pair-${STAMP}`
const PAGE_LABEL = `Halve eenheid ${STAMP}`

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

test.describe('a figure card whose unit is half a pair', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('keeps no unit, and a whole pair beside it keeps its own', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::half-a-pair-is-dropped
		const units: Record<string, Record<string, string>> = {
			half: { one: 'dag' },
			heel: { one: 'dag', other: 'dagen' },
		}
		const keys = Object.keys(units)
		await seed(request, 'portalPage', {
			label: `Halve eenheden ${STAMP}`,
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
					id: `halve-${STAMP}`,
					label: PAGE_LABEL,
					blocks: keys.map((key) => ({
						type: 'kpi',
						collection: `${key}-${STAMP}`,
						label: `Dagen ${key}`,
						cards: [
							{
								field: 'termNote',
								label: 'Afwezig',
								unit: units[key],
							},
						],
					})),
				},
			],
		})
		for (const key of keys) {
			await seed(request, 'portalCase', {
				subjectRef: SUBJECT,
				organisation: ORGANISATION,
				reference: `Rij ${key} ${STAMP}`,
				caseType: `${key}-${STAMP}`,
				termNote: '5',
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

		const value = (key: string) =>
			page
				.getByTestId('kpi-block')
				.filter({ hasText: `Dagen ${key}` })
				.locator('.pq-kpi__value')
		// The whole pair reads its plural beside the figure ...
		await expect(value('heel')).toHaveText(/^\s*5\s*dagen\s*$/)
		// ... half a pair keeps no unit at all: not "dag", not "dagen".
		await expect(value('half')).toHaveText(/^\s*5\s*$/)
		await expect(value('half').locator('.pq-kpi__unit')).toHaveCount(0)
	})
})
