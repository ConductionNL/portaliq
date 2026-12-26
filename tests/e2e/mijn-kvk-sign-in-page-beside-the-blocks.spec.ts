/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Mijn KVK sign-in page (/mijn) as board kvk/PtSignIn draws it
 * (portaliq-cms): the light band without a breadcrumb trail, the account
 * card with its line as a row of its own, the card of ways this demo does not
 * offer (DigiD, eHerkenning) whose buttons do nothing, and the help blocks in
 * a column beside the cards with the staff line under them.
 *
 * Everything is real: the mijn-kvk example site
 * (`occ portaliq:example-site:install mijn-kvk`, run by tests/e2e/ci-seed.sh)
 * on the kvk token set of the theme app. Skips when the site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-kvk-sign-in-page-beside-the-blocks
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-page-may-carry-blocks-beside-its-cards
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-page-may-show-ways-in-this-instance-does-not-offer
 */

import type { Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const SITE = '/index.php/apps/portaliq/site?portal=mijn-kvk'
const SIGN_IN = `${SITE}&route=${encodeURIComponent('/mijn')}`

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
})

/**
 * Opens /mijn as a visitor without a session; skips when the example site is
 * not on the instance.
 *
 * @param page the test's page
 */
async function openSignInPage(page: Page): Promise<void> {
	const answer = await page.request.get(SITE)
	test.skip(
		!(await answer.text()).includes('Mijn KVK'),
		'The mijn-kvk example site is not installed.',
	)
	await page.goto(SIGN_IN)
	await expect(page.getByTestId('site-signin-title')).toHaveText(
		'Inloggen bij Mijn KVK',
	)
}

/**
 * The computed value of one CSS property of an element.
 *
 * @param locator the element
 * @param property the property, in CSS spelling
 */
function css(locator: Locator, property: string): Promise<string> {
	return locator.evaluate(
		(element, name) => getComputedStyle(element).getPropertyValue(name),
		property,
	)
}

