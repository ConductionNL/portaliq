/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look: meldingen as cards, and link columns that leave out a column
 * with nothing followable.
 *
 * - "Two cards side by side": "Online melden" and "Liever bellen?" in one
 *   grid row are tinted cards of one height, with room around the words.
 * - "Liever bellen?": an `nlAlert` with `kind: plain` and "Bel
 *   **[telefoonnummer]**" is a white card with a line, the number bold.
 * - "A column with an unfollowable more-link": a link-columns column with
 *   only a title and `more.href` `javascript:alert(1)` is left out.
 *
 * The portal (theme zuiddrecht) and its pages are this file's own, created
 * through OpenRegister's object API as the Nextcloud admin and deleted
 * afterwards. The visitor reads anonymously; nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-meldingen-cards-and-link-columns
 *
 * @spec openspec/specs/site-look/spec.md#requirement-a-melding-must-be-a-card-with-the-tint-of-its-kind
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-meldingen-${STAMP}`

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

/**
 * One half-width placement.
 *
 * @param id the placement id
 * @param widgetKey the block
 * @param x the grid column (0 or 6)
 * @param props the authored props
 */
function half(id: string, widgetKey: string, x: number, props: object): object {
	return { id, widgetKey, gridX: x, gridY: 0, gridWidth: 6, gridHeight: 1, props }
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		slug: PORTAL,
		title: 'Gemeente Meldingen',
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
		gridPage('/melden', 'Melden', [
			half('online', 'nlAlert', 0, {
				kind: 'info',
				heading: 'Online melden',
				text: 'Ziet u iets kapot in de straat, zoals een lantaarnpaal, een stoeptegel of een bankje? Meld het online, dan pakken wij het op en houden wij u op de hoogte van wat er gebeurt.',
			}),
			half('bellen', 'nlAlert', 6, {
				kind: 'info',
				heading: 'Liever bellen?',
				text: 'Bel 14 0000.',
			}),
		]),
	)
	await seed(
		api,
		'page',
		gridPage('/bellen', 'Bellen', [
			placed('plain', 'nlAlert', 0, {
				kind: 'plain',
				heading: 'Liever bellen?',
				text: 'Bel **[telefoonnummer]**',
			}),
		]),
	)
	await seed(
		api,
		'page',
		gridPage('/kolommen', 'Kolommen', [
			placed('kolommen', 'nlLinkColumns', 0, {
				heading: 'Zo werkt het',
				columns: [
					{
						title: 'Alleen een titel',
						more: { label: 'Meer', href: 'javascript:alert(1)' },
					},
					{
						title: 'Afval',
						links: [{ label: 'Afvalkalender', href: '/afval' }],
					},
				],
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

/** No paint at all: the computed colour of a transparent background. */
const CLEAR = /^(transparent|rgba\(0, 0, 0, 0\))$/

test('two meldingen in one row are tinted cards of one height with room around the words', async ({
	page,
}) => {
	// @e2e site-look::two-cards-side-by-side
	await open(page, '/melden')
	const cards = page.getByTestId('nl-alert')
	await expect(cards).toHaveCount(2)
	await expect(cards.first()).toContainText('Online melden')
	await expect(cards.last()).toContainText('Liever bellen?')
	const looks = await cards.evaluateAll((els) =>
		els.map((el) => {
			const style = getComputedStyle(el)
			const box = el.getBoundingClientRect()
			return {
				background: style.backgroundColor,
				padding: parseFloat(style.paddingTop),
				left: parseFloat(style.paddingLeft),
				top: box.top,
				height: box.height,
			}
		}),
	)
	for (const look of looks) {
		expect(look.background).not.toMatch(CLEAR)
		expect(look.padding).toBeGreaterThanOrEqual(16)
		expect(look.left).toBeGreaterThanOrEqual(16)
	}
	// One row, one height, though the first says far more.
	expect(Math.abs(looks[0].top - looks[1].top)).toBeLessThan(2)
	expect(Math.abs(looks[0].height - looks[1].height)).toBeLessThan(2)
})

test('a plain melding is a white card with a line and bold words between the stars', async ({
	page,
}) => {
	// @e2e site-look::liever-bellen
	await open(page, '/bellen')
	const card = page.getByTestId('nl-alert')
	await expect(card).toBeVisible()
	await expect(card.locator('strong')).toHaveText('[telefoonnummer]')
	await expect(card).not.toContainText('**')
	const look = await card.evaluate((el) => {
		const style = getComputedStyle(el)
		return {
			background: style.backgroundColor,
			border: parseFloat(style.borderTopWidth),
			line: style.borderTopStyle,
		}
	})
	expect(look.background).toBe('rgb(255, 255, 255)')
	expect(look.border).toBeGreaterThanOrEqual(1)
	expect(look.line).toBe('solid')
})

test('a link column with only a title and an unfollowable more-link is left out', async ({
	page,
}) => {
	// @e2e site-look::a-column-with-an-unfollowable-more-link
	await open(page, '/kolommen')
	const band = page.getByRole('region', { name: 'Zo werkt het' })
	await expect(band.getByRole('link', { name: 'Afvalkalender' })).toBeVisible()
	await expect(band.locator('.nl-link-columns__column')).toHaveCount(1)
	await expect(band.getByText('Alleen een titel')).toHaveCount(0)
	await expect(page.locator('a[href^="javascript:"]')).toHaveCount(0)
})
