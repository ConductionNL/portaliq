/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The cost per month on Mijn commonground's invoices page
 * (client-support-contract REQ-CSP-007, board commonground/PtInvoices
 * "Kosten per maand"): Sanne has invoices in January and April 2026 and one
 * of December 2025. Under the table she reads "Kosten per maand in 2026" as
 * bars for January to April, and the same months and amounts as a table.
 *
 * What is real: shillinq's own contribution, the mijn-commonground example
 * site with its invoices block and foot (tests/e2e/ci-seed.sh installs it),
 * the dev sign-in, and the site's own drawing of the months.
 *
 * What is routed, because the test instance carries no invoices for Sanne's
 * organisation: her ARInvoice rows. The adding up is proven by
 * tests/foot-cost-per-month.spec.mjs, the foot's normaliser by
 * PortalBlockLayoutFootTest.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-commonground-cost-per-month
 *
 * @spec openspec/changes/client-support-contract/specs/portal-contribution-contract/spec.md#scenario-the-cost-per-month-of-the-year
 */

import type { Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = 'mijn-commonground'
const FACTUREN = '/mijn/shillinq/salesInvoices'

/**
 * One of Noorderwaard's invoices.
 *
 * @param date The invoice date.
 * @param netAmount The amount without VAT.
 * @return The ARInvoice row.
 */
function invoice(date: string, netAmount: number): Record<string, unknown> {
	return {
		id: `inv-${date}`,
		uuid: `inv-${date}`,
		invoiceNumber: `F-${date}`,
		invoiceType: 'standard',
		invoiceDate: date,
		dueDate: date,
		netAmount,
		vatAmount: netAmount * 0.21,
		grossAmount: netAmount * 1.21,
		currency: 'EUR',
		lifecycleState: 'paid',
	}
}

const ROWS = [
	invoice('2026-01-01', 1340),
	invoice('2026-04-01', 2680),
	invoice('2025-12-01', 999),
]

test.describe('Mijn commonground: the cost per month', () => {
	test('January to April 2026 as bars and as a table, without December 2025', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-cost-per-month-of-the-year
		const token = await devLogin(
			request,
			`subject-commonground-months-${Date.now()}`,
			'customer',
			'conduction',
		)
		await seedSiteSession(page, token)
		await page.route(
			'**/portal/api/collections/shillinq/ARInvoice?*',
			(route: Route) =>
				route.fulfill({
					json: {
						register: 'shillinq',
						schema: 'ARInvoice',
						objects: ROWS,
					},
				}),
		)
		await page.goto(
			`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(FACTUREN)}`,
		)

		const months = page.getByTestId('contribution-page-monthly-costs')
		await expect(
			months.getByRole('heading', { name: 'Kosten per maand in 2026' }),
		).toBeVisible()
		await expect(months.locator('.pq-monthly-costs__month')).toHaveCount(4)

		const table = page.getByTestId('contribution-page-monthly-costs-table')
		await table.getByText('Toon als tabel').click()
		const rows = table.locator('tbody tr')
		await expect(rows).toHaveCount(4)
		await expect(rows.nth(0)).toContainText('januari')
		await expect(rows.nth(0)).toContainText('1.340,00')
		await expect(rows.nth(1)).toContainText('februari')
		await expect(rows.nth(1)).toContainText('0,00')
		await expect(rows.nth(3)).toContainText('april')
		await expect(rows.nth(3)).toContainText('2.680,00')
		await expect(table).not.toContainText('december')
	})
})
