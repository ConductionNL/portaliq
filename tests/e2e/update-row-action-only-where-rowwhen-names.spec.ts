/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * An update row action is shown only on the rows its `rowWhen` names
 * (portal-contribution-contract, REQ-URC-001): a cancel action with
 * `rowWhen: {field: status, in: [booked, acknowledged]}` on a table of five
 * times (booked, acknowledged, completed, cancelled, declined) shows its
 * button on the booked and the acknowledged row only.
 *
 * The scenario names learniq's `cancelConferenceTime`; the same declaration is
 * made here on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase, `status` standing for the
 * time's lifecycle. What is real: the zuiddrecht site, the dev sign-in, the
 * contribution, the read and the table with its row actions. Nothing is
 * routed and nothing is sent.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test update-row-action-only-where-rowwhen-names
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-update-row-action-must-be-shown-only-on-the-rows-its-rowwhen-names-req-urc-001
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
const SUBJECT = `subject-rowwhen-${STAMP}`
const PAGE_LABEL = `Gesprekstijden ${STAMP}`
const CANCEL = 'Deze tijd annuleren'
const LIFECYCLES = ['booked', 'acknowledged', 'completed', 'cancelled', 'declined']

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
 * The reference of the time in one lifecycle.
 *
 * @param lifecycle The lifecycle.
 * @return The reference.
 */
function timeOf(lifecycle: string): string {
	return `Tijd ${lifecycle} ${STAMP}`
}

test.describe('an update row action and its rowWhen', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('the cancel shows only on a booked and an acknowledged time', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-guardian-sees-the-cancel-only-on-a-time-that-can-still-be-cancelled
		await seed(request, 'portalPage', {
			label: `Tijden ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				{
					id: `tijden-${STAMP}`,
					kind: 'cases',
					label: 'Gesprekstijden',
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'status'],
					rowActions: [`annuleren-${STAMP}`],
				},
			],
			actions: [
				{
					id: `annuleren-${STAMP}`,
					type: 'update',
					label: CANCEL,
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: [],
					set: { status: 'cancelled' },
					rowWhen: { field: 'status', in: ['booked', 'acknowledged'] },
				},
			],
			pages: [
				{
					id: `tijden-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [{ type: 'collection', collection: `tijden-${STAMP}` }],
				},
			],
		})
		for (const lifecycle of LIFECYCLES) {
			await seed(request, 'portalCase', {
				subjectRef: SUBJECT,
				organisation: ORGANISATION,
				reference: timeOf(lifecycle),
				status: lifecycle,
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

		const rows = page.locator('main table tbody tr')
		await expect(rows).toHaveCount(LIFECYCLES.length, { timeout: 30_000 })
		for (const lifecycle of LIFECYCLES) {
			const row = rows.filter({ hasText: timeOf(lifecycle) })
			const shows = lifecycle === 'booked' || lifecycle === 'acknowledged'
			await expect(
				row.getByRole('button', { name: CANCEL }),
				`${lifecycle}: the cancel ${shows ? 'shows' : 'is gone'}`,
			).toHaveCount(shows ? 1 : 0)
		}
	})
})
