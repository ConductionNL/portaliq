/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms REQ-STB-001, REQ-STB-002, REQ-PTB-002 and REQ-PTB-003, read
 * from what a visitor's browser actually loads and computes:
 *
 *   - the theme app's public bridge is linked after the vendored NLDS sheets
 *     and site-theme.css, and directly before the portal's token set;
 *   - with that bridge linked, every `--utrecht-*` role the `vng` set
 *     declares still computes to the set's own value;
 *   - the theme app's bundled faces (`css/fonts.css`) are linked after this
 *     app's own font sheet and before the uploaded-font sheet and the set;
 *   - a portal token whose value tries to close the rule and a token outside
 *     the themed families are both dropped, while a valid override beside
 *     them is served;
 *   - a set that extends another (`frankendesk` on `lasuite`) loads its parent
 *     first, so the child's primary colour wins.
 *
 * The spec seeds its own portals, one page each, and deletes them afterwards.
 * It needs the theme app (thematiq) with the `vng`, `conduction-new`,
 * `frankendesk` and `lasuite` sets, its `css/public-bridge.css` and its
 * `css/fonts.css`, as ci-seed.sh enables it.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-theme-bridge-fonts-and-tokens
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-must-link-the-theme-apps-public-bridge-before-a-resolved-token-set-req-stb-001
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-must-link-the-faces-the-theme-app-bundles-req-stb-002
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-must-be-able-to-override-its-themes-tokens-safely-req-ptb-002
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-theme-that-extends-another-must-load-its-parent-first-req-ptb-003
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
	vng: `e2e-brug-vng-${STAMP}`,
	tokens: `e2e-tokens-${STAMP}`,
	child: `e2e-kind-${STAMP}`,
}

/** The portal's own override, and two declarations that must not survive. */
const OVERRIDE = '#f36c21'
const CLOSES_THE_RULE = '#111; } body { display:none } .x {'

/** The header menu item of the page on screen, and one whose colour the override must set. */
const MENU_ITEM = `Afval ${STAMP}`
const OTHER_ITEM = `Contact ${STAMP}`
/** The portal's override, as the browser reports a computed colour. */
const OVERRIDE_RGB = 'rgb(243, 108, 33)'
/** A token conduction-new declares as a plain colour, and the one the hostile value tried to replace, which reads it. */
const SET_TOKEN = '--c-cobalt-900'
const TEXT_TOKEN = '--nldesign-color-text'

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
 * One published portal on a set, with a page at its root.
 *
 * @param api the admin context
 * @param slug the portal's slug
 * @param theme the set it names
 * @param extra more portal fields
 */
async function seedPortal(
	api: APIRequestContext,
	slug: string,
	theme: string,
	extra: Record<string, unknown> = {},
): Promise<void> {
	await seed(api, 'portal', {
		title: `Thema ${slug}`,
		slug,
		status: 'published',
		domains: [],
		theme,
		locales: ['nl'],
		authentication: { modes: ['public'] },
		...extra,
	})
	await seed(api, 'page', {
		title: 'Welkom',
		route: '/',
		portal: slug,
		status: 'published',
		locale: 'nl',
		body: { type: 'markdown', markdown: '# Welkom\n\nDe site van de gemeente.' },
	})
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seedPortal(api, SLUGS.vng, 'vng')
	await seedPortal(api, SLUGS.tokens, 'conduction-new', {
		tokens: {
			'--nldesign-website-nav-text-color': OVERRIDE,
			'--nldesign-color-text': CLOSES_THE_RULE,
			'--evil-background': 'red',
		},
	})
	await seed(api, 'menu', {
		title: 'Hoofdmenu',
		position: 0,
		portal: SLUGS.tokens,
		items: [
			{ order: 0, name: MENU_ITEM, link: '/' },
			{ order: 1, name: OTHER_ITEM, link: '/contact' },
		],
	})
	await seedPortal(api, SLUGS.child, 'frankendesk')
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const ref of created.splice(0).reverse()) {
		await api.delete(`${OBJECTS}/${ref}`)
	}

	await api.dispose()
})

test.use({ storageState: { cookies: [], origins: [] }, serviceWorkers: 'block' })

/**
 * Open a seeded portal's root page as an anonymous visitor.
 *
 * @param page the page
 * @param slug the portal's slug
 */
