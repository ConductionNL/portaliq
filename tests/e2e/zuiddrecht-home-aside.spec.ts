/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Zuiddrecht Home's aside and the column beside it (portaliq-cms): the
 * live counts as one card ("Openbare informatie"), the shared block "Contact
 * en openingstijden" the installer wrote and placed by its id, the featured
 * subjects as a list of rows, and the main column that stacks on its own so
 * "Uitgelichte onderwerpen" starts right under the news.
 *
 * WHAT IS REAL. The zuiddrecht example site
 * (`occ portaliq:example-site:install zuiddrecht`, run by tests/e2e/ci-seed.sh)
 * on the theme app's zuiddrecht set: its Home declaration, the shared block
 * and the placement the installer rewrote to the block's id, read back
 * through OpenRegister's object API.
 *
 * WHAT IS STUBBED, AND WHY. The counts and the featured subjects are
 * opencatalogi's public reads, and what they hold depends on whatever the
 * catalogue on the instance has published. They are answered in the browser
 * with `page.route` (as tests/e2e/portal-counts.spec.ts and
 * subject-landing.spec.ts do) so the scenario's own counts and subjects are
 * the ones drawn. Skips when the site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test zuiddrecht-home-aside
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-live-counts-may-draw-as-one-card-with-an-intro-a-note-and-a-link
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-an-example-site-may-ship-a-shared-block-and-place-it-by-its-title
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-featured-subjects-may-draw-as-a-list
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-beside-an-aside-each-column-stacks-on-its-own
 */

import type { Locator, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'

const SITE = '/index.php/apps/portaliq/site?portal=zuiddrecht'
const OBJECTS = '/index.php/apps/openregister/api/objects/portaliq'
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'
const ADMIN = {
	Authorization: `Basic ${Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')}`,
	'OCS-APIRequest': 'true',
}

/** opencatalogi's two public reads, as the browser asks them. */
const FEDERATION = '**/apps/opencatalogi/api/federation/publications**'
const THEMES = '**/apps/opencatalogi/api/themes**'

/** Five categories with a count: the card shows four. */
const CATEGORIES = [
	{ value: 'infocat001', count: 120 },
	{ value: 'infocat002', count: 64 },
	{ value: 'infocat003', count: 31 },
	{ value: 'infocat004', count: 12 },
	{ value: 'infocat005', count: 5 },
]

/** The three subjects the board features, and one that is not featured. */
const SUBJECTS = [
	{
		id: 'zd-th-wonen',
		slug: 'wonen-en-leven',
		title: 'Wonen en leven',
		summary: 'Bouwen, verbouwen en uw buurt',
		featured: true,
		featuredOrder: 3,
		publicationCount: 18,
	},
	{
		id: 'zd-th-parkeren',
		slug: 'parkeren',
		title: 'Parkeren',
		summary: 'Vergunningen, tarieven en zones',
		featured: true,
		featuredOrder: 1,
		publicationCount: 9,
		image: {
			url: '/index.php/apps/opencatalogi/api/e2e-files/parkeren.png',
			alt: 'Een parkeerplaats',
		},
	},
	{
		id: 'zd-th-afval',
		slug: 'afval',
		title: 'Afval',
		summary: 'Ophaaldagen, containers en grof afval',
		featured: true,
		featuredOrder: 2,
		publicationCount: 14,
	},
	{
		id: 'zd-th-sport',
		slug: 'sport',
		title: 'Sport',
		summary: 'Niet uitgelicht',
		featured: false,
		publicationCount: 3,
	},
]

/** A one-pixel PNG for the subject's image. */
const PIXEL = Buffer.from(
	'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
	'base64',
)

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1600 },
	locale: 'nl-NL',
})

/**
 * Answers opencatalogi's counts and featured subjects in the browser.
 *
 * @param page the test's page
 */
