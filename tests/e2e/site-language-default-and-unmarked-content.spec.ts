/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "Content MUST be served in the language asked for": the two
 * fallbacks a visitor meets without seeing why.
 *
 *   - A route whose English page was stored BEFORE its Dutch one is opened by
 *     a browser asking for French, a language the route has no page in. The
 *     visitor reads the Dutch page, the portal's default, never the English
 *     one that merely came first in the store.
 *   - Content written before the portal had a second language carries no
 *     `locale`. Once an English translation of the page is added, the
 *     unmarked page still serves the Dutch reader, the translation serves the
 *     English one, and the unmarked menu and glossary term show up in both.
 *
 * The fixture is this file's own: one portal (`locales: ["nl", "en"]`), its
 * pages, a header menu and a glossary term, created through OpenRegister's
 * object API as the Nextcloud admin and deleted afterwards. The visitor reads
 * anonymously in a fresh context. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-language-default-and-unmarked-content
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext, Browser, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

/** This run's own names, so a dead earlier run cannot collide with them. */
const STAMP = Date.now()
const PORTAL = `e2e-talen-${STAMP}`
const FALLBACK_ROUTE = '/afval'
const UNMARKED_ROUTE = '/over-ons'

const TEXT = {
	fallbackEn: `Waste collection ${STAMP}`,
	fallbackNl: `Afvalinzameling ${STAMP}`,
	unmarked: `Over de gemeente ${STAMP}`,
	translated: `About the municipality ${STAMP}`,
	menuItem: `Contact ${STAMP}`,
	term: `Leges ${STAMP}`,
	definition: 'De kosten die de gemeente rekent voor een dienst.',
}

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

/**
 * A published page with a markdown text and the glossary block.
 *
 * @param route the route
 * @param title the title
 * @param markdown the body text
 * @param locale the language it is written in; absent for content written
 *   before the portal had a second language
 * @return the page record
 */
function pageRecord(
	route: string,
	title: string,
	markdown: string,
	locale?: 'nl' | 'en',
): Record<string, unknown> {
	return {
		title,
		route,
		portal: PORTAL,
		status: 'published',
		...(locale ? { locale } : {}),
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'tekst',
					widgetKey: 'markdown',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 2,
					props: { markdown },
				},
				{
					id: 'begrippen',
					widgetKey: 'glossary',
					slot: 'body',
					gridX: 0,
					gridY: 2,
					gridWidth: 12,
					gridHeight: 3,
					// No props: the host supplies the terms, and an empty
					// object is refused by the page schema.
				},
			],
		},
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Talen ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl', 'en'],
		authentication: { modes: ['public'] },
	})

	// The English page goes into the store FIRST, so a reader that took the
	// first row at the route would serve English to a French browser.
	await seed(
		api,
		'page',
		pageRecord(
			FALLBACK_ROUTE,
			TEXT.fallbackEn,
			'Bins are emptied weekly.',
			'en',
		),
	)
	await seed(
		api,
		'page',
		pageRecord(
			FALLBACK_ROUTE,
			TEXT.fallbackNl,
			'De bakken worden elke week geleegd.',
			'nl',
		),
	)

	// Content from before the second language: no locale on the page, the
	// menu or the term. Then the English translation of the page alone.
	await seed(
		api,
		'page',
		pageRecord(UNMARKED_ROUTE, TEXT.unmarked, 'Welkom bij de gemeente.'),
	)
	await seed(api, 'menu', {
		title: 'Hoofdmenu',
		position: 0,
		portal: PORTAL,
		items: [{ order: 0, name: TEXT.menuItem, link: UNMARKED_ROUTE }],
	})
	await seed(api, 'glossaryTerm', {
		term: TEXT.term,
		definition: TEXT.definition,
		portal: PORTAL,
	})
	await seed(
		api,
		'page',
		pageRecord(
			UNMARKED_ROUTE,
			TEXT.translated,
			'Welcome to the municipality.',
			'en',
		),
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

/**
 * Open a route in a fresh anonymous context that asks for one language.
 *
 * @param browser the browser
 * @param acceptLanguage the browser's language
 * @param route the route
 * @param query extra address parameters
 * @return the page; the caller closes its context
 */
async function visitor(
	browser: Browser,
	acceptLanguage: string,
	route: string,
	query = '',
): Promise<Page> {
	const context = await browser.newContext({
		storageState: { cookies: [], origins: [] },
		locale: acceptLanguage,
		extraHTTPHeaders: { 'Accept-Language': acceptLanguage },
		serviceWorkers: 'block',
	})
	const page = await context.newPage()
	await page.goto(`${SITE}?portal=${PORTAL}&route=${route}${query}`)
	return page
}

test('a browser asking for French reads the Dutch page, not the English one stored first', async ({
	browser,
}) => {
	// @e2e portaliq-cms::a-language-without-a-translation-gets-the-default
	const page = await visitor(browser, 'fr-FR', FALLBACK_ROUTE)
	await expect(page.getByTestId('page-title')).toHaveText(TEXT.fallbackNl)
	await expect(page.getByText('De bakken worden elke week geleegd.')).toBeVisible()
	await expect(page.getByText(TEXT.fallbackEn)).toHaveCount(0)
	await expect(page.locator('html')).toHaveAttribute('lang', /^nl/)
	await page.context().close()
})

test('content without a locale keeps serving Dutch, the translation serves English, menu and term show in both', async ({
	browser,
}) => {
	// @e2e portaliq-cms::content-from-before-a-second-language-keeps-being-served
	const dutch = await visitor(browser, 'nl-NL', UNMARKED_ROUTE)
	await expect(dutch.getByTestId('page-title')).toHaveText(TEXT.unmarked)
	await expect(dutch.getByText('Welkom bij de gemeente.')).toBeVisible()
	await expect(
		dutch.getByTestId('site-header').getByRole('link', { name: TEXT.menuItem }),
	).toBeVisible()
	await expect(dutch.getByTestId('widget-begrippen')).toContainText(TEXT.term)
	await dutch.context().close()

	const english = await visitor(browser, 'nl-NL', UNMARKED_ROUTE, '&lang=en')
	await expect(english.getByTestId('page-title')).toHaveText(TEXT.translated)
	await expect(english.getByText('Welcome to the municipality.')).toBeVisible()
	await expect(english.getByText(TEXT.unmarked)).toHaveCount(0)
	await expect(
		english
			.getByTestId('site-header')
			.getByRole('link', { name: TEXT.menuItem }),
	).toBeVisible()
	await expect(english.getByTestId('widget-begrippen')).toContainText(TEXT.term)
	await english.context().close()
})
