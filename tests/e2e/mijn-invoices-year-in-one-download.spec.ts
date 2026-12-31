/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-support-contract, invoices (REQ-CSP-007): the scenario "The year in
 * one download" of ConductionNL/portaliq#5104, in the browser. Seven invoices
 * of 2026; Sanne downloads all and gets one zip, and the page shows the total
 * for 2026.
 *
 * WHAT IS REAL. The mijn-commonground example site (installed through the admin
 * API when the instance lacks it) with the invoices page and its foot as the
 * site declares them (`foot.download`), the dev sign-in, the site's own drawing
 * of the table, the foot and the download button, and the browser's download.
 *
 * WHAT IS ROUTED, AND WHY. shillinq is not on the test instance, so its
 * contribution, the visitor's seven `ARInvoice` rows and the year's zip are
 * answered by the stub. That the server packs the right files is proven by
 * tests/Unit/Service/DocumentYearArchiveTest.php and
 * tests/Unit/Controller/PortalCollectionDocumentsControllerTest.php.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-invoices-year-in-one-download
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-year-in-one-download
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	timezoneId: 'Europe/Amsterdam',
	serviceWorkers: 'block',
})

const PORTAL = 'mijn-commonground'
const ADMIN = Buffer.from(
	`${process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'}:${process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'}`,
).toString('base64')
const FACTUREN = '/mijn/shillinq/salesInvoices'

const INVOICES = {
	id: 'salesInvoices',
	register: 'shillinq',
	schema: 'ARInvoice',
	scopeField: 'clientId',
	label: 'Invoices',
	listable: true,
}

/** Seven invoices of 2026, EUR 1.000,00 each, one a month from June. */
const SEVEN = Array.from({ length: 7 }, (_, index) => ({
	id: `inv-2026-${index + 1}`,
	invoiceNumber: `2026-${String(index + 1).padStart(3, '0')}`,
	invoiceDate: `2026-${String(index + 6).padStart(2, '0')}-01`,
	netAmount: 1000,
	grossAmount: 1210,
	lifecycleState: 'paid',
}))

/** A zip holding nothing: its end-of-central-directory record only. */
const EMPTY_ZIP = Buffer.from([
	0x50, 0x4b, 0x05, 0x06, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
])

/**
 * Install the example site through the admin API when it is not there yet.
 *
 * @param request The request fixture.
 */
async function ensureSite(request: APIRequestContext): Promise<void> {
	const site = await request.get(
		`/apps/portaliq/api/content/site?portal=${PORTAL}`,
	)
	if (site.ok() && (await site.json()).slug === PORTAL) {
		return
	}
	const res = await request.post(
		`/apps/portaliq/api/example-sites/${PORTAL}/install`,
		{
			headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		},
	)
	expect(res.ok(), `example site ${PORTAL} must install`).toBeTruthy()
}

/**
 * Sign Sanne in on Mijn commonground and open the invoices page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param zipRequests Collects the path of every year zip the page asks for.
 */
async function openInvoices(
	page: Page,
	request: APIRequestContext,
	zipRequests: string[],
): Promise<void> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-year-download-${Date.now()}`,
		'client',
		'conduction',
	)
	await seedSiteSession(page, token)

	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'shillinq',
						collections: [INVOICES],
						actions: [],
						pages: [
							{
								id: 'salesInvoices',
								label: 'Facturen',
								blocks: [
									{
										type: 'collection',
										collection: 'salesInvoices',
									},
								],
							},
						],
					},
				],
			},
		}),
	)
	await page.route(
		'**/portal/api/collections/shillinq/ARInvoice?*',
		(route: Route) =>
			route.fulfill({
				json: { register: 'shillinq', schema: 'ARInvoice', objects: SEVEN },
			}),
	)
	await page.route(
		'**/portal/api/collections/shillinq/ARInvoice/documents-year/*',
		(route: Route) => {
			zipRequests.push(new URL(route.request().url()).pathname)
			return route.fulfill({
				status: 200,
				headers: {
					'Content-Type': 'application/zip',
					'Content-Disposition':
						'attachment; filename="facturen-2026.zip"',
				},
				body: EMPTY_ZIP,
			})
		},
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(FACTUREN)}`,
	)
}

test.describe('the invoices of a year', () => {
	test('The year in one download', async ({ page, request }) => {
		// @e2e client-support-contract::the-year-in-one-download
		const zipRequests: string[] = []
		await openInvoices(page, request, zipRequests)

		const foot = page.getByTestId('contribution-page-foot')
		await expect(foot).toContainText('7 van 7 facturen in 2026', {
			timeout: 15_000,
		})
		await expect(foot).toContainText('Totaal 2026')
		await expect(foot).toContainText(/7\.000,00/)

		const button = page
			.getByTestId('contribution-page-year-download')
			.getByRole('button', { name: 'Download alle facturen van 2026' })
		await expect(button).toBeVisible()
		const [download] = await Promise.all([
			page.waitForEvent('download'),
			button.click(),
		])
		expect(download.suggestedFilename()).toMatch(/\.zip$/)
		expect(zipRequests).toHaveLength(1)
		expect(zipRequests[0]).toMatch(/\/documents-year\/2026$/)
		await expect(
			page.getByTestId('contribution-page-year-download-failed'),
		).toHaveCount(0)
	})
})
