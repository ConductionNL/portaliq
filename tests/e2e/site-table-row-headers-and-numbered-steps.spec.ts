/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look, a table that names its rows and compact numbered steps.
 *
 * - "Wat meldt u hoe?": an `nlTable` with `rowHeaders: true` renders "Ziek",
 *   "Dokter of tandarts" and "Te laat" as bold row headers
 *   (`th scope="row"`); the other cells stay data cells.
 * - Esdoornveen's "Zo werkt het": an `nlList` with `display: numbered` and
 *   the line "Weer beter? Meld je beter in Mijn Esdoornveen." puts "1" in a
 *   filled circle in the primary colour, and only "Weer beter?" is bold.
 *
 * The portal (theme zuiddrecht, for a primary colour) and its page are this
 * file's own, created through OpenRegister's object API as the Nextcloud
 * admin and deleted afterwards. The visitor reads anonymously.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-table-row-headers-and-numbered-steps
 *
 * @spec openspec/specs/site-look/spec.md#requirement-a-table-may-name-each-row
 * @spec openspec/specs/site-look/spec.md#requirement-numbered-steps-may-be-compact-with-the-lead-in-bold
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-tabel-stappen-${STAMP}`
const ROWS = ['Ziek', 'Dokter of tandarts', 'Te laat']

/** What this run created, as `schema/id`, deleted afterwards in reverse. */
const created: string[] = []

/**
 * An admin API context, Basic auth with the OCS header so Nextcloud skips its
 * CSRF check. Seeding and cleanup only; the browser never holds it.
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
 * Create one portaliq object and remember it for cleanup.
 *
 * @param api the admin context
 * @param schema the portaliq schema
 * @param data the object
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

/**
 * A grid page of the portal.
 *
 * @param route the route
 * @param title the page title
 * @param widgets the placements
 */
function gridPage(
	route: string,
	title: string,
	widgets: object[],
): Record<string, unknown> {
	return {
		portal: PORTAL,
		route,
		title,
		status: 'published',
		locale: 'nl',
		body: { type: 'grid', widgets },
	}
}

/**
 * One full-width placement.
 *
 * @param id the placement id
 * @param widgetKey the block
 * @param y the grid row
 * @param props the authored props
 */
function placed(id: string, widgetKey: string, y: number, props: object): object {
	return { id, widgetKey, gridX: 0, gridY: y, gridWidth: 12, gridHeight: 1, props }
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		slug: PORTAL,
		title: 'Basisschool Tabel',
		status: 'published',
		theme: 'zuiddrecht',
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(
		api,
		'page',
		gridPage('/', 'Home', [
			placed('tekst', 'markdown', 0, { markdown: 'Welkom.' }),
		]),
	)
	await seed(
		api,
		'page',
		gridPage('/melden', 'Afwezig melden', [
			placed('tabel', 'nlTable', 0, {
				caption: 'Wat meldt u hoe?',
				captionVisible: true,
				rowHeaders: true,
				columns: ['Wat', 'Hoe'],
				rows: ROWS.map((row) => [
					row,
					`Meld ${row.toLowerCase()} voor half negen.`,
				]),
			}),
			placed('stappen', 'nlList', 1, {
				display: 'numbered',
				items: [
					'Weer beter? Meld je beter in Mijn Esdoornveen.',
					'Nog ziek, bel dan de school.',
				],
			}),
		]),
	)
	await seed(
		api,
		'page',
		gridPage('/zonder', 'Zonder rijkoppen', [
			placed('tabel', 'nlTable', 0, {
				caption: 'Wat meldt u hoe?',
				columns: ['Wat', 'Hoe'],
				rows: ROWS.map((row) => [
					row,
					`Meld ${row.toLowerCase()} voor half negen.`,
				]),
			}),
		]),
	)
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
	viewport: { width: 1280, height: 900 },
	locale: 'nl-NL',
})

/**
 * Open one route of the portal and wait for the shell.
 *
 * @param page the test's page
 * @param route the route
 */
async function open(page: Page, route: string): Promise<void> {
	await page.goto(
		`/index.php/apps/portaliq/site?portal=${PORTAL}&route=${encodeURIComponent(route)}`,
	)
	await expect(page.getByTestId('site-header')).toBeVisible()
}

test('a table with rowHeaders names each row with a bold row header', async ({
	page,
}) => {
	// @e2e site-look::wat-meldt-u-hoe
	await open(page, '/melden')
	const table = page.getByRole('table', { name: 'Wat meldt u hoe?' })
	await expect(table).toBeVisible()
	for (const row of ROWS) {
		const header = table.getByRole('rowheader', { name: row, exact: true })
		await expect(header).toHaveAttribute('scope', 'row')
		expect(
			Number(await header.evaluate((el) => getComputedStyle(el).fontWeight)),
		).toBeGreaterThanOrEqual(600)
		await expect(
			table.getByRole('cell', {
				name: `Meld ${row.toLowerCase()} voor half negen.`,
			}),
		).toBeVisible()
	}
	await expect(table.locator('tbody th')).toHaveCount(ROWS.length)
})

test('without rowHeaders every body cell stays a data cell', async ({ page }) => {
	await open(page, '/zonder')
	const table = page.getByRole('table', { name: 'Wat meldt u hoe?' })
	await expect(
		table.getByRole('cell', { name: 'Ziek', exact: true }),
	).toBeVisible()
	await expect(table.locator('tbody th')).toHaveCount(0)
})

test('compact numbered steps put the number in a filled circle and bold only the lead', async ({
	page,
}) => {
	// @e2e site-look::esdoornveens-zo-werkt-het
	await open(page, '/melden')
	const first = page.locator('.nl-list-numbered__item').first()
	await expect(first).toContainText('Meld je beter in Mijn Esdoornveen.')
	await expect(first.locator('strong')).toHaveText('Weer beter?')
	const number = first.locator('.nl-list-numbered__number')
	await expect(number).toHaveText('1')
	const circle = await number.evaluate((el) => {
		const style = getComputedStyle(el)
		const box = el.getBoundingClientRect()
		return {
			background: style.backgroundColor,
			radius: parseFloat(style.borderTopLeftRadius),
			width: box.width,
			height: box.height,
		}
	})
	expect(circle.background).not.toMatch(/^(transparent|rgba\(0, 0, 0, 0\))$/)
	expect(Math.abs(circle.width - circle.height)).toBeLessThan(2)
	expect(circle.radius).toBeGreaterThanOrEqual(circle.width / 2 - 1)
	// The second line's lead ends at its comma.
	await expect(
		page.locator('.nl-list-numbered__item').nth(1).locator('strong'),
	).toHaveText('Nog ziek,')
})
