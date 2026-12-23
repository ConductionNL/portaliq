/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, two things a signed-out visitor sees on the public site:
 *
 *   REQ-STB-002, the faces the theme app bundles. A portal on the (EXAMPLE)
 *   Gemeente set links the theme app's `css/fonts.css`, and its heading and
 *   text render in Source Sans 3 with the face actually loaded. A portal
 *   whose theme does not resolve links no such sheet.
 *
 *   "A hero may hold a list or a photo beside its text". A hero with an
 *   `asideImage` shows the photo beside its text with the alternative text
 *   given; a hero whose `aside` names `hero`, or whose `asideImage` has a
 *   `javascript:` address, draws nothing beside the text.
 *
 * The spec seeds its own portals and pages and deletes them afterwards. The
 * face check needs the theme app (thematiq) with its `example-gemeente` set
 * and `css/fonts.css`, as ci-seed.sh enables it.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-theme-faces-and-hero-aside
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-must-link-the-faces-the-theme-app-bundles-req-stb-002
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-hero-may-hold-a-list-or-a-photo-beside-its-text
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const SLUGS = {
	gemeente: `e2e-letter-${STAMP}`,
	missing: `e2e-geen-letter-${STAMP}`,
	hero: `e2e-held-${STAMP}`,
}
const PHOTO_ALT = 'Studenten aan het werk in de werkplaats'
const HERO_TITLE = `Kies je opleiding ${STAMP}`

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

/**
 * One published portal.
 *
 * @param api the admin context
 * @param slug its slug
 * @param theme the set it names, '' for none
 */
async function seedPortal(
	api: APIRequestContext,
	slug: string,
	theme: string,
): Promise<void> {
	await seed(api, 'portal', {
		title: `Portaal ${slug}`,
		slug,
		status: 'published',
		domains: [],
		...(theme ? { theme } : {}),
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
}

/**
 * A published page whose body is one hero with the given extra props.
 *
 * @param api the admin context
 * @param route the route
 * @param extra the hero's aside props
 */
async function seedHeroPage(
	api: APIRequestContext,
	route: string,
	extra: Record<string, unknown>,
): Promise<void> {
	await seed(api, 'page', {
		title: `Held ${route}`,
		route,
		portal: SLUGS.hero,
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'held',
					widgetKey: 'hero',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 3,
					props: {
						title: HERO_TITLE,
						subtitle: 'Mbo-opleidingen in de regio.',
						...extra,
					},
				},
			],
		},
	})
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seedPortal(api, SLUGS.gemeente, 'example-gemeente')
	await seedPortal(api, SLUGS.missing, `bestaat-niet-${STAMP}`)
	for (const slug of [SLUGS.gemeente, SLUGS.missing]) {
		await seed(api, 'page', {
			title: 'Welkom',
			route: '/',
			portal: slug,
			status: 'published',
			locale: 'nl',
			body: {
				type: 'markdown',
				markdown: '# Welkom bij de gemeente\n\nHier regelt u uw zaken.',
			},
		})
	}

	await seedPortal(api, SLUGS.hero, '')
	await seedHeroPage(api, '/foto', {
		asideImage: { src: '/apps/portaliq/img/hero-default.svg', alt: PHOTO_ALT },
	})
	await seedHeroPage(api, '/geen-band', { aside: { widgetKey: 'hero' } })
	await seedHeroPage(api, '/geen-script', {
		asideImage: { src: 'javascript:alert(1)', alt: 'Script' },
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
	viewport: { width: 1280, height: 900 },
	serviceWorkers: 'block',
})

/**
 * The stylesheet links in document order, without their query.
 *
 * @param page the page
 * @return the paths
 */
async function sheetLinks(page: Page): Promise<string[]> {
	return page.evaluate(() =>
		[...document.querySelectorAll('link[rel="stylesheet"]')].map(
			(link) => new URL((link as HTMLLinkElement).href).pathname,
		),
	)
}

