/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-look, the lower half of the MijnOverheid (voorbeeld) start page
 * (board rijkshuisstijl/PtStart):
 *
 * - "The connected organisations": a tinted panel "Aangesloten organisaties"
 *   lists the three organisations as plain lines and "Alle aangesloten
 *   organisaties" as its one link.
 * - "Neem contact met ons op": "Telefoon" and "Contactformulier" stand side
 *   by side, the phone number with "werkdagen van 8.00 tot 18.00 uur" under
 *   it, "contactformulier" a link inside its sentence, and an outlined
 *   "Veelgestelde vragen" button under them.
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
	test.skip(!(await answer.text()).includes('MijnOverheid'), 'The mijnoverheid-voorbeeld example site is not installed.')
	await page.goto(SITE)
	await expect(page.getByTestId('site-header')).toBeVisible()
}

/** No paint at all: the computed colour of a transparent background. */
const CLEAR = /^(transparent|rgba\(0, 0, 0, 0\))$/

test('"Aangesloten organisaties" is a tinted panel of three plain lines and one link', async ({ page }) => {
	// @e2e site-look::the-connected-organisations
	await openStart(page)
	const panel = page.getByTestId('widget-mo-start-20-orgs')
	await expect(panel.getByRole('heading', { name: 'Aangesloten organisaties' })).toBeVisible()
	for (const name of ['Ministerie van Voorbeeldzaken', 'Dienst Voorbeeldregelingen', 'Gemeente Zuiddrecht']) {
		await expect(panel.getByText(name, { exact: true })).toBeVisible()
		await expect(panel.getByRole('link', { name })).toHaveCount(0)
	}
	await expect(panel.getByRole('link')).toHaveCount(1)
	await expect(panel.getByRole('link')).toHaveText('Alle aangesloten organisaties')

	const tint = await panel.getByTestId('nl-link-list').evaluate((el) => getComputedStyle(el).backgroundColor)
	expect(tint).not.toMatch(CLEAR)
	const ground = await page.locator('body').evaluate((el) => getComputedStyle(el).backgroundColor)
	expect(tint).not.toBe(ground)
})

test('"Neem contact met ons op" stands its two ways side by side with a note, an inline link and an outlined button', async ({ page }) => {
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
	expect(Number(await phone.evaluate((el) => getComputedStyle(el).fontWeight))).toBeGreaterThanOrEqual(600)
	const number = (await contact.getByText('088 000 0000 (voorbeeldnummer)').boundingBox())!
	const note = (await contact.getByText('werkdagen van 8.00 tot 18.00 uur').boundingBox())!
	expect(note.y, "the note sits under the number").toBeGreaterThan(number.y + 4)

	// "contactformulier" is the link, inside its own sentence; no {link} left.
	const link = contact.getByRole('link', { name: 'contactformulier', exact: true })
	await expect(link).toBeVisible()
	await expect(link.locator('xpath=..')).toContainText('Gebruik het contactformulier.')
	await expect(contact).not.toContainText('{link}')

	// An outlined button under both ways.
	const faq = page.getByTestId('widget-mo-start-25-faq').getByRole('link', { name: 'Veelgestelde vragen' })
	await expect(faq).toBeVisible()
	const faqBox = (await faq.boundingBox())!
	const listBox = (await contact.boundingBox())!
	expect(faqBox.y).toBeGreaterThanOrEqual(listBox.y + listBox.height - 1)
	const outline = await faq.evaluate((el) => ({ width: parseFloat(getComputedStyle(el).borderTopWidth), style: getComputedStyle(el).borderTopStyle }))
	expect(outline.width).toBeGreaterThanOrEqual(1)
	expect(outline.style).toBe('solid')
})