async function stubCatalogue(page: Page): Promise<void> {
	await page.route(FEDERATION, async (route: Route) => {
		await route.fulfill({
			json: {
				results: [],
				total: 232,
				facets: { wooCategory: { data: { buckets: CATEGORIES } } },
			},
		})
	})
	await page.route(THEMES, async (route: Route) => {
		await route.fulfill({ json: { results: SUBJECTS, total: SUBJECTS.length } })
	})
	await page.route(
		'**/apps/opencatalogi/api/e2e-files/**',
		async (route: Route) => {
			await route.fulfill({
				status: 200,
				contentType: 'image/png',
				body: PIXEL,
			})
		},
	)
}

/**
 * Opens the Zuiddrecht Home with the catalogue answered; skips when the
 * example site is not installed.
 *
 * @param page the test's page
 */
async function openHome(page: Page): Promise<void> {
	const answer = await page.request.get(SITE)
	test.skip(
		!(await answer.text()).includes('Zuiddrecht'),
		'The zuiddrecht example site is not installed.',
	)
	// The counts and the featured subjects are declared `requiresApp:
	// opencatalogi`: the installer leaves them out where the catalogue app is
	// not enabled (the CI job installs it through e2e-additional-apps).
	const apps = await page.request.get(
		'/ocs/v2.php/cloud/apps?filter=enabled&format=json',
		{ headers: ADMIN },
	)
	const enabled = ((await apps.json())?.ocs?.data?.apps ?? []) as string[]
	test.skip(
		!enabled.includes('opencatalogi'),
		'opencatalogi is not enabled, so the Home carries no catalogue blocks.',
	)
	await stubCatalogue(page)
	await page.goto(SITE)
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
	await expect(locator).toBeVisible()
	const found = await locator.boundingBox()
	expect(found, 'the element is laid out').not.toBeNull()
	return found as { x: number; y: number; width: number; height: number }
}

/**
 * Whether `first` comes before `second` in the document.
 *
 * @param first the earlier element
 * @param second the later element
 */
async function precedes(first: Locator, second: Locator): Promise<boolean> {
	const handle = await second.elementHandle()
	return first.evaluate(
		(a, b) =>
			Boolean(
				a.compareDocumentPosition(b as Node)
				& Node.DOCUMENT_POSITION_FOLLOWING,
			),
		handle,
	)
}

/** The "Openbare informatie" counts card. */
function countsCard(page: Page): Locator {
	return page
		.getByTestId('nl-portal-counts')
		.filter({ hasText: 'Openbare informatie' })
}

/** The shared block "Contact en openingstijden" as the Home draws it. */
function contactBlock(page: Page): Locator {
	return page.locator('.nl-link-list, [data-testid="nl-link-list"]').filter({
		has: page.getByRole('heading', { name: 'Contact en openingstijden' }),
	})
}

/** The news list in the main column. */
function newsList(page: Page): Locator {
	return page.locator('.nl-news-list').first()
}

