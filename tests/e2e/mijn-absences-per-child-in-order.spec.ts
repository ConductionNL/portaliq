/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A guardian's contributed tables (portal-contribution-contract): a
 * collection that groups its rows by child shows one table per child, headed
 * by the child's name, and one table for one child; the rows read in the
 * collection's default order, a block's own sort wins, each table per child
 * keeps that order; the collection's intro stands above its list; and a
 * detail card under its own table stays quiet until a row is chosen.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution page,
 * the site's grouping, ordering and detail card.
 *
 * What is routed, because learniq is not on the test instance: learniq's
 * contribution (`/portal/api/contributions`) and the guardian's children and
 * absence reports.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-absences-per-child-in-order
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Locator, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

const CHILDREN = {
	id: 'parentChildren',
	register: 'learniq',
	schema: 'learner',
	scopeField: 'guardianRefs',
	label: 'Mijn kinderen',
	listable: true,
	fields: ['name'],
}

const INTRO = 'Hier ziet u de ziekmeldingen en het verlof van uw kinderen.'

/**
 * The absence reports, grouped per child or not.
 *
 * @param grouped Whether the collection declares `groupByField`.
 * @return The collection.
 */
function absences(grouped: boolean): Record<string, unknown> {
	return {
		id: 'parentExcuseRequests',
		register: 'learniq',
		schema: 'excuse-request',
		scopeField: 'guardianRef',
		label: 'Afwezigheid',
		listable: true,
		fields: ['dateFrom', 'reason', 'learnerRef'],
		columns: [
			{ field: 'dateFrom', label: 'Datum' },
			{ field: 'reason', label: 'Reden' },
		],
		defaultSort: { field: 'dateFrom', direction: 'desc' },
		intro: INTRO,
		...(grouped ? { groupByField: 'learnerRef' } : {}),
	}
}

/** Vera's four absences and Sami's two, in the order the server sent them. */
const TWO_CHILDREN = [
	{
		id: 'a1',
		dateFrom: '2026-10-01',
		reason: 'Ziek (Vera 1 okt)',
		learnerRef: 'kid-vera',
	},
	{
		id: 's1',
		dateFrom: '2026-09-30',
		reason: 'Tandarts (Sami 30 sep)',
		learnerRef: 'kid-sami',
	},
	{
		id: 'a2',
		dateFrom: '2026-10-05',
		reason: 'Ziek (Vera 5 okt)',
		learnerRef: 'kid-vera',
	},
	{
		id: 'a3',
		dateFrom: '2026-10-02',
		reason: 'Bruiloft (Vera 2 okt)',
		learnerRef: 'kid-vera',
	},
	{
		id: 's2',
		dateFrom: '2026-10-06',
		reason: 'Ziek (Sami 6 okt)',
		learnerRef: 'kid-sami',
	},
	{
		id: 'a4',
		dateFrom: '2026-09-25',
		reason: 'Huisarts (Vera 25 sep)',
		learnerRef: 'kid-vera',
	},
]

/** One child's rows only. */
const ONE_CHILD = TWO_CHILDREN.filter((row) => row.learnerRef === 'kid-vera')

/**
 * Sign a guardian in with learniq routed and open the absences page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param options What learniq answers.
 * @param options.grouped Whether the collection groups by child.
 * @param options.rows The absence rows.
 * @param options.sort A block sort, or none.
 * @param options.detail Whether the page carries a detail card on the collection.
 */
async function openAbsences(
	page: Page,
	request: APIRequestContext,
	options: { grouped: boolean; rows: object[]; sort?: object; detail?: boolean },
): Promise<void> {
	const token = await devLogin(
		request,
		`subject-guardian-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	const blocks: object[] = [
		{
			type: 'collection',
			collection: 'parentExcuseRequests',
			...(options.sort ? { sort: options.sort } : {}),
		},
	]
	if (options.detail) {
		blocks.push({
			type: 'detail',
			collection: 'parentExcuseRequests',
			fields: ['dateFrom', 'reason'],
		})
	}
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'learniq',
						guardianAudience: { children: 'parentChildren' },
						collections: [CHILDREN, absences(options.grouped)],
						actions: [],
						pages: [{ id: 'afwezigheid', label: 'Afwezigheid', blocks }],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/learniq\/learner(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [
						{ id: 'kid-vera', name: 'Vera Hulstkamp' },
						{ id: 'kid-sami', name: 'Sami Hulstkamp' },
					],
				},
			}),
	)
	await page.route(
		/\/portal\/api\/collections\/learniq\/excuse-request(\?.*)?$/,
		(route: Route) => route.fulfill({ json: { objects: options.rows } }),
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/learniq/afwezigheid')}`,
	)
}

