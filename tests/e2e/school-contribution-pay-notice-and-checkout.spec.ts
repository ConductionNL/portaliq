/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A guardian pays a school contribution from its row (portal-contribution-
 * contract): the row's notice shows on the detail card and in the confirm
 * step, the pay button shows only on the rows its `rowWhen` names, and a 2xx
 * answer carrying an https `checkoutUrl` sends the browser there.
 *
 * What is real: the site, the dev sign-in, the stored contribution (normalised
 * by the server), the collection route, the table, the detail card and the
 * confirm step. The contributing app's own fields (`state`, `invoiceNote`)
 * are merged into the collection answer by reference, because portaliq's
 * `portalCase` does not declare them; the row-scoped forward and the checkout
 * page are stubbed (no shillinq runs here).
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test school-contribution-pay-notice-and-checkout
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { PORTAL_API, seedSiteSession, siteAddress } from './portal-nav.ts'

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
const SUBJECT = `subject-pay-${STAMP}`
const PAGE_LABEL = `Bijdragen ${STAMP}`
const PAY = 'Betaal bijdrage'
const NOTICE =
	'Deze bijdrage is vrijwillig. Uw kind doet mee, of u nu betaalt of niet.'
const CHECKOUT = 'https://pay.example.nl/checkout/abc'

const VOLUNTARY = `Schoolreis ${STAMP}`
const COMPULSORY = `Boekengeld ${STAMP}`
const PAID = `Sportdag ${STAMP}`