test('the example gemeente set draws its heading and text in Source Sans 3', async ({
	page,
}) => {
	// @e2e portaliq-cms::the-example-gemeente-is-drawn-in-source-sans-3
	const faces: string[] = []
	page.on('response', (res) => {
		if (/source-sans-3-latin-.*\.woff2/.test(res.url()) && res.ok()) {
			faces.push(res.url())
		}
	})
	await page.goto(`${SITE}?portal=${SLUGS.gemeente}`)
	await expect(page.locator('.pq-markdown h1')).toBeVisible()

	expect(await sheetLinks(page)).toContain('/apps/thematiq/css/fonts.css')

	const families = await page.evaluate(() => ({
		heading: getComputedStyle(
			document.querySelector('.pq-markdown h1') as Element,
		).fontFamily,
		text: getComputedStyle(document.querySelector('.pq-markdown p') as Element)
			.fontFamily,
	}))
	expect(families.heading).toMatch(/^"?Source Sans 3"?/)
	expect(families.text).toMatch(/^"?Source Sans 3"?/)

	// Not the fallback: the face itself is loaded, from the theme app.
	await page.evaluate(() => document.fonts.ready)
	expect(
		await page.evaluate(() => document.fonts.check('16px "Source Sans 3"')),
	).toBe(true)
	await expect
		.poll(() => faces.length, { message: 'a Source Sans 3 file is fetched' })
		.toBeGreaterThan(0)
	expect(faces.every((url) => url.includes('/apps/thematiq/'))).toBe(true)
})

test('a portal whose theme does not resolve links no bundled faces', async ({
	page,
}) => {
	// @e2e portaliq-cms::no-bundled-faces-no-link
	await page.goto(`${SITE}?portal=${SLUGS.missing}`)
	await expect(page.locator('.pq-markdown h1')).toBeVisible()
	const links = await sheetLinks(page)
	expect(
		links.filter((path) => path.endsWith('/apps/thematiq/css/fonts.css')),
	).toEqual([])
	// The control: the site's own font sheet is still there.
	expect(links).toContain('/apps/portaliq/css/nlds/nlds-fonts.css')
})

test('a hero photo stands beside the text with its alternative text', async ({
	page,
}) => {
	// @e2e portaliq-cms::esdoornveens-photo
	await page.goto(`${SITE}?portal=${SLUGS.hero}&route=/foto`)
	const hero = page.getByTestId('widget-held')
	await expect(hero).toBeVisible()
	await expect(hero).toHaveClass(/pq-hero--aside/)

	const photo = hero.locator('img.pq-hero__photo')
	await expect(photo).toBeVisible()
	await expect(photo).toHaveAttribute('alt', PHOTO_ALT)

	// Beside, not under: the photo starts right of the text column.
	await expect(hero.getByRole('heading', { name: HERO_TITLE })).toBeVisible()
	const title = await hero.locator('.pq-hero__main').boundingBox()
	const image = await photo.boundingBox()
	expect(title && image).toBeTruthy()
	expect(image!.x).toBeGreaterThanOrEqual(title!.x + title!.width - 1)
	expect(image!.y).toBeLessThan(title!.y + title!.height + 200)
})

test('an aside naming hero, or a javascript: photo, draws nothing beside the text', async ({
	page,
}) => {
	// @e2e portaliq-cms::not-a-band-not-a-script
	for (const route of ['/geen-band', '/geen-script']) {
		await page.goto(`${SITE}?portal=${SLUGS.hero}&route=${route}`)
		const hero = page.getByTestId('widget-held')
		await expect(
			hero.getByRole('heading', { name: HERO_TITLE }),
			route,
		).toBeVisible()
		await expect(hero.locator('.pq-hero__aside'), route).toHaveCount(0)
		await expect(hero, route).not.toHaveClass(/pq-hero--aside/)
		await expect(page.locator('img[src^="javascript:"]'), route).toHaveCount(0)
	}
})
