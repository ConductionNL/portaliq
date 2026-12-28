/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Where the resident menu stands (site-resident-menu): a portal with
 * `residentMenu.inHeader` draws the menu in the header bar once a resident is
 * signed in and leaves the column beside the content out; a portal without the key keeps the menu
 * beside the content and the website's pages in the bar.
 *
 * What is real: the mijnoverheid-voorbeeld example site (installed through the
 * admin API when the instance lacks it), the dev sign-in and the site's own
 * drawing of both. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test resident-menu-in-header-bar
 *
 * @spec openspec/specs/site-resident-menu/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	serviceWorkers: 'block',
})

const PORTAL = 'mijnoverheid-voorbeeld'
const ADMIN = Buffer.from('admin:admin').toString('base64')

/** The groups of the portal's own resident menu, as the example site declares them. */
const GROUPS = [
	[/^(Overzicht|Overview)$/, 'Overzicht'],
	[/^(Berichtenbox|Message box)$/, 'Berichtenbox'],
	[/^(Lopende zaken|Open cases)$/, 'Lopende zaken'],
	[/^(Uw gegevens|Your details)$/, 'Uw gegevens'],
	[/^(Instellingen|Settings)$/, 'Instellingen'],
] as const

/**
 * Make sure the example site is on the instance.
 *
 * @param request The request fixture.
 * @param portal The example site's slug.
 * @return Nothing.
 */
async function ensureSite(
	request: APIRequestContext,
	portal: string,
): Promise<void> {
	const site = await request.get(
		`/apps/portaliq/api/content/site?portal=${portal}`,
	)
	if (site.ok() && (await site.json()).slug === portal) {
		return
	}
	const res = await request.post(
		`/apps/portaliq/api/example-sites/${portal}/install`,
		{
			headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		},
	)
	expect(res.ok(), `example site ${portal} must install`).toBeTruthy()
}

/**
 * Open one in-site route of a portal, signed in or not.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param portal The portal.
 * @param route The in-site route.
 * @param signedIn Whether a resident is signed in.
 * @return Nothing.
 */
async function open(
	page: Page,
	request: APIRequestContext,
	portal: string,
	route: string,
	signedIn: boolean,
): Promise<void> {
	await ensureSite(request, portal)
	if (signedIn) {
		const token = await devLogin(
			request,
			`subject-menu-${Date.now()}`,
			'citizen',
			'dev-org',
		)
		await seedSiteSession(page, token)
	}
	await page.goto(
		`${SITE_PATH}?portal=${portal}&route=${encodeURIComponent(route)}`,
	)
}

test.describe('where the resident menu stands', () => {
	test('a portal with inHeader draws the groups in the bar and leaves the side column out', async ({
		page,
		request,
	}) => {
		// @e2e site-resident-menu::mijnoverheid-voorbeeld-after-board-rijkshuisstijlptheader
		await open(page, request, PORTAL, '/mijn', true)

		const bar = page.getByRole('banner').getByRole('navigation')
		for (const [name, label] of GROUPS) {
			await expect(bar.getByRole('link', { name }), label).toBeVisible()
		}
		await expect(bar.getByRole('link')).toHaveCount(GROUPS.length)
		await expect(page.getByTestId('site-resident-menu')).toHaveCount(0)
	})
})

test.describe('a portal without inHeader', () => {
	test('keeps the resident menu beside the content and the website pages in the bar', async ({
		page,
		request,
	}) => {
		// @e2e site-resident-menu::nothing-declared-keeps-the-resident-menu-beside-the-content
		await open(page, request, 'mijn-zuidwaard', '/mijn', true)

		await expect(page.getByTestId('site-resident-menu')).toBeVisible()
		await expect(
			page.getByTestId('site-resident-menu-link').first(),
		).toBeVisible()
		await expect(
			page
				.getByRole('banner')
				.getByRole('link', { name: /^(Berichtenbox|Message box)$/ }),
		).toHaveCount(0)
	})
})
