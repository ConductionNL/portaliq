/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look, the MijnOverheid (voorbeeld) start page below its hero
 * (board rijkshuisstijl/PtStart):
 *
 * - "The connected organisations": a tinted panel "Aangesloten organisaties"
 *   lists the three organisations as plain lines and "Alle aangesloten
 *   organisaties" as its one link.
 * - "Neem contact met ons op": "Telefoon" and "Contactformulier" stand side
 *   by side, the phone number with "werkdagen van 8.00 tot 18.00 uur" under
 *   it, "contactformulier" a link inside its sentence, and an outlined
 *   "Veelgestelde vragen" button under them.
 * - "MijnOverheid (voorbeeld)'s three columns": "Berichtenbox", "Lopende
 *   zaken" and "Uw gegevens" side by side, each between two rules, with its
 *   text, three bullets and a bold, underlined "Lees meer over ..." with a
 *   chevron.
 *
 * Real example site: `occ portaliq:example-site:install mijnoverheid-voorbeeld`
 * (tests/e2e/ci-seed.sh). Skips when the site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijnoverheid-start-page-organisations-and-contact
 *
 * @spec openspec/specs/site-look/spec.md#requirement-link-columns-may-be-ruled-with-a-text-a-list-and-a-more-link
 * @spec openspec/specs/site-look/spec.md#requirement-a-description-list-may-stand-in-columns-with-a-note-and-a-link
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
 * Open the start page, or skip when the example site is not installed.
 *
 * @param page the test's page
 */
async function openStart(page: Page): Promise<void> {
	const answer = await page.request.get(SITE)
	test.skip(
		!(await answer.text()).includes('MijnOverheid'),
		'The mijnoverheid-voorbeeld example site is not installed.',
	)
	await page.goto(SITE)
	await expect(page.getByTestId('site-header')).toBeVisible()
}

/** No paint at all: the computed colour of a transparent background. */
const CLEAR = /^(transparent|rgba\(0, 0, 0, 0\))$/

test('"Aangesloten organisaties" is a tinted panel of three plain lines and one link', async ({
	page,
}) => {
	// @e2e site-look::the-connected-organisations
	await openStart(page)
	const panel = page.getByTestId('widget-mo-start-20-orgs')
	await expect(
		panel.getByRole('heading', { name: 'Aangesloten organisaties' }),
	).toBeVisible()
	for (const name of [
		'Ministerie van Voorbeeldzaken',
		'Dienst Voorbeeldregelingen',
		'Gemeente Zuiddrecht',
	]) {
		await expect(panel.getByText(name, { exact: true })).toBeVisible()
		await expect(panel.getByRole('link', { name })).toHaveCount(0)
	}
	await expect(panel.getByRole('link')).toHaveCount(1)
	await expect(panel.getByRole('link')).toHaveText('Alle aangesloten organisaties')

	const tint = await panel
		.getByTestId('nl-link-list')
		.evaluate((el) => getComputedStyle(el).backgroundColor)
	expect(tint).not.toMatch(CLEAR)
	const ground = await page
		.locator('body')
		.evaluate((el) => getComputedStyle(el).backgroundColor)
	expect(tint).not.toBe(ground)
})

