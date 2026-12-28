/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Mijn Zuidwaard's invoices (portal-contribution-contract, board
 * zuidwaard/PtInvoices and the Facturen card of zuidwaard/PtOverview): Wilma
 * Brands opens Facturen and reads her open thermostat invoice of € 185 with
 * its lines, its pay card and how to transfer it; beside it "Al je facturen"
 * with a lead, both invoices by what they are for and the sums, her proofs of
 * payment and the accounts team's note. On her overview the Facturen card
 * lists the same invoices with their amounts and status.
 *
 * What is real: shillinq's own contribution (shillinq is enabled on the test
 * instance, so `/portal/api/contributions` answers with its `salesInvoices`
 * collection: `lead`, `sums`, `detailNotes`, `detailAction`, the `lines`
 * format of `invoiceLines`, the `pay` row action and the `invoicesOnOverview`
 * home section), the mijn-zuidwaard example site (installed through the admin
 * API when the instance lacks it) with its blockLayout, blockNotes and
 * resident menu, the dev sign-in and the site's own drawing of all of it.
 *
 * What is routed, because Wilma's customer card comes from the zuidwaard
 * example set across pipelinq, planninq and shillinq, which the test instance
 * does not carry: Wilma's two invoices (shillinq's ARInvoice rows, the values
 * of shillinq's zuidwaard example set with fixed dates) and their papers.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-zuidwaard-invoices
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
const FACTUREN = '/mijn/shillinq/salesInvoices'

const ACCOUNT = {
	paymentAccountId: 'NL00DEMO0000001200',
	paymentAccountName: 'Zuidwaard Installatietechniek B.V.',
}

/** Wilma's open invoice for the thermostat (shillinq zuidwaard set). */
const THERMOSTAT = {
	id: 'inv-0318',
	uuid: 'inv-0318',
	invoiceNumber: 'VF-2026-0318',
	invoiceType: 'standard',
	invoiceDate: '2026-12-01',
	dueDate: '2026-12-15',
	netAmount: 152.89,
	vatAmount: 32.11,
	grossAmount: 185,
	currency: 'EUR',
	...ACCOUNT,
	lifecycleState: 'issued',
	invoiceLines: [
		{
			lineId: '1',
			itemName:
				'Thermostaat extra zone slaapkamer, meerwerk bij de warmtepomp Dijkweg 14',
			quantity: 1,
			netPrice: 152.89,
			netAmount: 152.89,
		},
	],
}

/** Wilma's paid down payment (shillinq zuidwaard set). */
const DOWN_PAYMENT = {
	id: 'inv-0288',
	uuid: 'inv-0288',
	invoiceNumber: 'VF-2026-0288',
	invoiceType: 'standard',
	invoiceDate: '2026-11-07',
	dueDate: '2026-11-21',
	netAmount: 5421.49,
	vatAmount: 1138.51,
	grossAmount: 6560,
	currency: 'EUR',
	...ACCOUNT,
	lifecycleState: 'paid',
	invoiceLines: [
		{
			lineId: '1',
			itemName: 'Aanbetaling 40% warmtepomp Dijkweg 14, offerte OFF-2026-0146',
			quantity: 1,
			netPrice: 5421.49,
			netAmount: 5421.49,
		},
	],
}

/** The papers of each invoice. */
const PAPERS: Record<string, Array<Record<string, unknown>>> = {
	'inv-0318': [
		{
			id: 'd-0318',
			title: 'Factuur VF-2026-0318.pdf',
			mimeType: 'application/pdf',
			size: 48000,
			createdAt: '2026-12-01',
		},
	],
	'inv-0288': [
		{
			id: 'd-0288',
			title: 'Betaalbewijs VF-2026-0288.pdf',
			mimeType: 'application/pdf',
			size: 31000,
			createdAt: '2026-11-12',
		},
	],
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
 * Sign Wilma in as shillinq's customer, with her invoices and papers routed.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param rows The invoices shillinq answers.
 */
async function signInAsWilma(
	page: Page,
	request: APIRequestContext,
	rows: Array<Record<string, unknown>> = [THERMOSTAT, DOWN_PAYMENT],
): Promise<void> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-zuidwaard-wilma-${Date.now()}`,
		'customer',
		'dev-org',
	)
	await seedSiteSession(page, token)

	// shillinq's contribution stays real; make sure it is there at all, so a
	// missing provider fails here and not as an empty page further on.
	const contributions = await request.get(
		'/apps/portaliq/portal/api/contributions',
		{ headers: { Authorization: `Bearer ${token}` } },
	)
	expect(contributions.ok()).toBeTruthy()
	const shillinq = ((await contributions.json()).contributions || []).find(
		(c: { app: string }) => c.app === 'shillinq',
	)
	expect(shillinq, 'shillinq must be enabled and contribute').toBeTruthy()

	await page.route(
		'**/portal/api/collections/shillinq/ARInvoice?*',
		(route: Route) =>
			route.fulfill({
				json: { register: 'shillinq', schema: 'ARInvoice', objects: rows },
			}),
	)
	await page.route(
		'**/portal/api/collections/shillinq/ARInvoice/*/documents*',
		(route: Route) => {
			const id =
				new URL(route.request().url()).pathname.split('/').at(-2) || ''
			return route.fulfill({
				json: { label: 'Documenten', documents: PAPERS[id] || [] },
			})
		},
	)
}

/**
 * Open a route of the site.
 *
 * @param page The page.
 * @param route The in-site route.
 */
async function open(page: Page, route: string): Promise<void> {
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(route)}`,
	)
}

