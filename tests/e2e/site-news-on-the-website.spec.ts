/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The news staff put on a portal's website (portaliq-cms): the home page's
 * news list leads with the newest item, the article page leaves its own item
 * out of the list beside it, a draft item's address reads as not found with
 * a link back, and a browser asking for English on a Dutch portal still gets
 * a Dutch page with Dutch dates. What the website may show is the public
 * read's choice: a whole-school item arrives with its title, intro, date and
 * audience words and without its target, author or read receipts; an item
 * about one child, and another portal's item, stay off; a photo from outside
 * the portal's media library is not shown.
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
/** A second portal, whose news is not the first one's. */
const OTHER = `e2e-nieuws-ander-${STAMP}`

/** A school's portal whose news item carries the sign-up of its evening. */
const SCHOOL = `e2e-vaartveld-${STAMP}`

/** The ids of the rows this run created, by schema. */
const created: Array<{ schema: string; id: string }> = []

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
async function seed(
	api: APIRequestContext,
	schema: string,
	data: object,
): Promise<string> {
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
	ids.oldest = await seed(
		api,
		'newsItem',
		newsItem('Nieuwe speeltuin', '2026-09-14T09:00:00+02:00'),
	)
	ids.middle = await seed(
		api,
		'newsItem',
		newsItem('Afvalkalender 2027', '2026-09-28T09:00:00+02:00'),
	)
	ids.newest = await seed(
		api,
		'newsItem',
		newsItem('Fietspad krijgt licht', '2026-10-02T09:00:00+02:00'),
	)
	ids.draft = await seed(
		api,
		'newsItem',
		newsItem('Nog geheim', '2026-10-03T09:00:00+02:00', 'draft'),
	)
	ids.child = await seed(api, 'newsItem', {
		...newsItem('Over één leerling', '2026-10-04T09:00:00+02:00'),
		target: { childRefs: [`e2e-kind-${STAMP}`] },
	})
	// The information evening: published, open for answers, seats asked;
	// the item about it carries its sign-up.
	await seed(api, 'portal', {
		slug: SCHOOL,
		title: 'Vaartveld',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(api, 'page', {
		portal: SCHOOL,
		route: '/nieuws',
		title: 'Nieuws',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'artikel',
					widgetKey: 'nlNewsArticle',
					gridX: 0,
					gridY: 0,
					gridWidth: 8,
					gridHeight: 3,
					props: {
						backLabel: 'Terug naar het nieuws',
						areaLabel: 'Mijn Vaartveld',
					},
				},
			],
		},
	})
	const evening = await seed(api, 'schoolEvent', {
		title: 'Informatieavond 3 november',
		start: '2099-11-03T19:30:00+01:00',
		end: '2099-11-03T21:30:00+01:00',
		location: 'Aula',
		status: 'published',
		rsvpEnabled: true,
		askSeats: true,
		maxSeatsPerAnswer: 4,
		capacity: 300,
		signupDeadline: '2099-11-01',
		target: { schoolRef: SCHOOL },
	})
	ids.evening = await seed(api, 'newsItem', {
		...newsItem('Kom naar de informatieavond', '2026-09-01T09:00:00+02:00'),
		portal: SCHOOL,
		target: { schoolRef: SCHOOL },
		eventRef: evening,
	})
	await seed(api, 'portal', {
		slug: OTHER,
		title: 'Gemeente Elders',
		status: 'published',
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	ids.other = await seed(api, 'newsItem', {
		...newsItem('Nieuws van elders', '2026-10-05T09:00:00+02:00'),
		portal: OTHER,
		target: { schoolRef: OTHER },
		photoRefs: ['https://elders.example.org/foto.jpg'],
	})
	await seed(api, 'page', {
		portal: PORTAL,
		route: '/',
		title: 'Home',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'nieuws',
					widgetKey: 'nlNewsList',
					gridX: 0,
					gridY: 0,
					gridWidth: 8,
					gridHeight: 2,
					props: {
						heading: 'Nieuws',
						limit: 4,
						featured: true,
						articleRoute: '/nieuws',
					},
				},
			],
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
				{
					id: 'artikel',
					widgetKey: 'nlNewsArticle',
					gridX: 0,
					gridY: 0,
					gridWidth: 8,
					gridHeight: 3,
					props: { backLabel: 'Terug naar het nieuws' },
				},
				{
					id: 'meer',
					widgetKey: 'nlNewsList',
					gridX: 8,
					gridY: 0,
					gridWidth: 4,
					gridHeight: 2,
					props: {
						heading: 'Meer nieuws',
						display: 'compact',
						limit: 6,
						articleRoute: '/nieuws',
					},
				},
			],
		},
	})
	await seed(api, 'page', {
		portal: OTHER,
		route: '/nieuws',
		title: 'Nieuws',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'artikel',
					widgetKey: 'nlNewsArticle',
					gridX: 0,
					gridY: 0,
					gridWidth: 8,
					gridHeight: 3,
					props: { backLabel: 'Terug naar het nieuws' },
				},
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
async function open(page: Page, route = '/', portal = PORTAL): Promise<void> {
	const query = route === '/' ? '' : `&route=${encodeURIComponent(route)}`
	await page.goto(`/index.php/apps/portaliq/site?portal=${portal}${query}`)
	await expect(page.getByTestId('site-header')).toBeVisible()
}

test("the home page's news leads with the newest item and lists the other two as rows, each linking to /nieuws/<id>", async ({
	page,
}) => {
	// @e2e portaliq-cms::the-home-pages-news
	await open(page)

	const list = page.locator('.nl-news-list')
	const lead = list.getByTestId('nl-news-lead')
	await expect(lead).toBeVisible()
	await expect(lead.getByRole('link')).toHaveText('Fietspad krijgt licht')
	await expect(lead.getByRole('link')).toHaveAttribute(
		'href',
		new RegExp(`(/|%2F)nieuws(/|%2F)${ids.newest}`),
	)

	const rows = list.getByTestId('nl-news-row')
	await expect(rows).toHaveCount(2)
	await expect(rows.getByRole('link')).toHaveText([
		'Afvalkalender 2027',
		'Nieuwe speeltuin',
	])
	await expect(rows.getByRole('link').first()).toHaveAttribute(
		'href',
		new RegExp(`(/|%2F)nieuws(/|%2F)${ids.middle}`),
	)
	await expect(rows.getByRole('link').last()).toHaveAttribute(
		'href',
		new RegExp(`(/|%2F)nieuws(/|%2F)${ids.oldest}`),
	)
	await expect(list).not.toContainText('Nog geheim')
})

test('beside the article of an item, the compact news list leaves that item out', async ({
	page,
}) => {
	// @e2e portaliq-cms::related-news-beside-an-article
	await open(page, `/nieuws/${ids.middle}`)

	await expect(
		page
			.locator('.nl-news-article')
			.getByRole('heading', { name: 'Afvalkalender 2027' }),
	).toBeVisible()
	const beside = page.locator('.nl-news-list').filter({ hasText: 'Meer nieuws' })
	await expect(beside.getByTestId('nl-news-row')).toHaveCount(2)
	await expect(beside).toContainText('Fietspad krijgt licht')
	await expect(beside).toContainText('Nieuwe speeltuin')
	await expect(beside).not.toContainText('Afvalkalender 2027')
})

test("a draft item's address says it is not on the website and links back to the news", async ({
	page,
}) => {
	// @e2e portaliq-cms::an-item-that-is-not-public
	await open(page, `/nieuws/${ids.draft}`)

	const article = page.locator('.nl-news-article')
	await expect(article.getByTestId('nl-news-article-missing')).toBeVisible()
	await expect(article).not.toContainText('Nog geheim')
	const back = article.getByRole('link')
	await expect(back).toHaveCount(1)
	await expect(back).toHaveAttribute('href', /nieuws/)
})

test('signed out, the article of the information evening asks to log in to Mijn Vaartveld first, with a sign-in button', async ({
	page,
}) => {
	// @e2e portaliq-cms::signed-out
	await open(page, `/nieuws/${ids.evening}`, SCHOOL)
	await expect(
		page.getByRole('heading', { level: 1, name: 'Kom naar de informatieavond' }),
	).toBeVisible()

	const card = page.getByTestId('nl-news-article-event')
	await expect(card).toBeVisible()
	await expect(card).toHaveAttribute('aria-label', 'Informatieavond 3 november')
	await expect(card).toContainText('Je logt eerst in bij Mijn Vaartveld.')
	await expect(card).toContainText('Aula')
	// No answer form for a visitor without a session: the button signs in.
	await expect(card.getByTestId('nl-news-article-event-answer')).toHaveCount(0)
	const button = card.getByTestId('nl-news-article-event-button')
	await expect(button).toHaveText('Inloggen')
	await expect(button).toHaveAttribute('href', /route=(%2F|\/)mijn$/)
})

test('a whole-school item reaches the website with its title, intro, date and audience words, and nothing staff-only', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-whole-school-item-on-the-website
	const read = page.waitForResponse(
		(answer) =>
			answer.url().includes('/api/content/news')
			&& answer.request().method() === 'GET',
	)
	await open(page)
	const answer = await read
	expect(answer.status()).toBe(200)

	const lead = page.getByTestId('nl-news-lead')
	await expect(lead.getByRole('link')).toHaveText('Fietspad krijgt licht')
	await expect(lead).toContainText('Fietspad krijgt licht: de eerste alinea.')
	await expect(lead).toContainText('hele gemeente')
	await expect(lead).toContainText('2 oktober 2026')

	// What the browser was handed: no target, author or read receipts.
	const text = await answer.text()
	expect(text).toContain('Fietspad krijgt licht')
	for (const word of [
		'target',
		'authorRef',
		'e2e-redactie',
		'readReceipts',
		'schoolRef',
		'translations',
	]) {
		expect(text, `the public read carries no ${word}`).not.toContain(word)
	}
})

