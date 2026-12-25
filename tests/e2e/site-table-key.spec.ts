/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The NL Design System table takes its own key (portaliq-cms, "A table key
 * does not reach the dashboard table"): the shared registry's `table` is a
 * dashboard widget that no public page may show, so the NL Design System
 * table widget is `nlTable`. On one public page, `nlTable` draws its table
 * and `table` stays a placeholder.
 *
 * Real: the site and the content API. The run seeds its own portal and page
 * and deletes them afterwards.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-table-key
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-new-widgets-must-stay-out-of-the-site-entry-and-off-the-dashboard-keys-req-snw-011
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-tabel-${STAMP}`
const created: string[] = []

/**
 * An admin API context with the OCS header, for seeding and cleanup.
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

/**
 * Create one row of portaliq's register and remember it for cleanup.
 *
 * @param api the admin context
 * @param schema the schema slug
 * @param data the row
 */
async function seed(
	api: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(
		res.ok(),
		`creating a ${schema} failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	created.push(`${schema}/${row['@self']?.id ?? row.id}`)
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		slug: PORTAL,
		title: 'Gemeente Tabel',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(api, 'page', {
		portal: PORTAL,
		route: '/',
		title: 'Home',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'ophaaldagen',
					widgetKey: 'nlTable',
					gridX: 0,
					gridY: 0,
					gridWidth: 6,
					gridHeight: 2,
					props: {
						caption: 'Ophaaldagen',
						captionVisible: true,
						columns: ['Container', 'Ophalen'],
						rows: [
							['Groen', 'Om de week'],
							['Blauw', 'Elke vier weken'],
						],
					},
				},
				{
					id: 'dashboard-tabel',
					widgetKey: 'table',
					gridX: 6,
					gridY: 0,
					gridWidth: 6,
					gridHeight: 2,
					props: { title: 'Interne cijfers' },
				},
			],
		},
	})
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
	locale: 'nl-NL',
	viewport: { width: 1280, height: 1000 },
})

test('nlTable draws its table and the dashboard `table` stays a placeholder on the same public page', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-table-key-does-not-reach-the-dashboard-table
	await page.goto(`/index.php/apps/portaliq/site?portal=${PORTAL}`)

	const table = page.getByTestId('nl-table')
	await expect(table).toBeVisible()
	await expect(table.getByRole('columnheader')).toHaveText([
		'Container',
		'Ophalen',
	])
	await expect(table.getByRole('row').filter({ hasText: 'Groen' })).toContainText(
		'Om de week',
	)

	// One placeholder, and nothing of the dashboard widget's own drawing.
	const placeholder = page.getByTestId('widget-placeholder')
	await expect(placeholder).toHaveCount(1)
	await expect(placeholder).toContainText(
		'Widget "table" is niet beschikbaar op een openbare pagina.',
	)
	await expect(page.getByText('Interne cijfers')).toHaveCount(0)
	await expect(page.locator('table')).toHaveCount(1)
})
