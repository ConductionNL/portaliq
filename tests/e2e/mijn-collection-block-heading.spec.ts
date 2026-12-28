/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A collection block keeps its own heading (portal-contribution-contract):
 * a block that declares `label` is headed with it instead of the
 * collection's label; a block without one is headed with the collection's
 * label as before; a cards block with a label is headed with it, on a phone
 * too.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution page
 * and its headings.
 *
 * What is routed, because learniq is not on the test instance: learniq's
 * contribution (`/portal/api/contributions`) and the rows it reads.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-collection-block-heading
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

const GRADES = {
	id: 'pupilGrades',
	register: 'learniq',
	schema: 'grade',
	scopeField: 'learnerRef',
	label: 'Mijn cijfers',
	listable: true,
	fields: ['subject', 'value'],
	columns: [
		{ field: 'subject', label: 'Vak' },
		{ field: 'value', label: 'Cijfer' },
	],
}

const CHILDREN = {
	id: 'parentChildren',
	register: 'learniq',
	schema: 'learner',
	scopeField: 'guardianRefs',
	label: 'Kinderen',
	listable: true,
	fields: ['name'],
	titleFields: ['name'],
}

/**
 * Sign a resident in with learniq routed and open the overview page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param blocks The overview's blocks.
 */
async function openOverview(
	page: Page,
	request: APIRequestContext,
	blocks: object[],
): Promise<void> {
	const token = await devLogin(
		request,
		`subject-pupil-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'learniq',
						collections: [GRADES, CHILDREN],
						actions: [],
						pages: [{ id: 'overzicht', label: 'Overzicht', blocks }],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/learniq\/grade(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [
						{ id: 'g1', subject: 'Rekenen', value: '7,5' },
						{ id: 'g2', subject: 'Taal', value: '8,0' },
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
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/learniq/overzicht')}`,
	)
}

test.describe("a collection block's heading", () => {
	test("a block with its own label is headed with it, not with the collection's", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-grades-on-the-pupils-overview
		await openOverview(page, request, [
			{
				type: 'collection',
				collection: 'pupilGrades',
				label: 'Laatste cijfers',
			},
		])

		const block = page.getByTestId('contribution-page-collection')
		await expect(block.locator('table')).toContainText('Rekenen', {
			timeout: 15_000,
		})
		const heading = block.getByRole('heading')
		await expect(heading).toHaveText('Laatste cijfers')
		await expect(block).not.toContainText('Mijn cijfers')
	})

	test("a block without a label is headed with the collection's label", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::no-label-of-its-own
		await openOverview(page, request, [
			{ type: 'collection', collection: 'pupilGrades' },
		])

		const block = page.getByTestId('contribution-page-collection')
		await expect(block.locator('table')).toContainText('Rekenen', {
			timeout: 15_000,
		})
		await expect(block.getByRole('heading')).toHaveText('Mijn cijfers')
	})

	for (const viewport of [
		{ name: 'desktop', width: 1280, height: 1000 },
		{ name: 'phone', width: 390, height: 844 },
	]) {
		test(`a cards block with a label is headed with it (${viewport.name})`, async ({
			page,
			request,
		}) => {
			// @e2e portal-contribution-contract::the-childrens-cards-on-the-guardian-overview
			await page.setViewportSize({
				width: viewport.width,
				height: viewport.height,
			})
			await openOverview(page, request, [
				{
					type: 'collection',
					collection: 'parentChildren',
					display: 'cards',
					label: 'Mijn kinderen',
				},
			])

			const cards = page.getByTestId('contribution-page-cards')
			await expect(cards).toContainText('Vera Hulstkamp', { timeout: 15_000 })
			const heading = cards.getByRole('heading', { name: 'Mijn kinderen' })
			await expect(heading).toBeVisible()
			await expect(cards).toHaveAttribute(
				'aria-labelledby',
				(await heading.getAttribute('id')) as string,
			)
			await expect(
				cards.getByRole('heading', { name: 'Kinderen', exact: true }),
			).toHaveCount(0)
		})
	}
})
