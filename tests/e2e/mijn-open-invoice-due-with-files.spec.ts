/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-support-contract, invoices (REQ-CSP-007): the scenario "An open
 * invoice" of ConductionNL/portaliq#5104, in the browser. Invoice 2026-118 of
 * EUR 4.840,00 is due on 20 December; Fatima opens her documents and reads it
 * as open, its pay-by date in the warning tone, with PDF and UBL.
 *
 * WHAT IS REAL. A CMS page on the seeded portal (ci-seed.sh) that places the
 * invoices card exactly as Mijn Conduction's Documenten page does (the props of
 * `mc-docs-invoices` in lib/Settings/sites/mijn-conduction.json), created
 * through OpenRegister's object API as the admin and deleted afterwards; the
 * dev sign-in, the site, the nlOwnRecordList widget and its Dutch wording.
 *
 * WHAT IS ROUTED, AND WHY. shillinq is not on the test instance, so its
 * contribution (`/portal/api/contributions`), the visitor's own `salesInvoices`
 * row and the two released files of that row are answered by the stub.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-open-invoice-due-with-files
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-an-open-invoice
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
const ROUTE = `/e2e-open-factuur-${STAMP}`

/** The invoices card as Mijn Conduction's Documenten page places it. */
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
	).pages as Array<{
		body?: {
			widgets?: Array<{
				id: string
				widgetKey: string
				props: Record<string, unknown>
			}>
		}
	}>
)
	.flatMap((entry) => entry.body?.widgets ?? [])
	.find((widget) => widget.id === 'mc-docs-invoices')

/** shillinq's invoices, as its contribution declares them for this visitor. */
const COLLECTIONS = [
	{
		id: 'salesInvoices',
		register: 'shillinq',
		schema: 'ARInvoice',
		scopeField: 'clientId',
		label: 'Invoices',
		listable: true,
		fields: [
			'invoiceNumber',
			'invoiceDate',
			'dueDate',
			'grossAmount',
			'lifecycleState',
		],
	},
]

/** Invoice 2026-118 of EUR 4.840,00, still to pay on 20 December. */
const OPEN_INVOICE = {
	id: 'inv-2026-118',
	clientId: 'org-gemeente-zuiddrecht',
	invoiceNumber: '2026-118',
	invoiceDate: '2026-12-06',
	dueDate: '2026-12-20',
	grossAmount: 4840,
	lifecycleState: 'issued',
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
	expect(
		CARD,
		'mijn-conduction places an invoices card on its documents page',
	).toBeTruthy()
	const api = await adminApi()
	const res = await api.post(`${OBJECTS}/page`, {
		data: {
			title: `Open factuur ${STAMP}`,
			route: ROUTE,
			portal: SITE_PORTAL,
			status: 'published',
			locale: 'nl',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'facturen',
						widgetKey: CARD!.widgetKey,
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 9,
						gridHeight: 4,
						props: CARD!.props,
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
 * Sign a client in, answer shillinq's reads with the given invoices, and open the page.
 *
 * @param page The page.
 * @param requestContext The request fixture.
 * @param own The invoices of the visitor's organisation.
 */
async function openDocuments(
	page: Page,
	requestContext: APIRequestContext,
	own: object[],
): Promise<void> {
	const token = await devLogin(
		requestContext,
		`subject-open-invoice-${Date.now()}`,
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
		/\/portal\/api\/collections\/shillinq\/ARInvoice(\?.*)?$/,
		(route: Route) => route.fulfill({ json: { objects: own } }),
	)
	await page.route(
		/\/portal\/api\/collections\/shillinq\/ARInvoice\/[^/]+\/documents(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					documents: [
						{
							id: 'doc-pdf',
							title: 'factuur-2026-118.pdf',
							mimeType: 'application/pdf',
						},
						{
							id: 'doc-ubl',
							title: 'factuur-2026-118.xml',
							mimeType: 'application/xml',
						},
					],
				},
			}),
	)
	await page.goto(
		`${SITE}?portal=${SITE_PORTAL}&route=${encodeURIComponent(ROUTE)}`,
	)
}

test.describe('an invoice still to pay', () => {
	test('An open invoice', async ({ page, request: api }) => {
		// @e2e client-support-contract::an-open-invoice
		await openDocuments(page, api, [OPEN_INVOICE])

		const card = page.getByTestId('nl-own-record-list-card')
		await expect(card).toHaveCount(1, { timeout: 15_000 })
		await expect(card.getByTestId('nl-own-record-list-card-status')).toHaveText(
			'Open',
		)
		await expect(
			card.getByTestId('nl-own-record-list-card-amount'),
		).toContainText('4.840,00')

		const due = card.getByTestId('nl-own-record-list-card-due')
		await expect(due).toContainText('20')
		await expect(due).toHaveClass(/nl-own-record-list__due--warning/)

		await expect(card.getByTestId('nl-own-record-list-card-pdf')).toBeVisible()
		await expect(card.getByTestId('nl-own-record-list-card-ubl')).toBeVisible()
	})
})
