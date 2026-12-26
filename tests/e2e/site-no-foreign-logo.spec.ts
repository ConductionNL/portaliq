/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A portal shows its set's logo or none, never another organisation's
 * (portaliq-cms, REQ-NFL-001): a portal wearing `kvk`, a set that ships no
 * logo file, draws no logo in its header, and its name stands in its place.
 *
 * WHAT IS REAL. The portal is an OpenRegister object this file writes, with
 * theme `kvk` and no logo of its own; the page is the site
 * `templates/site.php` serves with thematiq's own kvk token file. Nothing is
 * stubbed. Skips when thematiq carries no kvk set.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-no-foreign-logo
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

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

const SLUG = `nfl-kvk-${Date.now()}`
const TITLE = 'Ondernemersloket Proefstad'
const state = { portal: '' }

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 900 },
	colorScheme: 'light',
})
test.describe.configure({ mode: 'serial' })

test.beforeAll(async ({ request }) => {
	const set = await request.get('/apps/thematiq/css/tokens/kvk.css')
	test.skip(!set.ok(), 'thematiq carries no kvk set.')

	const res = await request.post(`${OR_OBJECTS}/portal`, {
		headers: HEADERS,
		data: {
			title: TITLE,
			slug: SLUG,
			status: 'published',
			theme: 'kvk',
			locales: ['nl'],
		},
	})
	expect(
		res.ok(),
		`seeding the portal: ${res.status()} ${(await res.text()).slice(0, 200)}`,
	).toBeTruthy()
	const body = await res.json()
	state.portal = String(body.id ?? body.uuid ?? body['@self']?.id)
})

test.afterAll(async ({ request }) => {
	if (state.portal) {
		await request.delete(`${OR_OBJECTS}/portal/${state.portal}`, {
			headers: HEADERS,
		})
	}
})

test('a portal wearing kvk draws no logo in its header; its name stands in its place', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-set-whose-token-file-carries-another-organisations-logo
	await page.goto(`${SITE}?portal=${SLUG}`)
	const header = page.getByTestId('site-header')
	await expect(header).toBeVisible()

	// The page wears the kvk set.
	await expect(
		page.locator('link[rel=stylesheet][href*="/css/tokens/kvk.css"]'),
	).toHaveCount(1)

	// No logo image anywhere in the header: neither the logo box nor any
	// element under it paints one, and there is no <img>.
	const title = header.getByTestId('site-title')
	await expect(title).toHaveText(TITLE)
	const painted = await header.evaluate((root) =>
		[root, ...root.querySelectorAll('*')]
			.map((element) => getComputedStyle(element).backgroundImage)
			.filter((image) => image.includes('url(')),
	)
	expect(painted, 'no element of the header paints an image').toEqual([])
	await expect(header.locator('img')).toHaveCount(0)

	// The name is the visible stand-in, not a screen-reader-only label.
	await expect(title).toBeVisible()
	await expect(title).not.toHaveClass(/sr-only/)
	const logoBox = await header.locator('.con-logo-container.header').boundingBox()
	const titleBox = await title.boundingBox()
	expect(titleBox, 'the name is laid out').not.toBeNull()
	expect((titleBox as { x: number }).x).toBeLessThan(400)
	expect(
		logoBox === null
			|| logoBox.width === 0
			|| logoBox.x <= (titleBox as { x: number }).x,
	).toBe(true)
})
