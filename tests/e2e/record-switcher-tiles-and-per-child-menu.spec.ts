/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A guardian's pages that switch between children (portal-contribution-contract):
 * a page listed once per child in the menu, a page that keeps its route but
 * leaves the menu, the switcher's subtitle from a related record, a tile and a
 * call to action that carry the chosen child, and an inbox block that keeps to
 * the chosen child's messages.
 *
 * What is real: the Zuiddrecht example site, the signed-in shell, the resident
 * menu, the record switcher, the contributed page's blocks and the action form
 * as the site draws them. What is routed: the contributions answer, the rows
 * of each collection, the inbox and the create the form sends.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test record-switcher-tiles
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cta-block-may-open-a-page-or-a-site-route-for-the-open-record-with-the-record-in-its-label-req-smo-024
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-tasks-and-inbox-blocks-may-narrow-to-the-open-record-and-leave-rows-out-by-a-lookup-req-smo-025
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-record-switcher-may-take-its-subtitle-from-a-related-record-req-smo-026
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	timezoneId: 'Europe/Amsterdam',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

type Row = Record<string, unknown>

type Setup = {
	collections: Array<Row>
	pages: Array<Row>
	actions?: Array<Row>
	/** Rows per schema. */
	rows: Record<string, Array<Row>>
	messages?: Array<Row>
	route: string
}

/** The guardian's two children. */
const VERA = { id: 'child-vera', givenName: 'Vera', familyName: 'Jansen' }
const SAMI = { id: 'child-sami', givenName: 'Sami', familyName: 'Jansen' }

/** learniq's `parentChildren`: the children the guardian may read. */
const CHILDREN = {
	id: 'parentChildren',
	schema: 'learner',
	kind: 'list',
	label: 'Mijn kinderen',
	fields: ['givenName', 'familyName'],
}

/** A record page over the children, its record named by the given name. */
const CHILD_RECORDS = { collection: 'parentChildren', titleFields: ['givenName'] }

/**
 * Sign in, route the contributions, the rows and the inbox, and open the route
 * on the site. Returns what the site sent as a create.
 *
 * @param page The page.
 * @param request The API request context, for the dev login.
 * @param setup What the site is given.
 */
async function open(
	page: Page,
	request: APIRequestContext,
	setup: Setup,
): Promise<{ sent: Array<Row> }> {
	const token = await devLogin(
		request,
		`subject-guardian-${Date.now()}`,
		'citizen',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'learniq',
						collections: setup.collections.map((c) => ({
							register: 'learniq',
							...c,
						})),
						actions: setup.actions || [],
						pages: setup.pages,
					},
				],
			},
		}),
	)
	await page.route('**/portal/api/inbox', (route: Route) =>
		route.fulfill({ json: { messages: setup.messages || [] } }),
	)
	for (const [schema, objects] of Object.entries(setup.rows)) {
		await page.route(
			`**/portal/api/collections/learniq/${schema}?*`,
			(route: Route) => route.fulfill({ json: { objects } }),
		)
		await page.route(
			`**/portal/api/collections/learniq/${schema}`,
			(route: Route) => route.fulfill({ json: { objects } }),
		)
		for (const row of objects) {
			await page.route(
				`**/portal/api/collections/learniq/${schema}/${row.id}*`,
				(route: Route) => route.fulfill({ json: row }),
			)
		}
	}
	// Registered last, so it is asked first: a create is answered here, every
	// read falls through to the rows above.
	const sent: Array<Row> = []
	const create = async (route: Route) => {
		const method = route.request().method()
		if (method !== 'POST' && method !== 'PUT') {
			await route.fallback()
			return
		}
		const body = (route.request().postDataJSON() ?? {}) as Row
		sent.push(body)
		await route.fulfill({ json: { id: 'ex-new', ...body } })
	}
	await page.route('**/portal/api/collections/**', create)
	await page.route('**/portal/api/actions/**', create)
	const params = new URLSearchParams({ portal: PORTAL, route: setup.route })
	await page.goto(`${SITE_PATH}?${params.toString()}`)
	return { sent }
}

/**
 * The guardian's overview: a page that switches between the children.
 *
 * @param blocks The page's blocks.
 * @param records The page's `records`, the children by default.
 */
function overview(blocks: Array<Row>, records: Row = CHILD_RECORDS): Row {
	return { id: 'family', label: 'Gezin', records, blocks }
}