async function open(page: Page, slug: string): Promise<void> {
	await page.goto(`${SITE}?portal=${encodeURIComponent(slug)}`)
	await expect(page.locator('.pq-markdown h1')).toBeVisible()
}

/**
 * The stylesheet links in document order, without their cache-busting query.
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

/**
 * Where the first link ending in `suffix` stands, failing when it is absent.
 *
 * @param links the paths in order
 * @param suffix the path's end
 * @return its index
 */
function at(links: string[], suffix: string): number {
	const index = links.findIndex((path) => path.endsWith(suffix))
	expect(index, `${suffix} is linked: ${links.join(', ')}`).toBeGreaterThanOrEqual(
		0,
	)
	return index
}

/**
 * A custom property as the root element resolves it.
 *
 * @param page the page
 * @param name the property
 * @return its value, trimmed
 */
async function rootToken(page: Page, name: string): Promise<string> {
	return page.evaluate(
		(property) =>
			getComputedStyle(document.documentElement)
				.getPropertyValue(property)
				.trim(),
		name,
	)
}

/**
 * The value a set's stylesheet declares for a token in its first `:root`
 * rule, read from the sheet the page loaded.
 *
 * @param page the page
 * @param set the set's file name, e.g. `lasuite`
 * @param name the token
 * @return the declared value, trimmed; '' when the set does not declare it
 */
async function declared(page: Page, set: string, name: string): Promise<string> {
	const res = await page.request.get(`${BASE}/apps/thematiq/css/tokens/${set}.css`)
	expect(res.ok(), `${set}.css is readable`).toBe(true)
	const css = await res.text()
	const escaped = name.replace(/[-]/g, '\\-')
	const match = new RegExp(`${escaped}\\s*:\\s*([^;]+);`).exec(css)
	return match ? match[1].trim() : ''
}

test('the bridge stands after the vendored sheets and site-theme.css, directly before the set', async ({
	page,
}) => {
	// @e2e portaliq-cms::the-bridge-sits-between-the-vendored-sheets-and-the-set
	await open(page, SLUGS.vng)
	const links = await sheetLinks(page)
	const bridge = at(links, '/css/public-bridge.css')
	expect(bridge).toBeGreaterThan(at(links, '/css/nlds/nlds-app.css'))
	expect(bridge).toBeGreaterThan(at(links, '/css/site-theme.css'))
	expect(at(links, '/css/tokens/vng.css')).toBe(bridge + 1)
})

test("every --utrecht-* role the vng set declares computes to the set's value with the bridge linked", async ({
	page,
}) => {
	// @e2e portaliq-cms::a-set-with-its-own-component-roles-keeps-them
	await open(page, SLUGS.vng)
	expect(await sheetLinks(page)).toEqual(
		expect.arrayContaining([
			expect.stringMatching(/\/css\/public-bridge\.css$/),
		]),
	)

	// Each role's declared text, resolved on a probe the way the set means
	// it, against what the root actually computes. A bridge rule that won
	// over the set would show here as a difference.
	const differences = await page.evaluate(() => {
		const sheet = [...document.styleSheets].find((s) =>
			(s.href || '').includes('/css/tokens/vng.css'),
		)
		if (!sheet) {
			return ['the vng sheet is not loaded']
		}
		const rule = [...sheet.cssRules].find(
			(r) => r instanceof CSSStyleRule && r.selectorText === ':root',
		) as CSSStyleRule | undefined
		if (!rule) {
			return ['the vng sheet has no :root rule']
		}
		const roles = [...rule.style].filter((name) => name.startsWith('--utrecht-'))
		if (roles.length === 0) {
			return ['the vng sheet declares no --utrecht-* role']
		}
		const root = getComputedStyle(document.documentElement)
		const probe = document.createElement('div')
		document.body.appendChild(probe)
		const out: string[] = []
		for (const name of roles) {
			probe.style.setProperty('--e2e-probe', rule.style.getPropertyValue(name))
			const expected = getComputedStyle(probe)
				.getPropertyValue('--e2e-probe')
				.trim()
			const actual = root.getPropertyValue(name).trim()
			if (expected !== actual) {
				out.push(`${name}: set ${expected}, computed ${actual}`)
			}
		}
		probe.remove()
		return out
	})
	expect(differences).toEqual([])
})