test.describe('the Mijn KVK sign-in page', () => {
	test('the page lies on the light band without a breadcrumb, the blocks beside the cards', async ({
		page,
	}) => {
		// @e2e portaliq-cms::the-pages-own-parts-reach-the-page
		// @e2e portaliq-cms::help-beside-the-cards
		await openSignInPage(page)

		const signIn = page.getByTestId('site-signin-page')
		await expect(signIn).toHaveClass(/pq-signin--ground/)
		// The set's light primary band, not the page's plain ground.
		const ground = await css(signIn, 'background-color')
		expect(ground).toBe('rgb(230, 242, 245)')
		expect(ground).not.toBe(await css(page.locator('body'), 'background-color'))

		// breadcrumb: false, so no trail is drawn.
		await expect(
			page
				.locator('.utrecht-breadcrumb-nav, nav[aria-label="Kruimelpad"]')
				.filter({ visible: true }),
		).toHaveCount(0)

		// The card of ways not offered stands under the account card.
		const account = page.getByTestId('site-signin-card')
		const unavailable = page.getByTestId('site-signin-unavailable')
		await expect(
			account.getByRole('heading', { name: 'Met je KVK-account' }),
		).toBeVisible()
		await expect(
			unavailable.getByRole('heading', { name: 'Met DigiD of eHerkenning' }),
		).toBeVisible()
		const accountBox = (await account.boundingBox())!
		const unavailableBox = (await unavailable.boundingBox())!
		expect(unavailableBox.y).toBeGreaterThanOrEqual(
			accountBox.y + accountBox.height,
		)
		expect(Math.round(unavailableBox.x)).toBe(Math.round(accountBox.x))

		// Both blocks in a column beside the cards, the staff line under them.
		const blocks = page.getByTestId('site-signin-block')
		await expect(blocks).toHaveCount(2)
		await expect(
			blocks.nth(0).getByRole('heading', { name: 'Hulp bij inloggen' }),
		).toBeVisible()
		await expect(
			blocks.nth(1).getByRole('heading', { name: 'Nog geen account?' }),
		).toBeVisible()
		const help = (await blocks.nth(0).boundingBox())!
		const noAccount = (await blocks.nth(1).boundingBox())!
		expect(help.x).toBeGreaterThan(accountBox.x + accountBox.width)
		expect(Math.round(noAccount.x)).toBe(Math.round(help.x))
		expect(noAccount.y).toBeGreaterThanOrEqual(help.y + help.height)
		expect(help.y).toBeLessThan(accountBox.y + accountBox.height)

		const staff = page.locator('.pq-signin__staff')
		await expect(staff).toHaveText('Werk je bij KVK? Ga naar de werkplek')
		await expect(
			staff.getByRole('link', { name: 'Ga naar de werkplek' }),
		).toHaveAttribute('href', /\/index\.php\/login$/)
		const staffBox = (await staff.boundingBox())!
		expect(staffBox.y).toBeGreaterThanOrEqual(noAccount.y + noAccount.height)
		expect(Math.round(staffBox.x)).toBe(Math.round(help.x))
	})

	test('pressing DigiD does nothing and the note says the demo uses the KVK account', async ({
		page,
	}) => {
		// @e2e portaliq-cms::digid-on-the-demo
		await openSignInPage(page)

		const unavailable = page.getByTestId('site-signin-unavailable')
		const digid = unavailable.getByRole('button', { name: 'Inloggen met DigiD' })
		const eherkenning = unavailable.getByRole('button', {
			name: 'Inloggen met eHerkenning',
		})
		await expect(digid).toHaveAttribute('aria-disabled', 'true')
		await expect(eherkenning).toHaveAttribute('aria-disabled', 'true')

		const before = page.url()
		const navigations: string[] = []
		page.on('framenavigated', (frame) => {
			if (frame === page.mainFrame()) {
				navigations.push(frame.url())
			}
		})
		const posts: string[] = []
		page.on('request', (sent) => {
			if (sent.method() !== 'GET') {
				posts.push(sent.url())
			}
		})
		// Playwright waits for an aria-disabled control to become enabled; the
		// visitor's press still reaches the button, so dispatch it as they do.
		await digid.click({ force: true })
		await page.waitForTimeout(750)
		expect(page.url()).toBe(before)
		expect(navigations).toEqual([])
		expect(posts).toEqual([])
		await expect(page.getByTestId('site-signin-title')).toHaveText(
			'Inloggen bij Mijn KVK',
		)

		const note = unavailable.locator('.pq-signin__unavailable-note')
		await expect(note).toBeVisible()
		await expect(note).toContainText(
			'In deze demo werken DigiD en eHerkenning niet',
		)
		await expect(note).toContainText('Log in met je KVK-account.')
		const noteBox = (await note.boundingBox())!
		expect(noteBox.y).toBeGreaterThan((await digid.boundingBox())!.y)
	})

	test("the account card's line is its own row 14px under the title, the help buttons 48px", async ({
		page,
	}) => {
		// @e2e portaliq-cms::mijn-kvks-account-card
		// @e2e portaliq-cms::mijn-kvks-help-block
		await openSignInPage(page)

		const card = page.getByTestId('site-signin-card')
		const line = card.locator('.pq-signin__card-text').first()
		await expect(line).toHaveText(
			'Voor ondernemers die van KVK een account kregen bij hun inschrijving.',
		)
		// A sibling after the card's head, not inside the title's block.
		expect(
			await line.evaluate((element) =>
				element.previousElementSibling?.classList.contains(
					'pq-signin__card-head',
				),
			),
		).toBe(true)
		expect(
			await card
				.locator('.pq-signin__card-head .pq-signin__card-text')
				.count(),
		).toBe(0)

		// 14px from the title's text to the line's text, as compdiff measures it.
		const gap = await card.evaluate((element) => {
			const textBox = (node: Element) => {
				const range = document.createRange()
				range.selectNodeContents(node)
				const rects = range.getClientRects()
				return { top: rects[0].top, bottom: rects[rects.length - 1].bottom }
			}
			const title = element.querySelector('.pq-signin__card-title')!
			const text = element.querySelector(':scope > .pq-signin__card-text')!
			return textBox(text).top - textBox(title).bottom
		})
		expect(Math.abs(gap - 14)).toBeLessThan(0.5)

		const help = page
			.getByTestId('site-signin-block')
			.filter({ hasText: 'Hulp bij inloggen' })
		for (const name of ['Veelgestelde vragen', 'Bel of chat']) {
			const button = help.getByRole('link', { name })
			await expect(button).toBeVisible()
			expect(Math.round((await button.boundingBox())!.height)).toBe(48)
		}
	})
})

test.describe('a sign-in page without blocks', () => {
	test("each card's line stays inside the title's block (Zuiddrecht)", async ({
		page,
	}) => {
		// @e2e portaliq-cms::a-page-without-blocks
		// The Zuiddrecht example site's sign-in page names no blocks; its
		// cards (Als inwoner, Namens een bedrijf, Met een account) each carry a line.
		const site = '/index.php/apps/portaliq/site?portal=zuiddrecht'
		const answer = await page.request.get(site)
		test.skip(
			!(await answer.text()).includes('Zuiddrecht'),
			'The zuiddrecht example site is not installed.',
		)
		await page.goto(`${site}&route=${encodeURIComponent('/mijn')}`)
		await expect(page.getByTestId('site-signin-title')).toHaveText(
			'Inloggen op Mijn Zuiddrecht',
		)
		await expect(page.getByTestId('site-signin-block')).toHaveCount(0)

		const cards = page.getByTestId('site-signin-card')
		const account = cards.filter({
			has: page.getByRole('heading', { name: 'Met een account' }),
		})
		await expect(account.locator('.pq-signin__card-text')).toHaveText(
			'Voor wie publicaties volgt, dossiers bewaart of een vraag stelt. Geen DigiD nodig.',
		)

		expect(await cards.count()).toBeGreaterThan(0)
		for (const card of await cards.all()) {
			const lines = card.locator('.pq-signin__card-text')
			if ((await lines.count()) === 0) {
				continue
			}
			// Inside the head, beside the title: never the card's own row.
			await expect(card.locator(':scope > .pq-signin__card-text')).toHaveCount(
				0,
			)
			const line = card.locator('.pq-signin__card-head .pq-signin__card-text')
			await expect(line).toHaveCount(1)
			expect(
				await line.evaluate((element) =>
					element.previousElementSibling?.classList.contains(
						'pq-signin__card-title',
					),
				),
			).toBe(true)
		}
	})
})
