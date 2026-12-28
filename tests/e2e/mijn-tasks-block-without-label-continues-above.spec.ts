/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A tasks block without a label continues the block above it
 * (portal-contribution-contract, "A tasks block without a label continues the
 * block above it"): on the overview, "Wat u nog moet doen" over the
 * conversations and, after it, a tasks block without a label over the
 * permission slips.
 *
 * - With one open conversation and one open permission slip, "Wat u nog moet
 *   doen" stands once, with both tasks under it.
 * - With nothing open, the second block shows nothing: "U hoeft nu niets te
 *   doen" stands once, under the first heading, not twice.
 *
 * The scenarios name learniq's guardian overview; the same declarations are
 * made here on a `home` portalPage stored in OpenRegister (run through the
 * server's normaliser) over portaliq's own portalCase: a conversation is a
 * case of kind `gesprek`, a permission slip one of kind `toestemming`. What is
 * real: the zuiddrecht site, the dev sign-in, the contribution, the reads and
 * the overview. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-tasks-block-without-label-continues-above
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-tasks-block-without-a-label-continues-the-block-above-it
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
const HEADING = `Wat u nog moet doen ${STAMP}`
const BUSY = `subject-busy-${STAMP}`
const IDLE = `subject-idle-${STAMP}`
const TASKS = {
	conversation: `Kies een gesprekstijd ${STAMP}`,
	slip: `Toestemming schoolreis ${STAMP}`,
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

/**
 * Store the overview and the busy guardian's two open tasks, once.
 *
 * @param request The request fixture.
 */
async function seedOnce(request: APIRequestContext): Promise<void> {
	if (created.length > 0) {
		return
	}
	await seed(request, 'portalPage', {
		label: `Overzicht ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		collections: [
			collection('gesprekken', 'gesprek'),
			collection('toestemmingen', 'toestemming'),
		],
		pages: [
			{
				id: `overzicht-${STAMP}`,
				label: `Overzicht ${STAMP}`,
				home: true,
				menu: false,
				blocks: [
					{
						type: 'tasks',
						collection: `gesprekken-${STAMP}`,
						label: HEADING,
						titleFields: ['reference'],
					},
					{
						type: 'tasks',
						collection: `toestemmingen-${STAMP}`,
						titleFields: ['reference'],
					},
				],
			},
		],
	})
	const base = { subjectRef: BUSY, organisation: ORGANISATION }
	await seed(request, 'portalCase', {
		...base,
		reference: TASKS.conversation,
		caseType: 'gesprek',
	})
	await seed(request, 'portalCase', {
		...base,
		reference: TASKS.slip,
		caseType: 'toestemming',
	})
}

/**
 * Sign a guardian in and open the overview.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param subjectRef The guardian.
 */
async function openOverview(
	page: Page,
	request: APIRequestContext,
	subjectRef: string,
): Promise<void> {
	await seedOnce(request)
	const token = await devLogin(request, subjectRef, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	await expect(page.getByRole('heading', { name: HEADING })).toBeVisible({
		timeout: 30_000,
	})
}

test.describe('a tasks block without a label', () => {
	test.describe.configure({ mode: 'serial' })

	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('reads under the heading above it: one heading, both tasks', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-conversations-and-the-permission-slips-under-one-heading
		await openOverview(page, request, BUSY)
		const main = page.locator('main')
		await expect(main.getByText(TASKS.conversation)).toBeVisible({
			timeout: 30_000,
		})
		await expect(main.getByText(TASKS.slip)).toBeVisible({ timeout: 30_000 })
		await expect(page.getByRole('heading', { name: HEADING })).toHaveCount(1)

		// Both tasks read under that one heading: the slip block draws no heading of its own.
		const headings = await main.locator('h2, h3').allInnerTexts()
		const at = headings.indexOf(HEADING)
		expect(at).toBeGreaterThanOrEqual(0)
		expect(headings.slice(at + 1).filter((text) => text.trim() !== '')).toEqual(
			[],
		)
		await expect(main.getByText('U hoeft nu niets te doen')).toHaveCount(0)
	})

	test('shows nothing when it has no rows: no second empty sentence', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::no-permission-slip-to-answer
		await openOverview(page, request, IDLE)
		const main = page.locator('main')
		await expect(
			main.getByText('U hoeft nu niets te doen', { exact: false }),
		).toHaveCount(1, { timeout: 30_000 })
		await expect(page.getByRole('heading', { name: HEADING })).toHaveCount(1)
	})
})
