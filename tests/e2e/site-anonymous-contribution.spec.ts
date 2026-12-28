/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Public opening hours from a contributing app (portal-contribution-contract,
 * REQ-RSP-006, "An anonymous visitor reads public contributed content"): a
 * contribution declares a read-only collection for anonymous visitors
 * (`anonymous: true`) beside a collection meant for signed-in residents. A
 * visitor who is not signed in opens the home with the contributions block
 * and sees the public collection, and not the residents' one.
 *
 * What is real: the zuiddrecht site, the public contributions endpoint and
 * its anonymous filter, and the contribution itself: a portal page stored in
 * OpenRegister (portaliq's own contribution), carrying both collections.
 *
 * What is routed: the contributions block is placed on the home page, where
 * its "Direct regelen" list stood (no shipped site places it), the way an
 * editor would put it there.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-anonymous-contribution
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-anonymous-visitor-reads-public-contributed-content-req-rsp-006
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
const PUBLIC_LABEL = `Openingstijden ${STAMP}`
const PRIVATE_LABEL = `Mijn aanvragen ${STAMP}`
let pageId = ''

/**
 * Store a contribution with a public and a residents' collection.
 *
 * @param request The request fixture.
 */
async function seedContribution(request: APIRequestContext): Promise<void> {
	const res = await request.post(OR_OBJECTS, {
		headers: ADMIN,
		data: {
			label: `Balie ${STAMP}`,
			audience: 'citizen',
			status: 'active',
			collections: [
				{
					id: `opening${STAMP}`,
					label: PUBLIC_LABEL,
					register: 'portaliq',
					schema: 'portalCase',
					anonymous: true,
					fields: ['reference', 'omschrijving'],
				},
				{
					id: `requests${STAMP}`,
					label: PRIVATE_LABEL,
					register: 'portaliq',
					schema: 'portalCase',
					scopeField: 'subjectRef',
					fields: ['reference', 'omschrijving'],
				},
			],
			pages: [],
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

test.describe('an anonymous visitor reads public contributed content', () => {
	test.beforeAll(async ({ request }) => {
		await seedContribution(request)
	})

	test.afterAll(async ({ request }) => {
		if (pageId !== '') {
			await request.delete(`${OR_OBJECTS}/${pageId}`, { headers: ADMIN })
		}
	})

	test('the public collection shows, the residents’ collection does not', async ({
		page,
	}) => {
		// @e2e portal-contribution-contract::public-opening-hours-from-a-contributing-app
		await withContributionsOnTheHome(page)
		const answer = page.waitForResponse(
			(r) =>
				r.url().includes('/api/content/contributions')
				&& r.request().method() === 'GET',
		)
		await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
		const body = await (await answer).json()

		// The server's anonymous answer carries the public collection only.
		const raw = JSON.stringify(body)
		expect(raw).toContain(PUBLIC_LABEL)
		expect(raw).not.toContain(PRIVATE_LABEL)

		// Signed out, and the block draws what the answer carries.
		await expect(
			page
				.getByTestId('site-devlogin')
				.or(page.getByRole('link', { name: /Inloggen/ }))
				.first(),
		).toBeVisible()
		const block = page.getByTestId('site-contributions')
		await expect(block).toBeVisible()
		await expect(
			block
				.getByTestId('contribution-entry')
				.filter({ hasText: PUBLIC_LABEL }),
		).toHaveCount(1)
		await expect(block).not.toContainText(PRIVATE_LABEL)
	})
})
