/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms REQ-PTB-001, "A band names its own foreground": a hero band
 * that paints itself dark gives its title and lead the colours the theme
 * names for them (`--nldesign-hero-title-color`, `--nldesign-hero-body-color`),
 * never the browser's inherited black.
 *
 * The portal is on the `conduction-new` set, whose hero band is dark cobalt;
 * the two foreground tokens are the portal's own overrides (REQ-PTB-002), so
 * the test does not depend on the foreground that set happens to declare. The portal and its hero page are this file's own,
 * created through OpenRegister's object API as the Nextcloud admin and
 * deleted afterwards. The visitor reads anonymously.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-hero-band-foreground
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-every-surface-the-site-paints-must-read-a-theme-token-req-ptb-001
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
const HERO_TITLE = `Welkom in de regio ${STAMP}`
const HERO_LEAD = 'Alles over wonen, werken en leren.'
/** The foreground the portal names for the hero's title and lead. */
const TITLE = { token: '#ffd200', rgb: 'rgb(255, 210, 0)' }
const LEAD = { token: '#e6f0ff', rgb: 'rgb(230, 240, 255)' }
const PORTAL = `e2e-band-${STAMP}`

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

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Band ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl'],
		authentication: { modes: ['public'] },
		// The portal's tokens are served after its set; a portal without a
		// set gets none.
		theme: 'conduction-new',
		tokens: {
			'--nldesign-hero-title-color': TITLE.token,
			'--nldesign-hero-body-color': LEAD.token,
		},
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
					id: 'held',
					widgetKey: 'hero',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 3,
					props: { title: HERO_TITLE, subtitle: HERO_LEAD },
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
	serviceWorkers: 'block',
})

test('on a dark hero band the title and lead take the hero tokens, not inherited black', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-band-names-its-own-foreground
	await page.goto(`${SITE}?portal=${PORTAL}`)
	// The band paints itself dark.
	const band = page.locator('.ac-hero').filter({ hasText: HERO_TITLE })
	await expect(band).toHaveCount(1)
	const ground = await band.evaluate(
		(node) => getComputedStyle(node).backgroundColor,
	)
	const [r, g, b, a = 1] = (ground.match(/[\d.]+/g) ?? []).map(Number)
	expect(a, `the band paints a ground (${ground})`).toBe(1)
	// Relative luminance well under mid-grey: a dark band.
	const lin = (c: number) =>
		c / 255 <= 0.03928 ? c / 255 / 12.92 : ((c / 255 + 0.055) / 1.055) ** 2.4
	expect(
		0.2126 * lin(r) + 0.7152 * lin(g) + 0.0722 * lin(b),
		`the band is dark (${ground})`,
	).toBeLessThan(0.18)

	const title = band.getByRole('heading', { name: HERO_TITLE })
	await expect(title).toHaveCSS('color', TITLE.rgb)
	const lead = band.getByText(HERO_LEAD)
	await expect(lead).toHaveCSS('color', LEAD.rgb)

	// Neither inherits the browser's black.
	for (const el of [title, lead]) {
		expect(await el.evaluate((node) => getComputedStyle(node).color)).not.toBe(
			'rgb(0, 0, 0)',
		)
	}
})
