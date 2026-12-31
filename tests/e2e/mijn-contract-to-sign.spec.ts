/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-support-contract, the contract documents with signing (REQ-CSP-006):
 * the scenario "A new processing agreement to sign" of
 * ConductionNL/portaliq#5104, in the browser.
 *
 * WHAT IS REAL. A CMS page on the seeded portal (ci-seed.sh) that places the
 * "Te tekenen" list exactly as the "Je contract" block of mijn-commonground
 * does, created through OpenRegister's object API as the admin and deleted
 * afterwards; the dev sign-in, the site, the nlOwnRecordList widget, its
 * reader and its Dutch wording.
 *
 * WHAT IS ROUTED, AND WHY. filinq is not on the test instance, so its
 * contribution for the client audience (`/portal/api/contributions`, the
 * `signerSigningRequests` collection of ConductionNL/filinq#3303) and the
 * visitor's signing requests are answered by the stub.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-contract-to-sign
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
const ROUTE = `/e2e-te-tekenen-${STAMP}`

/** The "Te tekenen" list as the "Je contract" block of mijn-commonground places it. */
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
				'mijn-commonground.json',
			),
			'utf8',
		),
	).portal.blockNotes as Array<{
		title?: string
		widget?: Array<{
			widgetKey: string
			props: { sources?: Array<{ collection?: string }> }
		}>
	}>
)
	.find((note) => note.title === 'Je contract')
	?.widget?.find((widget) =>
		(widget.props.sources || []).some(
			(source) => source.collection === 'signerSigningRequests',
		),
	) as { widgetKey: string; props: Record<string, unknown> }

/** filinq's signing requests, as its contribution declares them for a client's contact. */
const COLLECTIONS = [
	{
		id: 'signerSigningRequests',
		register: 'filinq',
		schema: 'signingRequest',
		scopeField: '',
		scopeClaim: 'signerEmail',
		label: 'Documents awaiting my signature',
		listable: true,
		fields: ['documentName', 'status', 'deadline'],
	},
]

/** The processing agreement 2027, ready to sign, and last year's, signed. */
const REQUESTS = [
	{
		id: 'sr-verwerkers-2027',
		documentName: 'Verwerkersovereenkomst 2027',
		status: 'PENDING',
		deadline: '2027-01-15',
	},
	{
		id: 'sr-verwerkers-2026',
		documentName: 'Verwerkersovereenkomst 2026',
		status: 'COMPLETED',
		deadline: '2026-01-15',
	},
]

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
	expect(CARD, 'mijn-commonground places a list of papers to sign').toBeTruthy()
	const api = await adminApi()
	const res = await api.post(`${OBJECTS}/page`, {
		data: {
			title: `Te tekenen ${STAMP}`,
			route: ROUTE,
			portal: SITE_PORTAL,
			status: 'published',
			locale: 'nl',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'te-tekenen',
						widgetKey: CARD.widgetKey,
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 8,
						gridHeight: 4,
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
 * Sign a client in, answer filinq's read with the given requests, and open the page.
 *
 * @param page The page.
 * @param requestContext The request fixture.
 * @param own The signing requests that wait on the visitor.
 */
async function openContract(
	page: Page,
	requestContext: APIRequestContext,
	own: object[],
): Promise<void> {
	const token = await devLogin(
		requestContext,
		`subject-to-sign-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'filinq',
						collections: COLLECTIONS,
						actions: [],
						pages: [],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/filinq\/signingRequest(\?.*)?$/,
		(route: Route) => route.fulfill({ json: { objects: own } }),
	)
	await page.goto(
		`${SITE}?portal=${SITE_PORTAL}&route=${encodeURIComponent(ROUTE)}`,
	)
}

test.describe('the contract documents to sign', () => {
	test('A new processing agreement to sign', async ({ page, request: api }) => {
		// @e2e client-support-contract::a-new-processing-agreement-to-sign
		// @e2e client-support-contract::a-new-processing-agreement-to-sign
		await openContract(page, api, REQUESTS)

		const list = page.getByTestId('nl-own-record-list')
		const rows = list.getByTestId('nl-own-record-list-row')
		await expect(rows).toHaveCount(2, { timeout: 15_000 })

		const pending = rows.filter({ hasText: 'Verwerkersovereenkomst 2027' })
		await expect(pending).toContainText('Nieuw, teken voor 15 januari 2027')
		const open = pending.getByRole('link', {
			name: 'Verwerkersovereenkomst 2027',
		})
		await expect(open).toHaveAttribute('href', /signerSigningRequests/)

		await expect(
			rows.filter({ hasText: 'Verwerkersovereenkomst 2026' }),
		).toContainText('Getekend')
	})
})
