/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "The page answer carries the page's help text": the page
 * "Hoe stemden de raadsleden" carries a help text, and a visitor reads
 * "Hulp bij deze pagina" under its heading, closed until opened, with that
 * text inside. A page without a help text shows no such line.
 *
 * The fixture is this file's own: one Dutch portal and two pages, created
 * through OpenRegister's object API as the Nextcloud admin and deleted
 * afterwards. The visitor reads anonymously. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-page-help-text
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-page-answer-carries-the-pages-help-text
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
const PORTAL = `e2e-hulp-${STAMP}`
const HELP = 'Per raadslid ziet u hoe er bij elk voorstel is gestemd.'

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
	expect(res.ok(), `creating a ${schema} failed: ${res.status()}`).toBe(true)
	const row = await res.json()
	const id = row['@self']?.id ?? row.id
	expect(id, `a created ${schema} must report an id`).toBeTruthy()
	created.push(`${schema}/${id}`)
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Hulp ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(api, 'page', {
		title: 'Hoe stemden de raadsleden',
		route: '/stemmingen',
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		helpText: HELP,
		body: {
			type: 'markdown',
			markdown: 'De uitslagen van de laatste raadsvergadering.',
		},
	})
	await seed(api, 'page', {
		title: 'Vergaderingen',
		route: '/vergaderingen',
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: { type: 'markdown', markdown: 'Alle vergaderingen van de raad.' },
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

test('a page with a help text shows Hulp bij deze pagina, closed until opened', async ({
	page,
}) => {
	// @e2e portaliq-cms::ptvotingrecord
	await page.goto(`${SITE}?portal=${PORTAL}&route=/stemmingen`)
	await expect(page.getByTestId('page-title')).toHaveText(
		'Hoe stemden de raadsleden',
	)

	const help = page.getByTestId('page-help')
	await expect(help).toBeVisible()
	await expect(help.locator('summary')).toHaveText('Hulp bij deze pagina')
	await expect(help).not.toHaveAttribute('open', /.*/)
	await expect(help.getByText(HELP)).toBeHidden()

	await help.locator('summary').click()
	await expect(help.getByText(HELP)).toBeVisible()

	// A page without a help text has no such line.
	await page.goto(`${SITE}?portal=${PORTAL}&route=/vergaderingen`)
	await expect(page.getByTestId('page-title')).toHaveText('Vergaderingen')
	await expect(page.getByTestId('page-help')).toHaveCount(0)
})
