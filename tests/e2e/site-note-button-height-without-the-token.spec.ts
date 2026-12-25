/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "The outlined button of a toned note may have a height of its
 * own": on a set that declares neither `--nldesign-website-block-button-height`
 * nor `--nldesign-website-block-button-outlined-height`, the outlined button
 * of a note on the subtle ground is 44px high, edge included, and so is the
 * button of a note on the inverse ground.
 *
 * The `vng` set names neither token, so it is the set this file uses. The
 * spec seeds its own portal and page and deletes them afterwards. It needs the
 * theme app (thematiq) with its `vng` set, as ci-seed.sh enables it.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-note-button-height-without-the-token
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-outlined-button-of-a-toned-note-may-have-a-height-of-its-own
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
const PORTAL = `e2e-knop-${STAMP}`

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
	const id = row['@self']?.id ?? row.id
	expect(id, `a created ${schema} must report an id`).toBeTruthy()
	created.push(`${schema}/${id}`)
}

/**
 * A toned note with one button.
 *
 * @param id the widget id
 * @param tone the ground
 * @param y its row
 * @param label the button's label
 * @return the widget
 */
function note(
	id: string,
	tone: string,
	y: number,
	label: string,
): Record<string, unknown> {
	return {
		id,
		widgetKey: 'nlNote',
		slot: 'body',
		gridX: 0,
		gridY: y,
		gridWidth: 12,
		gridHeight: 2,
		props: {
			tone,
			heading: `Nog geen account? ${tone}`,
			text: 'Schrijf u eerst in.',
			buttons: [{ label, href: '/inschrijven' }],
		},
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Knoppen ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		theme: 'vng',
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(api, 'page', {
		title: 'Welkom',
		route: '/',
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				note('subtiel', 'subtle', 0, 'Bedrijf inschrijven'),
				note('donker', 'inverse', 2, 'Bel of chat'),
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

test.use({ storageState: { cookies: [], origins: [] }, serviceWorkers: 'block' })

test("without either height token the subtle note's outlined button and the inverse one are 44px", async ({
	page,
}) => {
	// @e2e portaliq-cms::a-set-without-the-token-is-unchanged
	// @e2e portaliq-cms::a-set-without-the-block-button-height
	await page.goto(`${SITE}?portal=${PORTAL}`)

	// The set really names neither token.
	const tokens = await page.evaluate(() => {
		const root = getComputedStyle(document.documentElement)
		return [
			root.getPropertyValue('--nldesign-website-block-button-height').trim(),
			root
				.getPropertyValue('--nldesign-website-block-button-outlined-height')
				.trim(),
		]
	})
	expect(tokens).toEqual(['', ''])

	const subtle = page.getByTestId('widget-subtiel').getByTestId('nl-note-button')
	const inverse = page.getByTestId('widget-donker').getByTestId('nl-note-button')
	await expect(subtle).toHaveText('Bedrijf inschrijven')
	await expect(inverse).toHaveText('Bel of chat')

	// Outlined on the subtle ground: the edge is drawn, and counts.
	expect(await subtle.evaluate((el) => getComputedStyle(el).borderTopStyle)).toBe(
		'solid',
	)
	expect((await subtle.boundingBox())?.height).toBe(44)
	expect((await inverse.boundingBox())?.height).toBe(44)
})
