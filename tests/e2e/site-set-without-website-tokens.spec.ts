/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A set that names none of the website measures keeps the site's own
 * defaults (portaliq-cms):
 *
 * - "A set may name the band's room and the grid's gaps": rows on a band keep
 *   40px above and under them, and the grid keeps 8px between its cells.
 * - "The outline sign-in card's button takes the set's weight": on a site
 *   with a designed header, the outline card's button is set in 600.
 * - "A set may size the start page's headings and colour its sign-in button":
 *   a level-1 heading keeps the Utrecht heading size, the tiles heading 26px,
 *   a list of checks the text colour around it and the outline card's button
 *   the primary action colour.
 *
 * The `vng` set names none of these tokens (the test checks that first), so
 * it is the set this file uses. It writes its own portal and page and deletes
 * them afterwards. Needs the theme app (thematiq) with its `vng` set.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-set-without-website-tokens
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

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

const STAMP = Date.now()
const PORTAL = `e2e-maten-${STAMP}`
/** The same page under a plain header, whose grid keeps its own row gap. */
const PLAIN = `e2e-maten-plain-${STAMP}`

/** What this run created, as `schema/id`, deleted afterwards in reverse. */
const created: string[] = []

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	serviceWorkers: 'block',
})
test.describe.configure({ mode: 'serial' })

/**
 * Create one portaliq object and remember it for cleanup.
 *
 * @param request the request fixture
 * @param schema the portaliq schema
 * @param data the object
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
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

/**
 * A text block in one cell.
 *
 * @param id the widget id
 * @param x its column
 * @param y its row
 * @param width its width in columns
 * @param text its text
 * @return the placement
 */
function text(
	id: string,
	x: number,
	y: number,
	width: number,
	text: string,
): Record<string, unknown> {
	return {
		id,
		widgetKey: 'nlParagraph',
		gridX: x,
		gridY: y,
		gridWidth: width,
		gridHeight: 2,
		props: { text },
	}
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

/**
 * The values the set gives the named custom properties on the page's root.
 *
 * @param page the page
 * @param names the custom properties
 * @return the values, '' where the set names none
 */
function tokens(page: Page, names: string[]): Promise<string[]> {
	return page.evaluate((list) => {
		const root = getComputedStyle(document.documentElement)
		return list.map((name) => root.getPropertyValue(name).trim())
	}, names)
}

test.beforeAll(async ({ request }) => {
	const set = await request.get('/apps/thematiq/css/tokens/vng.css')
	test.skip(!set.ok(), 'thematiq carries no vng set.')

	const body = {
		type: 'grid',
		bands: [{ from: 0, to: 2, tone: 'primary-light' }],
		widgets: [
			text('band-links', 0, 0, 6, 'Links op de band.'),
			text('band-rechts', 6, 0, 6, 'Rechts op de band.'),
			{
				id: 'inloggen',
				widgetKey: 'nlSignIn',
				gridX: 0,
				gridY: 4,
				gridWidth: 4,
				gridHeight: 4,
				props: {
					display: 'card',
					tone: 'outline',
					heading: 'Mijn omgeving',
					buttonLabel: 'Inloggen',
				},
			},
			{
				id: 'titel',
				widgetKey: 'nlHeading',
				gridX: 0,
				gridY: 8,
				gridWidth: 12,
				gridHeight: 1,
				props: { text: 'Welkom op de maten', level: 1 },
			},
			{
				id: 'taken',
				widgetKey: 'nlQuickTasks',
				gridX: 0,
				gridY: 9,
				gridWidth: 12,
				gridHeight: 3,
				props: {
					heading: 'Direct regelen',
					columns: 3,
					look: 'tiles',
					items: [
						{
							label: 'Iets aanvragen',
							href: '/',
							text: 'Een aanvraag in een paar stappen.',
						},
						{
							label: 'Iets melden',
							href: '/',
							text: 'Een melding over de buurt.',
						},
					],
				},
			},
			{
				id: 'vinkjes',
				widgetKey: 'nlList',
				gridX: 0,
				gridY: 12,
				gridWidth: 8,
				gridHeight: 1,
				props: {
					display: 'checks',
					items: ['Eerste vinkje', 'Tweede vinkje'],
				},
			},
		],
	}
	for (const [slug, designed] of [
		[PORTAL, true],
		[PLAIN, false],
	] as const) {
		await seed(request, 'portal', {
			title: `Maten ${STAMP}`,
			slug,
			status: 'published',
			domains: [],
			theme: 'vng',
			locales: ['nl'],
			authentication: { modes: ['public'] },
			// A label for the own area gives the site its designed header.
			...(designed ? { accountLabel: 'Mijn omgeving' } : {}),
		})
		await seed(request, 'page', {
			title: 'Welkom',
			route: '/',
			portal: slug,
			status: 'published',
			locale: 'nl',
			body,
		})
	}
})

test.afterAll(async ({ request }) => {
	for (const ref of created.splice(0).reverse()) {
		await request.delete(`${OR_OBJECTS}/${ref}`, { headers: HEADERS })
	}
})

test('without the band and grid tokens a band keeps 40px above and under its rows and cells keep 8px between them', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-set-without-the-band-and-grid-tokens
	await page.goto(`${SITE}?portal=${PLAIN}`)
	await expect(page.getByTestId('site-header')).toBeVisible()
	await expect(page.locator('.pq-site__header--designed')).toHaveCount(0)

	expect(
		await tokens(page, [
			'--nldesign-website-band-padding-block-start',
			'--nldesign-website-band-padding-block-end',
			'--nldesign-website-grid-gap',
		]),
		'the set names none of the tokens',
	).toEqual(['', '', ''])

	const band = page.locator('[data-row-band="primary-light"]')
	await expect(band).toHaveCount(1)
	const left = band.getByText('Links op de band.')
	const right = band.getByText('Rechts op de band.')
	await expect(left).toBeVisible()
	await expect(right).toBeVisible()

	const room = await band.evaluate((element) => {
		const style = getComputedStyle(element)
		return [style.paddingTop, style.paddingBottom]
	})
	expect(room).toEqual(['40px', '40px'])

	const grid = band.locator('.pq-grid').first()
	const gaps = await grid.evaluate((element) => {
		const style = getComputedStyle(element)
		return [style.rowGap, style.columnGap]
	})
	expect(gaps).toEqual(['8px', '8px'])

	// The two cells stand side by side with the gap between them.
	const cells = grid.locator(':scope > .pq-grid__stack, :scope > .pq-grid__cell')
	const first = await box(cells.nth(0))
	const second = await box(cells.nth(1))
	expect(Math.abs(first.y - second.y), 'one row').toBeLessThan(2)
	expect(Math.round(second.x - (first.x + first.width))).toBe(8)
})

