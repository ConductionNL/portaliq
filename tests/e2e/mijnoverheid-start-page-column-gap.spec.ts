/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "MijnOverheid voorbeeld start page": the start page of the
 * MijnOverheid (voorbeeld) example site declares `columnGap: 40`, so on a wide
 * screen "Aangesloten organisaties" and "Neem contact met ons op" stand 40px
 * apart, as board rijkshuisstijl/PtStart draws them, while the rows keep the
 * set's own gap.
 *
 * Real example site: `occ portaliq:example-site:install mijnoverheid-voorbeeld`
 * (tests/e2e/ci-seed.sh). Skips when the site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijnoverheid-start-page-column-gap
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-page-may-name-the-room-between-its-columns
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const SITE = '/index.php/apps/portaliq/site?portal=mijnoverheid-voorbeeld'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
})

/**
 * The left and right edge of a placement's grid cell, by its widget id.
 *
 * @param page the test's page
 * @param id the placement's id in the site declaration
 */
async function cell(
	page: Page,
	id: string,
): Promise<{ left: number; right: number; top: number }> {
	const widget = page.getByTestId(`widget-${id}`)
	await expect(widget).toBeVisible()
	const found = await widget.boundingBox()
	expect(found, `${id} is laid out`).not.toBeNull()
	return { left: found!.x, right: found!.x + found!.width, top: found!.y }
}

test('"Aangesloten organisaties" and "Neem contact met ons op" stand 40px apart on a wide screen', async ({
	page,
}) => {
	// @e2e portaliq-cms::mijnoverheid-voorbeeld-start-page
	const answer = await page.request.get(SITE)
	test.skip(
		!(await answer.text()).includes('MijnOverheid'),
		'The mijnoverheid-voorbeeld example site is not installed.',
	)
	await page.goto(SITE)
	await expect(page.getByTestId('site-header')).toBeVisible()

	const organisations = page.getByTestId('widget-mo-start-20-orgs')
	await expect(
		organisations.getByRole('heading', { name: 'Aangesloten organisaties' }),
	).toBeVisible()
	const contactHeading = page.getByTestId('widget-mo-start-23-contact-heading')
	await expect(
		contactHeading.getByRole('heading', { name: 'Neem contact met ons op' }),
	).toBeVisible()

	const left = await cell(page, 'mo-start-20-orgs')
	const right = await cell(page, 'mo-start-23-contact-heading')
	// Side by side on one row of the grid, 40px of room between the two columns.
	expect(Math.abs(left.top - right.top), 'one row').toBeLessThan(2)
	expect(right.left - left.right).toBeCloseTo(40, 0)

	// The grid itself carries the page's gap, not the set's.
	const grid = await organisations.evaluate((element) => {
		let node: HTMLElement | null = element.parentElement
		while (node && getComputedStyle(node).display !== 'grid') {
			node = node.parentElement
		}
		return node ? getComputedStyle(node).columnGap : ''
	})
	expect(grid).toBe('40px')
})