test("the theme app's faces are linked after nlds-fonts.css and before the uploaded fonts and the set", async ({
	page,
}) => {
	// @e2e portaliq-cms::order-of-the-font-stylesheets
	await open(page, SLUGS.vng)
	const links = await sheetLinks(page)
	const faces = at(links, '/apps/thematiq/css/fonts.css')
	expect(faces).toBeGreaterThan(at(links, '/css/nlds/nlds-fonts.css'))
	expect(faces).toBeLessThan(at(links, '/apps/thematiq/fonts/css'))
	expect(faces).toBeLessThan(at(links, '/css/tokens/vng.css'))
})

test('a value that closes the rule and an unknown token family are dropped, the valid override is kept', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-value-that-closes-the-rule-is-dropped
	// @e2e portaliq-cms::an-unknown-token-family-is-dropped
	await open(page, SLUGS.tokens)

	// The control: the valid declaration beside them is served and wins at
	// the root, so the dropped ones were filtered, not the whole block lost.
	expect(
		(await rootToken(page, '--nldesign-website-nav-text-color')).toLowerCase(),
	).toBe(OVERRIDE)
	await expect(
		page.getByTestId('site-header').getByRole('link', { name: MENU_ITEM }),
	).toBeVisible()

	// Nothing of the hostile value or the foreign family reached the page.
	// The portal's own block is the one style element that carries the
	// override; component styles elsewhere legitimately hide things.
	const styles = await page.evaluate(() =>
		[...document.querySelectorAll('style')].map((s) => s.textContent || ''),
	)
	const own = styles.filter((css) => css.includes(OVERRIDE))
	expect(own, 'the portal token block is served once').toHaveLength(1)
	expect(own[0]).not.toContain('display')
	expect(own[0]).not.toContain('--nldesign-color-text')
	expect(styles.join('\n')).not.toMatch(/body\s*\{\s*display\s*:\s*none/)
	expect(styles.join('\n')).not.toContain('--evil-background')
	expect(await rootToken(page, '--evil-background')).toBe('')
	expect(
		await page.evaluate(() => getComputedStyle(document.body).display),
	).not.toBe('none')
	await expect(page.locator('.pq-markdown h1')).toBeVisible()
})

test("a valid override paints the header menu items, and every other token keeps the set's value", async ({
	page,
}) => {
	// @e2e portaliq-cms::a-valid-override-paints
	await open(page, SLUGS.tokens)

	const header = page.getByTestId('site-header')
	const other = header.getByRole('link', { name: OTHER_ITEM })
	await expect(other).toBeVisible()
	// The label inside the menu item is what the token colours.
	const label = other.locator('.ac-c-navigation__label')
	await expect(label).toHaveCSS('color', OVERRIDE_RGB)

	// The item of the page on screen keeps its own current colour.
	const current = header
		.getByRole('link', { name: MENU_ITEM })
		.locator('.ac-c-navigation__label')
	await expect(current).toBeVisible()
	expect(await current.evaluate((el) => getComputedStyle(el).color)).not.toBe(
		OVERRIDE_RGB,
	)

	// Every other token keeps the set's value: a plain colour of the set
	// computes to what conduction-new.css declares, and the text colour the
	// dropped declaration named still resolves through the set's own chain.
	const want = await declared(page, 'conduction-new', SET_TOKEN)
	expect(want, `conduction-new declares ${SET_TOKEN}`).not.toBe('')
	expect((await rootToken(page, SET_TOKEN)).toLowerCase()).toBe(want.toLowerCase())
	expect(await declared(page, 'conduction-new', TEXT_TOKEN)).toBe(
		`var(${SET_TOKEN})`,
	)
	expect((await rootToken(page, TEXT_TOKEN)).toLowerCase()).toBe(
		want.toLowerCase(),
	)
})

test("a set that extends another loads its parent first, so the child's primary colour wins", async ({
	page,
}) => {
	// @e2e portaliq-cms::the-child-wins-a-shared-token
	await open(page, SLUGS.child)
	const links = await sheetLinks(page)
	expect(at(links, '/css/tokens/lasuite.css')).toBeLessThan(
		at(links, '/css/tokens/frankendesk.css'),
	)

	const child = await declared(page, 'frankendesk', '--nldesign-color-primary')
	const parent = await declared(page, 'lasuite', '--nldesign-color-primary')
	expect(child).not.toBe('')
	expect(parent).not.toBe('')
	expect(child.toLowerCase()).not.toBe(parent.toLowerCase())
	expect((await rootToken(page, '--nldesign-color-primary')).toLowerCase()).toBe(
		child.toLowerCase(),
	)
})