test('"Openbare informatie" is one card in the aside: heading, intro, four tiles two to a row, the note and the link', async ({
	page,
}) => {
	// @e2e portaliq-cms::openbare-informatie-on-the-zuiddrecht-home
	await openHome(page)

	const card = countsCard(page)
	await expect(card).toHaveClass(/nl-portal-counts--card/)
	const heading = card.getByRole('heading', { name: 'Openbare informatie' })
	const intro = card.locator('.nl-portal-counts__intro')
	await expect(intro).toHaveText(
		'Besluiten, rapporten en antwoorden op Woo-verzoeken.',
	)

	// limit: 4 caps the five answered categories at four, the largest first.
	const tiles = card.getByTestId('nl-portal-count')
	await expect(tiles).toHaveCount(4)
	await expect(tiles.locator('.nl-portal-counts__number')).toHaveText([
		'120',
		'64',
		'31',
		'12',
	])

	// Two to a row: the first two side by side, the next two under them.
	const [a, b, c, d] = await Promise.all(
		[0, 1, 2, 3].map((i) => box(tiles.nth(i))),
	)
	expect(Math.abs(a.y - b.y), 'the first two share a row').toBeLessThan(2)
	expect(b.x).toBeGreaterThan(a.x + a.width - 1)
	expect(Math.abs(c.y - d.y), 'the next two share a row').toBeLessThan(2)
	expect(c.y).toBeGreaterThanOrEqual(a.y + a.height - 1)
	expect(Math.round(c.x)).toBe(Math.round(a.x))
	// Each tile is bordered (the tile is its link).
	for (const tile of await tiles.all()) {
		const border = await tile
			.getByRole('link')
			.evaluate((element) =>
				Number.parseFloat(getComputedStyle(element).borderTopWidth),
			)
		expect(border).toBeGreaterThan(0)
	}

	const note = card.getByTestId('nl-portal-counts-note')
	await expect(note).toContainText('De aantallen zijn live')
	const more = card.getByTestId('nl-portal-counts-more')
	await expect(more).toHaveText('Zoeken in Woo-publicaties')

	// In that order, inside one bordered card.
	expect(await precedes(heading, intro)).toBe(true)
	expect(await precedes(intro, tiles.first())).toBe(true)
	expect(await precedes(tiles.last(), note)).toBe(true)
	expect(await precedes(note, more)).toBe(true)
	const frame = await card.evaluate((element) =>
		Number.parseFloat(getComputedStyle(element).borderTopWidth),
	)
	expect(frame, 'one bordered card').toBeGreaterThan(0)

	// In the aside: right of the news in the main column.
	const news = await box(newsList(page))
	expect((await box(card)).x).toBeGreaterThan(news.x + news.width - 1)
})

test('the installed shared block "Contact en openingstijden" is placed by its id and stands under "Openbare informatie"', async ({
	page,
}) => {
	// @e2e portaliq-cms::contact-en-openingstijden-on-the-zuiddrecht-home
	await openHome(page)

	// The block the installer wrote: organisation zuiddrecht's, published.
	const blocks = await page.request.get(`${OBJECTS}/sharedBlock?_limit=200`, {
		headers: ADMIN,
	})
	expect(blocks.ok(), `reading the shared blocks: ${blocks.status()}`).toBeTruthy()
	const rows = ((await blocks.json()).results ?? []) as Array<
		Record<string, unknown>
	>
	const block = rows.find(
		(row) =>
			row.title === 'Contact en openingstijden'
			&& row.organisation === 'zuiddrecht',
	)
	expect(
		block,
		'the installer wrote the block for organisation zuiddrecht',
	).toBeTruthy()
	expect(block!.status).toBe('published')
	const blockId = String(
		block!.id ?? (block!['@self'] as Record<string, unknown> | undefined)?.id,
	)

	// The Home placement names that id, not the block's title.
	const pages = await page.request.get(`${OBJECTS}/page?_limit=500`, {
		headers: ADMIN,
	})
	expect(pages.ok()).toBeTruthy()
	const home = (
		((await pages.json()).results ?? []) as Array<Record<string, any>>
	).find((row) => row.route === '/' && row.portal === 'zuiddrecht')
	expect(home, 'the Zuiddrecht Home page').toBeTruthy()
	const placement = (
		(home!.body?.widgets ?? []) as Array<Record<string, any>>
	).find((widget) => widget.widgetKey === 'sharedBlock')
	expect(placement, 'the Home places a shared block').toBeTruthy()
	expect(placement!.props.block).toBe(blockId)
	expect(placement!.props.blockKey).toBeUndefined()

	// On screen: the block's card in the aside, right under the counts card.
	const contact = contactBlock(page)
	await expect(contact).toContainText('Stadskantoor, Lindelaan 1.')
	await expect(
		contact.getByRole('link', { name: 'Alle manieren om contact op te nemen' }),
	).toBeVisible()
	const counts = await box(countsCard(page))
	const shared = await box(contact)
	expect(shared.y).toBeGreaterThanOrEqual(counts.y + counts.height - 1)
	expect(Math.abs(shared.x - counts.x), 'the same aside column').toBeLessThan(2)
})

