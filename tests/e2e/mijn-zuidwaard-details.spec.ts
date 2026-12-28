/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Mijn gegevens on Mijn Zuidwaard (portal-contribution-contract, board
 * zuidwaard/PtAccount): Wilma Brands reads her customer line above the
 * heading, the portal's sentence under it, shillinq's Contactgegevens card
 * with her address as one postal line and the portal's note on changing the
 * e-mail address, the "Betalen en facturen" card with her refund account in
 * groups of four and her payment term in its own words, the direct-debit
 * note under it, and the portal's privacy card at the end of the page.
 *
 * What is real: shillinq's own contribution (shillinq is enabled on the test
 * instance: `customerLineOnDetails`, `contactOnDetails` and
 * `billingOnDetails`, with their `fieldConfigs`, templates and `months`), the
 * mijn-zuidwaard example site (installed through the admin API when the
 * instance lacks it) with its `detailsIntro`, `blockNotes` and `detailsCards`,
 * the dev sign-in and the site's own drawing of all of it.
 *
 * What is routed, because Wilma's customer card comes from the zuidwaard
 * example set across pipelinq, planninq and shillinq, which the test instance
 * does not carry: her shillinq CustomerMaster (the values of shillinq's
 * zuidwaard example set), answered per collection with only the fields that
 * collection projects, as the server does.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-zuidwaard-details
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Locator, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = 'mijn-zuidwaard'
const ADMIN = Buffer.from('admin:admin').toString('base64')
const DETAILS = '/mijn/details'

/** Wilma's debtor card (shillinq zuidwaard set). */
const WILMA: Record<string, unknown> = {
	id: 'cm-wilma',
	customerId: 'DEB-2017',
	customerNumber: 'K-2024-0388',
	customerSince: '2024-06-12',
	legalName: 'Wilma Brands',
	email: 'wilma.brands@mail.example',
	telephone: '06 1234 5678',
	contactPreference: 'overdag per sms, na 18.00 uur bellen',
	address: {
		street: 'Dijkweg',
		houseNumber: '14',
		postcode: '2999DA',
		city: 'Zuiddrecht',
		country: 'NL',
	},
	iban: 'NL98BANK0000123456',
	ibanHolder: 'W. Brands',
	paymentTermDays: 14,
	deliveryMethod: 'email',
	language: 'nl',
}

/**
 * Install the example site through the admin API when it is not there yet.
 *
 * @param request The request fixture.
 */
async function ensureSite(request: APIRequestContext): Promise<void> {
	const site = await request.get(
		`/apps/portaliq/api/content/site?portal=${PORTAL}`,
	)
	if (site.ok() && (await site.json()).slug === PORTAL) {
		return
	}
	const res = await request.post(
		`/apps/portaliq/api/example-sites/${PORTAL}/install`,
		{
			headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		},
	)
	expect(res.ok(), `example site ${PORTAL} must install`).toBeTruthy()
}

/**
 * Sign Wilma in as shillinq's customer, her debtor card routed per collection.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param master Wilma's debtor card.
 */
async function signInAsWilma(
	page: Page,
	request: APIRequestContext,
	master: Record<string, unknown> = WILMA,
): Promise<void> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-zuidwaard-wilma-${Date.now()}`,
		'customer',
		'dev-org',
	)
	await seedSiteSession(page, token)

	// shillinq's contribution stays real: read the fields each collection
	// projects from it, and fail here when shillinq does not contribute.
	const contributions = await request.get(
		'/apps/portaliq/portal/api/contributions',
		{ headers: { Authorization: `Bearer ${token}` } },
	)
	expect(contributions.ok()).toBeTruthy()
	const shillinq = ((await contributions.json()).contributions || []).find(
		(c: { app: string }) => c.app === 'shillinq',
	)
	expect(shillinq, 'shillinq must be enabled and contribute').toBeTruthy()
	const projected: Record<string, string[]> = {}
	for (const collection of shillinq.collections) {
		projected[collection.id] = collection.fields || []
	}
	expect(projected.myBilling).toContain('iban')

	await page.route(
		'**/portal/api/collections/shillinq/CustomerMaster**',
		(route: Route) => {
			const collection =
				new URL(route.request().url()).searchParams.get('collection') || ''
			const fields = projected[collection] || []
			const row: Record<string, unknown> = { id: master.id, uuid: master.id }
			for (const field of fields) {
				if (field in master) {
					row[field] = master[field]
				}
			}
			return route.fulfill({
				json: {
					register: 'shillinq',
					schema: 'CustomerMaster',
					objects: [row],
				},
			})
		},
	)
}

/**
 * Open Mijn gegevens.
 *
 * @param page The page.
 */
async function openDetails(page: Page): Promise<void> {
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(DETAILS)}`,
	)
	await expect(
		page.getByRole('heading', { name: 'Mijn gegevens', exact: true }).last(),
	).toBeVisible()
}