/**
 * The reasons a table shows, top to bottom.
 *
 * @param table The table.
 */
async function reasons(table: Locator): Promise<string[]> {
	const cells = table.locator('tbody tr').filter({ hasText: /\(/ })
	return (await cells.allInnerTexts()).map(
		(text) => (text.match(/[A-Z][a-z]+ \([^)]+\)/) || [''])[0],
	)
}

test.describe("a guardian's absences", () => {
	test("one table per child, each headed by the child's name and each newest first", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-guardian-with-two-children-sees-one-table-per-child
		// @e2e portal-contribution-contract::a-table-per-child
		await openAbsences(page, request, { grouped: true, rows: TWO_CHILDREN })

		const collection = page.getByTestId('contribution-page-collection')
		const groups = collection.getByTestId('contribution-page-group')
		await expect(groups).toHaveText(['Sami Hulstkamp', 'Vera Hulstkamp'])
		const tables = collection.locator('table')
		await expect(tables).toHaveCount(2)
		await expect
			.poll(() => reasons(tables.nth(0)))
			.toEqual(['Ziek (Sami 6 okt)', 'Tandarts (Sami 30 sep)'])
		await expect
			.poll(() => reasons(tables.nth(1)))
			.toEqual([
				'Ziek (Vera 5 okt)',
				'Bruiloft (Vera 2 okt)',
				'Ziek (Vera 1 okt)',
				'Huisarts (Vera 25 sep)',
			])
	})

	test('a guardian with one child sees one table without a child heading', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::one-child-shows-one-table
		await openAbsences(page, request, { grouped: true, rows: ONE_CHILD })

		const collection = page.getByTestId('contribution-page-collection')
		await expect(collection.locator('table')).toHaveCount(1)
		await expect.poll(() => reasons(collection.locator('table'))).toHaveLength(4)
		await expect(collection.getByTestId('contribution-page-group')).toHaveCount(
			0,
		)
		await expect(collection).not.toContainText('Vera Hulstkamp')
	})

	test("the rows read in the collection's default order, newest first, with its intro above them", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-newest-absence-first
		// @e2e portal-contribution-contract::a-cases-collections-intro-shows-above-its-list
		await openAbsences(page, request, { grouped: false, rows: ONE_CHILD })

		const collection = page.getByTestId('contribution-page-collection')
		await expect
			.poll(() => reasons(collection.locator('table')))
			.toEqual([
				'Ziek (Vera 5 okt)',
				'Bruiloft (Vera 2 okt)',
				'Ziek (Vera 1 okt)',
				'Huisarts (Vera 25 sep)',
			])
		const intro = collection.getByTestId('contribution-page-collection-intro')
		await expect(intro).toHaveText(INTRO)
		const above = await intro.evaluate((element) => {
			const table = element.parentElement?.querySelector('table') as Element
			return Boolean(
				element.compareDocumentPosition(table)
				& Node.DOCUMENT_POSITION_FOLLOWING,
			)
		})
		expect(above, 'the intro stands above the list').toBe(true)
	})

	test("a block's own sort wins over the collection's default: oldest first", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-blocks-own-sort-wins
		await openAbsences(page, request, {
			grouped: false,
			rows: ONE_CHILD,
			sort: { field: 'dateFrom', direction: 'asc' },
		})

		await expect
			.poll(() =>
				reasons(
					page
						.getByTestId('contribution-page-collection')
						.locator('table'),
				),
			)
			.toEqual([
				'Huisarts (Vera 25 sep)',
				'Ziek (Vera 1 okt)',
				'Bruiloft (Vera 2 okt)',
				'Ziek (Vera 5 okt)',
			])
	})

	test('the detail card under the list says nothing until a row is chosen, then shows that row', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::nothing-under-the-list-of-absences
		await openAbsences(page, request, {
			grouped: false,
			rows: ONE_CHILD,
			detail: true,
		})

		const table = page
			.getByTestId('contribution-page-collection')
			.locator('table')
		await expect.poll(() => reasons(table)).toHaveLength(4)
		await expect(page.getByText('Kies een item.')).toHaveCount(0)
		await expect(page.getByText('Select an item.')).toHaveCount(0)
		await expect(page.getByTestId('detail-card-empty')).toHaveCount(0)

		await table.locator('tbody tr').filter({ hasText: 'Bruiloft' }).click()
		await expect(page.getByTestId('detail-card')).toContainText(
			'Bruiloft (Vera 2 okt)',
		)
	})
})