test('"Uitgelichte onderwerpen" draws three rows: an image square, the linked title, the summary and the count', async ({
	page,
}) => {
	// @e2e portaliq-cms::uitgelichte-onderwerpen-on-the-zuiddrecht-home
	await openHome(page)

	const block = page
		.getByTestId('nl-featured-subjects')
		.filter({ hasText: 'Uitgelichte onderwerpen' })
	await expect(block).toHaveClass(/nl-featured-subjects--list/)
	const heading = block.getByRole('heading', { name: 'Uitgelichte onderwerpen' })
	await expect(heading).toHaveClass(/utrecht-heading-3/)

	const rows = block.getByTestId('nl-featured-subject')
	await expect(rows).toHaveCount(3)
	await expect(rows.locator('.nl-featured-subjects__title')).toHaveText([
		'Parkeren',
		'Afval',
		'Wonen en leven',
	])
	await expect(block).not.toContainText('Sport')

	const headingBox = await box(heading)
	let above = headingBox.y + headingBox.height
	for (const [index, subject] of [
		SUBJECTS[1],
		SUBJECTS[2],
		SUBJECTS[0],
	].entries()) {
		const row = rows.nth(index)
		const link = row.getByRole('link')
		await expect(link).toHaveAttribute(
			'href',
			new RegExp(`onderwerp(/|%2F)${subject.slug}`),
		)
		await expect(row.locator('.nl-featured-subjects__summary')).toHaveText(
			subject.summary,
		)
		await expect(row.locator('.nl-featured-subjects__count')).toContainText(
			String(subject.publicationCount),
		)

		// A small square: the subject's image, or an empty muted one.
		const square = row.locator('.nl-featured-subjects__image')
		const size = await box(square)
		expect(Math.abs(size.width - size.height), 'a square').toBeLessThan(2)
		expect(size.width).toBeLessThan(120)
		await expect(square).toHaveClass(
			subject.image ? /^(?!.*--none)/ : /nl-featured-subjects__image--none/,
		)

		// One row under the other, under the heading.
		const at = await box(row)
		expect(at.y).toBeGreaterThanOrEqual(above - 1)
		above = at.y + at.height
	}
})

test('"Uitgelichte onderwerpen" starts right under the news while the aside\'s three cards stand under each other', async ({
	page,
}) => {
	// @e2e portaliq-cms::uitgelichte-onderwerpen-under-nieuws-on-the-zuiddrecht-home
	await openHome(page)

	const news = await box(newsList(page))
	const featured = await box(
		page
			.getByTestId('nl-featured-subjects')
			.filter({ hasText: 'Uitgelichte onderwerpen' }),
	)
	const mijn = await box(
		page
			.locator('[data-testid="nl-sign-in"], .nl-sign-in')
			.filter({ hasText: 'Mijn Zuiddrecht' })
			.first(),
	)
	const counts = await box(countsCard(page))
	const contact = await box(contactBlock(page))

	// The main column: the featured subjects right under the news, no gap the
	// taller aside would open.
	expect(Math.round(featured.x)).toBe(Math.round(news.x))
	const gap = featured.y - (news.y + news.height)
	expect(gap, `the gap under the news is ${gap}px`).toBeGreaterThanOrEqual(0)
	expect(gap).toBeLessThan(80)

	// The aside: three cards under each other, beside the main column.
	for (const card of [mijn, counts, contact]) {
		expect(Math.abs(card.x - mijn.x), 'one aside column').toBeLessThan(2)
		expect(card.x).toBeGreaterThan(news.x + news.width - 1)
	}
	expect(counts.y).toBeGreaterThanOrEqual(mijn.y + mijn.height - 1)
	expect(contact.y).toBeGreaterThanOrEqual(counts.y + counts.height - 1)
	// The aside is taller than the news, so the featured subjects start above
	// its last card's end: they did not wait for the aside's row.
	expect(featured.y).toBeLessThan(contact.y + contact.height)
})
