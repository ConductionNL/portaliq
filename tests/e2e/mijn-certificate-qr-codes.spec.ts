/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A `qr` column (portal-contribution-contract): the detail card draws a code
 * only for an allowed address, encodes a site path as the full address on
 * the site's own origin, names the code for a screen reader, keeps it black
 * on white in dark mode and sends the value nowhere; the table opens the
 * code of one row on request; an empty offer draws nothing.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution page,
 * the detail card, the table and the code the site draws in the browser.
 *
 * What is routed, because learniq is not on the test instance: learniq's
 * contribution (`/portal/api/contributions`) and the participant's
 * certificates.
 *
 * The expected code is computed with the same encoder the site uses
 * (`encodeQr`), so "encodes exactly that address" is a comparison of the
 * drawn modules with the modules of the address.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-certificate-qr-codes
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { encodeQr } from '@conduction/nextcloud-vue/src/utils/qr.js'
import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

const OFFER =
	'openid-credential-offer://?credential_offer_uri=https%3A%2F%2Fexample.org%2Foffers%2F42'

const CERTIFICATES = {
	id: 'participantCertificates',
	register: 'learniq',
	schema: 'credential',
	scopeField: 'learner',
	label: 'Mijn certificaten',
	listable: true,
	fields: ['title', 'walletOfferUri'],
	columns: [
		{ field: 'title', label: 'Certificaat' },
		{
			field: 'walletOfferUri',
			label: 'Wallet',
			render: 'qr',
			linkLabel: 'Add to wallet',
		},
	],
}

/**
 * The path the site draws for a value: one run of dark modules per segment,
 * shifted by the four-module quiet zone (QrCode.vue).
 *
 * @param value The encoded text.
 */
function expectedPath(value: string): string {
	const symbol = encodeQr(value) as { modules: boolean[][] }
	const parts: string[] = []
	symbol.modules.forEach((row, r) => {
		let c = 0
		while (c < row.length) {
			if (!row[c]) {
				c++
				continue
			}
			const from = c
			while (c < row.length && row[c]) {
				c++
			}
			parts.push(`M${from + 4} ${r + 4}h${c - from}v1h-${c - from}z`)
		}
	})
	return parts.join('')
}

/**
 * Sign a participant in with learniq routed and open the certificates page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param rows The certificate rows.
 * @param detail Whether the page carries a detail card (else a table only).
 */
async function openCertificates(
	page: Page,
	request: APIRequestContext,
	rows: object[],
	detail: boolean,
): Promise<void> {
	const token = await devLogin(
		request,
		`subject-participant-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	const blocks: object[] = [
		{ type: 'collection', collection: 'participantCertificates' },
	]
	if (detail) {
		blocks.push({
			type: 'detail',
			collection: 'participantCertificates',
			fields: ['title', 'walletOfferUri'],
		})
	}
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'learniq',
						collections: [CERTIFICATES],
						actions: [],
						pages: [
							{
								id: 'certificaten',
								label: 'Mijn certificaten',
								blocks,
							},
						],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/learniq\/credential(\?.*)?$/,
		(route: Route) => route.fulfill({ json: { objects: rows } }),
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/learniq/certificaten')}`,
	)
}

/**
 * Choose a row and return the detail card.
 *
 * @param page The page.
 * @param title The row's title.
 */
async function choose(page: Page, title: string) {
	const table = page.getByTestId('contribution-page-collection').locator('table')
	await table
		.locator('tbody tr')
		.filter({ hasText: title })
		.locator('td')
		.first()
		.click()
	const card = page.getByTestId('detail-card')
	await expect(card).toContainText(title)
	return card
}

