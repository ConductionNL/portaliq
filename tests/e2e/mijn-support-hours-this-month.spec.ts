/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-support-contract, the support hours of this month (REQ-CSP-009):
 * the scenario "Hours left this month" of ConductionNL/portaliq#5104, in the
 * browser.
 *
 * WHAT IS REAL. A CMS page on the seeded portal (ci-seed.sh) that places the
 * support-hours card exactly as the Mijn Conduction overview does, created
 * through OpenRegister's object API as the admin and deleted afterwards; the
 * dev sign-in, the site, the nlOwnBalance widget, its reader and its Dutch
 * wording.
 *
 * WHAT IS ROUTED, AND WHY. shillinq is not on the test instance, so its
 * contribution (`/portal/api/contributions`) and the visitor's
 * `mySupportHours` row are answered by the stub.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-support-hours-this-month
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { readFileSync } from 'node:fs'
import { join } from 'node:path'
import { resolveBaseURL } from './base-url.ts'
import { devLogin, seedSiteSession, SITE_PORTAL } from './portal-nav.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const ROUTE = `/e2e-supporturen-${STAMP}`

/** The support-hours card as the Mijn Conduction overview places it. */
const CARD = (
	JSON.parse(
		readFileSync(
			join(
				__dirname,
				'..',
				'..',
				'lib',
				'Settings',
				'sites',
				'mijn-conduction.json',
			),
			'utf8',
		),
	).portal.overview as Array<{
		widget?: { widgetKey: string; props: Record<string, unknown> }
	}>
).find((block) => block.widget?.props?.collection === 'mySupportHours')?.widget as {
	widgetKey: string
	props: Record<string, unknown>
}

/** shillinq's support bundles, as its contribution declares them for this visitor. */
const COLLECTIONS = [
	{
		id: 'mySupportHours',
		register: 'shillinq',
		schema: 'RetainerPool',
		scopeField: 'clientId',
		label: 'Support hours',
		listable: false,
		fields: ['includedHours', 'usedHours', 'hoursLeft', 'periodEnd'],
	},
]

/** Veldhuis Engineering's December bundle: 8 hours, 3 used. */
const DECEMBER = {
	id: 'pool-veldhuis-2026-12',
	clientId: 'org-veldhuis',
	includedHours: 8,
	usedHours: 3,
	hoursLeft: 5,
	periodEnd: '2026-12-31',
}

/** What this run created, as `schema/id`, deleted afterwards. */
const created: string[] = []

/**
 * An admin API context; seeding and cleanup only.
 *
 * @return the context; the caller disposes it
 */
async function adminApi(): Promise<APIRequestContext> {
	const basic = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
	return await request.newContext({
		baseURL: BASE,
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: `Basic ${basic}`,
			'Content-Type': 'application/json',
		},
	})
}

test.beforeAll(async () => {
	expect(CARD, 'mijn-conduction places a support-hours card').toBeTruthy()
	const api = await adminApi()
	const res = await api.post(`${OBJECTS}/page`, {
		data: {
			title: `Supporturen ${STAMP}`,
			route: ROUTE,
			portal: SITE_PORTAL,
			status: 'published',
			locale: 'nl',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'supporturen',
						widgetKey: CARD.widgetKey,
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 4,
						gridHeight: 3,
						props: CARD.props,
					},
				],
			},
		},
	})
	expect(
		res.ok(),
		`creating the page failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	created.push(`page/${row['@self']?.id ?? row.id}`)
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const ref of created.splice(0).reverse()) {
		await api.delete(`${OBJECTS}/${ref}`)
	}
	await api.dispose()
})

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

/**
 * Sign a client in, answer shillinq's read with the given bundles, and open the page.
 *
 * @param page The page.
 * @param requestContext The request fixture.
 * @param own The support bundles of the visitor's organisation.
 */
async function openOverview(
	page: Page,
	requestContext: APIRequestContext,
	own: object[],
): Promise<void> {
	const token = await devLogin(
		requestContext,
		`subject-support-hours-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'shillinq',
						collections: COLLECTIONS,
						actions: [],
						pages: [],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/shillinq\/RetainerPool(\?.*)?$/,
		(route: Route) => route.fulfill({ json: { objects: own } }),
	)
	await page.goto(
		`${SITE}?portal=${SITE_PORTAL}&route=${encodeURIComponent(ROUTE)}`,
	)
}

test.describe('the support hours of this month', () => {
	test('Hours left this month', async ({ page, request: api }) => {
		// @e2e client-support-contract::hours-left-this-month
		// @e2e client-support-contract::hours-left-this-month
		await openOverview(page, api, [DECEMBER])

		const card = page.getByTestId('nl-own-balance')
		await expect(card.getByTestId('nl-own-balance-figure')).toHaveText(
			'3 van 8 uur gebruikt',
			{ timeout: 15_000 },
		)
		await expect(card.getByTestId('nl-own-balance-until')).toHaveText(
			'Wat je niet gebruikt, vervalt op 1 jan 2027',
		)
		const link = card.getByTestId('nl-own-balance-link')
		await expect(link).toContainText('Support plus')
		await expect(link).toHaveAttribute('href', /\/bericht/)
	})
})
