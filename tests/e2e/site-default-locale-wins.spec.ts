/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "A Dutch demo with an English switch opens in Dutch": a
 * portal with `locales: ["nl", "en"]` and `defaultLocaleWins: true` opens in
 * Dutch for a browser that asks for `en-US`, shows the header's switch
 * "Nederlands English", and turns English once the visitor picks it
 * (`?lang=en`).
 *
 * The portal and its two home pages (one per language) are this file's own,
 * created through OpenRegister's object API as the Nextcloud admin and
 * deleted afterwards. The visitor reads anonymously, in a context whose
 * browser language is `en-US`.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-default-locale-wins
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-document-language-follows-the-portal
 */

import type { APIRequestContext, Browser, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const TITLE = {
	nl: `Welkom in Zuiddrecht ${STAMP}`,
	en: `Welcome to Zuiddrecht ${STAMP}`,
}
const PORTAL = `e2e-demo-taal-${STAMP}`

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
		title: `Zuiddrecht ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl', 'en'],
		defaultLocaleWins: true,
		// The designed header (a search box) carries the languages, as the
		// Zuiddrecht demo's header does.
		headerSearch: { enabled: true, suggest: false },
		authentication: { modes: ['public'] },
	})
	for (const locale of ['nl', 'en'] as const) {
		await seed(api, 'page', {
			title: TITLE[locale],
			route: '/',
			portal: PORTAL,
			status: 'published',
			locale,
			body: {
				type: 'markdown',
				markdown:
					locale === 'nl'
						? 'Dit is de gemeente.'
						: 'This is the municipality.',
			},
		})
	}
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const ref of created.splice(0).reverse()) {
		await api.delete(`${OBJECTS}/${ref}`)
	}

	await api.dispose()
})

/**
 * Open the home page in a fresh anonymous context whose browser asks for
 * American English.
 *
 * @param browser the browser
 * @param query extra address parameters
 * @return the page; the caller closes its context
 */
async function englishBrowser(browser: Browser, query = ''): Promise<Page> {
	const context = await browser.newContext({
		storageState: { cookies: [], origins: [] },
		locale: 'en-US',
		extraHTTPHeaders: { 'Accept-Language': 'en-US,en;q=0.9' },
		serviceWorkers: 'block',
	})
	const page = await context.newPage()
	await page.goto(`${SITE}?portal=${PORTAL}${query}`)
	return page
}

test('a browser asking for en-US opens the Dutch site with the switch in the header, and English once picked', async ({
	browser,
}) => {
	// @e2e portaliq-cms::a-dutch-demo-with-an-english-switch-opens-in-dutch
	const page = await englishBrowser(browser)
	await expect(page.getByTestId('page-title')).toHaveText(TITLE.nl)
	await expect(page.locator('html')).toHaveAttribute('lang', 'nl')

	const header = page.getByTestId('site-header')
	await expect(header.getByText('Nederlands', { exact: true })).toBeVisible()
	await expect(header.getByText('English', { exact: true })).toBeVisible()

	// The visitor picks English.
	await header.getByText('English', { exact: true }).click()
	await expect(page).toHaveURL(/[?&]lang=en\b/)
	await expect(page.getByTestId('page-title')).toHaveText(TITLE.en)
	await expect(page.locator('html')).toHaveAttribute('lang', 'en')
	await page.context().close()
})
