/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look: how a hero names its search box, and the page title above a
 * page that opens with a section heading.
 *
 * - "No label of its own": a hero "Wat wilt u regelen?" with a search box
 *   and no `searchLabel` shows its heading, and the box is named "Zoeken"
 *   for screen readers, not by the heading again.
 * - "The author hides the heading": with `headingVisible: false` the heading
 *   is for screen readers only, and its text labels the box, visibly.
 * - "A section heading": a page whose first block is an `nlHeading` at
 *   level 2 gets the page title as the h1 above it.
 *
 * The portal and its pages are this file's own, created through
 * OpenRegister's object API as the Nextcloud admin and deleted afterwards.
 * The visitor reads anonymously; nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-hero-search-name-and-section-heading
 *
 * @spec openspec/specs/site-look/spec.md#requirement-a-hero-must-show-its-heading-lead-and-search-box-together
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-held-${STAMP}`
const QUESTION = 'Wat wilt u regelen?'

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
 * A grid page of one portal.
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
		title: 'Gemeente Held',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(
		api,
		'page',
		gridPage('/', 'Home', [
			placed('held', 'hero', 0, { title: QUESTION, search: true }),
		]),
	)
	await seed(
		api,
		'page',
		gridPage('/verborgen', 'Verborgen kop', [
			placed('held', 'hero', 0, {
				title: QUESTION,
				search: true,
				headingVisible: false,
			}),
		]),
	)
	await seed(
		api,
		'page',
		gridPage('/sectie', 'Wonen en leven', [
			placed('kop', 'nlHeading', 0, { text: 'Afval en milieu', level: 2 }),
			placed('tekst', 'markdown', 1, { markdown: 'Alles over afval.' }),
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
 * Open one route of this run's portal.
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

test('a hero search without a label of its own is named "Zoeken" for screen readers, the heading shows once', async ({
	page,
}) => {
	// @e2e site-look::no-label-of-its-own
	await open(page, '/')
	const hero = page.getByTestId('widget-held')
	await expect(hero.getByRole('heading', { name: QUESTION })).toBeVisible()

	const box = hero.getByRole('textbox')
	await expect(box).toHaveCount(1)
	await expect(box).toHaveAccessibleName('Zoeken')
	// Its label is for screen readers: no visible text names the box.
	const label = hero.locator(`label[for="${await box.getAttribute('id')}"]`)
	await expect(label).toHaveCount(1)
	await expect(label).not.toBeInViewport({ ratio: 0.5 })
	expect(
		await label.evaluate((element) => {
			const box = element.getBoundingClientRect()
			return (
				box.width <= 1
				|| box.height <= 1
				|| getComputedStyle(element).clip !== 'auto'
				|| getComputedStyle(element).clipPath !== 'none'
			)
		}),
		'the label is hidden from sight',
	).toBe(true)
	// The question is read once, as the heading.
	await expect(hero.getByText(QUESTION, { exact: true })).toHaveCount(1)
})

test('with the heading hidden, the heading is for screen readers only and its text labels the box, visibly', async ({
	page,
}) => {
	// @e2e site-look::the-author-hides-the-heading
	await open(page, '/verborgen')
	const hero = page.getByTestId('widget-held')
	const heading = hero.getByRole('heading', { name: QUESTION })
	await expect(heading).toHaveCount(1)
	await expect(heading).toHaveClass(/sr-only/)

	const box = hero.getByRole('textbox')
	await expect(box).toHaveAccessibleName(QUESTION)
	const label = hero.locator(`label[for="${await box.getAttribute('id')}"]`)
	await expect(label).toBeVisible()
	await expect(label).toHaveText(QUESTION)
	const seen = await label.boundingBox()
	expect(seen && seen.width > 20 && seen.height > 8, 'the label is drawn').toBe(
		true,
	)
})

test('a page that opens with a level-2 heading gets its title as the h1 above it', async ({
	page,
}) => {
	// @e2e site-look::a-section-heading
	await open(page, '/sectie')
	const main = page.locator('#pq-main')
	const h1 = main.getByRole('heading', { level: 1 })
	await expect(h1).toHaveCount(1)
	await expect(h1).toHaveText('Wonen en leven')
	const h2 = main.getByRole('heading', { level: 2, name: 'Afval en milieu' })
	await expect(h2).toBeVisible()
	const above = await h1.evaluate(
		(first, second) =>
			Boolean(
				first.compareDocumentPosition(second as Node)
				& Node.DOCUMENT_POSITION_FOLLOWING,
			),
		await h2.elementHandle(),
	)
	expect(above, 'the title stands above the section heading').toBe(true)
})