/** learniq's grades page, also switching between the children. */
const GRADES_PAGE = {
	id: 'parentGrades',
	label: 'Cijfers',
	records: CHILD_RECORDS,
	blocks: [{ type: 'richText', markdown: 'De cijfers van het gekozen kind.' }],
}

test.describe('the menu lists a page per child, and leaves a page out', () => {
	test('a perRecord page appears under each child, each linking to that child', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-page-per-child
		await open(page, request, {
			collections: [CHILDREN],
			pages: [
				overview([{ type: 'richText', markdown: 'Welkom.' }]),
				{
					id: 'absence',
					label: 'Afwezigheid',
					record: CHILD_RECORDS,
					perRecord: 'parentChildren',
					blocks: [
						{
							type: 'richText',
							markdown: 'De afwezigheid van dit kind.',
						},
					],
				},
			],
			rows: { learner: [VERA, SAMI] },
			route: '/mijn/learniq/family',
		})

		const menu = page.getByTestId('site-resident-menu')
		const links = menu.getByRole('link', { name: 'Afwezigheid' })
		await expect(links).toHaveCount(2)
		await expect(links.nth(0)).toHaveAttribute(
			'href',
			/absence(\/|%2F)child-vera/,
		)
		await expect(links.nth(1)).toHaveAttribute(
			'href',
			/absence(\/|%2F)child-sami/,
		)
		// Each under its child's own heading.
		const groups = menu.locator('[data-testid="site-resident-menu-group"]')
		const vera = groups.filter({ hasText: 'Vera' })
		const sami = groups.filter({ hasText: 'Sami' })
		await expect(vera.getByRole('link', { name: 'Afwezigheid' })).toHaveCount(1)
		await expect(sami.getByRole('link', { name: 'Afwezigheid' })).toHaveCount(1)

		// Sami's link opens the page with Sami's record.
		await sami.getByRole('link', { name: 'Afwezigheid' }).click()
		const shown = page.getByTestId('contribution-page')
		await expect(shown).toHaveAttribute('data-page', 'absence')
		await expect(page.getByRole('heading', { level: 1 })).toHaveText(
			'Afwezigheid',
		)
		await expect(
			page.getByRole('heading', { level: 2, name: 'Sami' }),
		).toBeVisible()
		await expect(
			page.getByRole('heading', { level: 2, name: 'Vera' }),
		).toHaveCount(0)
		await expect(shown).toContainText('De afwezigheid van dit kind.')
	})

	test('a menu: false page opens from its old address and is not in the menu', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::old-routes-stay-the-menu-shrinks
		await open(page, request, {
			collections: [CHILDREN],
			pages: [
				overview([{ type: 'richText', markdown: 'Welkom.' }]),
				{ ...GRADES_PAGE, menu: false },
			],
			rows: { learner: [VERA, SAMI] },
			route: '/mijn/learniq/parentGrades',
		})

		const shown = page.getByTestId('contribution-page')
		await expect(shown).toHaveAttribute('data-page', 'parentGrades')
		await expect(shown).toContainText('De cijfers van het gekozen kind.')
		const menu = page.getByTestId('site-resident-menu')
		await expect(menu.getByRole('link', { name: 'Gezin' })).toHaveCount(1)
		await expect(menu.getByRole('link', { name: 'Cijfers' })).toHaveCount(0)
	})
})

