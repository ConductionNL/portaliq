/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The maintenance contract under the installations (portal-contribution-contract,
 * a portal may place its own note under a contributed block): on Mijn
 * Zuidwaard, Wilma Brands opens /mijn and reads, under "Je installaties",
 * the portal's note "Onderhoudscontract" with its text and the link
 * "Vergelijk Basis en Zeker", which opens /onderhoudscontract in the site.
 *
 * What is real: the mijn-zuidwaard example site (installed through the admin
 * API when the instance lacks it, or `occ portaliq:example-site:install
 * mijn-zuidwaard`), so its `blockNotes` come normalised from the server and
 * its /onderhoudscontract page is the published one.
 *
 * What is routed, because planninq is not on the test instance: planninq's
 * contribution (`/portal/api/contributions`), in the shape
 * planninq's PortalContributionProvider declares its client overview
 * (the installations as a rows block on the home page), and Wilma's one
 * installation (`/portal/api/collections/planninq/installation`).
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-zuidwaard-maintenance-contract-note
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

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

/** planninq's installations, as its contribution declares the collection. */
const INSTALLATIONS = {
	id: 'clientInstallations',
	register: 'planninq',
	schema: 'installation',
	scopeField: 'client',
	label: 'Je installaties',
	listable: true,
	fields: [
		'title',
		'address',
		'status',
		'installedOn',
		'inServiceFrom',
		'warrantyYears',
		'note',
	],
	fieldConfigs: {
		status: {
			valueLabels: {
				planned: 'Gepland',
				installing: 'Wordt geplaatst',
				in_use: 'In gebruik',
				out_of_use: 'Buiten gebruik',
			},
		},
	},
}

/** Wilma's heat pump, being installed. */
const HEAT_PUMP = {
	id: 'inst-1',
	title: 'Warmtepomp lucht-water 8 kW',
	address: 'Kanaalweg 14, Zuidwaard',
	status: 'installing',
	installedOn: '',
	inServiceFrom: '2026-12-18',
	warrantyYears: 7,
	note: '',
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
 * Sign Wilma in, with planninq's overview and her installation routed.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param rows The installations planninq answers.
 */
async function signInAsWilma(
	page: Page,
	request: APIRequestContext,
	rows: Array<Record<string, unknown>>,
): Promise<void> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-zuidwaard-wilma-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'planninq',
						collections: [INSTALLATIONS],
						actions: [],
						pages: [
							{
								id: 'clientOverview',
								label: 'Overzicht',
								home: true,
								menu: false,
								blocks: [
									{ type: 'greeting' },
									{
										type: 'collection',
										collection: 'clientInstallations',
										label: 'Je installaties',
										display: 'rows',
										titleFields: ['title'],
										statusField: 'status',
										subtitleTemplate:
											'{address} · in gebruik vanaf {inServiceFrom} · {warrantyYears} jaar garantie',
										hideWhenEmpty: true,
									},
								],
							},
						],
					},
				],
			},
		}),
	)
	await page.route('**/portal/api/collections/planninq/installation*', (route) =>
		route.fulfill({ json: { objects: rows } }),
	)
}

test.describe('the maintenance contract under the installations', () => {
	test('Wilma reads Onderhoudscontract under Je installaties, and its link opens the page', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-maintenance-contract-under-the-installations
		await signInAsWilma(page, request, [HEAT_PUMP])
		await page.goto(
			`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn')}`,
		)

		const heading = page.getByRole('heading', { name: 'Je installaties' })
		await expect(heading).toBeVisible()
		await expect(page.getByText('Warmtepomp lucht-water 8 kW')).toBeVisible()

		const note = page.getByTestId('mijn-block-note')
		await expect(note).toHaveCount(1)
		await expect(note).toContainText('Onderhoudscontract')
		await expect(note).toContainText(
			'Na de oplevering kun je kiezen voor Basis (jaarlijkse beurt, € 165) of Zeker',
		)
		// Under the installations: the note stands below the block's heading
		// and its row.
		const headingBox = await heading.boundingBox()
		const rowBox = await page
			.getByText('Warmtepomp lucht-water 8 kW')
			.boundingBox()
		const noteBox = await note.boundingBox()
		expect(noteBox!.y).toBeGreaterThan(headingBox!.y)
		expect(noteBox!.y).toBeGreaterThan(rowBox!.y)

		const link = note.getByRole('link', { name: 'Vergelijk Basis en Zeker' })
		await expect(link).toBeVisible()
		await link.click()
		await expect(
			page.getByRole('heading', {
				level: 1,
				name: /Onderhoudscontract Basis en Zeker/,
			}),
		).toBeVisible()
		expect(decodeURIComponent(page.url())).toContain('/onderhoudscontract')
		expect(page.url()).toContain('/apps/portaliq/site')
	})

	test('without installations the block and its note leave the page', async ({
		page,
		request,
	}) => {
		await signInAsWilma(page, request, [])
		await page.goto(
			`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn')}`,
		)
		await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
		await expect(
			page.getByRole('heading', { name: 'Je installaties' }),
		).toHaveCount(0)
		await expect(page.getByTestId('mijn-block-note')).toHaveCount(0)
	})
})
