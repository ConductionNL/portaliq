/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Zuiddrecht example site draws its Home and its content page as the
 * boards do (portaliq-cms): the plain hero with "Veel gezocht", the "Direct
 * regelen" card that turns into bare rows on a phone, "Online melden" and
 * "Liever bellen?" as two equal halves, the "Bestuur en organisatie" band,
 * and on /afval the lead, the boxed table, the chevron button, the accent
 * link list, the menu's word in the breadcrumb and the postcode form.
 *
 * Real example site: `occ portaliq:example-site:install zuiddrecht`
 * (tests/e2e/ci-seed.sh) with the theme app's zuiddrecht set. Skips when the
 * site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test zuiddrecht-home-as-drawn
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const SITE = '/index.php/apps/portaliq/site?portal=zuiddrecht'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
})

/**
 * Opens a Zuiddrecht page; skips when the example site is not installed.
 *
 * @param page the test's page
 * @param route the site route, '/' for Home
 */
async function openZuiddrecht(page: Page, route = '/'): Promise<void> {
	const answer = await page.request.get(SITE)
	test.skip(
		!(await answer.text()).includes('Zuiddrecht'),
		'The zuiddrecht example site is not installed.',
	)
	await page.goto(
		route === '/' ? SITE : `${SITE}&route=${encodeURIComponent(route)}`,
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

test('the Home hero is plain: the question, the joined form, then "Veel gezocht:" with four links', async ({
	page,
}) => {
	// @e2e portaliq-cms::zuiddrecht-home
	await openZuiddrecht(page)

	const hero = page.locator('.pq-hero--plain')
	await expect(hero).toHaveCount(1)
	const heading = hero.getByRole('heading', { name: 'Wat wilt u regelen?' })
	await expect(heading).toBeVisible()

	// The plain variant draws the form on the band, not in the card.
	const form = hero.locator('.pq-hero__search')
	await expect(form).toBeVisible()
	await expect(hero.locator('.ac-card')).toHaveCount(0)
	await expect(form.getByRole('button', { name: 'Zoeken' })).toBeVisible()

	const popular = hero.getByTestId('hero-popular')
	await expect(popular.locator('.pq-hero__popular-label')).toHaveText(
		'Veel gezocht:',
	)
	await expect(popular.getByRole('link')).toHaveText([
		'Paspoort verlengen',
		'Grof afval',
		'Verhuizing doorgeven',
		'Uittreksel',
	])

	expect(await precedes(heading, form), 'the question comes before the form').toBe(
		true,
	)
	expect(
		await precedes(form, popular),
		'the form comes before "Veel gezocht:"',
	).toBe(true)
})

test('"Direct regelen" is a card of red strokes in three columns, and six bare rows on a phone', async ({
	page,
}) => {
	// @e2e portaliq-cms::zuiddrecht-direct-regelen
	await openZuiddrecht(page)

	const tasks = page.locator('.nl-quick-tasks')
	await expect(tasks.locator('.nl-quick-tasks__heading-wide')).toHaveText(
		'Direct regelen',
	)
	await expect(tasks.locator('.nl-quick-tasks__heading-narrow')).toBeHidden()
	const tiles = tasks.getByTestId('nl-quick-task')
	await expect(tiles).toHaveCount(9)

	// Three columns: the tiles stand at three distinct left edges.
	const lefts = new Set<number>()
	for (const tile of await tiles.all()) {
		lefts.add(Math.round((await box(tile)).x))
	}
	expect(lefts.size).toBe(3)

	// The icon is the authored path, drawn as a bare stroke in the accent:
	// no round ground behind it, and a stroke that is not a grey.
	const icon = tiles.first().locator('.nl-quick-tasks__icon')
	await expect(icon).toBeVisible()
	await expect(icon.locator('path')).toHaveAttribute(
		'd',
		/^M7 3h10a2 2 0 0 1 2 2v14/,
	)
	const paint = await icon.evaluate((element) => {
		const svg =
			element.tagName.toLowerCase() === 'svg'
				? element
				: element.querySelector('svg')
		const path = (svg || element).querySelector('path') as SVGPathElement
		return {
			stroke: getComputedStyle(path).stroke,
			ground: getComputedStyle(element).backgroundColor,
		}
	})
	const [r, g, b] = (paint.stroke.match(/\d+/g) || []).map(Number)
	expect(r, `the stroke ${paint.stroke} is red`).toBeGreaterThan(g + 60)
	expect(r).toBeGreaterThan(b + 60)
	expect(paint.ground).toMatch(/^(rgba\(0, 0, 0, 0\)|transparent)$/)

	// A phone: "Veel gezocht" over the first six rows, no icons, no card.
	await page.setViewportSize({ width: 390, height: 900 })
	await expect(tasks.locator('.nl-quick-tasks__heading-narrow')).toBeVisible()
	await expect(tasks.locator('.nl-quick-tasks__heading-narrow')).toHaveText(
		'Veel gezocht',
	)
	await expect(tasks.locator('.nl-quick-tasks__heading-wide')).toBeHidden()
	const visible = tiles.filter({ visible: true })
	await expect(visible).toHaveCount(6)
	await expect(visible.first()).toContainText('Paspoort en ID-kaart')
	await expect(
		tasks.locator('.nl-quick-tasks__icon').filter({ visible: true }),
	).toHaveCount(0)
	const card = await tasks.locator('.nl-quick-tasks__card').evaluate((element) => {
		const style = getComputedStyle(element)
		return { border: style.borderTopWidth, shadow: style.boxShadow }
	})
	expect(card.border).toBe('0px')
	expect(card.shadow).toBe('none')
})

test('"Online melden" and "Liever bellen?" stand as equal halves; the second is an amber card with a line and a text link', async ({
	page,
}) => {
	// @e2e portaliq-cms::liever-bellen-beside-online-melden-on-the-zuiddrecht-home
	await openZuiddrecht(page)

	const online = page.getByTestId('nl-alert').filter({ hasText: 'Online melden' })
	const bellen = page.getByTestId('nl-alert').filter({ hasText: 'Liever bellen?' })
	await expect(online).toBeVisible()
	await expect(bellen).toBeVisible()

	const left = await box(online)
	const right = await box(bellen)
	expect(Math.abs(left.y - right.y), 'one row').toBeLessThan(2)
	expect(Math.abs(left.width - right.width), 'equal halves').toBeLessThan(2)
	expect(right.x).toBeGreaterThan(left.x + left.width - 1)

	// Across the page, not beside the 340px aside: the news under them is
	// narrower than the two halves together.
	const news = await box(page.locator('.nl-news-list').first())
	expect(right.x + right.width - left.x).toBeGreaterThan(news.width + 300)

	// The amber notice: a coloured line along its start, no warning mark.
	await expect(bellen).toHaveClass(/utrecht-alert--notice/)
	await expect(bellen.locator('.nl-alert__mark')).toHaveCount(0)
	await expect(bellen).toHaveAttribute('role', 'status')
	const edge = await bellen.evaluate((element) => {
		const style = getComputedStyle(element)
		return {
			width: Number.parseFloat(
				style.borderInlineStartWidth || style.borderLeftWidth,
			),
			colour: style.borderInlineStartColor || style.borderLeftColor,
			ground: style.backgroundColor,
		}
	})
	expect(edge.width).toBeGreaterThanOrEqual(3)
	const [r, g, b] = (edge.colour.match(/\d+/g) || []).map(Number)
	expect(r, `the line ${edge.colour} is amber`).toBeGreaterThan(b + 60)
	expect(g).toBeGreaterThan(b)
	expect(edge.ground).not.toMatch(
		/^(rgba\(0, 0, 0, 0\)|transparent|rgb\(255, 255, 255\))$/,
	)

	const link = bellen.getByRole('link', {
		name: 'Alle manieren om contact op te nemen',
	})
	await expect(link).toHaveClass(/nl-alert__link/)
	await expect(bellen.locator('.utrecht-button-link')).toHaveCount(0)
})

test('"Bestuur en organisatie" is a grey band edge to edge with three columns inside the container', async ({
	page,
}) => {
	// @e2e portaliq-cms::bestuur-en-organisatie
	await openZuiddrecht(page)

	const band = page
		.locator('.nl-link-columns')
		.filter({ hasText: 'Bestuur en organisatie' })
	await expect(
		band.getByRole('heading', { name: 'Bestuur en organisatie' }),
	).toBeVisible()
	await expect(band).toHaveClass(/nl-link-columns--surface/)

	const width = await page.evaluate(() => document.documentElement.clientWidth)
	const outer = await box(band)
	expect(Math.round(outer.x)).toBe(0)
	expect(Math.round(outer.width)).toBe(width)
	const ground = await band.evaluate(
		(element) => getComputedStyle(element).backgroundColor,
	)
	const pageGround = await page.evaluate(
		() => getComputedStyle(document.body).backgroundColor,
	)
	expect(ground).not.toMatch(/^(rgba\(0, 0, 0, 0\)|transparent)$/)
	expect(ground).not.toBe(pageGround)

	const inner = await box(band.locator('.nl-link-columns__inner'))
	expect(inner.width).toBeLessThan(width)
	const columns = band.getByTestId('nl-link-column')
	await expect(columns).toHaveCount(3)
	await expect(columns.locator('.nl-link-columns__title')).toHaveText([
		'Gemeenteraad',
		'College',
		'Organisatie',
	])
	for (const column of await columns.all()) {
		await expect(column.getByRole('link')).toHaveCount(3)
		const at = await box(column)
		expect(at.x).toBeGreaterThanOrEqual(inner.x - 1)
		expect(at.x + at.width).toBeLessThanOrEqual(inner.x + inner.width + 1)
	}
})

test('the content page: a larger lead, a boxed table with a grey header row, a chevron button, "Home › Afval"', async ({
	page,
}) => {
	// @e2e portaliq-cms::the-content-page-draws-its-options
	// @e2e portaliq-cms::the-content-page-breadcrumb-reads-like-the-menu
	// @e2e site-look::zuiddrecht-keeps-the-menus-words
	await openZuiddrecht(page, '/afval')

	const lead = page.locator('p.utrecht-paragraph--lead').first()
	await expect(lead).toContainText('Wij halen uw afval om de week op.')
	const plain = page
		.locator('p.utrecht-paragraph:not(.utrecht-paragraph--lead)')
		.filter({ hasText: 'Grof afval brengt u zelf' })
	const sizes = await Promise.all(
		[lead, plain].map((p) =>
			p.evaluate((element) =>
				Number.parseFloat(getComputedStyle(element).fontSize),
			),
		),
	)
	expect(sizes[0], 'the intro is larger').toBeGreaterThan(sizes[1])

	const table = page.locator('table').filter({ hasText: 'Restafval' })
	await expect(table).toBeVisible()
	const boxed = await table.evaluate((element) => {
		const frame = element
		const head = element.querySelector('thead th') as Element
		return {
			radius: Number.parseFloat(getComputedStyle(frame).borderTopLeftRadius),
			border: Number.parseFloat(getComputedStyle(frame).borderTopWidth),
			head: getComputedStyle(head).backgroundColor,
			caption: (() => {
				const caption = element.querySelector('caption')
				if (!caption) return 'none'
				const style = getComputedStyle(caption)
				return `${style.position} ${caption.getBoundingClientRect().height}`
			})(),
		}
	})
	expect(boxed.border, 'a bordered box').toBeGreaterThan(0)
	expect(boxed.radius, 'with rounded corners').toBeGreaterThan(0)
	expect(boxed.head, 'a tinted header row').not.toMatch(
		/^(rgba\(0, 0, 0, 0\)|transparent|rgb\(255, 255, 255\))$/,
	)
	// The caption is kept for screen readers, not shown.
	expect(boxed.caption).toMatch(/^absolute (0|1)$/)
	await expect(
		page.getByRole('table', { name: 'Containers en ophaaldagen' }),
	).toHaveCount(1)
	await expect(table).toHaveClass(/nl-table--boxed/)

	const button = page.getByRole('link', { name: /Grof afval laten ophalen/ })
	await expect(button).toBeVisible()
	await expect(button.locator('svg')).toHaveCount(1)

	const crumbs = page
		.locator(
			'nav[aria-label*="ruimel" i], nav.utrecht-breadcrumb-nav, [data-testid="site-breadcrumb"]',
		)
		.first()
	await expect(crumbs).toBeVisible()
	const words = (await crumbs.innerText())
		.split(/[\n›>/]+/)
		.map((word) => word.trim())
		.filter(Boolean)
	expect(words).toEqual(['Home', 'Afval'])
})

test('"Meer over afval" stands under a red line', async ({ page }) => {
	// @e2e portaliq-cms::openbare-informatie-and-meer-over-afval
	await openZuiddrecht(page, '/afval')

	const list = page
		.locator('.nl-link-list, [data-testid="nl-link-list"]')
		.filter({ hasText: 'Meer over afval' })
	await expect(list).toBeVisible()
	const line = await list.evaluate((element) => {
		const style = getComputedStyle(element)
		return {
			width: Number.parseFloat(style.borderTopWidth),
			colour: style.borderTopColor,
		}
	})
	expect(line.width, 'a thick line above').toBeGreaterThanOrEqual(3)
	const [r, g, b] = (line.colour.match(/\d+/g) || []).map(Number)
	expect(r, `the line ${line.colour} is red`).toBeGreaterThan(g + 60)
	expect(r).toBeGreaterThan(b + 60)
	await expect(list.getByRole('link')).toHaveCount(4)
})

test('the postcode form opens /afval with the answers in the address, inside the site', async ({
	page,
}) => {
	// @e2e portaliq-cms::the-postcode-form
	await openZuiddrecht(page, '/afval')

	const form = page.getByTestId('nl-lookup-form')
	await expect(form.getByLabel('Postcode')).toBeVisible()
	await form.getByLabel('Postcode').fill('3311 XY')
	await form.getByLabel('Huisnummer').fill('7')

	// Without leaving the document: a marker on window survives the submit.
	await page.evaluate(() => {
		;(window as unknown as { stayed: boolean }).stayed = true
	})
	await form.getByRole('button', { name: 'Toon mijn afvalkalender' }).click()
	await expect(page).toHaveURL(/postcode=3311(\+|%20)XY/)
	await expect(page).toHaveURL(/huisnummer=7/)
	await expect(page).toHaveURL(/afval/)
	expect(
		await page.evaluate(
			() => (window as unknown as { stayed?: boolean }).stayed,
		),
	).toBe(true)
})

test("the plain hero's search box stands on the band: no coloured strip behind its label", async ({
	page,
}) => {
	// @e2e portaliq-cms::esdoornveens-search-on-a-white-hero
	// The requirement holds for every plain hero with a search box
	// (Esdoornveen's and Zuiddrecht's alike); the Zuiddrecht Home is the
	// installed one.
	await openZuiddrecht(page)

	const hero = page.locator('.pq-hero--plain')
	const label = hero
		.locator('label')
		.filter({ hasText: 'Zoek op onderwerp' })
		.first()
	await expect(label).toHaveText(
		'Zoek op onderwerp, bijvoorbeeld paspoort of afval',
	)

	// From the label up to the band, nothing paints a ground of its own.
	const grounds = await label.evaluate((element) => {
		const found: string[] = []
		let node: Element | null = element
		while (node && !node.classList.contains('pq-hero--plain')) {
			found.push(
				`${node.tagName.toLowerCase()}.${[...node.classList].join('.')}: ${getComputedStyle(node).backgroundColor}`,
			)
			node = node.parentElement
		}
		return found
	})
	expect(grounds.length).toBeGreaterThan(1)
	for (const ground of grounds) {
		expect(ground, 'transparent behind the label').toMatch(
			/: (rgba\(0, 0, 0, 0\)|transparent)$/,
		)
	}

	// The label reads the set's label face; regular weight when the set names none.
	const face = await label.evaluate((element) => {
		const style = getComputedStyle(element)
		return {
			weight: Number(style.fontWeight),
			size: Number.parseFloat(style.fontSize),
		}
	})
	expect(face.size).toBeGreaterThanOrEqual(16)
	expect(face.weight).toBeLessThanOrEqual(400)
})

test('the Home aside is 340px wide beside the news, 56px from it', async ({
	page,
}) => {
	// @e2e portaliq-cms::zuiddrecht-home-aside-has-a-fixed-width
	await openZuiddrecht(page)

	const news = await box(page.getByTestId('widget-zd-home-04-nlnewslist'))
	const signIn = page.getByTestId('widget-zd-home-05-nlsignin')
	const counts = page.getByTestId('widget-zd-home-12-nlportalcounts')
	await expect(
		signIn.getByRole('heading', { name: 'Mijn Zuiddrecht' }),
	).toBeVisible()
	await expect(
		counts.getByRole('heading', { name: 'Openbare informatie' }),
	).toBeVisible()

	for (const aside of [await box(signIn), await box(counts)]) {
		expect(Math.round(aside.width), 'the aside is 340px wide').toBe(340)
		expect(
			Math.round(aside.x - (news.x + news.width)),
			'the aside stands 56px right of the news',
		).toBe(56)
	}
	// "Mijn Zuiddrecht" opens the aside level with the news, "Openbare informatie" under it.
	const first = await box(signIn)
	expect(
		Math.abs(first.y - news.y),
		'the aside starts beside the news',
	).toBeLessThan(news.height)
	expect((await box(counts)).y).toBeGreaterThan(first.y)
	// The news takes the rest of the container: it is wider than the 7 of 12 columns would give.
	const container = await box(
		page
			.getByTestId('widget-zd-home-04-nlnewslist')
			.locator(
				'xpath=ancestor::div[contains(concat(" ", @class, " "), " pq-grid ")][1]',
			),
	)
	expect(Math.round(news.width)).toBe(Math.round(container.width) - 340 - 56)
})