test.describe('the record switcher and what carries its choice', () => {
	test("the switcher reads each child's group under the name, from the group memberships", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::vera-groep-6
		await open(page, request, {
			collections: [
				CHILDREN,
				{
					id: 'parentGroupMemberships',
					schema: 'group-membership',
					kind: 'list',
					label: 'Groepen',
					fields: ['learnerRef', 'cohortName'],
				},
			],
			pages: [
				overview([{ type: 'richText', markdown: 'Welkom.' }], {
					...CHILD_RECORDS,
					subtitleLookup: {
						collection: 'parentGroupMemberships',
						matchField: 'learnerRef',
						valueField: 'cohortName',
					},
				}),
			],
			rows: {
				learner: [VERA, SAMI],
				'group-membership': [
					{ id: 'gm-1', learnerRef: 'child-vera', cohortName: 'Groep 6' },
				],
			},
			route: '/mijn/learniq/family',
		})

		const switcher = page.getByTestId('mijn-record-switcher')
		const options = switcher.locator('label')
		await expect(options).toHaveCount(2)
		const vera = options.filter({ hasText: 'Vera' })
		await expect(vera.locator('.pq-record-switcher__subtitle')).toHaveText(
			'Groep 6',
		)
		// Sami has no membership: no line under the name.
		const sami = options.filter({ hasText: 'Sami' })
		await expect(sami.locator('.pq-record-switcher__subtitle')).toHaveCount(0)
	})

	test('a tile to a page opens that page with the open child chosen', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-tile-to-a-page
		await open(page, request, {
			collections: [CHILDREN],
			pages: [
				overview([
					{
						type: 'cta',
						page: 'parentGrades',
						withRecord: true,
						label: 'Cijfers van {title}',
					},
				]),
				GRADES_PAGE,
			],
			rows: { learner: [VERA, SAMI] },
			route: '/mijn/learniq/family/child-sami',
		})

		const shown = page.getByTestId('contribution-page')
		await expect(shown).toHaveAttribute('data-page', 'family')
		await expect(
			page
				.getByTestId('mijn-record-switcher')
				.getByRole('radio', { name: /Sami/ }),
		).toBeChecked()
		await page.getByRole('link', { name: 'Cijfers van Sami' }).click()

		await expect(shown).toHaveAttribute('data-page', 'parentGrades')
		await expect(shown).toContainText('De cijfers van het gekozen kind.')
		const switcher = page.getByTestId('mijn-record-switcher')
		await expect(switcher.getByRole('radio', { name: /Sami/ })).toBeChecked()
		await expect(switcher.getByRole('radio', { name: /Vera/ })).not.toBeChecked()
	})

	test('the call to action names the chosen child and opens the absence form for her', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::report-vera-sick-from-the-overview
		const { sent } = await open(page, request, {
			collections: [CHILDREN],
			actions: [
				{
					id: 'createExcuseRequest',
					type: 'create',
					label: 'Ziek of afwezig melden',
					register: 'learniq',
					schema: 'excuse-request',
					fields: ['learnerRef', 'reason'],
					requiredFields: ['reason'],
					recordField: 'learnerRef',
					fieldConfigs: { reason: { label: 'Reden' } },
				},
			],
			pages: [
				overview([
					{
						type: 'cta',
						action: 'createExcuseRequest',
						withRecord: true,
						label: '{title} ziek of afwezig melden',
					},
				]),
			],
			rows: { learner: [VERA, SAMI], 'excuse-request': [] },
			route: '/mijn/learniq/family/child-vera',
		})

		const button = page.getByRole('button', {
			name: 'Vera ziek of afwezig melden',
		})
		await expect(button).toBeVisible()
		await expect(
			page.getByRole('button', { name: 'Sami ziek of afwezig melden' }),
		).toHaveCount(0)
		await button.click()
		const form = page.getByTestId('schema-form')
		await expect(form).toBeVisible()
		await form.getByLabel(/Reden/).fill('Koorts')
		await form
			.getByRole('button', {
				name: /versturen|verzenden|Opslaan|Indienen|melden/i,
			})
			.last()
			.click()

		await expect.poll(() => sent.length).toBeGreaterThan(0)
		expect(sent[0].learnerRef).toBe('child-vera')
		expect(sent[0].reason).toBe('Koorts')
	})

	test("an inbox block with a recordField lists only the chosen child's messages", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::messages-about-the-chosen-child
		await open(page, request, {
			collections: [CHILDREN],
			pages: [
				overview([
					{ type: 'inbox', label: 'Berichten', recordField: 'learnerRef' },
				]),
			],
			rows: { learner: [VERA, SAMI] },
			messages: [
				{
					id: 'm-vera',
					subject: 'Vera heeft haar spreekbeurt gehouden',
					receivedAt: '2026-10-01T09:00:00+02:00',
					read: false,
					learnerRef: 'child-vera',
					senderRole: 'Meester Daan',
				},
				{
					id: 'm-sami',
					subject: 'Sami gaat mee op schoolreis',
					receivedAt: '2026-10-02T09:00:00+02:00',
					read: false,
					learnerRef: 'child-sami',
					senderRole: 'Juf Anouk',
				},
			],
			route: '/mijn/learniq/family/child-vera',
		})

		const inbox = page.getByTestId('mijn-inbox-block')
		await expect(inbox).toContainText('Vera heeft haar spreekbeurt gehouden')
		await expect(inbox).not.toContainText('Sami gaat mee op schoolreis')

		// Choosing Sami turns the block to Sami's messages.
		await page.getByTestId('mijn-record-switcher').getByText('Sami').click()
		await expect(inbox).toContainText('Sami gaat mee op schoolreis')
		await expect(inbox).not.toContainText('Vera heeft haar spreekbeurt gehouden')
	})
})