test('"Neem contact met ons op" stands its two ways side by side with a note, an inline link and an outlined button', async ({
	page,
}) => {
	// @e2e site-look::neem-contact-met-ons-op
	await openStart(page)
	const contact = page.getByTestId('widget-mo-start-24-contact')
	const phone = contact.getByText('Telefoon', { exact: true })
	const form = contact.getByText('Contactformulier', { exact: true })
	await expect(phone).toBeVisible()
	await expect(form).toBeVisible()
	const phoneBox = (await phone.boundingBox())!
	const formBox = (await form.boundingBox())!
	expect(Math.abs(phoneBox.y - formBox.y), 'side by side').toBeLessThan(4)
	expect(formBox.x).toBeGreaterThan(phoneBox.x + phoneBox.width)

	// The term is bold, the note a line under the number.
	expect(
		Number(await phone.evaluate((el) => getComputedStyle(el).fontWeight)),
	).toBeGreaterThanOrEqual(600)
	const number = (await contact
		.getByText('088 000 0000 (voorbeeldnummer)')
		.boundingBox())!
	const note = (await contact
		.getByText('werkdagen van 8.00 tot 18.00 uur')
		.boundingBox())!
	expect(note.y, 'the note sits under the number').toBeGreaterThan(number.y + 4)

	// "contactformulier" is the link, inside its own sentence; no {link} left.
	const link = contact.getByRole('link', { name: 'contactformulier', exact: true })
	await expect(link).toBeVisible()
	await expect(link.locator('xpath=..')).toContainText(
		'Gebruik het contactformulier.',
	)
	await expect(contact).not.toContainText('{link}')

	// An outlined button under both ways.
	const faq = page
		.getByTestId('widget-mo-start-25-faq')
		.getByRole('link', { name: 'Veelgestelde vragen' })
	await expect(faq).toBeVisible()
	const faqBox = (await faq.boundingBox())!
	const listBox = (await contact.boundingBox())!
	expect(faqBox.y).toBeGreaterThanOrEqual(listBox.y + listBox.height - 1)
	const outline = await faq.evaluate((el) => ({
		width: parseFloat(getComputedStyle(el).borderTopWidth),
		style: getComputedStyle(el).borderTopStyle,
	}))
	expect(outline.width).toBeGreaterThanOrEqual(1)
	expect(outline.style).toBe('solid')
})

test('"Berichtenbox", "Lopende zaken" and "Uw gegevens" stand side by side between rules, each with a bold more-link', async ({
	page,
}) => {
	// @e2e site-look::mijnoverheid-voorbeelds-three-columns
	await openStart(page)
	const band = page.getByTestId('widget-mo-start-06-what')
	const columns = band.locator('.nl-link-columns__column')
	await expect(columns).toHaveCount(3)
	const titles = ['Berichtenbox', 'Lopende zaken', 'Uw gegevens']
	const boxes = []
	for (const [index, title] of titles.entries()) {
		const column = columns.nth(index)
		await expect(column.getByRole('heading', { name: title })).toBeVisible()
		await expect(column.locator('.nl-link-columns__text')).toContainText(
			'Bijvoorbeeld',
		)
		await expect(column.locator('.nl-link-columns__items li')).toHaveCount(3)
		const more = column.getByTestId('nl-link-column-more')
		await expect(more).toHaveText(/^Lees meer over /)
		await expect(more.locator('svg.nl-link-columns__chevron')).toHaveCount(1)
		const look = await column.evaluate((el) => {
			const style = getComputedStyle(el)
			const link = getComputedStyle(
				el.querySelector('.nl-link-columns__more')!,
			)
			return {
				above: `${style.borderTopStyle} ${parseFloat(style.borderTopWidth)}`,
				below: `${style.borderBottomStyle} ${parseFloat(style.borderBottomWidth)}`,
				weight: Number(link.fontWeight),
				underline: link.textDecorationLine,
			}
		})
		expect(look.above, `${title}: a rule above`).toMatch(/^solid [1-9]/)
		expect(look.below, `${title}: a rule below`).toMatch(/^solid [1-9]/)
		expect(
			look.weight,
			`${title}: the more-link is bold`,
		).toBeGreaterThanOrEqual(600)
		expect(look.underline, `${title}: the more-link is underlined`).toContain(
			'underline',
		)
		boxes.push((await column.boundingBox())!)
	}
	// One row, left to right.
	expect(Math.abs(boxes[0].y - boxes[1].y)).toBeLessThan(2)
	expect(Math.abs(boxes[1].y - boxes[2].y)).toBeLessThan(2)
	expect(boxes[1].x).toBeGreaterThan(boxes[0].x + boxes[0].width - 1)
	expect(boxes[2].x).toBeGreaterThan(boxes[1].x + boxes[1].width - 1)
})
