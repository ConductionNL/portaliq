/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * operate-availability-report: an administrator opens Reports, chooses
 * Availability and reads a portal's last twelve months, its outages and how
 * it is measured, and can download the CSV.
 *
 * Runs on the seed of seed-cms.sh (the portal open-tilburg). Seeds one daily
 * record and one outage in last month through the object API, and removes
 * them again. The probe job, the gap arithmetic and retention are pinned by
 * AvailabilityProbeJobTest and AvailabilityRollupTest.
 */

import { expect, test } from '@playwright/test'
import { ADMIN_HEADERS, APP, ENABLED, login, OR_OBJECTS } from './lib/traffic.ts'

/**
 * The tenth of last month, as YYYY-MM-DD.
 *
 * @return The date.
 */
function lastMonthsTenth(): string {
	const now = new Date()
	const day = new Date(Date.UTC(now.getUTCFullYear(), now.getUTCMonth() - 1, 10))
	return day.toISOString().slice(0, 10)
}

test.describe('operate-availability-report', () => {
	const created: Array<{ schema: string; id: string }> = []
	const date = lastMonthsTenth()

	test.beforeAll(async ({ request }) => {
		for (const [schema, data] of [
			[
				'portalAvailabilityDaily',
				{
					portal: ENABLED,
					date,
					intervals: 288,
					available: 276,
					degraded: 0,
					down: 12,
					noCheck: 12,
				},
			],
			[
				'portalAvailabilityOutage',
				{
					portal: ENABLED,
					startedAt: `${date}T03:00:00+00:00`,
					endedAt: `${date}T04:00:00+00:00`,
					durationMinutes: 60,
					cause: 'no-check',
				},
			],
		] as const) {
			const res = await request.post(`${OR_OBJECTS}/${schema}`, {
				headers: ADMIN_HEADERS,
				data,
			})
			expect(res.ok()).toBeTruthy()
			const body = await res.json()
			created.push({
				schema,
				id: String(body.id ?? body.uuid ?? body['@self']?.id ?? ''),
			})
		}
	})

	test.afterAll(async ({ request }) => {
		for (const { schema, id } of created) {
			if (id !== '') {
				await request.delete(`${OR_OBJECTS}/${schema}/${id}`, {
					headers: ADMIN_HEADERS,
				})
			}
		}
	})

	// @e2e portal-availability::an-administrator-prepares-a-service-level-review
	test('an administrator reads twelve months, the outages and how it is measured', async ({
		page,
	}) => {
		await login(page)
		await page.goto(`${APP}/reports`)
		await page.getByText('Availability', { exact: true }).first().click()
		await expect(page).toHaveURL(/\/availability$/)

		// The page is manifest widgets now: the portal is a page filter, each
		// widget is found by its title, and Download is an API call.
		const select = page.getByTestId('cn-page-filter-portal')
		await select.click()
		await page
			.getByRole('option')
			.filter({ hasText: /^\s*Open Tilburg\s*$/ })
			.first()
			.click()

		// The widget card (`.cn-widget-wrapper`) whose title is this heading;
		// `.last()` over every div holding the heading picked the title row.
		const widget = (title: string) =>
			page.locator('.cn-widget-wrapper').filter({
				has: page.getByRole('heading', { name: title, exact: true }),
			})

		// The month table lists the months (at this tile height ten rows and
		// "+2 more"); the measured month's percentage is the stat tile's.
		const months = widget('Availability per month')
		await expect(months.getByRole('row').nth(1)).toBeVisible()
		await expect(months).toContainText('Month')
		await expect(page.getByText('95.83%').first()).toBeVisible()
		// The outage table follows the portal choice (nextcloud-vue#2614):
		// Open Tilburg's seeded outage, not demo's "No outages in this period."
		const outages = widget('Outages').filter({ has: page.getByRole('table') })
		await expect(outages).toContainText('No check ran')
		await expect(outages).toContainText('60 min')
		await expect(widget('How we measure')).toContainText(
			'An interval in which no check ran counts as down.',
		)

		const exported = page.waitForRequest((r) =>
			r.url().includes(`/api/availability/${ENABLED}/export`),
		)
		await page.getByTestId('cn-action-availability-download').click()
		await exported
	})
})
