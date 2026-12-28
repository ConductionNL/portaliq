/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The site's blocks draw their authored options (portaliq-cms): the banner as
 * a band or in its cell, the hero with its search in the card, numbered
 * steps, the task tiles and what they refuse, the dated list as tiles and as
 * labels, and the sign-in card that offers only the portal's own ways in.
 *
 * The fixture is this file's own: a portal that offers DigiD only and two
 * pages, created through OpenRegister's object API as the Nextcloud admin and
 * deleted again afterwards. The visitor reads anonymously. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-blocks-drawn-options
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-blokken-${STAMP}`
const BLOCKS = '/blokken'
const DATES = '/data'

/** The ids of the rows this run created, by schema. */
const created: Array<{ schema: string; id: string }> = []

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
 */
async function seed(
	api: APIRequestContext,
	schema: string,
	data: object,
): Promise<void> {
	const answer = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(answer.ok(), `seed ${schema}: ${await answer.text()}`).toBe(true)
	const row = await answer.json()
	created.push({ schema, id: row['@self']?.id ?? row.id })
}

/**
 * One grid placement.
 *
 * @param id the placement id
 * @param widgetKey the block
 * @param y the grid row
 * @param props the authored props
 * @param x the grid column
 * @param width the columns it spans
 */
function placed(
	id: string,
	widgetKey: string,
	y: number,
	props: object,
	x = 0,
	width = 12,
): object {
	return {
		id,
		widgetKey,
		gridX: x,
		gridY: y,
		gridWidth: width,
		gridHeight: 1,
		props,
	}
}

/** Eight usable tasks, one with an icon path that is not path data, and one script address. */
const TASKS = [
	{ label: 'Paspoort', href: '/paspoort', icon: 'card' },
	{
		label: 'Afval',
		href: '/afval',
		icon: 'calendar',
		iconPath: 'M4 7h16<script>',
	},
	{ label: 'Parkeren', href: '/parkeren', icon: 'document' },
	{ label: 'Verhuizen', href: '/verhuizen', icon: 'home' },
	{ label: 'Melden', href: '/melden', icon: 'alert' },
	{ label: 'Afspraak', href: '/afspraak', icon: 'clock' },
	{
		label: 'Belastingen',
		href: 'https://belastingen.example.org/',
		icon: 'document',
	},
	{ label: 'Bellen', href: 'tel:140999', icon: 'document' },
	{ label: 'Kwaadaardig', href: 'javascript:alert(1)', icon: 'document' },
]

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		slug: PORTAL,
		title: 'Gemeente Blokken',
		status: 'published',
		theme: 'zuiddrecht',
		locales: ['nl'],
		authentication: { modes: ['public', 'digid'] },
	})
	await seed(api, 'page', {
		portal: PORTAL,
		route: BLOCKS,
		title: 'Blokken',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				placed('let-op', 'nlBanner', 0, {
					kind: 'notice',
					band: true,
					lead: 'Let op',
					text: 'Zaterdag is het stadskantoor open van 9:00 tot 13:00 uur.',
					linkLabel: 'Bekijk de openingstijden',
					linkHref: '/contact',
				}),
				placed(
					'school-banner',
					'nlBanner',
					1,
					{
						kind: 'info',
						text: 'Morgen is de school om 12 uur uit.',
						closable: true,
					},
					0,
					6,
				),
				placed('stappen', 'nlList', 2, {
					display: 'steps',
					items: [
						{
							title: 'Vul het formulier in',
							text: 'Het kost u tien minuten.',
						},
						{
							title: 'Betaal de leges',
							text: 'Met iDEAL of bij de balie.',
						},
						{
							title: 'Haal het document op',
							text: 'Na vijf werkdagen.',
						},
					],
				}),
				placed('taken', 'nlQuickTasks', 3, {
					heading: 'Direct regelen',
					columns: 3,
					items: TASKS,
				}),
				placed(
					'inloggen',
					'nlSignIn',
					4,
					{
						heading: 'Mijn Blokken',
						display: 'card',
						points: ['Zie waar uw aanvraag staat'],
						buttonLabel: 'Inloggen',
						listWays: ['email-link'],
						ways: [
							{
								id: 'evil',
								label: 'Inloggen bij ons',
								href: 'https://elders.example.org/login',
							},
						],
					},
					0,
					4,
				),
			],
		},
	})
	await seed(api, 'page', {
		portal: PORTAL,
		route: DATES,
		title: 'Data',
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				placed('held', 'hero', 0, {
					title: 'Welkom op school',
					search: true,
					searchLabel: 'Zoeken',
					headingVisible: true,
				}),
				placed('deze-maand', 'nlEventList', 4, {
					heading: 'Deze maand',
					display: 'tiles',
					upcomingOnly: true,
					items: [
						{ date: '2026-10-29', title: 'Ouderavond' },
						{ date: '2026-10-01', title: 'Dierendag' },
						{ date: '2026-10-09', title: 'Studiedag' },
						{ date: '2026-10-07', title: 'Schoolfoto' },
					],
				}),
				placed('vakantie', 'nlEventList', 5, {
					heading: 'Vakanties',
					display: 'labels',
					items: [
						{
							date: '2026-10-17',
							endDate: '2026-10-25',
							title: 'Herfstvakantie',
						},
					],
				}),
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
async function open(page: Page, route: string): Promise<void> {
	await page.goto(
		`/index.php/apps/portaliq/site?portal=${PORTAL}&route=${encodeURIComponent(route)}`,
	)
	await expect(page.getByTestId('site-header')).toBeVisible()
}

/**
 * The element's box, failing when it is not laid out.
 *
 * @param locator the element
 */
async function box(
	locator: Locator,
): Promise<{ x: number; y: number; width: number; height: number }> {
	const found = await locator.boundingBox()
	expect(found, 'the element is laid out').not.toBeNull()
	return found as { x: number; y: number; width: number; height: number }
}

test('a "Let op" banner with a lead, a link and band runs edge to edge in the notice colours, without a close button', async ({
	page,
}) => {
	// @e2e portaliq-cms::the-zuiddrecht-let-op-strip
	await open(page, BLOCKS)

	const strip = page.locator('.nl-banner').filter({ hasText: 'Let op' })
	await expect(strip).toBeVisible()
	const width = await page.evaluate(() => document.documentElement.clientWidth)
	const at = await box(strip)
	expect(Math.round(at.x)).toBe(0)
	expect(Math.round(at.width)).toBe(width)
	await expect(strip).toHaveClass(/nl-banner--notice/)
	expect(
		await strip.evaluate((element) => getComputedStyle(element).backgroundColor),
	).not.toMatch(/^(rgba\(0, 0, 0, 0\)|transparent|rgb\(255, 255, 255\))$/)

	const lead = strip.locator('strong.nl-banner__lead')
	await expect(lead).toHaveText('Let op')
	expect(
		Number(
			await lead.evaluate((element) => getComputedStyle(element).fontWeight),
		),
	).toBeGreaterThanOrEqual(600)
	await expect(strip).toContainText('Zaterdag is het stadskantoor open')
	await expect(
		strip.getByRole('link', { name: 'Bekijk de openingstijden' }),
	).toBeVisible()
	await expect(strip.getByTestId('nl-banner-close')).toHaveCount(0)

	// The text stands in the page's container, not against the edge.
	const text = await box(strip.locator('.nl-banner__text'))
	expect(text.x).toBeGreaterThan(at.x + 8)
})

test('a banner with only a kind, a text and a close button renders inside its grid cell, as before', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-schools-banner
	await open(page, BLOCKS)

	const banner = page
		.locator('.nl-banner')
		.filter({ hasText: 'Morgen is de school' })
	await expect(banner).toBeVisible()
	const width = await page.evaluate(() => document.documentElement.clientWidth)
	const at = await box(banner)
	expect(at.width, 'half a grid, not a band').toBeLessThan(width * 0.6)
	expect(at.x).toBeGreaterThan(0)
	await expect(banner.locator('.nl-banner__text--parts')).toHaveCount(0)
	await expect(banner.locator('.nl-banner__lead')).toHaveCount(0)
	await expect(banner.getByTestId('nl-banner-close')).toBeVisible()
	await banner.getByTestId('nl-banner-close').click()
	await expect(banner).toHaveCount(0)
})

test('a hero without a variant keeps its search in the card', async ({ page }) => {
	// @e2e portaliq-cms::a-schools-hero
	await open(page, DATES)

	await expect(
		page.getByRole('heading', { name: 'Welkom op school' }),
	).toBeVisible()
	await expect(page.locator('.pq-hero--plain')).toHaveCount(0)
	const card = page
		.locator('.ac-card')
		.filter({ has: page.getByRole('searchbox').or(page.getByRole('textbox')) })
	await expect(card).toHaveCount(1)
	await expect(card).toBeVisible()
	await expect(page.locator('.pq-hero__search')).toHaveCount(0)
})

test('three lines with a title and a text as steps are an ordered list of three, each numbered', async ({
	page,
}) => {
	// @e2e portaliq-cms::three-steps
	await open(page, BLOCKS)

	const steps = page.locator('ol.nl-list-steps')
	await expect(steps).toBeVisible()
	const items = steps.locator('> li')
	await expect(items).toHaveCount(3)
	await expect(items.locator('.nl-list-steps__title')).toHaveText([
		'Vul het formulier in',
		'Betaal de leges',
		'Haal het document op',
	])
	await expect(items.locator('.nl-list-steps__line')).toHaveText([
		'Het kost u tien minuten.',
		'Met iDEAL of bij de balie.',
		'Na vijf werkdagen.',
	])
	await expect(items.locator('.nl-list-steps__number')).toHaveText(['1', '2', '3'])
	// The numbers are drawn large: larger than the line under the title.
	const sizes = await items
		.first()
		.evaluate((element) => [
			Number.parseFloat(
				getComputedStyle(
					element.querySelector('.nl-list-steps__number') as Element,
				).fontSize,
			),
			Number.parseFloat(
				getComputedStyle(
					element.querySelector('.nl-list-steps__title') as Element,
				).fontSize,
			),
		])
	expect(sizes[0]).toBeGreaterThan(sizes[1])
})

test('eight tasks in three columns, each one link; the script address is no tile and a bad icon path is not drawn', async ({
	page,
}) => {
	// @e2e portaliq-cms::eight-tasks-in-three-columns
	// @e2e portaliq-cms::a-script-address-is-refused
	// @e2e portaliq-cms::a-path-that-is-not-path-data
	await open(page, BLOCKS)

	const tasks = page.locator('.nl-quick-tasks')
	const tiles = tasks.getByTestId('nl-quick-task')
	await expect(tiles).toHaveCount(8)
	await expect(tasks).not.toContainText('Kwaadaardig')
	await expect(tasks.locator('a[href^="javascript:"]')).toHaveCount(0)

	const lefts = new Set<number>()
	for (const tile of await tiles.all()) {
		// The tile IS the one link: an anchor with no link inside it.
		expect(await tile.evaluate((element) => element.tagName)).toBe('A')
		await expect(tile.locator('a')).toHaveCount(0)
		lefts.add(Math.round((await box(tile)).x))
	}
	expect(lefts.size).toBe(3)

	// A path inside the site is the site's own address and a click stays in it.
	await page.evaluate(() => {
		;(window as unknown as { stayed: boolean }).stayed = true
	})
	const afval = tiles.filter({ hasText: 'Afval' })
	const drawn = await afval
		.locator('svg path')
		.evaluateAll((paths) => paths.map((path) => path.getAttribute('d') || ''))
	expect(drawn.join(' ')).not.toContain('<script>')
	expect(drawn.join(' ')).not.toContain('M4 7h16')
	await afval.click()
	await expect(page).toHaveURL(/route=%2Fafval|route=\/afval/)
	expect(
		await page.evaluate(
			() => (window as unknown as { stayed?: boolean }).stayed,
		),
	).toBe(true)
})

test('a dated list on 5 October shows 7, 9 and 29 October in that order, each as a tile', async ({
	page,
}) => {
	// @e2e portaliq-cms::this-month-at-school
	await page.clock.setFixedTime(new Date('2026-10-05T10:00:00+02:00'))
	await open(page, DATES)

	const list = page.locator('.nl-event-list').filter({ hasText: 'Deze maand' })
	const rows = list.getByTestId('nl-event-row')
	await expect(rows).toHaveCount(3)
	await expect(rows.locator('.nl-event-list__title')).toHaveText([
		'Schoolfoto',
		'Studiedag',
		'Ouderavond',
	])
	await expect(list).not.toContainText('Dierendag')
	await expect(list.locator('.nl-event-list__rows--tiles')).toHaveCount(1)
	const tiles = await rows.evaluateAll((items) =>
		items.map((item) =>
			(item.firstElementChild as HTMLElement).innerText
				.replace(/\s+/g, ' ')
				.trim(),
		),
	)
	expect(tiles[0]).toMatch(/^7 okt/i)
	expect(tiles[1]).toMatch(/^9 okt/i)
	expect(tiles[2]).toMatch(/^29 okt/i)
})

test('a run of days without a date label reads "17 - 25 okt"', async ({ page }) => {
	// @e2e portaliq-cms::a-run-of-days-as-a-label
	await page.clock.setFixedTime(new Date('2026-10-05T10:00:00+02:00'))
	await open(page, DATES)

	const list = page.locator('.nl-event-list').filter({ hasText: 'Vakanties' })
	await expect(list.locator('.nl-event-list__rows--labels')).toHaveCount(1)
	await expect(
		list.getByTestId('nl-event-row').locator('.nl-event-list__label'),
	).toHaveText('17 - 25 okt')
})

test("the sign-in card offers only the portal's DigiD: its button starts it, and neither the placement's way nor an unoffered e-mail link appears", async ({
	page,
}) => {
	// @e2e portaliq-cms::one-way-in
	// @e2e portaliq-cms::a-placement-cannot-add-a-way-in
	// @e2e portaliq-cms::a-kind-the-portal-does-not-offer
	await open(page, BLOCKS)

	const card = page.locator('.nl-signin-card')
	await expect(card).toBeVisible()
	await expect(card).not.toContainText('Inloggen bij ons')
	await expect(card.locator('a[href*="elders.example.org"]')).toHaveCount(0)
	// listWays names a kind the portal does not offer: no list, one button.
	await expect(card.getByTestId('nl-sign-in-ways')).toHaveCount(0)
	const buttons = card.locator('.nl-signin-card__button')
	await expect(buttons).toHaveCount(1)
	await expect(buttons).toHaveAttribute('data-testid', 'nl-sign-in-digid')
	const href = await buttons.getAttribute('href')
	expect(href, 'the button starts the DigiD sign-in').toMatch(/digid/i)
})