test.describe('certificate QR codes', () => {
	test('a wallet offer is drawn on the detail card as a code of exactly that address, with the link "Add to wallet", named for a screen reader', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-wallet-offer-is-drawn
		// @e2e portal-contribution-contract::a-screen-reader-hears-what-the-code-opens
		await openCertificates(
			page,
			request,
			[{ id: 'c1', title: 'BHV 2026', walletOfferUri: OFFER }],
			true,
		)
		const card = await choose(page, 'BHV 2026')

		const code = card.getByTestId('qr-code')
		await expect(code).toBeVisible()
		await expect(code.locator('path')).toHaveAttribute('d', expectedPath(OFFER))
		await expect(
			card.getByRole('img', {
				name: /^(QR code for|QR-code voor): Add to wallet$/,
			}),
		).toBeVisible()
		const link = card.getByTestId('qr-link')
		await expect(link).toHaveText('Add to wallet')
		await expect(link).toHaveAttribute('href', OFFER)
		await expect(card.getByTestId('qr-address')).toHaveText(OFFER)
	})

	test('a script address is drawn as text: no code and no link', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-script-address-is-never-drawn
		await openCertificates(
			page,
			request,
			[
				{
					id: 'c1',
					title: 'Kwaadaardig',
					walletOfferUri: 'javascript:alert(1)',
				},
			],
			true,
		)
		const card = await choose(page, 'Kwaadaardig')

		await expect(card.getByTestId('qr-text')).toHaveText('javascript:alert(1)')
		await expect(card.getByTestId('qr-code')).toHaveCount(0)
		await expect(card.getByTestId('qr-link')).toHaveCount(0)
		await expect(card.locator('a[href^="javascript:"]')).toHaveCount(0)
	})

	test("a site path is encoded as the full address on the site's own origin", async ({
		page,
		request,
		baseURL,
	}) => {
		// @e2e portal-contribution-contract::a-path-becomes-a-full-address
		await openCertificates(
			page,
			request,
			[{ id: 'c1', title: 'Zaak 123', walletOfferUri: '/zaken/123' }],
			true,
		)
		const card = await choose(page, 'Zaak 123')

		const full = `${new URL(baseURL as string).origin}/zaken/123`
		await expect(card.getByTestId('qr-address')).toHaveText(full)
		await expect(card.getByTestId('qr-code').locator('path')).toHaveAttribute(
			'd',
			expectedPath(full),
		)
	})

	test('a certificate without an offer has an empty wallet cell without a button', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::no-offer-no-code
		await openCertificates(
			page,
			request,
			[
				{ id: 'c1', title: 'VCA 2025', walletOfferUri: '' },
				{ id: 'c2', title: 'BHV 2026', walletOfferUri: OFFER },
			],
			false,
		)

		const rows = page
			.getByTestId('contribution-page-collection')
			.locator('tbody tr')
		const empty = rows.filter({ hasText: 'VCA 2025' })
		await expect(empty).toBeVisible()
		await expect(empty.getByTestId('qr-toggle')).toHaveCount(0)
		await expect(empty.getByTestId('qr-link')).toHaveCount(0)
		// The wallet cell is the second column: empty, and no button in it.
		const cell = empty.locator('td').nth(1)
		await expect(cell).toHaveText('')
		await expect(cell.locator('button, a, svg')).toHaveCount(0)
		await expect(
			rows.filter({ hasText: 'BHV 2026' }).getByTestId('qr-toggle'),
		).toHaveCount(1)
	})

	test('"Show QR code" opens one row\'s code, address and caption, then reads "Hide QR code"', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-participant-opens-the-code-from-the-table
		const second =
			'openid-credential-offer://?credential_offer_uri=https%3A%2F%2Fexample.org%2Foffers%2F43'
		await openCertificates(
			page,
			request,
			[
				{ id: 'c1', title: 'BHV 2026', walletOfferUri: OFFER },
				{ id: 'c2', title: 'EHBO 2026', walletOfferUri: second },
			],
			false,
		)

		const rows = page
			.getByTestId('contribution-page-collection')
			.locator('tbody tr')
		const first = rows.filter({ hasText: 'BHV 2026' })
		const other = rows.filter({ hasText: 'EHBO 2026' })
		const toggle = first.getByTestId('qr-toggle')
		await expect(toggle).toHaveAttribute('aria-expanded', 'false')
		await expect(first.getByTestId('qr-code')).toHaveCount(0)
		await toggle.click()

		await expect(first.getByTestId('qr-code')).toBeVisible()
		await expect(first.getByTestId('qr-address')).toHaveText(OFFER)
		await expect(first.locator('.pq-qr-value__caption')).not.toBeEmpty()
		await expect(toggle).toHaveAttribute('aria-expanded', 'true')
		await expect(toggle).toHaveText(/QR/)
		await expect(other.getByTestId('qr-code')).toHaveCount(0)
	})

	test.describe('in dark mode', () => {
		test.use({ colorScheme: 'dark' })

		test('the code keeps a white field and black modules, and the value leaves the page in no request', async ({
			page,
			request,
		}) => {
			// @e2e portal-contribution-contract::dark-mode-does-not-invert-the-code
			// @e2e portal-contribution-contract::nothing-leaves-the-page
			const sent: string[] = []
			page.on('request', (outgoing) =>
				sent.push(`${outgoing.url()} ${outgoing.postData() ?? ''}`),
			)
			await openCertificates(
				page,
				request,
				[{ id: 'c1', title: 'BHV 2026', walletOfferUri: OFFER }],
				true,
			)
			const card = await choose(page, 'BHV 2026')

			const code = card.getByTestId('qr-code')
			await expect(code).toBeVisible()
			expect(
				await page.evaluate(
					() => matchMedia('(prefers-color-scheme: dark)').matches,
				),
			).toBe(true)
			const paint = await code.evaluate((svg) => ({
				field: getComputedStyle(svg.querySelector('rect') as Element).fill,
				modules: getComputedStyle(svg.querySelector('path') as Element).fill,
				filter: getComputedStyle(svg).filter,
			}))
			expect(paint.field).toBe('rgb(255, 255, 255)')
			expect(paint.modules).toBe('rgb(0, 0, 0)')
			expect(paint.filter).toBe('none')

			const encoded = encodeURIComponent(OFFER)
			for (const line of sent) {
				expect(
					line.includes(OFFER)
						|| line.includes(encoded)
						|| line.includes('offers%2F42'),
					line,
				).toBe(false)
			}
		})
	})
})