test("without the sign-in button weight the outline card's button is set in 600", async ({
	page,
}) => {
	// @e2e portaliq-cms::a-set-without-the-sign-in-button-weight
	await page.goto(`${SITE}?portal=${PORTAL}`)
	await expect(page.locator('.pq-site__header--designed')).toHaveCount(1)

	expect(
		await tokens(page, ['--nldesign-website-signin-button-font-weight']),
	).toEqual([''])

	const card = page.locator('.nl-signin-card--outline')
	await expect(card).toHaveCount(1)
	const button = card.locator('.utrecht-button.nl-signin-card__button')
	await expect(button).toHaveText('Inloggen')
	expect(
		await button.evaluate((element) => getComputedStyle(element).fontWeight),
	).toBe('600')
})

test('a set without the full-bleed option keeps the band on the page column, its ground reaching the edge by its shadow', async ({
	page,
}) => {
	// @e2e portaliq-cms::another-set
	await page.goto(`${SITE}?portal=${PLAIN}`)
	await expect(page.getByTestId('site-header')).toBeVisible()

	expect(await tokens(page, ['--nldesign-website-band-full-bleed'])).toEqual([''])

	const band = page.locator('[data-row-band="primary-light"]')
	await expect(band).toHaveCount(1)
	const width = await page.evaluate(() => document.documentElement.clientWidth)
	const column = await box(band)
	expect(column.width, 'the band is the page column, not the page').toBeLessThan(
		width - 40,
	)
	expect(column.x).toBeGreaterThan(20)

	const paint = await band.evaluate((element) => {
		const style = getComputedStyle(element)
		return {
			ground: style.backgroundColor,
			shadow: style.boxShadow,
			clip: style.clipPath,
		}
	})
	expect(paint.ground).not.toMatch(/^(rgba\(0, 0, 0, 0\)|transparent)$/)
	// The shadow is a spread in the band's own ground, clipped to its height.
	expect(paint.shadow).toContain(paint.ground)
	expect(paint.shadow).not.toBe('none')
	expect(paint.clip).toMatch(/^inset\(0(px)? -/)

	// What the shadow paints at the viewport's left edge, beside the band.
	const edge = await page.evaluate(
		({ y }) => {
			const probe = document.elementFromPoint(2, y)
			return probe ? getComputedStyle(probe).backgroundColor : ''
		},
		{ y: column.y + column.height / 2 },
	)
	expect(edge, 'no element of its own paints the edge').toMatch(
		/^(rgba\(0, 0, 0, 0\)|transparent|rgb\(255, 255, 255\))$/,
	)
})

test('without the start page tokens the headings, the list of checks and the sign-in button look as before', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-set-without-the-start-page-tokens
	await page.goto(`${SITE}?portal=${PORTAL}`)
	await expect(page.locator('.pq-site__header--designed')).toHaveCount(1)

	expect(
		await tokens(page, [
			'--nldesign-website-heading-1-font-size',
			'--nldesign-website-heading-2-font-size',
			'--nldesign-website-color-text',
			'--nldesign-website-signin-button-color',
		]),
		'the set names none of the tokens',
	).toEqual(['', '', '', ''])

	/** What the set's own (Utrecht) tokens resolve to inside the site. */
	const before = await page.evaluate(() => {
		const probe = document.createElement('div')
		probe.style.fontSize = 'var(--utrecht-heading-1-font-size)'
		probe.style.color = 'var(--utrecht-button-primary-action-background-color)'
		probe.style.borderColor = 'var(--utrecht-button-primary-action-border-color)'
		probe.style.borderStyle = 'solid'
		document.querySelector('.pq-site')?.appendChild(probe)
		const style = getComputedStyle(probe)
		const values = {
			heading: style.fontSize,
			ground: style.color,
			edge: style.borderTopColor,
		}
		probe.remove()
		return values
	})

	// The level-1 heading keeps the Utrecht heading size.
	const heading = page.locator('[data-testid="nl-heading"].utrecht-heading-1', {
		hasText: 'Welkom op de maten',
	})
	await expect(heading).toHaveCount(1)
	expect(
		await heading.evaluate((element) => getComputedStyle(element).fontSize),
	).toBe(before.heading)

	// The tiles heading keeps 26px.
	const tiles = page.locator('.nl-quick-tasks--tiles')
	await expect(tiles).toHaveCount(1)
	await expect(tiles.locator('.nl-quick-tasks__heading')).toHaveText(
		'Direct regelen',
	)
	expect(
		await tiles
			.locator('.nl-quick-tasks__heading')
			.evaluate((element) => getComputedStyle(element).fontSize),
	).toBe('26px')

	// The list of checks writes in the colour of what holds it.
	const checks = page.locator('.nl-list-checks')
	await expect(checks).toHaveCount(1)
	await expect(checks).toContainText('Eerste vinkje')
	const colours = await checks.evaluate((element) => [
		getComputedStyle(element).color,
		getComputedStyle(element.parentElement as Element).color,
	])
	expect(colours[0]).toBe(colours[1])

	// The outline card's primary button keeps the primary action colour.
	const button = page.locator(
		'.nl-signin-card--outline .nl-signin-card__button.utrecht-button--primary-action',
	)
	await expect(button).toHaveText('Inloggen')
	const paint = await button.evaluate((element) => {
		const style = getComputedStyle(element)
		return { ground: style.backgroundColor, edge: style.borderTopColor }
	})
	expect(before.ground, 'the set gives the primary action a colour').not.toMatch(
		/^(rgba\(0, 0, 0, 0\)|transparent)$/,
	)
	expect(paint.ground).toBe(before.ground)
	expect(paint.edge).toBe(before.edge)
})