test('an item about one child stays off the website, and its own address reads as not found', async ({
	page,
}) => {
	// @e2e portaliq-cms::an-item-about-one-child-stays-off-the-website
	await open(page)
	const list = page.locator('.nl-news-list')
	await expect(list.getByTestId('nl-news-lead').getByRole('link')).toHaveText(
		'Fietspad krijgt licht',
	)
	await expect(list).not.toContainText('Over één leerling')

	await open(page, `/nieuws/${ids.child}`)
	const article = page.locator('.nl-news-article')
	await expect(article.getByTestId('nl-news-article-missing')).toBeVisible()
	await expect(article).not.toContainText('Over één leerling')
})

test("another portal's public item is not this portal's news", async ({ page }) => {
	// @e2e portaliq-cms::another-portals-item-is-not-this-portals-news
	await open(page)
	const list = page.locator('.nl-news-list')
	await expect(list.getByTestId('nl-news-row')).toHaveCount(2)
	await expect(list).not.toContainText('Nieuws van elders')

	await open(page, `/nieuws/${ids.other}`)
	await expect(
		page.locator('.nl-news-article').getByTestId('nl-news-article-missing'),
	).toBeVisible()
})

test('a public item whose only photo is an address on another site shows no image', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-photo-from-outside-the-library-is-not-shown
	await open(page, `/nieuws/${ids.other}`, OTHER)
	const article = page.locator('.nl-news-article')
	await expect(
		article.getByRole('heading', { name: 'Nieuws van elders' }),
	).toBeVisible()
	await expect(article.locator('img')).toHaveCount(0)
	await expect(page.locator('img[src*="elders.example.org"]')).toHaveCount(0)
})

test.describe('a browser asking for English', () => {
	test.use({
		locale: 'en-US',
		extraHTTPHeaders: { 'Accept-Language': 'en-US,en;q=0.9' },
	})

	test('on a Dutch portal the page is <html lang="nl"> and the news dates print in Dutch', async ({
		page,
	}) => {
		// @e2e portaliq-cms::a-browser-asking-for-english-on-a-dutch-portal
		await open(page)

		await expect(page.locator('html')).toHaveAttribute('lang', 'nl')
		const lead = page.getByTestId('nl-news-lead')
		await expect(lead).toBeVisible()
		await expect(lead.locator('.nl-news-list__meta')).toContainText(
			/oktober|okt/,
		)
		await expect(lead.locator('.nl-news-list__meta')).not.toContainText(
			/October|Oct/,
		)
	})
})
