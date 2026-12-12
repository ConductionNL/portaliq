/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms REQ-PTB-011: a contributed page is reachable at its own route.
 *
 *   - an entry in the contributions block whose contribution declares a page
 *     for it is a link; following it opens `/diensten/{app}/{page}`, where the
 *     page's `richText` block reads as text and its `action` block as a form;
 *   - an entry with no declared page is plain text, never a link;
 *   - `/diensten/{app}/onbekend`, a page no contribution declares, shows the
 *     site's not-found state with `data-portaliq-status="404"`.
 *
 * What is real: the zuiddrecht site, the anonymous contributions endpoint and
 * the contribution itself, a portal page stored in OpenRegister (portaliq's
 * own contribution) with one anonymous collection, one anonymous create
 * action and one page for that action.
 *
 * What is routed: the contributions block is placed on the home page where
 * its "Direct regelen" list stood (no shipped site places it), the way an
 * editor would put it there. The same swap as site-anonymous-contribution.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-contributed-page-routes
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-contributed-page-must-be-reachable-at-its-own-route-req-ptb-011
 */
import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const OR_OBJECTS = '/apps/openregister/api/objects/portaliq/portalPage'
const ADMIN = {
	Authorization: `Basic ${Buffer.from('admin:admin').toString('base64')}`,
	'OCS-APIRequest': 'true',
}

const STAMP = Date.now()
const ACTION_ID = `melden${STAMP}`
const ACTION_LABEL = `Melding openbare ruimte ${STAMP}`
const TEXT_ONLY_LABEL = `Afvalkalender ${STAMP}`
const INTRO = `Ziet u zwerfafval of een kapotte lantaarnpaal ${STAMP}? Meld het hier.`

let pageId = ''

/**
 * Store a contribution: a collection with no page, and an action with one.
 *
 * @param request The request fixture.
 */
async function seedContribution(request: APIRequestContext): Promise<void> {
	const res = await request.post(OR_OBJECTS, {
		headers: ADMIN,
		data: {
			label: `Buitenruimte ${STAMP}`,
			audience: 'citizen',
			status: 'active',
			collections: [
				{
					id: `kalender${STAMP}`,
					label: TEXT_ONLY_LABEL,
					register: 'portaliq',
					schema: 'portalCase',
					anonymous: true,
					fields: ['reference', 'omschrijving'],
				},
			],
			actions: [
				{
					id: ACTION_ID,
					type: 'create',
					label: ACTION_LABEL,
					register: 'portaliq',
					schema: 'portalCase',
					anonymous: true,
					fields: ['omschrijving'],
				},
			],
			pages: [
				{
					id: ACTION_ID,
					label: ACTION_LABEL,
					blocks: [
						{ type: 'richText', markdown: INTRO },
						{ type: 'action', action: ACTION_ID },
					],
				},
			],
		},
	})
	expect(res.ok(), `the portal page must store: ${await res.text()}`).toBe(true)
	const body = await res.json()
	pageId = String(body.id ?? body['@self']?.id ?? '')
}

type Widget = { widgetKey?: string; [key: string]: unknown }

/**
 * The home's own "Direct regelen" list becomes the contributions block.
 *
 * @param list The widgets of one place on the page.
 * @return The same widgets with the swap made.
 */
function swap(list: unknown): unknown {
	if (!Array.isArray(list)) {
		return list
	}

	return list.map((w: Widget) =>
		w?.widgetKey === 'nlQuickTasks'
			? {
					...w,
					id: 'e2e-contributions',
					widgetKey: 'contributions',
					props: { title: 'Van onze diensten' },
				}
			: w,
	)
}

/**
 * Put the contributions block on the home page, where its own list stood.
 *
 * @param page The page.
 */
async function withContributionsOnTheHome(page: Page): Promise<void> {
	await page.route(/\/api\/content\/page\?/, async (route: Route) => {
		const url = new URL(route.request().url())
		if (url.searchParams.get('route') !== '/') {
			return route.fallback()
		}
		const response = await route.fetch()
		const json = await response.json()
		const body = json?.body ?? {}
		const regions = Object.fromEntries(
			Object.entries(body.regions ?? {}).map(([name, list]) => [
				name,
				swap(list),
			]),
		)
		return route.fulfill({
			response,
			json: {
				...json,
				body: { ...body, widgets: swap(body.widgets), regions },
			},
		})
	})
}

test.describe('a contributed page is reachable at its own route', () => {
	test.beforeAll(async ({ request }) => {
		await seedContribution(request)
	})

	test.afterAll(async ({ request }) => {
		if (pageId !== '') {
			await request.delete(`${OR_OBJECTS}/${pageId}`, { headers: ADMIN })
		}
	})

	test('an entry with a page is a link to it, one without stays text', async ({
		page,
	}) => {
		// @e2e portaliq-cms::an-index-entry-opens-its-page
		// @e2e portaliq-cms::an-entry-without-a-page-stays-text
		await withContributionsOnTheHome(page)
		await page.goto(`${SITE_PATH}?portal=${PORTAL}`)

		const block = page.getByTestId('site-contributions')
		await expect(block).toBeVisible()

		// No declared page: the entry is text, with no link inside it.
		const textOnly = block
			.getByTestId('contribution-entry')
			.filter({ hasText: TEXT_ONLY_LABEL })
		await expect(textOnly).toHaveCount(1)
		await expect(textOnly.getByRole('link')).toHaveCount(0)

		// A declared page: the entry is a link to /diensten/{app}/{page}.
		const withPage = block
			.getByTestId('contribution-entry')
			.filter({ hasText: ACTION_LABEL })
		const link = withPage.getByRole('link', { name: ACTION_LABEL })
		await expect(link).toHaveAttribute(
			'href',
			new RegExp(`^/diensten/[^/]+/${ACTION_ID}$`),
		)

		// Following it opens that route, with both blocks drawn.
		await link.click()
		await expect(page).toHaveURL(
			new RegExp(`route=${encodeURIComponent('/diensten/')}[^&]+${encodeURIComponent('/')}${ACTION_ID}|/diensten/[^/?&]+/${ACTION_ID}`),
		)
		await expect(page.getByText(INTRO)).toBeVisible()
		await expect(page.locator('main form').first()).toBeVisible()
		await expect(page.locator('[data-portaliq-status="404"]')).toHaveCount(0)
	})

	test('a page no contribution declares shows the not-found state', async ({
		page,
	}) => {
		// @e2e portaliq-cms::an-unknown-page-is-not-found
		await page.goto(
			`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/diensten/portaliq/onbekend')}`,
		)
		await expect(page.locator('[data-portaliq-status="404"]')).toBeVisible()
		await expect(page.getByText(INTRO)).toHaveCount(0)
	})
})