/**
 * The card a heading names.
 *
 * @param page The page.
 * @param name The heading.
 * @return The card.
 */
function cardOf(page: Page, name: string): Locator {
	return page
		.locator('section, article, div')
		.filter({ has: page.getByRole('heading', { name, exact: true }) })
		.last()
}

/**
 * The detail card a heading names.
 *
 * @param page The page.
 * @param name The card's heading.
 * @return The card.
 */
function detailCard(page: Page, name: string): Locator {
	return page
		.getByTestId('detail-card')
		.filter({ has: page.getByRole('heading', { name, exact: true }) })
}

test.describe('Mijn gegevens on Mijn Zuidwaard', () => {
	test('the customer line above the heading, the sentence under it', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::wilmas-customer-line-opens-mijn-gegevens
		// @e2e portal-contribution-contract::customer-since-june-2024
		// @e2e portal-contribution-contract::board-zuidwaardptaccount
		await signInAsWilma(page, request)
		await openDetails(page)

		const line = page.getByText(
			'Klant sinds juni 2024 · klantnummer K-2024-0388',
			{ exact: true },
		)
		await expect(line).toBeVisible()
		// Its month and year, not the day.
		await expect(page.getByText(/12-6-2024|12 juni 2024/)).toHaveCount(0)

		const heading = page
			.getByRole('heading', { name: 'Mijn gegevens', exact: true })
			.last()
		const lineBox = (await line.boundingBox())!
		const headingBox = (await heading.boundingBox())!
		// Right above the heading.
		expect(lineBox.y + lineBox.height).toBeLessThanOrEqual(headingBox.y + 1)
		expect(headingBox.y - (lineBox.y + lineBox.height)).toBeLessThan(60)
		// A muted line: smaller than the heading.
		const size = (l: Locator) =>
			l.evaluate((el) => parseFloat(getComputedStyle(el).fontSize))
		expect(await size(line)).toBeLessThan(await size(heading))

		const intro = page.getByText(
			'Zo kennen wij je. Klopt er iets niet? Pas het hier aan, dan gebruiken we het meteen voor je afspraken, facturen en berichten.',
		)
		await expect(intro).toBeVisible()
		expect((await intro.boundingBox())!.y).toBeGreaterThan(headingBox.y)
	})

	test('Contactgegevens: the address as one postal line, the e-mail note under the card', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::an-address-reads-as-one-postal-line
		// @e2e portal-contribution-contract::how-to-change-the-e-mail-address-under-the-contact-card
		await signInAsWilma(page, request)
		await openDetails(page)

		const contact = detailCard(page, 'Contactgegevens')
		await expect(contact).toContainText(/Adres\s*Dijkweg 14, 2999 DA Zuiddrecht/)
		await expect(contact).not.toContainText('2999DA')
		await expect(contact).not.toContainText('[object Object]')
		await expect(contact).toContainText(/Taal\s*Nederlands/)

		const note = page.getByText(
			'Ander e-mailadres? Bel of mail ons, dan passen wij het aan.',
		)
		await expect(note).toHaveCount(1)
		const contactHeading = page.getByRole('heading', {
			name: 'Contactgegevens',
			exact: true,
		})
		const billingHeading = page.getByRole('heading', {
			name: 'Betalen en facturen',
			exact: true,
		})
		const noteY = (await note.boundingBox())!.y
		expect(noteY).toBeGreaterThan((await contactHeading.boundingBox())!.y)
		expect(noteY).toBeLessThan((await billingHeading.boundingBox())!.y)

		await page.getByRole('link', { name: 'English', exact: true }).click()
		await expect(
			page.getByText(
				'Different e-mail address? Call or e-mail us and we change it for you.',
			),
		).toBeVisible()
		await expect(
			page.getByText(
				'Ander e-mailadres? Bel of mail ons, dan passen wij het aan.',
			),
		).toHaveCount(0)
	})

	test('Betalen en facturen: refund account, payment term, the direct-debit note', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::board-zuidwaardptaccount-the-refund-account
		// @e2e portal-contribution-contract::a-payment-term-reads-in-its-own-words-on-the-detail-card
		// @e2e portal-contribution-contract::the-direct-debit-under-the-payment-card
		await signInAsWilma(page, request)
		await openDetails(page)

		const billing = detailCard(page, 'Betalen en facturen')
		await expect(billing).toContainText(
			/Rekening voor terugbetalingen\s*NL98 BANK 0000 1234 56 · W\. Brands/,
		)
		await expect(billing).toContainText(
			/Betaaltermijn\s*14 dagen · iDEAL of overmaken/,
		)
		await expect(billing).toContainText(
			/Facturen ontvang je\s*in dit portaal en per e-mail, als pdf/,
		)
		await expect(billing).not.toContainText('NL98BANK0000123456')

		const debit = page.getByText(
			'Een automatische incasso hoort bij een onderhoudscontract. Kies je na de oplevering voor Basis of Zeker, dan regel je hem daar.',
		)
		await expect(debit).toHaveCount(1)
		const billingHeading = page.getByRole('heading', {
			name: 'Betalen en facturen',
			exact: true,
		})
		expect((await debit.boundingBox())!.y).toBeGreaterThan(
			(await billingHeading.boundingBox())!.y,
		)
	})

	test('without a holder the refund account reads alone', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::no-name-on-the-account
		const { ibanHolder: _holder, ...withoutHolder } = WILMA
		await signInAsWilma(page, request, withoutHolder)
		await openDetails(page)

		const billing = detailCard(page, 'Betalen en facturen')
		await expect(billing).toContainText(
			/Rekening voor terugbetalingen\s*NL98 BANK 0000 1234 56/,
		)
		await expect(billing).not.toContainText('NL98 BANK 0000 1234 56 ·')
		await expect(billing).not.toContainText('{ibanHolder}')
	})

	test('the page ends with the privacy card, its rows opening their pages', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::board-zuidwaardptaccount-je-gegevens-en-privacy
		await signInAsWilma(page, request)
		await openDetails(page)

		const privacy = page.getByRole('heading', {
			name: 'Je gegevens en privacy',
			exact: true,
		})
		await expect(privacy).toBeVisible()
		// The last card of the page.
		const headings = page.locator('main').getByRole('heading')
		await expect(headings.last()).toHaveText('Je gegevens en privacy')

		const card = cardOf(page, 'Je gegevens en privacy')
		await expect(card).toContainText(
			'Wat we bewaren en hoelang staat in de privacyverklaring. Vragen? Mail privacy@zuidwaard.example.',
		)
		await expect(
			card.getByRole('link', { name: 'privacyverklaring', exact: true }),
		).toBeVisible()

		await card.getByRole('link', { name: /Wie wat ziet/ }).click()
		expect(decodeURIComponent(page.url())).toContain('/privacy')

		await openDetails(page)
		await cardOf(page, 'Je gegevens en privacy')
			.getByRole('link', { name: /Vraag om verwijdering/ })
			.click()
		expect(decodeURIComponent(page.url())).toContain('/contact')

		await openDetails(page)
		await page.getByRole('link', { name: 'English', exact: true }).click()
		await expect(
			page.getByRole('heading', {
				name: 'Your data and privacy',
				exact: true,
			}),
		).toBeVisible()
		const english = cardOf(page, 'Your data and privacy')
		await expect(english).toContainText('Who sees what')
		await expect(
			english.getByRole('link', { name: 'privacy statement', exact: true }),
		).toBeVisible()
	})
})
