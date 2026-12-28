/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * What the contribution normaliser keeps of a page's `group` and a cases
 * block's `display`, as a resident sees it (portal-contribution-contract):
 *
 * - a page that names a menu group sits under that group's heading in the
 *   resident menu;
 * - a page whose group is blank or longer than 80 characters loses the
 *   group, keeps its label and blocks, and sits under its app's name;
 * - a cases block whose `display` is not one the contract knows ("cards")
 *   keeps no display and draws the card a cases block draws without one
 *   (the Den Haag case card), not a tile, compact or row card.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution itself
 * (a portalPage stored in OpenRegister, portaliq's own contribution, run
 * through the server's normaliser), the cases and the resident menu. Nothing
 * is routed. The overlong group is the case only the server decides: the
 * site's menu keeps any non-blank group it is given.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-page-group-and-unknown-display
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const OR_OBJECTS = '/apps/openregister/api/objects/portaliq'
const ADMIN = {
	Authorization: `Basic ${Buffer.from('admin:admin').toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

const STAMP = Date.now()
const GROUP = `Vragen en contact ${STAMP}`
const LONG_GROUP =
	`Een groep met een naam die veel te lang is voor het menu ${STAMP} `.padEnd(
		81,
		'x',
	)
const LABELS = {
	grouped: `Vragen ${STAMP}`,
	blank: `Zonder groep ${STAMP}`,
	long: `Lange groep ${STAMP}`,
	cards: `Kaarten ${STAMP}`,
}

/** What this spec wrote, as `<schema>/<id>`, removed again afterwards. */
const created: string[] = []

/**
 * Create one object through OpenRegister's object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
 * @param data The object.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await request.post(`${OR_OBJECTS}/${schema}`, {
		headers: ADMIN,
		data,
	})
	expect(
		res.ok(),
		`OpenRegister must store the ${schema}: ${await res.text()}`,
	).toBeTruthy()
	const body = await res.json()
	created.push(`${schema}/${(body.id ?? body['@self']?.id) as string}`)
}

/**
 * A page holding one cases block on the spec's cases collection.
 *
 * @param id The page id.
 * @param label The page label.
 * @param extra Extra page keys.
 * @param block Extra block keys.
 * @return The page.
 */
function casesPage(
	id: string,
	label: string,
	extra: Record<string, unknown> = {},
	block: Record<string, unknown> = {},
): Record<string, unknown> {
	return {
		id: `${id}-${STAMP}`,
		label,
		...extra,
		blocks: [
			{
				type: 'cases',
				collection: `zaken-${STAMP}`,
				label: `Zaken op ${label}`,
				...block,
			},
		],
	}
}

/**
 * Sign the resident in (storing the contribution the first time) and open Mijn.
 *
 * @param page The page.
 * @param request The request fixture.
 */
async function openMijn(page: Page, request: APIRequestContext): Promise<void> {
	const subjectRef = `subject-group-${STAMP}`
	if (created.length === 0) {
		await seedContribution(request, subjectRef)
	}
	const token = await devLogin(request, subjectRef, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	await expect(menuLink(page, LABELS.grouped)).toBeVisible({ timeout: 30_000 })
}

/**
 * Store the contribution and the resident's one case, once for the file.
 *
 * @param request The request fixture.
 * @param subjectRef The resident.
 */
async function seedContribution(
	request: APIRequestContext,
	subjectRef: string,
): Promise<void> {
	await seed(request, 'portalPage', {
		label: `Groepen ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		collections: [
			{
				id: `zaken-${STAMP}`,
				kind: 'cases',
				label: 'Zaken',
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
			},
		],
		pages: [
			casesPage('vragen', LABELS.grouped, { group: GROUP }),
			casesPage('leeg', LABELS.blank, { group: '   ' }),
			casesPage('lang', LABELS.long, { group: LONG_GROUP }),
			casesPage('kaarten', LABELS.cards, {}, { display: 'cards' }),
		],
	})
	await seed(request, 'portalCase', {
		subjectRef,
		organisation: ORGANISATION,
		reference: `Kapvergunning ${STAMP}`,
	})
}

/**
 * The resident menu link with a label.
 *
 * @param page The page.
 * @param label The label.
 * @return The link.
 */
function menuLink(page: Page, label: string): Locator {
	return page
		.getByTestId('site-resident-menu-link')
		.filter({ hasText: label })
		.first()
}

/**
 * The resident menu group that holds a link with a label.
 *
 * @param page The page.
 * @param label The label.
 * @return The group.
 */
function groupOf(page: Page, label: string): Locator {
	return page
		.getByTestId('site-resident-menu-group')
		.filter({ has: menuLink(page, label) })
}

test.describe("a page's menu group and a cases block's display, normalised", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('a named group heads its page; a blank or overlong one is dropped', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-page-keeps-its-group
		// @e2e portal-contribution-contract::a-malformed-group-is-dropped
		await openMijn(page, request)

		// The named group heads the page.
		const named = groupOf(page, LABELS.grouped)
		await expect(named).toHaveCount(1)
		await expect(named.locator('.pq-resident-menu__title')).toHaveText(GROUP)

		// The blank and the overlong group are gone: both pages sit under one
		// heading that is neither of them, and no heading reads the long text.
		const blank = groupOf(page, LABELS.blank)
		const long = groupOf(page, LABELS.long)
		await expect(blank).toHaveCount(1)
		await expect(long).toHaveCount(1)
		const blankTitle =
			(await blank.locator('.pq-resident-menu__title').textContent())?.trim()
			?? ''
		await expect(long.locator('.pq-resident-menu__title')).toHaveText(blankTitle)
		expect(blankTitle).not.toBe('')
		expect(blankTitle).not.toBe(GROUP)
		await expect(
			page.locator('.pq-resident-menu__title', { hasText: LONG_GROUP.trim() }),
		).toHaveCount(0)

		// The page that lost its group keeps its label and its blocks.
		await menuLink(page, LABELS.long).click()
		const block = page.getByTestId('mijn-cases-block')
		await expect(
			block.getByRole('heading', { name: `Zaken op ${LABELS.long}` }),
		).toBeVisible({ timeout: 30_000 })
		await expect(block).toContainText(`Kapvergunning ${STAMP}`)
	})

	test('a cases block with display "cards" draws its own case card', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::an-unknown-display
		await openMijn(page, request)
		await menuLink(page, LABELS.cards).click()

		const block = page.getByTestId('mijn-cases-block')
		await expect(block).toContainText(`Kapvergunning ${STAMP}`, {
			timeout: 30_000,
		})
		await expect(block.locator('ul.pq-cases-block__list')).toHaveAttribute(
			'class',
			'pq-cases-block__list',
		)
		const item = block.locator('.pq-case-card-item')
		await expect(item).toHaveCount(1)
		await expect(item).toHaveAttribute('class', 'pq-case-card-item')
		// The block's own card, the one it draws without a display: the Den Haag
		// case card, not a tile, a compact or a row card.
		await expect(item.locator('.denhaag-case-card')).toBeVisible()
		await expect(item.locator('[data-display]')).toHaveCount(0)
		await expect(
			item.locator(
				'.pq-case-card--tile, .pq-case-card--row, .pq-case-card--compact',
			),
		).toHaveCount(0)
	})
})
