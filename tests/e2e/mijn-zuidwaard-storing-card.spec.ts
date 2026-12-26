/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A link list may draw as a card on the primary colour (portaliq-cms): on the
 * Mijn Zuidwaard start page "Storing buiten kantoortijd?" is an `nlLinkList`
 * with `display: inverse`, an intro and two links. Its heading, intro and
 * links read light on the primary colour, and the links are outlined buttons
 * on one line, as board zuidwaard/PtStart draws "Bel 0800 000 0000" and
 * "Storing melden".
 *
 * What is real: the mijn-zuidwaard example site (installed through the admin
 * API when the instance lacks it, or `occ portaliq:example-site:install
 * mijn-zuidwaard`) on the theme app's zuidwaard set; the colours expected are
 * read from the set, not written here. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-zuidwaard-storing-card
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'

const PORTAL = 'mijn-zuidwaard'
const ADMIN = Buffer.from('admin:admin').toString('base64')

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

/**
 * Install the example site when the instance does not carry it yet.
 *
 * @param request The request fixture.
 */
async function ensureSite(request: APIRequestContext): Promise<void> {
	const site = await request.get(
		`/index.php/apps/portaliq/api/content/site?portal=${PORTAL}`,
	)
	if (site.ok() && (await site.json()).slug === PORTAL) {
		return
	}
	const res = await request.post(
		`/index.php/apps/portaliq/api/example-sites/${PORTAL}/install`,
		{
			headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		},
	)
	expect(res.ok(), `example site ${PORTAL} must install`).toBeTruthy()
}

test('"Storing buiten kantoortijd?" reads light on the primary colour, its two links outlined buttons on one line', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::storing-buiten-kantoortijd
	await ensureSite(request)
	await page.goto(`/index.php/apps/portaliq/site?portal=${PORTAL}`)

	const card = page
		.locator('.nl-link-list--inverse')
		.filter({ hasText: 'Storing buiten kantoortijd?' })
	await expect(card).toHaveCount(1)
	const heading = card.getByRole('heading', {
		name: 'Storing buiten kantoortijd?',
	})
	const intro = card.locator('.nl-link-list__intro')
	const links = card.getByRole('link')
	await expect(heading).toBeVisible()
	await expect(intro).toContainText('Onze storingsdienst is er 7 dagen per week')
	await expect(links).toHaveText(['Bel 0800 000 0000', 'Storing melden'])

	// The set's primary and its text colour, resolved by the browser.
	const set = await page.evaluate(() => {
		const probe = document.createElement('div')
		document.body.appendChild(probe)
		probe.style.color = 'var(--nldesign-color-primary-text)'
		probe.style.backgroundColor =
			'var(--nldesign-color-primary-hover, var(--nldesign-color-primary))'
		const style = getComputedStyle(probe)
		const out = { text: style.color, ground: style.backgroundColor }
		probe.remove()
		return out
	})
	expect(set.ground).not.toMatch(/^(rgba\(0, 0, 0, 0\)|transparent)$/)

	const ground = await card.evaluate(
		(element) => getComputedStyle(element).backgroundColor,
	)
	expect(ground, 'the card stands on the primary colour').toBe(set.ground)
	for (const part of [heading, intro, links.nth(0), links.nth(1)]) {
		expect(
			await part.evaluate((element) => getComputedStyle(element).color),
			'light text',
		).toBe(set.text)
	}
	expect(set.text, 'the text is not the ground').not.toBe(set.ground)

	// Outlined buttons: an edge in the light colour, no ground of their own.
	for (const link of [links.nth(0), links.nth(1)]) {
		const edge = await link.evaluate((element) => {
			const style = getComputedStyle(element)
			return {
				width: Number.parseFloat(style.borderTopWidth),
				style: style.borderTopStyle,
				colour: style.borderTopColor,
				ground: style.backgroundColor,
			}
		})
		expect(edge.width).toBeGreaterThanOrEqual(1)
		expect(edge.style).toBe('solid')
		expect(edge.colour).toBe(set.text)
		expect(edge.ground).toMatch(/^(rgba\(0, 0, 0, 0\)|transparent)$/)
	}

	// Side by side on one line.
	const first = await links.nth(0).boundingBox()
	const second = await links.nth(1).boundingBox()
	expect(first && second, 'both links are laid out').toBeTruthy()
	expect(Math.abs((first?.y ?? 0) - (second?.y ?? 0))).toBeLessThan(2)
	expect(second?.x ?? 0).toBeGreaterThan((first?.x ?? 0) + (first?.width ?? 0) - 1)
})
