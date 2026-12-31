/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The year in one download on Mijn commonground's invoices page
 * (client-support-contract, board commonground/PtInvoices): Sanne has seven
 * invoices from 2026. Under the table she reads the total for 2026 and a
 * button "Download alle facturen van 2026"; pressing it saves one zip, asked
 * of the portal's year route for exactly that year.
 *
 * What is real: shillinq's own contribution (shillinq is enabled on the test
 * instance, so `/portal/api/contributions` answers with its `salesInvoices`
 * collection, whose `documents.year` offers the year's pdfs as one zip), the
 * mijn-commonground example site with its invoices block and foot line
 * (tests/e2e/ci-seed.sh installs it), the dev sign-in, and the site's own drawing of the foot and the button.
 *
 * What is routed, because the test instance carries no invoices for Sanne's
 * organisation: her seven ARInvoice rows, and the zip the year route answers.
 * The zip itself is built server-side and proven by
 * tests/Unit/Service/CollectionYearBundleTest.php,
 * tests/Unit/Service/DocumentYearArchiveTest.php and
 * tests/Unit/Controller/PortalCollectionDocumentsControllerTest.php.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-commonground-year-download
 *
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#scenario-the-year-in-one-download
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
	acceptDownloads: true,
})

const PORTAL = 'mijn-commonground'
const FACTUREN = '/mijn/shillinq/salesInvoices'

/** The bytes of an empty zip: the end-of-central-directory record alone. */
const EMPTY_ZIP = Buffer.from([
	0x50, 0x4b, 0x05, 0x06, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0,
])

/**
 * One of Noorderwaard's monthly invoices of 2026.
 *
 * @param month The month, 1 to 12.
 * @return The ARInvoice row.
 */
function invoice(month: number): Record<string, unknown> {
	const mm = String(month).padStart(2, '0')
	return {
		id: `inv-2026-${mm}`,
		uuid: `inv-2026-${mm}`,
		invoiceNumber: `2026-1${mm}`,
		invoiceType: 'standard',
		invoiceDate: `2026-${mm}-01`,
		dueDate: `2026-${mm}-15`,
		netAmount: 1000,
		vatAmount: 210,
		grossAmount: 1210,
		currency: 'EUR',
		lifecycleState: 'paid',
	}
}

/** Seven invoices in 2026, June to December. */
const SEVEN = [6, 7, 8, 9, 10, 11, 12].map(invoice)

/**
 * Sign Sanne in on Mijn commonground with her invoices routed, and open Facturen.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param years The year route's asked years, filled as the page asks.
 */
async function openInvoices(
	page: Page,
	request: APIRequestContext,
	years: string[],
): Promise<void> {
	const token = await devLogin(
		request,
		`subject-commonground-invoices-${Date.now()}`,
		'customer',
		'conduction',
	)
	await seedSiteSession(page, token)

	// shillinq's contribution stays real; a missing provider fails here and not
	// as an empty page further on.
	const contributions = await request.get(
		'/apps/portaliq/portal/api/contributions',
		{ headers: { Authorization: `Bearer ${token}` } },
	)
	expect(contributions.ok()).toBeTruthy()
	const shillinq = ((await contributions.json()).contributions || []).find(
		(c: { app: string }) => c.app === 'shillinq',
	)
	expect(shillinq, 'shillinq must be enabled and contribute').toBeTruthy()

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
			years.push(
				new URL(route.request().url()).pathname.split('/').at(-1) || '',
			)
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

test.describe('Mijn commonground: the year in one download', () => {
	test('seven invoices of 2026: the foot shows the total for 2026 and one zip downloads them', async ({
		page,
		request,
	}) => {
		// @e2e client-support-contract::the-year-in-one-download
		const years: string[] = []
		await openInvoices(page, request, years)

		// The page shows the total for 2026: seven invoices of € 1.000 net.
		const foot = page.getByTestId('contribution-page-foot').first()
		await expect(foot).toContainText('facturen in 2026')
		await expect(foot).toContainText('Totaal 2026')
		await expect(foot.locator('strong')).toHaveText(/7\.000,00/)

		// One button for the whole year, named after it.
		const offer = page.getByTestId('contribution-page-year-download')
		const button = offer.getByRole('button', {
			name: 'Download alle facturen van 2026',
		})
		await expect(button).toBeVisible()

		// Pressing it saves one zip, asked for 2026 only.
		const [download] = await Promise.all([
			page.waitForEvent('download'),
			button.click(),
		])
		expect(download.suggestedFilename()).toMatch(/\.zip$/)
		expect(years).toEqual(['2026'])
		await expect(
			page.getByTestId('contribution-page-year-download-failed'),
		).toHaveCount(0)
	})

	test('a year route that fails says so in words, and saves nothing', async ({
		page,
		request,
	}) => {
		// @e2e client-support-contract::the-year-in-one-download
		const years: string[] = []
		await openInvoices(page, request, years)
		await page.unroute(
			'**/portal/api/collections/shillinq/ARInvoice/documents-year/*',
		)
		await page.route(
			'**/portal/api/collections/shillinq/ARInvoice/documents-year/*',
			(route: Route) =>
				route.fulfill({
					status: 500,
					json: { error: 'The zip could not be made.' },
				}),
		)

		await page
			.getByTestId('contribution-page-year-download')
			.getByRole('button', { name: 'Download alle facturen van 2026' })
			.click()

		await expect(
			page.getByTestId('contribution-page-year-download-failed'),
		).toHaveText('De download is niet gelukt.')
	})
})
