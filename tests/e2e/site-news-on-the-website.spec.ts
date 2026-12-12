/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The news staff put on a portal's website (portaliq-cms): the home page's
 * news list leads with the newest item, the article page leaves its own item
 * out of the list beside it, a draft item's address reads as not found with
 * a link back, and a browser asking for English on a Dutch portal still gets
 * a Dutch page with Dutch dates.
 *
 * The fixture is this file's own: a Dutch portal, three public news items, a
 * draft one and two pages, created through OpenRegister's object API as the
 * Nextcloud admin and deleted again afterwards. The visitor reads
 * anonymously. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-news-on-the-website
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */
import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-nieuws-${STAMP}`

/** The ids of the rows this run created, by schema. */
const created: Array<{ schema: string, id: string }> = []

/** The news items' ids, by title. */
const ids: Record<string, string> = {}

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
 * Create one row in portaliq's register and remember it for cleanup.
 *
 * @param api the admin context
 * @param schema the schema slug
 * @param data the row
 * @return the new row's id
 */
async function seed(api: APIRequestContext, schema: string, data: object): Promise<string> {
	const answer = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(answer.ok(), `seed ${schema}: ${await answer.text()}`).toBe(true)
	const row = await answer.json()
	const id = row['@self']?.id ?? row.id
	created.push({ schema, id })
	return id
}

/**
 * One news item of this run's portal.
 *
 * @param title the title
 * @param publishedAt the moment it was published
 * @param status `published` or `draft`
 */
function newsItem(title: string, publishedAt: string, status = 'published'): object {
	return {
		title,
		body: `${title}: de eerste alinea.\n\nDe rest van het bericht.`,
		status,
		public: true,
		portal: PORTAL,
		publishedAt,
		audienceLabel: 'hele gemeente',
		authorRef: 'e2e-redactie',
		target: { schoolRef: PORTAL },
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		slug: PORTAL,
		title: 'Gemeente Nieuws',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	ids.oldest = await seed(api, 'newsItem', newsItem('Nieuwe speeltuin', '2026-09-14T09:00:00+02:00'))
	ids.middle = await seed(api, 'newsItem', newsItem('Afvalkalender 2027', '2026-09-28T09:00:00+02:00'))
	ids.newest = await seed(api, 'newsItem', newsItem('Fietspad krijgt licht', '2026-10-02T09:00:00+02:00'))
	ids.draft = await seed(api, 'newsItem', newsItem('Nog geheim', '2026-10-03T09:00:00+02:00', 'draft'))
	await seed(api, 'page', {
		portal: PORTAL,
		route: '/',
		title: 'Home',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [{
				id: 'nieuws',
				widgetKey: 'nlNewsList',
				gridX: 0,
				gridY: 0,
				gridWidth: 8,
				gridHeight: 2,
				props: { heading: 'Nieuws', limit: 4, featured: true, articleRoute: '/nieuws' },
			}],
		},
	})
	await seed(api, 'page', {
		portal: PORTAL,
		route: '/nieuws',
		title: 'Nieuws',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{ id: 'artikel', widgetKey: 'nlNewsArticle', gridX: 0, gridY: 0, gridWidth: 8, gridHeight: 3, props: { backLabel: 'Terug naar het nieuws' } },
				{ id: 'meer', widgetKey: 'nlNewsList', gridX: 8, gridY: 0, gridWidth: 4, gridHeight: 2, props: { heading: 'Meer nieuws', display: 'compact', limit: 6, articleRoute: '/nieuws' } },
			],
		},
	})
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const row of created.reverse()) {
		await api.delete(`${OBJECTS}/${row.schema}/${row.id}`)
	}
	await api.dispose()
})

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
})

/**
 * Open one route of this run's portal.
 *
 * @param page the test's page
 * @param route the route
 */
async function open(page: Page, route = '/'): Promise<void> {
	const query = route === '/' ? '' : `&route=${encodeURIComponent(route)}`
	await page.goto(`/index.php/apps/portaliq/site?portal=${PORTAL}${query}`)
	await expect(page.getByTestId('site-header')).toBeVisible()
}

test('the home page\'s news leads with the newest item and lists the other two as rows, each linking to /nieuws/<id>', async ({ page }) => {
	// @e2e portaliq-cms::the-home-pages-news
	await open(page)

	const list = page.locator('.nl-news-list')
	const lead = list.getByTestId('nl-news-lead')
	await expect(lead).toBeVisible()
	await expect(lead.getByRole('link')).toHaveText('Fietspad krijgt licht')
	await expect(lead.getByRole('link')).toHaveAttribute('href', new RegExp(`(/|%2F)nieuws(/|%2F)${ids.newest}`))

	const rows = list.getByTestId('nl-news-row')
	await expect(rows).toHaveCount(2)
	await expect(rows.getByRole('link')).toHaveText(['Afvalkalender 2027', 'Nieuwe speeltuin'])
	await expect(rows.getByRole('link').first()).toHaveAttribute('href', new RegExp(`(/|%2F)nieuws(/|%2F)${ids.middle}`))
	await expect(rows.getByRole('link').last()).toHaveAttribute('href', new RegExp(`(/|%2F)nieuws(/|%2F)${ids.oldest}`))
	await expect(list).not.toContainText('Nog geheim')
})

test('beside the article of an item, the compact news list leaves that item out', async ({ page }) => {
	// @e2e portaliq-cms::related-news-beside-an-article
	await open(page, `/nieuws/${ids.middle}`)

	await expect(page.locator('.nl-news-article').getByRole('heading', { name: 'Afvalkalender 2027' })).toBeVisible()
	const beside = page.locator('.nl-news-list').filter({ hasText: 'Meer nieuws' })
	await expect(beside.getByTestId('nl-news-row')).toHaveCount(2)
	await expect(beside).toContainText('Fietspad krijgt licht')
	await expect(beside).toContainText('Nieuwe speeltuin')
	await expect(beside).not.toContainText('Afvalkalender 2027')
})

test('a draft item\'s address says it is not on the website and links back to the news', async ({ page }) => {
	// @e2e portaliq-cms::an-item-that-is-not-public
	await open(page, `/nieuws/${ids.draft}`)

	const article = page.locator('.nl-news-article')
	await expect(article.getByTestId('nl-news-article-missing')).toBeVisible()
	await expect(article).not.toContainText('Nog geheim')
	const back = article.getByRole('link')
	await expect(back).toHaveCount(1)
	await expect(back).toHaveAttribute('href', /nieuws/)
})

test.describe('a browser asking for English', () => {
	test.use({ locale: 'en-US', extraHTTPHeaders: { 'Accept-Language': 'en-US,en;q=0.9' } })

	test('on a Dutch portal the page is <html lang="nl"> and the news dates print in Dutch', async ({ page }) => {
		// @e2e portaliq-cms::a-browser-asking-for-english-on-a-dutch-portal
		await open(page)

		await expect(page.locator('html')).toHaveAttribute('lang', 'nl')
		const lead = page.getByTestId('nl-news-lead')
		await expect(lead).toBeVisible()
		await expect(lead.locator('.nl-news-list__meta')).toContainText(/oktober|okt/)
		await expect(lead.locator('.nl-news-list__meta')).not.toContainText(/October|Oct/)
	})
})
