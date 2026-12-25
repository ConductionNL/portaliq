/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms: the language switch offers the serving portal's own locales,
 * never a placement's, and the language a visitor reads in reaches every
 * content read. tests/e2e/site-language.spec.ts walks a visitor from the
 * switch to a followed link; this file proves the rules around it:
 *
 *   - the switch draws "Nederlands" and "English" for a portal with `nl` and
 *     `en`, and marks the one in effect;
 *   - a placement whose authored props name `de` still offers only those two;
 *   - with `?lang=en` the portal, its menus, its glossary and the page are
 *     each read with `locale=en`, and a link inside the site keeps `lang=en`;
 *   - without `lang`, a browser asking for English reads English and one
 *     asking for French reads the Dutch default.
 *
 * The fixture is this file's own: one route on the seeded portal
 * (`open-tilburg`, locales `nl` and `en`, or PORTALIQ_E2E_PORTAL), published
 * in Dutch and in English through OpenRegister's object API as the Nextcloud
 * admin and deleted afterwards. Its switch placement carries authored
 * `locales` naming Deutsch, so every check runs against the worst placement.
 * The visitor reads anonymously in a fresh context. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-language-switch-offers
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext, Browser, Page, Request } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { SITE_PORTAL } from './portal-nav.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/page`

/** Nextcloud admin, as exported by the shared quality.yml Playwright step. */
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

/** This run's own routes, so a dead earlier run cannot collide with them. */
const STAMP = Date.now()
const ROUTE = `/e2e-schakelaar-${STAMP}`
const NEXT = `/e2e-schakelaar-${STAMP}-verder`

/** The title the route carries per language. */
const TITLES = {
	nl: { first: `Parkeren ${STAMP}`, next: `Vergunning ${STAMP}` },
	en: { first: `Parking ${STAMP}`, next: `Permit ${STAMP}` },
}

/** The ids of the pages created for this run. */
const pageIds: string[] = []

/**
 * An admin API context, Basic auth with the OCS header so Nextcloud skips
 * its CSRF check. Seeding and cleanup only; the browser never holds it.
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
 * One published page: the language switch with an authored list that names
 * a language the portal does not have, then a markdown body.
 *
 * @param route the route
 * @param locale the language it is written in
 * @param title the title
 * @param markdown the body text
 * @return the page record
 */
function pageRecord(
	route: string,
	locale: 'nl' | 'en',
	title: string,
	markdown: string,
): object {
	return {
		title,
		route,
		portal: SITE_PORTAL,
		status: 'published',
		locale,
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'taal',
					widgetKey: 'nlLanguageNav',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 1,
					// An author who tries to offer German: the switch must not.
					props: {
						locales: [
							{ locale: 'nl', label: 'Nederlands', href: '?lang=nl' },
							{ locale: 'en', label: 'English', href: '?lang=en' },
							{ locale: 'de', label: 'Deutsch', href: '?lang=de' },
						],
					},
				},
				{
					id: 'tekst',
					widgetKey: 'markdown',
					slot: 'body',
					gridX: 0,
					gridY: 1,
					gridWidth: 12,
					gridHeight: 3,
					props: { markdown },
				},
			],
		},
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	const records = [
		pageRecord(
			ROUTE,
			'nl',
			TITLES.nl.first,
			`Lees verder bij [de vergunning](${NEXT}).`,
		),
		pageRecord(
			ROUTE,
			'en',
			TITLES.en.first,
			`Read on at [the permit](${NEXT}).`,
		),
		pageRecord(
			NEXT,
			'nl',
			TITLES.nl.next,
			'Een vergunning vraagt u online aan.',
		),
		pageRecord(NEXT, 'en', TITLES.en.next, 'You apply for a permit online.'),
	]
	for (const record of records) {
		const created = await api.post(OBJECTS, { data: record })
		expect(created.ok(), `creating a page failed: ${created.status()}`).toBe(
			true,
		)
		const row = await created.json()
		const id = row['@self']?.id ?? row.id
		expect(id, 'a created page must report an id').toBeTruthy()
		pageIds.push(id)
	}

	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const id of pageIds) {
		await api.delete(`${OBJECTS}/${id}`)
	}

	await api.dispose()
})

/**
 * Open the route in a fresh anonymous context that asks for one language.
 *
 * @param browser the browser
 * @param acceptLanguage the browser's language
 * @param query extra address parameters
 * @return the page, its context closed by the caller
 */