/** The contributing app's fields per row reference. */
const EXTRA: Record<string, Record<string, unknown>> = {
	[VOLUNTARY]: { state: 'issued', invoiceNote: NOTICE },
	[COMPULSORY]: { state: 'issued', invoiceNote: '' },
	[PAID]: { state: 'paid', invoiceNote: '' },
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
 * Seed the contribution and the three contributions, sign in and open the page.
 *
 * @param page The page.
 * @param request The request fixture.
 */
async function openContributions(
	page: Page,
	request: APIRequestContext,
): Promise<void> {
	await seed(request, 'portalPage', {
		label: `Bijdragen ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		collections: [
			{
				id: `bijdragen-${STAMP}`,
				kind: 'cases',
				label: 'Bijdragen',
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: ['reference', 'state', 'invoiceNote'],
				columns: [{ field: 'reference', label: 'Bijdrage' }],
				noticeField: 'invoiceNote',
				rowActions: [`pay-${STAMP}`],
			},
		],
		actions: [
			{
				id: `pay-${STAMP}`,
				type: 'endpoint',
				label: PAY,
				endpoint: '/apps/portaliq/e2e/pay-contribution',
				rowField: 'invoiceId',
				rowWhen: {
					field: 'state',
					in: ['issued', 'partially-paid', 'overdue'],
				},
			},
		],
		pages: [
			{
				id: `bijdragen-${STAMP}`,
				label: PAGE_LABEL,
				blocks: [
					{ type: 'collection', collection: `bijdragen-${STAMP}` },
					{ type: 'detail', collection: `bijdragen-${STAMP}` },
				],
			},
		],
	})
	for (const reference of [VOLUNTARY, COMPULSORY, PAID]) {
		await seed(request, 'portalCase', {
			subjectRef: SUBJECT,
			organisation: ORGANISATION,
			reference,
		})
	}
	await page.route(
		'**/portal/api/collections/portaliq/portalCase**',
		async (route: Route) => {
			if (route.request().method() !== 'GET') {
				await route.continue()
				return
			}
			const response = await route.fetch()
			const body = await response.json().catch(() => null)
			const merge = (value: unknown): unknown => {
				if (Array.isArray(value)) {
					return value.map(merge)
				}
				if (value && typeof value === 'object') {
					const row = Object.fromEntries(
						Object.entries(value as Record<string, unknown>).map(
							([k, v]) => [k, merge(v)],
						),
					)
					const extra = EXTRA[String(row.reference ?? '')]
					return extra ? { ...row, ...extra } : row
				}
				return value
			}
			await route.fulfill({ response, json: merge(body) })
		},
	)
	const login = await request.post(`${PORTAL_API}/session/dev-login`, {
		data: {
			subjectRef: SUBJECT,
			audience: AUDIENCE,
			organisation: ORGANISATION,
		},
	})
	expect(
		login.ok(),
		'dev-login must be enabled (see tests/e2e/ci-seed.sh)',
	).toBeTruthy()
	const { token } = await login.json()
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	const link = page
		.getByTestId('site-resident-menu-link')
		.filter({ hasText: PAGE_LABEL })
		.first()
	await expect(link).toBeVisible({ timeout: 30_000 })
	await link.click()
	await expect(page.locator('main table')).toContainText(VOLUNTARY, {
		timeout: 30_000,
	})
}

test.describe('a guardian pays a school contribution from its row', () => {
	test.afterEach(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('the notice shows on the card and in the confirm step, and only on the voluntary one', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-voluntary-contribution-says-so-before-the-guardian-pays
		await openContributions(page, request)
		const rows = page.locator('main table tbody tr')

		await rows.filter({ hasText: VOLUNTARY }).first().click()
		const card = page.getByTestId('detail-card')
		await expect(card).toContainText(VOLUNTARY)
		await expect(
			card.getByRole('status').filter({ hasText: NOTICE }),
		).toBeVisible()

		await rows
			.filter({ hasText: VOLUNTARY })
			.getByTestId('collection-table-action')
			.click()
		const dialog = page.getByTestId('rowaction-confirm')
		await expect(
			dialog.getByRole('status').filter({ hasText: NOTICE }),
		).toBeVisible()
		await dialog
			.getByRole('button', { name: /annuleren|cancel|sluiten/i })
			.first()
			.click()
			.catch(() => undefined)

		await page.reload()
		await rows.filter({ hasText: COMPULSORY }).first().click()
		await expect(page.getByTestId('detail-card')).toContainText(COMPULSORY)
		await expect(page.getByTestId('detail-card')).not.toContainText(NOTICE)
		await rows
			.filter({ hasText: COMPULSORY })
			.getByTestId('collection-table-action')
			.click()
		await expect(page.getByTestId('rowaction-confirm')).not.toContainText(NOTICE)
	})

	test('only the issued rows show the pay button', async ({ page, request }) => {
		await openContributions(page, request)
		const rows = page.locator('main table tbody tr')
		await expect(
			rows.filter({ hasText: VOLUNTARY }).getByRole('button', { name: PAY }),
		).toHaveCount(1)
		await expect(
			rows.filter({ hasText: COMPULSORY }).getByRole('button', { name: PAY }),
		).toHaveCount(1)
		await expect(
			rows.filter({ hasText: PAID }).getByRole('button', { name: PAY }),
		).toHaveCount(0)
	})

	test('pressing pay and confirming goes to the checkout the answer names', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-guardian-goes-to-the-checkout-for-a-contribution
		await openContributions(page, request)
		await page.route(`**/actions/pay-${STAMP}?**`, async (route: Route) => {
			await route.fulfill({
				status: 200,
				contentType: 'application/json',
				body: JSON.stringify({ checkoutUrl: CHECKOUT }),
			})
		})
		await page.route('https://pay.example.nl/**', async (route: Route) => {
			await route.fulfill({
				status: 200,
				contentType: 'text/html',
				body: '<title>Checkout</title><p>Afrekenen</p>',
			})
		})
		await page
			.locator('main table tbody tr')
			.filter({ hasText: COMPULSORY })
			.getByTestId('collection-table-action')
			.click()
		await page
			.getByTestId('rowaction-confirm')
			.getByTestId('rowaction-continue')
			.click()
		await page.waitForURL(CHECKOUT, { timeout: 30_000 })
		await expect(page.getByText('Afrekenen')).toBeVisible()
	})
})
