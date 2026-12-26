/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Every surface the site paints reads a theme token (portaliq-cms,
 * REQ-PTB-001): on a rendered portal, changing only
 * `--utrecht-document-background-color` repaints the page, its container and
 * its cards, and the header bars and the primary navigation follow the header
 * tokens a set may name.
 *
 * Real example site: `occ portaliq:example-site:install zuiddrecht`
 * (tests/e2e/ci-seed.sh) with the theme app's zuiddrecht set. Skips when the
 * site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-one-token-repaints
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const SITE = '/index.php/apps/portaliq/site?portal=zuiddrecht'

/** The surfaces the scenario names: the page, its container and a card. */
const SURFACES = {
	html: 'html',
	body: 'body',
	container: '.pq-site',
	card: '.nl-quick-tasks__card',
}

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
})

/**
 * Opens the Zuiddrecht Home; skips when the example site is not installed.
 *
 * @param page the test's page
 */
async function openZuiddrecht(page: Page): Promise<void> {
	const answer = await page.request.get(SITE)
	test.skip(
		!(await answer.text()).includes('Zuiddrecht'),
		'The zuiddrecht example site is not installed.',
	)
	await page.goto(SITE)
	await expect(page.getByTestId('site-header')).toBeVisible()
	await expect(page.locator(SURFACES.card).first()).toBeVisible()
}

/**
 * Sets one custom property on the root (and, so no later declaration on the
 * body hides it, on the body), then reads the background of each selector.
 *
 * @param page the page
 * @param token the custom property
 * @param value its value; 'initial' makes it unset
 * @param selectors what to read, by name
 * @return the computed background colour per name
 */
function paintWith(
	page: Page,
	token: string,
	value: string,
	selectors: Record<string, string>,
): Promise<Record<string, string>> {
	return page.evaluate(
		({ token, value, selectors }) => {
			document.documentElement.style.setProperty(token, value)
			document.body.style.setProperty(token, value)
			const out: Record<string, string> = {}
			for (const [name, selector] of Object.entries(selectors)) {
				const element = document.querySelector(selector)
				out[name] = element
					? getComputedStyle(element).backgroundColor
					: 'missing'
			}
			document.documentElement.style.removeProperty(token)
			document.body.style.removeProperty(token)
			return out
		},
		{ token, value, selectors },
	)
}

test('one token repaints the page, its container and its cards; the header follows the header tokens', async ({
	page,
}) => {
	// @e2e portaliq-cms::one-token-repaints-every-surface
	await openZuiddrecht(page)

	const repainted = await paintWith(
		page,
		'--utrecht-document-background-color',
		'rgb(1, 2, 3)',
		SURFACES,
	)
	expect(repainted).toEqual({
		html: 'rgb(1, 2, 3)',
		body: 'rgb(1, 2, 3)',
		container: 'rgb(1, 2, 3)',
		card: 'rgb(1, 2, 3)',
	})

	// No colour literal behind the token: with the token unset the surfaces
	// fall back to a keyword (Canvas), never to a fixed white. A dark
	// colour-scheme on the page makes Canvas dark, so a literal white shows.
	await page.evaluate(() =>
		document
			.querySelectorAll('html, body, .pq-site, .nl-quick-tasks__card')
			.forEach((element) =>
				(element as HTMLElement).style.setProperty('color-scheme', 'dark'),
			),
	)
	const fallback = await paintWith(
		page,
		'--utrecht-document-background-color',
		'initial',
		SURFACES,
	)
	for (const [name, colour] of Object.entries(fallback)) {
		expect(colour, `${name} falls back to no literal white`).not.toBe(
			'rgb(255, 255, 255)',
		)
	}
	await page.evaluate(() =>
		document
			.querySelectorAll('html, body, .pq-site, .nl-quick-tasks__card')
			.forEach((element) =>
				(element as HTMLElement).style.removeProperty('color-scheme'),
			),
	)

	// The header bars and the primary navigation take the header tokens.
	const header = await paintWith(
		page,
		'--tilburg-header-background-color',
		'rgb(4, 5, 6)',
		{
			bar: '[data-testid=site-header] .ac-header__navigation-main',
		},
	)
	expect(header.bar).toBe('rgb(4, 5, 6)')
	const navigation = await paintWith(
		page,
		'--conduction-primary-top-nav-background-color',
		'rgb(7, 8, 9)',
		{
			bar: '[data-testid=site-header] .ac-header__navigation-secondary',
			menu: '[data-testid=site-header] .ac-c-navigation__primary',
		},
	)
	expect(navigation).toEqual({ bar: 'rgb(7, 8, 9)', menu: 'rgb(7, 8, 9)' })
})
