/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-wide-search: on the zuiddrecht example site the header search box
 * leads to the site search on `/zoeken`, which lists every kind the portal
 * shows, and the menu item "Woo-publicaties" leads to the Woo search on its
 * own route. The visitor is anonymous. The site is the installed example
 * (`lib/Settings/sites/zuiddrecht.json`); PORTALIQ_E2E_ZUIDDRECHT names its
 * portal slug when it differs.
 *
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-header-search-must-search-the-whole-site
 * @spec openspec/changes/site-wide-search/specs/site-search/spec.md#requirement-the-woo-search-is-its-own-page
 */

import { expect, test } from '@playwright/test'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1100 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_ZUIDDRECHT || 'zuiddrecht'

/**
 * The address of one route of the zuiddrecht site.
 *
 * @param route the in-site route
 * @return the path, relative to the base URL
 */
function zuiddrecht(route: string): string {
	const params = new URLSearchParams({ portal: PORTAL })
	if (route !== '/') {
		params.set('route', route)
	}
	return `/apps/portaliq/site?${params.toString()}`
}

test('Scenario: The header search searches the whole site', async ({ page }) => {
	await page.goto(zuiddrecht('/'))
	const box = page
		.getByRole('banner')
		.getByRole('searchbox', { name: 'Zoeken op de website' })
	await box.fill('afval')
	await box.press('Enter')

	await expect(page).toHaveURL(/zoeken/)
	const results = page.locator('.site-search__result')
	await expect(results.first()).toBeVisible()
	// The kind filter names every kind the search found, with its count.
	const kinds = page.getByRole('group', { name: 'Soort resultaat' })
	await expect(
		kinds.getByRole('button', { name: /^Alles \(\d+\)$/ }),
	).toBeVisible()
	await expect(
		kinds.getByRole('button', { name: /^Pagina \(\d+\)$/ }),
	).toBeVisible()
	// Every result links to a page on this site.
	const hrefs = await results
		.locator('h3 a')
		.evaluateAll((links) =>
			links.map((link) => (link as HTMLAnchorElement).href),
		)
	for (const href of hrefs) {
		expect(new URL(href).origin).toBe(new URL(page.url()).origin)
	}
})

test('Scenario: No results says so', async ({ page }) => {
	await page.goto(
		`${zuiddrecht('/zoeken')}&_search=${encodeURIComponent('qqxzv-niets-hier')}`,
	)

	await expect(page.getByRole('heading', { name: 'Niets gevonden' })).toBeVisible()
	await expect(
		page.getByRole('link', { name: 'Neem contact met ons op' }),
	).toBeVisible()
})

test('Scenario: The Woo search is its own page', async ({ page }) => {
	await page.goto(zuiddrecht('/'))
	await page
		.getByRole('navigation')
		.getByRole('link', { name: 'Woo-publicaties' })
		.first()
		.click()

	await expect(page).toHaveURL(/woo-publicaties/)
	await expect(
		page.getByRole('heading', { name: 'Zoeken in Woo-publicaties' }),
	).toBeVisible()
})