/**
 * The section a heading names: the nearest element holding the heading.
 *
 * @param page The page.
 * @param name The heading.
 * @return The section.
 */
function sectionOf(page: Page, name: string): Locator {
	return page
		.locator('section, aside, article, div')
		.filter({ has: page.getByRole('heading', { name, exact: true }) })
		.last()
}

test.describe('Mijn Zuidwaard invoices', () => {
	test('Facturen opens on the open invoice with its lines, pay card and transfer note', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::mijn-zuidwaards-invoices-open-on-the-open-invoice
		// @e2e portal-contribution-contract::an-invoices-lines-read-as-a-table-with-subtotal-vat-and-total
		// @e2e portal-contribution-contract::an-open-invoice-in-mijn-zuidwaard-says-how-to-transfer-it
		// @e2e portal-contribution-contract::an-open-invoice-in-mijn-zuidwaard-offers-to-pay-it-through-ideal
		await signInAsWilma(page, request)
		await open(page, FACTUREN)

		// Without a click: the open invoice is on the card, and marked in the list.
		const card = page.getByTestId('detail-card').first()
		await expect(card).toContainText('VF-2026-0318')
		await expect(card).toContainText('Open')
		const openRow = page
			.getByTestId('collection-list-row')
			.filter({ hasText: 'VF-2026-0318' })
		await expect(openRow).toHaveAttribute('aria-current', 'true')
		await expect(
			page
				.getByTestId('collection-list-row')
				.filter({ hasText: 'VF-2026-0288' }),
		).not.toHaveAttribute('aria-current', 'true')

		// The lines as a table with subtotal, VAT and total.
		const lines = card.getByRole('table')
		await expect(lines).toBeVisible()
		for (const head of ['Omschrijving', 'Aantal', 'Prijs', 'Bedrag']) {
			await expect(
				lines.getByRole('columnheader', { name: head }),
			).toBeVisible()
		}
		const line = lines
			.getByRole('row')
			.filter({ hasText: 'Thermostaat extra zone' })
		await expect(line).toHaveCount(1)
		await expect(line).toContainText('€ 152,89')
		const totals = card.getByTestId('detail-card-total')
		await expect(totals).toHaveCount(3)
		await expect(totals.nth(0)).toContainText(/Subtotaal\s*€\s152,89/)
		await expect(totals.nth(1)).toContainText(/BTW\s*€\s32,11/)
		await expect(totals.nth(2)).toContainText(/Totaal\s*€\s185,00/)
		// ... and no longer as one run of raw parts among the facts.
		await expect(card).not.toContainText('itemName')
		await expect(card).not.toContainText('[object Object]')

		// The pay card: heading, line, button and the portal's iDEAL note.
		const pay = page.getByTestId('detail-card-action')
		await expect(pay).toHaveCount(1)
		await expect(pay).toContainText('Betalen')
		await expect(pay).toContainText(
			'veilig via iDEAL, je ziet de betaling meteen terug in dit portaal',
		)
		await expect(
			pay.getByRole('button', { name: 'Betaal € 185,00 met iDEAL' }),
		).toBeVisible()
		await expect(pay).toContainText('Zuidwaard rekent geen kosten voor iDEAL.')
		// The note with place: action stands on the card, not under the block too.
		await expect(
			page.getByText('Zuidwaard rekent geen kosten voor iDEAL.'),
		).toHaveCount(1)

		// How to transfer it, with the account number in groups of four.
		const note = page
			.getByTestId('detail-card-note')
			.filter({ hasText: 'Liever zelf overmaken?' })
		await expect(note).toHaveCount(1)
		await expect(note).toContainText(
			'Maak € 185,00 over naar NL00 DEMO 0000 0012 00 op naam van Zuidwaard Installatietechniek B.V., onder vermelding van VF-2026-0318.',
		)

		// Its own papers under it.
		await expect(page.getByText('Factuur VF-2026-0318.pdf')).toBeVisible()
	})

	test('the pay button opens the same Nu betalen step as the row, once', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::an-open-invoice-in-mijn-zuidwaard-offers-to-pay-it-through-ideal
		await signInAsWilma(page, request)
		await open(page, FACTUREN)

		await expect(page.getByText('Nu betalen')).toHaveCount(0)
		await page.getByRole('button', { name: 'Betaal € 185,00 met iDEAL' }).click()
		await expect(page.getByText('Nu betalen', { exact: true })).toHaveCount(1)
		await expect(page.getByRole('button', { name: 'Verder' })).toBeVisible()
		await page.getByRole('button', { name: 'Annuleren' }).click()
		await expect(page.getByText('Nu betalen', { exact: true })).toHaveCount(0)
	})

	test('picking the paid down payment shows it without pay card or transfer note', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::mijn-zuidwaards-invoices-open-on-the-open-invoice
		// @e2e portal-contribution-contract::an-open-invoice-in-mijn-zuidwaard-says-how-to-transfer-it
		await signInAsWilma(page, request)
		await open(page, FACTUREN)
		await expect(page.getByTestId('detail-card-action')).toHaveCount(1)

		const paidRow = page
			.getByTestId('collection-list-row')
			.filter({ hasText: 'VF-2026-0288' })
		await paidRow.getByTestId('collection-list-open').click()

		const card = page.getByTestId('detail-card').first()
		await expect(card).toContainText('VF-2026-0288')
		await expect(card).toContainText('Betaald')
		await expect(card).toContainText('€ 6.560,00')
		await expect(paidRow).toHaveAttribute('aria-current', 'true')
		await expect(page.getByTestId('detail-card-action')).toHaveCount(0)
		await expect(page.getByText('Liever zelf overmaken?')).toHaveCount(0)
		await expect(page.getByRole('button', { name: /met iDEAL/ })).toHaveCount(0)
	})

	test('Al je facturen in the side column: lead, rows by what they are for, sums', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::board-zuidwaardptinvoices-al-je-facturen
		// @e2e portal-contribution-contract::mijn-zuidwaards-invoice-list-says-what-is-open
		// @e2e portal-contribution-contract::mijn-zuidwaards-invoice-list-says-what-is-paid-and-what-is-still-to-pay
		// @e2e portal-contribution-contract::mijn-zuidwaards-invoices-in-two-columns-as-board-zuidwaardptinvoices
		await signInAsWilma(page, request)
		await open(page, FACTUREN)

		const listHeading = page.getByRole('heading', { name: 'Al je facturen' })
		await expect(listHeading).toBeVisible()

		// The lead above the list.
		const lead = page.getByTestId('collection-table-lead')
		await expect(lead).toHaveText(
			'Eén factuur staat open: € 185,00, factuur VF-2026-0318, te betalen voor 15-12-2026.',
		)

		// Each invoice by what it is for, its number and dates, amount over pill.
		const rows = page.getByTestId('collection-list-row')
		await expect(rows).toHaveCount(2)
		const open0318 = rows.filter({ hasText: 'VF-2026-0318' })
		await expect(open0318).toContainText(
			'Thermostaat extra zone slaapkamer, meerwerk bij de warmtepomp Dijkweg 14',
		)
		await expect(open0318).toContainText(
			'factuur VF-2026-0318 · 1 december · betalen voor 15 december',
		)
		await expect(open0318).toContainText('€ 185,00')
		await expect(open0318).toContainText('Open')
		const paid0288 = rows.filter({ hasText: 'VF-2026-0288' })
		await expect(paid0288).toContainText(
			'Aanbetaling 40% warmtepomp Dijkweg 14, offerte OFF-2026-0146',
		)
		// A paid invoice's line has no "betalen voor".
		await expect(paid0288).toContainText('factuur VF-2026-0288 · 7 november')
		await expect(paid0288).not.toContainText('betalen voor')
		await expect(paid0288).toContainText('€ 6.560,00')
		await expect(paid0288).toContainText('Betaald')

		// The sums close the list.
		const sums = page.getByTestId('collection-table-sum')
		await expect(sums).toHaveCount(2)
		await expect(sums.nth(0)).toContainText(/Betaald tot nu toe\s*€\s6\.560,00/)
		await expect(sums.nth(1)).toContainText(/Nog te betalen\s*€\s185,00/)

		// Two columns: the invoice and its papers in the main column; the list,
		// the proofs of payment and the accounts note in the side column.
		const card = page.getByTestId('detail-card').first()
		const cardBox = (await card.boundingBox())!
		const listBox = (await listHeading.boundingBox())!
		expect(listBox.x).toBeGreaterThan(cardBox.x + cardBox.width - 1)
		for (const aside of ['Betaalbewijzen', 'Vragen over een factuur?']) {
			const box = (await page
				.getByRole('heading', { name: aside, exact: true })
				.boundingBox())!
			expect(box.x, `${aside} stands in the side column`).toBeGreaterThan(
				cardBox.x + cardBox.width - 1,
			)
		}
		const papersHeading = page.getByRole('heading', {
			name: 'Documenten',
			exact: true,
		})
		const papersBox = (await papersHeading.boundingBox())!
		expect(papersBox.x).toBeLessThan(cardBox.x + cardBox.width)
		expect(papersBox.y).toBeGreaterThan(cardBox.y)
		await expect(sectionOf(page, 'Vragen over een factuur?')).toContainText(
			'Femke Stam van de administratie helpt je.',
		)
		// The proofs of payment gather the paid invoice's paper.
		await expect(page.getByText('Betaalbewijs VF-2026-0288.pdf')).toBeVisible()

		// Picking an invoice in the list opens it in the main column.
		await paid0288.getByTestId('collection-list-open').click()
		await expect(card).toContainText('VF-2026-0288')
	})

	test('in English the side column reads its own words', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::mijn-zuidwaards-invoices-in-two-columns-as-board-zuidwaardptinvoices
		await signInAsWilma(page, request)
		await open(page, FACTUREN)
		await expect(
			page.getByRole('heading', { name: 'Al je facturen' }),
		).toBeVisible()
		await page.getByRole('link', { name: 'English', exact: true }).click()

		for (const heading of [
			'All your invoices',
			'Proofs of payment',
			'Questions about an invoice?',
		]) {
			await expect(
				page.getByRole('heading', { name: heading, exact: true }),
			).toBeVisible()
		}
		await expect(
			page.getByRole('heading', { name: 'Al je facturen' }),
		).toHaveCount(0)
	})

	test('the Facturen card on the overview: titled by what each is for, amount and status', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::wilmas-open-invoice-on-mijn-zuidwaard
		// @e2e portal-contribution-contract::wilmas-invoices-on-mijn-zuidwaard
		// @e2e portal-contribution-contract::wilmas-invoice-titled-by-what-it-is-for
		await page.clock.setFixedTime(new Date('2026-12-03T09:00:00'))
		const NO_LINES = {
			...DOWN_PAYMENT,
			id: 'inv-0201',
			uuid: 'inv-0201',
			invoiceNumber: 'VF-2026-0201',
			invoiceDate: '2026-10-02',
			invoiceLines: [],
		}
		await signInAsWilma(page, request, [THERMOSTAT, DOWN_PAYMENT, NO_LINES])
		await open(page, '/mijn')

		const facturen = page.getByRole('heading', { name: 'Facturen', exact: true })
		await expect(facturen).toBeVisible()
		const card = page.getByTestId('mijn-date-rows').filter({ has: facturen })

		// The open invoice: titled by its line, its number and dates under it,
		// the amount over "Open".
		const open0318 = card
			.getByTestId('mijn-date-row')
			.filter({ hasText: 'factuur VF-2026-0318' })
		await expect(open0318).toHaveCount(1)
		await expect(open0318).toContainText(
			'Thermostaat extra zone slaapkamer, meerwerk bij de warmtepomp Dijkweg 14',
		)
		await expect(open0318).toContainText(
			'factuur VF-2026-0318 · 1 december · betalen voor 15 december',
		)
		await expect(open0318).toContainText('€ 185,00')
		await expect(open0318).toContainText('Open')

		// The paid one: no due date in its line.
		await expect(card).toContainText('factuur VF-2026-0288 · 7 november')
		await expect(card).toContainText('€ 6.560,00')
		await expect(card).toContainText('Betaald')

		// An invoice without lines is titled by its number.
		await expect(card).toContainText('VF-2026-0201')
		await expect(card).toContainText('factuur VF-2026-0201 · 2 oktober')
	})
})
