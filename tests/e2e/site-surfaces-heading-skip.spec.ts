/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The chrome must meet WCAG 2.1 AA on what is actually painted (portaliq-cms,
 * REQ-PTB-013): a page that renders an h1 and then a card heading at h3 makes
 * the surface check (`npm run check:surfaces`, tests/site-surfaces.spec.mjs)
 * fail, naming the jump and the heading text.
 *
 * WHAT IS REAL. The portal and its page are OpenRegister objects this file
 * writes and deletes; the page is the public site as a signed-out visitor
 * sees it; the check is the product's own script, run against this instance
 * in its own browser, after its self-test.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-surfaces-heading-skip
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import { expect, test } from '@playwright/test'
import { spawnSync } from 'node:child_process'
import { resolve } from 'node:path'

const SITE = '/index.php/apps/portaliq/site'
const OR_OBJECTS = '/index.php/apps/openregister/api/objects/portaliq'
const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const ADMIN = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
const HEADERS = {
	Authorization: `Basic ${ADMIN}`,
	'OCS-APIRequest': 'true',
	Accept: 'application/json',
}

const SLUG = `koppen-${Date.now()}`
const TITLE = 'Welkom bij de proefgemeente'
const CARD = 'Kaart zonder tussenkop'
/** What this run created, as `schema/id`, deleted afterwards in reverse. */
const created: string[] = []

test.use({ storageState: { cookies: [], origins: [] } })
test.describe.configure({ mode: 'serial' })
test.setTimeout(300_000)

/**
 * A heading block in one row.
 *
 * @param id the widget id
 * @param y its row
 * @param level its level
 * @param text its text
 * @return the placement
 */
function heading(
	id: string,
	y: number,
	level: number,
	text: string,
): Record<string, unknown> {
	return {
		id,
		widgetKey: 'nlHeading',
		gridX: 0,
		gridY: y,
		gridWidth: 12,
		gridHeight: 1,
		props: { text, level },
	}
}

test.beforeAll(async ({ request }) => {
	const rows: Array<[string, Record<string, unknown>]> = [
		[
			'portal',
			{
				title: 'Proefgemeente Koppen',
				slug: SLUG,
				status: 'published',
				domains: [],
				theme: 'vng',
				locales: ['nl'],
				authentication: { modes: ['public'] },
			},
		],
		[
			'page',
			{
				title: 'Welkom',
				route: '/',
				portal: SLUG,
				status: 'published',
				locale: 'nl',
				body: {
					type: 'grid',
					widgets: [
						heading('titel', 0, 1, TITLE),
						heading('kaart', 1, 3, CARD),
					],
				},
			},
		],
	]
	for (const [schema, data] of rows) {
		const res = await request.post(`${OR_OBJECTS}/${schema}`, {
			headers: HEADERS,
			data,
		})
		expect(
			res.ok(),
			`creating a ${schema}: ${res.status()} ${(await res.text()).slice(0, 200)}`,
		).toBeTruthy()
		const row = await res.json()
		created.push(`${schema}/${row['@self']?.id ?? row.id}`)
	}
})

test.afterAll(async ({ request }) => {
	for (const ref of created.splice(0).reverse()) {
		await request.delete(`${OR_OBJECTS}/${ref}`, { headers: HEADERS })
	}
})

test('a page with an h1 and then a card heading at h3 fails the surface check, naming the jump and the heading', async ({
	page,
	baseURL,
}) => {
	// @e2e portaliq-cms::a-skipped-heading-level-is-named
	// The page the check will read: one h1, then the card's heading at h3.
	await page.goto(`${SITE}?portal=${SLUG}`)
	await expect(page.getByRole('heading', { level: 1, name: TITLE })).toBeVisible()
	await expect(page.getByRole('heading', { level: 3, name: CARD })).toBeVisible()

	const run = spawnSync(
		process.execPath,
		[resolve(__dirname, '../site-surfaces.spec.mjs')],
		{
			env: {
				...process.env,
				PLAYWRIGHT_BASE_URL: baseURL,
				PORTALIQ_SURFACE_PAGES: `${SLUG}:/`,
			},
			encoding: 'utf8',
			timeout: 240_000,
		},
	)
	const out = `${run.stdout}\n${run.stderr}`
	expect(out, 'the check proved it can fail before judging the page').toContain(
		'self-test ok',
	)
	expect(run.status, out).toBe(1)
	expect(out).toContain(`FAIL ${SLUG}/ @1440px`)
	expect(out).toContain(`skipped heading level: h1 → h3 at "${CARD}"`)
	expect(out).not.toContain('all surfaces pass')
})
