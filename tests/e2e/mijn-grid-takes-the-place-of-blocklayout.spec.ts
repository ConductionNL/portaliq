/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A published page grid takes the place of blockLayout for its page
 * (portal-contribution-contract, REQ-MPG-008): the portal's `blockLayout`
 * places a block of an app's page `aside`, but that page has a published grid
 * that places the same block 8 columns wide at column 0; the resident sees
 * it there, in the grid's cell, and no side column. On another page of the
 * same app, which has no grid, a `blockLayout` entry that hides a block still
 * hides it.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution page
 * and the site's choice between the grid and blockLayout, its cells and its
 * side column.
 *
 * What is routed: the app's contribution (two pages, the first carrying its
 * published grid as the server attaches it, `page.grid`), its rows, and the
 * portal's `blockLayout` added to the real site answer. The block here is a
 * tasks block; the rule is the same for every block type the layout places.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-grid-takes-the-place-of-blocklayout
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-published-page-grid-must-take-the-place-of-blocklayout-for-its-page-req-mpg-008
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1100 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const APP = 'dossiq'

const TASKS = {
	id: 'vragenAanU',
	register: 'dossiq',
	schema: 'aanvullingsverzoek',
	scopeField: 'portalSubject',
	label: 'Wat wij nog van u nodig hebben',
	listable: true,
	fields: ['summary', 'hersteltermijn'],
}

const MESSAGES = {
	id: 'berichten',
	register: 'dossiq',
	schema: 'bericht',
	scopeField: 'portalSubject',
	label: 'Berichten',
	listable: true,
	fields: ['title'],
	columns: [{ field: 'title', label: 'Onderwerp' }],
}

const TASKS_BLOCK = {
	type: 'tasks',
	collection: 'vragenAanU',
	titleFields: ['summary'],
	dueField: 'hersteltermijn',
	label: 'Uw taken',
}

/**
 * The contribution, with or without the first page's published grid.
 *
 * @param withGrid Whether the first page is converted.
 * @return The contribution.
 */
function contribution(withGrid: boolean): Record<string, unknown> {
	const grid = {
		type: 'grid',
		widgets: [
			{
				id: 'w-tasks',
				widgetKey: 'mijn',
				gridX: 0,
				gridY: 0,
				gridWidth: 8,
				gridHeight: 4,
				props: {
					block: {
						app: APP,
						page: 'taken',
						type: 'tasks',
						collection: 'vragenAanU',
					},
				},
			},
		],
	}
	return {
		app: APP,
		collections: [TASKS, MESSAGES],
		actions: [],
		pages: [
			{
				id: 'taken',
				label: 'Taken',
				blocks: [TASKS_BLOCK],
				...(withGrid ? { grid } : {}),
			},
			{
				id: 'post',
				label: 'Post',
				blocks: [
					TASKS_BLOCK,
					{ type: 'collection', collection: 'berichten' },
				],
			},
		],
	}
}

/** The portal's own layout: the tasks aside, the messages table hidden. */
const BLOCK_LAYOUT = [
	{
		app: APP,
		page: 'taken',
		type: 'tasks',
		collection: 'vragenAanU',
		place: 'aside',
	},
	{
		app: APP,
		page: 'post',
		type: 'collection',
		collection: 'berichten',
		hidden: true,
	},
]

/**
 * Sign a resident in with the app and the portal's layout routed.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param withGrid Whether the first page is converted.
 */
async function signIn(
	page: Page,
	request: APIRequestContext,
	withGrid: boolean,
): Promise<void> {
	const token = await devLogin(
		request,
		`subject-grid-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/api/content/site*', async (route: Route) => {
		const response = await route.fetch()
		const json = await response.json()
		await route.fulfill({
			response,
			json: { ...json, blockLayout: BLOCK_LAYOUT },
		})
	})
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({ json: { contributions: [contribution(withGrid)] } }),
	)
	await page.route(
		/\/portal\/api\/collections\/dossiq\/aanvullingsverzoek(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [
						{
							id: 'q-1',
							summary: 'Stuur de vergunningkaart mee',
							hersteltermijn: '2026-12-30',
						},
					],
				},
			}),
	)
	await page.route(
		/\/portal\/api\/collections\/dossiq\/bericht(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [{ id: 'm-1', title: 'Uw aanvraag is ontvangen' }],
				},
			}),
	)
}

/**
 * Open one page of the app.
 *
 * @param page The page.
 * @param id The page id.
 */
async function open(page: Page, id: string): Promise<void> {
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(`/mijn/${APP}/${id}`)}`,
	)
}

test.describe('a published grid takes the place of blockLayout for its page', () => {
	test("blockLayout no longer moves a converted page's block", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::blocklayout-no-longer-moves-a-converted-pages-block
		await signIn(page, request, true)
		await open(page, 'taken')
		const tasks = page.getByTestId('mijn-tasks-block')
		await expect(tasks).toContainText('Stuur de vergunningkaart mee')

		const part = page
			.getByTestId('contribution-page-part')
			.filter({ has: tasks })
		await expect(part).toHaveAttribute('data-place', 'cell')
		expect(await part.evaluate((el) => el.style.gridColumn)).toBe('1 / span 8')
		await expect(
			page.locator(
				'[data-testid="contribution-page-part"][data-place="aside"]',
			),
		).toHaveCount(0)
	})

	test('without the grid the same entry places the block aside', async ({
		page,
		request,
	}) => {
		await signIn(page, request, false)
		await open(page, 'taken')
		const tasks = page.getByTestId('mijn-tasks-block')
		await expect(tasks).toContainText('Stuur de vergunningkaart mee')
		await expect(
			page.getByTestId('contribution-page-part').filter({ has: tasks }),
		).toHaveAttribute('data-place', 'aside')
	})

	test('other pages keep their blockLayout', async ({ page, request }) => {
		// @e2e portal-contribution-contract::other-pages-keep-their-blocklayout
		await signIn(page, request, true)
		await open(page, 'post')
		await expect(page.getByTestId('mijn-tasks-block')).toContainText(
			'Stuur de vergunningkaart mee',
		)
		await expect(page.getByText('Uw aanvraag is ontvangen')).toHaveCount(0)
		await expect(page.getByTestId('collection-table')).toHaveCount(0)
	})
})
