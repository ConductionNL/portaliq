/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The Mijn KVK start page as board kvk/PtHome-signed-out draws it
 * (portaliq-cms): the portal's own logo in the header and the white mark in
 * the footer, the footer's columns, the band edge to edge, the lead, the list
 * of ticks, the chevron link, the outline sign-in card with its note link,
 * the six task tiles and the two toned notes with their button heights.
 *
 * Everything is real: the mijn-kvk example site
 * (`occ portaliq:example-site:install mijn-kvk`, run by tests/e2e/ci-seed.sh)
 * on the kvk token set of the theme app. Skips when the site is not installed.
 * The measures are the ones the scenarios name, on a 1440px screen.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-kvk-start-page-on-the-kvk-set
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-site-header-draws-the-portals-own-logo-req-pcms-logo-001
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-set-may-size-the-start-pages-headings-and-colour-its-sign-in-button
 */

import type { Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const SITE = '/index.php/apps/portaliq/site?portal=mijn-kvk'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
})

/**
 * Opens the start page as a visitor without a session; skips when the
 * example site is not on the instance.
 *
 * @param page the test's page
 */
async function openStartPage(page: Page): Promise<void> {
	const answer = await page.request.get(SITE)
	test.skip(
		!(await answer.text()).includes('Mijn KVK'),
		'The mijn-kvk example site is not installed.',
	)
	await page.goto(SITE)
	await expect(
		page.getByRole('heading', { level: 1, name: 'Inloggen bij Mijn KVK' }),
	).toBeVisible()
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

/**
 * The colour a custom property paints, resolved in the element's own
 * context: a probe inside the element takes the token as its background.
 *
 * @param locator the element whose context resolves the token
 * @param token the custom property, such as `--nldesign-color-primary`
 */
function tokenColour(locator: Locator, token: string): Promise<string> {
	return locator.evaluate((element, name) => {
		const probe = document.createElement('span')
		probe.style.background = `var(${name})`
		element.appendChild(probe)
		const colour = getComputedStyle(probe).backgroundColor
		probe.remove()
		return colour
	}, token)
}

/**
 * The rounded height of an element's box.
 *
 * @param locator the element
 */
async function height(locator: Locator): Promise<number> {
	const box = await locator.boundingBox()
	expect(box).not.toBeNull()
	return Math.round(box!.height)
}

test.describe('the Mijn KVK start page on the kvk set', () => {
	test('the header shows the KVK logo and the footer the white mark under its three columns', async ({
		page,
	}) => {
		// @e2e portaliq-cms::mijn-kvk-shows-its-own-logo
		// @e2e portaliq-cms::a-visitor-reads-the-footer
		// @e2e portaliq-cms::the-white-kvk-mark-on-the-petrol-footer
		await openStartPage(page)

		// The portal's own logo, not the mark the token set draws.
		const headerLogo = page
			.getByTestId('site-header')
			.locator('.con-logo-container')
			.first()
		await expect(headerLogo).toBeVisible()
		expect(await css(headerLogo, 'background-image')).toMatch(
			/img\/example-sites\/kvk-logo\.svg"?\)$/,
		)

		// The footer: the brand column with its line and button, then the
		// three columns of board kvk/PtFooter.
		const footer = page.getByTestId('site-footer')
		await expect(footer).toBeVisible()
		await expect(
			footer.getByRole('heading', { name: 'Contact', exact: true }),
		).toBeVisible()
		await expect(
			footer.getByRole('heading', { name: 'Snel naar' }),
		).toBeVisible()
		await expect(
			footer.getByRole('heading', { name: 'Over deze website' }),
		).toBeVisible()
		await expect(footer.getByText('Contact en openingstijden')).toBeVisible()
		const brand = footer.locator('.ac-footer__logo').first()
		const contact = footer.getByRole('heading', { name: 'Contact', exact: true })
		const brandBox = await brand.boundingBox()
		const contactBox = await contact.boundingBox()
		// Beside the brand column: on its row, to its right.
		expect(contactBox!.x).toBeGreaterThan(brandBox!.x + brandBox!.width)
		expect(Math.abs(contactBox!.y - brandBox!.y)).toBeLessThan(80)

		// The white KVK mark from logoInverseAsset on the dark band.
		const footerLogo = footer.locator('.con-logo-container.footer')
		await expect(footerLogo).toBeVisible()
		expect(await css(footerLogo, 'background-image')).toMatch(
			/img\/example-sites\/kvk-logo-light\.svg"?\)$/,
		)
	})

	test('the band is edge to edge with the title on the header column, the lead at the website measures', async ({
		page,
	}) => {
		// @e2e portaliq-cms::the-mijn-kvk-start-page
		// @e2e portaliq-cms::mijn-kvks-start-page-lead
		await openStartPage(page)

		const band = page.locator('.pq-row-band--primary-light').first()
		await expect(band).toBeVisible()
		const bandBox = await band.boundingBox()
		expect(Math.round(bandBox!.x)).toBe(0)
		expect(Math.round(bandBox!.width)).toBe(1440)
		expect(await css(band, 'box-shadow')).toBe('none')

		const title = page.getByRole('heading', {
			level: 1,
			name: 'Inloggen bij Mijn KVK',
		})
		expect(Math.round((await title.boundingBox())!.x)).toBe(114)

		const lead = page.locator('.utrecht-paragraph--lead').first()
		await expect(lead).toContainText(
			'In Mijn KVK bekijk of wijzig je de gegevens van je organisatie.',
		)
		expect(await css(lead, 'font-size')).toBe('18px')
		expect(await css(lead, 'font-weight')).toBe('300')
		expect(await css(lead, 'max-width')).toBe('600px')
		expect((await lead.boundingBox())!.width).toBeLessThanOrEqual(600)
	})

	test('the title is 44px, each task name 20px and the sign-in button purple in 500', async ({
		page,
	}) => {
		// @e2e portaliq-cms::kvks-start-page
		// @e2e portaliq-cms::mijn-kvks-start-page
		await openStartPage(page)

		const title = page.getByRole('heading', {
			level: 1,
			name: 'Inloggen bij Mijn KVK',
		})
		expect(await css(title, 'font-size')).toBe('44px')

		const names = page
			.getByTestId('nl-quick-tasks')
			.locator('.nl-quick-tasks__label')
		await expect(names).toHaveCount(6)
		for (const name of await names.all()) {
			expect(await css(name, 'font-size')).toBe('20px')
		}

		const card = page.getByTestId('nl-sign-in')
		await expect(card.getByRole('heading', { name: 'Mijn KVK' })).toBeVisible()
		const button = card.getByRole('link', { name: 'Inloggen', exact: true })
		await expect(button).toBeVisible()
		// KVK purple, #aa418c, from --nldesign-website-signin-button-color.
		expect(await css(button, 'background-color')).toBe('rgb(170, 65, 140)')
		expect(await css(button, 'background-color')).toBe(
			await tokenColour(card, '--nldesign-website-signin-button-color'),
		)
		expect(await css(button, 'font-weight')).toBe('500')
	})

	test('the list of ticks, the chevron link and the note link of the sign-in card', async ({
		page,
	}) => {
		// @e2e portaliq-cms::a-start-page-lists-what-waits-after-signing-in
		// @e2e portaliq-cms::a-start-pages-read-more-link
		// @e2e portaliq-cms::the-note-leads-to-how-an-account-is-made
		await openStartPage(page)

		const list = page.getByTestId('nl-list')
		const lines = list.locator('li')
		await expect(lines).toHaveCount(3)
		await expect(lines).toHaveText([
			'De stand van je zaak, stap voor stap',
			'Berichten en documenten van KVK op één plek',
			'Een wijziging doorgeven in een paar stappen',
		])
		for (const line of await lines.all()) {
			// A tick before the text, no bullet.
			const tick = line.locator('svg.nl-list-checks__mark')
			await expect(tick).toBeVisible()
			expect(await css(line, 'list-style-type')).toBe('none')
			const tickBox = await tick.boundingBox()
			const textBox = await line.locator('span').boundingBox()
			expect(tickBox!.x + tickBox!.width).toBeLessThanOrEqual(textBox!.x + 1)
		}

		const more = page.getByRole('link', { name: 'Lees meer over Mijn KVK' })
		const chevron = more.locator('svg.nl-link__chevron')
		await expect(chevron).toBeVisible()
		// Before the text, in the link's colour.
		const chevronBox = await chevron.boundingBox()
		const moreBox = await more.boundingBox()
		expect(Math.round(chevronBox!.x)).toBe(Math.round(moreBox!.x))
		expect(await css(chevron, 'fill')).toBe(await css(more, 'color'))

		const note = page.getByTestId('nl-sign-in').locator('.nl-signin-card__note')
		await expect(note).toContainText(
			'Nog geen account? Bij je inschrijving maakt KVK er een aan voor je organisatie.',
		)
		const noteLink = page.getByTestId('nl-sign-in-note-link')
		await expect(noteLink).toHaveText('Lees hoe dat werkt')
		// The link ends the note.
		expect(
			await note.evaluate((element) =>
				element.lastElementChild?.textContent?.trim(),
			),
		).toBe('Lees hoe dat werkt')
		await noteLink.click()
		await expect(page.getByTestId('site-signin-title')).toHaveText(
			'Inloggen bij Mijn KVK',
		)
	})

	test('six tasks as tiles in two rows of three', async ({ page }) => {
		// @e2e portaliq-cms::six-tasks-as-tiles
		await openStartPage(page)

		const tasks = page.getByTestId('nl-quick-tasks').getByTestId('nl-quick-task')
		await expect(tasks).toHaveCount(6)
		const boxes = []
		for (const task of await tasks.all()) {
			// Each tile is one link: its name, a chevron and its text.
			await expect(task.locator('.nl-quick-tasks__label')).toBeVisible()
			await expect(task.locator('.nl-quick-tasks__chevron')).toBeVisible()
			await expect(task.locator('.nl-quick-tasks__line')).not.toBeEmpty()
			expect(await task.evaluate((element) => element.tagName)).toBe('A')
			expect(await task.locator('a').count()).toBe(0)
			boxes.push((await task.boundingBox())!)
		}
		await expect(tasks.first().locator('.nl-quick-tasks__line')).toHaveText(
			'Begin de inschrijving van een eenmanszaak, vof of bv. Je rondt de inschrijving af op een KVK-kantoor.',
		)
		const rows = [...new Set(boxes.map((box) => Math.round(box.y)))]
		expect(rows).toHaveLength(2)
		const columns = [...new Set(boxes.map((box) => Math.round(box.x)))]
		expect(columns).toHaveLength(3)
	})

	test('the help block on the primary colour with 48px ghost buttons, the outlined button 44px', async ({
		page,
	}) => {
		// @e2e portaliq-cms::a-help-block-on-the-primary-colour
		// @e2e portaliq-cms::mijn-kvks-help-block
		// @e2e portaliq-cms::mijn-kvks-nog-geen-account-button-is-44-px-high
		await openStartPage(page)

		const help = page.getByTestId('nl-note').filter({ hasText: 'Hulp nodig?' })
		await expect(help).toHaveClass(/nl-note-block--inverse/)
		await expect(
			help.getByRole('heading', { level: 2, name: 'Hulp nodig?' }),
		).toBeVisible()
		await expect(help.locator('.nl-note-block__text')).toContainText(
			'Bel het KVK Adviesteam',
		)
		expect(await css(help, 'background-color')).toBe(
			await tokenColour(help, '--nldesign-color-primary'),
		)
		expect(await css(help, 'background-color')).not.toBe('rgba(0, 0, 0, 0)')

		const faq = help.getByRole('link', { name: 'Veelgestelde vragen' })
		const chat = help.getByRole('link', { name: 'Bel of chat' })
		for (const ghost of [faq, chat]) {
			// A ghost button: no ground of its own, in the note's text colour.
			expect(await css(ghost, 'background-color')).toBe('rgba(0, 0, 0, 0)')
			expect(await css(ghost, 'color')).toBe(await css(help, 'color'))
			expect(await height(ghost)).toBe(48)
		}

		const account = page
			.getByTestId('nl-note')
			.filter({ hasText: 'Nog geen account?' })
		await expect(account).toHaveClass(/nl-note-block--subtle/)
		expect(
			await height(account.getByRole('link', { name: 'Bedrijf inschrijven' })),
		).toBe(44)
	})
})