async function visitor(
	browser: Browser,
	acceptLanguage: string,
	query = '',
): Promise<Page> {
	const context = await browser.newContext({
		storageState: { cookies: [], origins: [] },
		locale: acceptLanguage,
		extraHTTPHeaders: { 'Accept-Language': acceptLanguage },
		serviceWorkers: 'block',
	})
	const page = await context.newPage()
	await page.goto(`${SITE}?portal=${SITE_PORTAL}&route=${ROUTE}${query}`)
	return page
}

test("a portal with nl and en draws both, marks the one in effect and drops the placement's Deutsch", async ({
	browser,
}) => {
	// @e2e portaliq-cms::a-portal-with-two-locales-shows-the-switch
	// @e2e portaliq-cms::a-placement-cannot-add-a-language
	// @e2e portaliq-cms::the-switch-offers-only-the-portals-languages
	const page = await visitor(browser, 'nl-NL')
	await expect(page.getByTestId('page-title')).toHaveText(TITLES.nl.first)

	const nav = page.getByTestId('nl-language-nav')
	await expect(nav).toBeVisible()
	await expect(nav.getByRole('link')).toHaveCount(2)
	await expect(page.getByTestId('nl-language-nav-nl')).toHaveText('Nederlands')
	await expect(page.getByTestId('nl-language-nav-en')).toHaveText('English')
	await expect(page.getByTestId('nl-language-nav-de')).toHaveCount(0)
	await expect(nav).not.toContainText('Deutsch')

	// Dutch is in effect, so Dutch is current and English is not.
	await expect(page.getByTestId('nl-language-nav-nl')).toHaveAttribute(
		'aria-current',
		'true',
	)
	await expect(page.getByTestId('nl-language-nav-en')).not.toHaveAttribute(
		'aria-current',
		/.*/,
	)

	await page.context().close()
})

test('with lang=en every content read carries locale=en and a link keeps lang=en', async ({
	browser,
}) => {
	// @e2e portaliq-cms::the-chosen-language-reaches-the-content
	const context = await browser.newContext({
		storageState: { cookies: [], origins: [] },
		locale: 'nl-NL',
		serviceWorkers: 'block',
	})
	const page = await context.newPage()
	const reads: Request[] = []
	// The site's own content reads ask for JSON (contentApi.js). The traffic
	// client also reads /api/content/site, for its measuring config only and
	// with no Accept header; it renders no content, so it is left out.
	page.on('request', (r) => {
		if (
			/\/api\/content\/(site|menus|glossary|page)(\?|$)/.test(r.url())
			&& (r.headers().accept ?? '').includes('application/json')
		) {
			reads.push(r)
		}
	})

	await page.goto(`${SITE}?portal=${SITE_PORTAL}&route=${ROUTE}&lang=en`)
	await expect(page.getByTestId('page-title')).toHaveText(TITLES.en.first)
	await expect(page.getByTestId('nl-language-nav-en')).toHaveAttribute(
		'aria-current',
		'true',
	)

	// The portal, its menus, its glossary and the page: each one asked in English.
	for (const kind of ['site', 'menus', 'glossary', 'page']) {
		const of = reads.filter((r) =>
			new URL(r.url()).pathname.endsWith(`/api/content/${kind}`),
		)
		expect(of.length, `the ${kind} read must happen`).toBeGreaterThan(0)
		for (const r of of) {
			expect(
				new URL(r.url()).searchParams.get('locale'),
				`${kind}: ${r.url()}`,
			).toBe('en')
		}
	}

	// A link inside the site keeps the language on the address.
	const link = page.getByRole('link', { name: 'the permit' })
	await expect(link).toHaveAttribute('href', /[?&]lang=en(&|$)/)
	await link.click()
	await expect(page.getByTestId('page-title')).toHaveText(TITLES.en.next)
	await expect(page).toHaveURL(/[?&]lang=en(&|$)/)

	await context.close()
})

test('without lang, English for a browser asking en-GB and Dutch for one asking fr-FR', async ({
	browser,
}) => {
	// @e2e portaliq-cms::a-request-without-a-locale-follows-the-browser
	const english = await visitor(browser, 'en-GB')
	await expect(english.getByTestId('page-title')).toHaveText(TITLES.en.first)
	await expect(english.locator('html')).toHaveAttribute('lang', /^en/)
	await expect(english.getByText('Read on at')).toBeVisible()
	await english.context().close()

	const french = await visitor(browser, 'fr-FR')
	await expect(french.getByTestId('page-title')).toHaveText(TITLES.nl.first)
	await expect(french.locator('html')).toHaveAttribute('lang', /^nl/)
	await expect(french.getByText('Lees verder bij')).toBeVisible()
	await french.context().close()
})
