/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms REQ-PTB-011, "A contributed page MUST be reachable at its own
 * route": in the contributions block an entry is a link only when its app
 * declares a page for it.
 *
 *   - An anonymous action whose contribution declares a page with a
 *     `richText` and an `action` block is a link; following it opens
 *     `/diensten/portaliq/{page}` and both blocks render.
 *   - An anonymous collection with no declared page is plain text, never a
 *     link to a 404.
 *
 * The fixture is this file's own: one portal whose home page places the
 * contributions block, and one portaliq contribution (a `portalPage` row)
 * with the two entries, created through OpenRegister's object API as the
 * Nextcloud admin and deleted afterwards. The visitor reads anonymously.
 * Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-contributions-entry-links
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-contributed-page-must-be-reachable-at-its-own-route-req-ptb-011
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-diensten-${STAMP}`
const ACTION_ID = `melden${STAMP}`
const PAGE_ID = `melding${STAMP}`
const ACTION_LABEL = `Melding doen ${STAMP}`
const COLLECTION_LABEL = `Openingstijden ${STAMP}`
const PAGE_HEADING = `Meld een kapotte lantaarnpaal ${STAMP}`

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
	expect(res.ok(), `creating a ${schema} failed: ${res.status()} ${await res.text()}`).toBe(true)
	const row = await res.json()
	const id = row['@self']?.id ?? row.id
	expect(id, `a created ${schema} must report an id`).toBeTruthy()
	created.push(`${schema}/${id}`)
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Diensten ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(api, 'page', {
		title: `Welkom ${STAMP}`,
		route: '/',
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'diensten',
					widgetKey: 'contributions',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 4,
					props: { title: 'Van onze diensten' },
				},
			],
		},
	})
	await seed(api, 'portalPage', {
		label: `Diensten ${STAMP}`,
		audience: 'citizen',
		status: 'active',
		collections: [
			{
				id: `uren${STAMP}`,
				label: COLLECTION_LABEL,
				register: 'portaliq',
				schema: 'portalCase',
				anonymous: true,
				fields: ['reference', 'omschrijving'],
			},
		],
		actions: [
			{
				id: ACTION_ID,
				type: 'create',
				label: ACTION_LABEL,
				register: 'portaliq',
				schema: 'exampleDocument',
				fields: ['title', 'status'],
				defaults: { subjectRef: 'anonymous' },
				anonymous: true,
			},
		],
		pages: [
			{
				id: PAGE_ID,
				label: 'Melding',
				blocks: [
					{ type: 'richText', markdown: `## ${PAGE_HEADING}\nGeen account nodig.` },
					{ type: 'action', action: ACTION_ID },
				],
			},
		],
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
	serviceWorkers: 'block',
})

test('an entry with a declared page opens it, an entry without one is text', async ({ page }) => {
	// @e2e portaliq-cms::an-entry-without-a-page-stays-text
	// @e2e portaliq-cms::an-index-entry-opens-its-page
	await page.goto(`${SITE}?portal=${PORTAL}`)
	const block = page.getByTestId('site-contributions')
	await expect(block).toBeVisible()

	const plain = block.getByTestId('contribution-entry').filter({ hasText: COLLECTION_LABEL })
	await expect(plain).toHaveCount(1)
	await expect(plain.locator('a')).toHaveCount(0)

	const entry = block.getByRole('link', { name: ACTION_LABEL })
	await expect(entry).toHaveAttribute('href', new RegExp(`/diensten/portaliq/${PAGE_ID}`))
	await entry.click()

	await expect(page).toHaveURL(new RegExp(`route=${encodeURIComponent(`/diensten/portaliq/${PAGE_ID}`)}|/diensten/portaliq/${PAGE_ID}`))
	const contributed = page.getByTestId('contribution-page')
	await expect(contributed).toBeVisible()
	await expect(contributed.getByRole('heading', { name: PAGE_HEADING })).toBeVisible()
	await expect(contributed.getByTestId(`action-form-${ACTION_ID}`)).toBeVisible()
})
