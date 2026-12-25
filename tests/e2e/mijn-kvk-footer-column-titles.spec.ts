/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Column titles in the body face (portaliq-cms, "A portal may name its own
 * light logo for the footer"): on a portal with the lockup header and a set
 * that names `--nldesign-website-footer-heading-font-family` and `-font-size`,
 * the footer's column titles take that face and size, and the columns start
 * `--nldesign-website-footer-padding-block-start` under the brand stripe.
 *
 * Real example site: `occ portaliq:example-site:install mijn-kvk`
 * (tests/e2e/ci-seed.sh) on the theme app's kvk set, which names all three
 * tokens. The expected values are read from the set, not written here. Skips
 * when the site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-kvk-footer-column-titles
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import { expect, test } from '@playwright/test'

const SITE = '/index.php/apps/portaliq/site?portal=mijn-kvk'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
})

test("Mijn KVK's footer column titles take the set's face and size, the columns its room under the stripe", async ({
	page,
}) => {
	// @e2e portaliq-cms::column-titles-in-the-body-face
	const answer = await page.request.get(SITE)
	test.skip(
		!(await answer.text()).includes('tokens/kvk.css'),
		'The mijn-kvk example site is not installed.',
	)
	await page.goto(SITE)
	await expect(page.locator('.pq-site__header--lockup')).toHaveCount(1)

	const band = page.locator(
		'section.pq-footer__band--designed.pq-footer__band--content',
	)
	await expect(band).toBeVisible()
	const titles = band.locator('h3.ac-footer__menu-title')
	await expect(titles.filter({ hasText: 'Contact' })).toHaveCount(1)
	await expect(titles.filter({ hasText: 'Snel naar' })).toHaveCount(1)

	const set = await page.evaluate(() => {
		const root = getComputedStyle(document.documentElement)
		const read = (name: string): string => root.getPropertyValue(name).trim()
		return {
			face: read('--nldesign-website-footer-heading-font-family'),
			size: read('--nldesign-website-footer-heading-font-size'),
			room: read('--nldesign-website-footer-padding-block-start'),
			stripe: read('--cn-brand-stripe-height') || '0px',
			body: getComputedStyle(document.body).fontFamily,
		}
	})
	expect(set.face, 'the set names the title face').not.toBe('')
	expect(set.size, 'the set names the title size').not.toBe('')
	expect(set.room, 'the set names the room above the columns').not.toBe('')

	const measured = await band.evaluate((element) => {
		const top = element.getBoundingClientRect().top
		return [...element.querySelectorAll('h3.ac-footer__menu-title')].map(
			(title) => ({
				text: (title.textContent || '').trim(),
				face: getComputedStyle(title).fontFamily,
				size: getComputedStyle(title).fontSize,
				offset: title.getBoundingClientRect().top - top,
			}),
		)
	})
	const expectedOffset =
		Number.parseFloat(set.room) + Number.parseFloat(set.stripe)
	for (const title of measured.filter((t) =>
		['Contact', 'Snel naar'].includes(t.text),
	)) {
		expect(title.face, `${title.text} is set in the set's face`).toBe(set.face)
		expect(title.size, `${title.text} is set in the set's size`).toBe(set.size)
		expect(
			Math.round(title.offset),
			`${title.text} starts the set's room under the stripe`,
		).toBe(Math.round(expectedOffset))
	}
	// The face is the body's, not the heading face of the rest of the page.
	expect(set.face.split(',')[0].trim()).toBe(set.body.split(',')[0].trim())
})