test("without the sign-in room tokens the sign-in page keeps the signed-in content's room", async ({
	page,
}) => {
	// @e2e portaliq-cms::a-set-without-the-sign-in-room-tokens
	await page.goto(`${SITE}?portal=${PORTAL}&route=/mijn`)
	const signin = page.getByTestId('site-account-signin')
	await expect(signin).toBeVisible()

	expect(
		await tokens(page, [
			'--nldesign-website-account-signin-inset',
			'--nldesign-website-account-signin-padding-block-start',
		]),
		'the set names neither token',
	).toEqual(['', ''])

	const content = page.locator('.pq-account__content').filter({ has: signin })
	await expect(content).toHaveCount(1)
	const room = await content.evaluate((element) => {
		// What the signed-in content's own tokens give, 0 where the set names none.
		const probe = document.createElement('div')
		probe.style.paddingInline =
			'var(--nldesign-website-account-content-inset, 0)'
		probe.style.paddingBlockStart =
			'var(--nldesign-website-account-content-padding-block-start, 0)'
		element.parentElement?.appendChild(probe)
		const want = getComputedStyle(probe)
		const have = getComputedStyle(element)
		const out = {
			have: [have.paddingLeft, have.paddingRight, have.paddingTop],
			want: [want.paddingLeft, want.paddingRight, want.paddingTop],
		}
		probe.remove()
		return out
	})
	expect(room.have).toEqual(room.want)

	// And when the signed-in content does have room, the sign-in page takes it.
	await page.addStyleTag({
		content:
			':root { --nldesign-website-account-content-inset: 17px; --nldesign-website-account-content-padding-block-start: 9px; }',
	})
	await expect
		.poll(() =>
			content.evaluate((element) => {
				const style = getComputedStyle(element)
				return [style.paddingLeft, style.paddingRight, style.paddingTop]
			}),
		)
		.toEqual(['17px', '17px', '9px'])
})
