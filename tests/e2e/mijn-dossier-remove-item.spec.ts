/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A resident removes one item from a dossier (portal-contribution-contract,
 * REQ-MYD-003): a dossier with two items and `itemList.removeAction`
 * `removeCollectionItem`. The resident opens the dossier, chooses
 * "Verwijderen" on the first item, and the site forwards
 * `removeCollectionItem` on the dossier with `{ itemId: <first item id> }`;
 * the list reads again and holds the second item only.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the collection page
 * (a table and the detail card of the picked row), and the item list with its
 * remove button.
 *
 * What is routed, because no app on the test instance declares an item list:
 * opencatalogi's contribution (`/portal/api/contributions`) in the shape its
 * PortalContributionProvider declares the resident's dossiers, the dossier
 * itself, its items (`.../<id>/items`) and the row action forward
 * (`.../<id>/actions/removeCollectionItem`), which the route answers as the
 * server would and remembers, so the next items read lacks the removed one.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-dossier-remove-item
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-resident-must-be-able-to-remove-one-item-req-myd-003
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

const DOSSIER_ID = 'dossier-fietspad'

/**
 * The resident's dossiers, as opencatalogi declares them.
 *
 * @param removeAction The item list's remove action, or none.
 * @return The collection.
 */
function dossiers(removeAction: string | null): Record<string, unknown> {
	return {
		id: 'myDossiers',
		register: 'publication',
		schema: 'collection',
		scopeField: 'owner',
		label: 'Mijn dossiers',
		listable: true,
		fields: ['title', 'summary'],
		columns: [
			{ field: 'title', label: 'Titel' },
			{ field: 'summary', label: 'Omschrijving' },
		],
		rowActions: removeAction ? [removeAction] : [],
		itemList: removeAction
			? { label: 'In dit dossier', removeAction }
			: { label: 'In dit dossier' },
	}
}

const REMOVE = {
	id: 'removeCollectionItem',
	type: 'endpoint',
	label: 'Verwijderen',
	endpoint: '/apps/opencatalogi/api/portal/collections/remove-item',
	rowField: 'collection',
	fields: ['itemId'],
}

/**
 * Sign a resident in with opencatalogi's dossiers routed; returns the
 * forwards the remove button sent.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param removeAction The item list's remove action, or none.
 * @return The forwards seen, as `{ dossier, action, body }`.
 */
async function signIn(
	page: Page,
	request: APIRequestContext,
	removeAction: string | null = 'removeCollectionItem',
): Promise<Array<{ dossier: string; action: string; body: unknown }>> {
	const token = await devLogin(
		request,
		`subject-dossier-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)

	let items = [
		{ id: 'item-1', title: 'Besluit fietspad Lindelaan', url: '/woo/besluit-1' },
		{ id: 'item-2', title: 'Kaart fietspad Lindelaan', url: '/woo/kaart-2' },
	]
	const forwards: Array<{ dossier: string; action: string; body: unknown }> = []

	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'opencatalogi',
						collections: [dossiers(removeAction)],
						actions: removeAction ? [REMOVE] : [],
						pages: [
							{
								id: 'dossiers',
								label: 'Mijn dossiers',
								blocks: [
									{ type: 'collection', collection: 'myDossiers' },
									{ type: 'detail', collection: 'myDossiers' },
								],
							},
						],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/publication\/collection(\/.*)?(\?.*)?$/,
		async (route: Route) => {
			const req = route.request()
			const url = new URL(req.url())
			const path = url.pathname
			const action = path.match(/\/collection\/([^/]+)\/actions\/([^/]+)$/)
			if (req.method() === 'POST' && action) {
				const body = req.postDataJSON() as { itemId?: string }
				forwards.push({
					dossier: decodeURIComponent(action[1]),
					action: decodeURIComponent(action[2]),
					body,
				})
				items = items.filter((i) => i.id !== body?.itemId)
				return route.fulfill({ json: { ok: true } })
			}
			if (req.method() === 'GET' && /\/collection\/[^/]+\/items$/.test(path)) {
				return route.fulfill({ json: { items } })
			}
			if (req.method() === 'GET' && /\/collection$/.test(path)) {
				return route.fulfill({
					json: {
						objects: [
							{
								id: DOSSIER_ID,
								title: 'Fietspad Lindelaan',
								summary: 'Alles over het nieuwe fietspad',
							},
						],
					},
				})
			}
			if (
				req.method() === 'GET'
				&& path.endsWith(`/collection/${DOSSIER_ID}`)
			) {
				return route.fulfill({
					json: {
						id: DOSSIER_ID,
						title: 'Fietspad Lindelaan',
						summary: 'Alles over het nieuwe fietspad',
					},
				})
			}
			return route.fallback()
		},
	)
	return forwards
}

/**
 * Open the dossier's detail from the list.
 *
 * @param page The page.
 */
async function openDossier(page: Page): Promise<void> {
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/opencatalogi/dossiers')}`,
	)
	await page
		.getByRole('row')
		.filter({ hasText: 'Fietspad Lindelaan' })
		.getByTestId('collection-table-select')
		.first()
		.click()
	await expect(page.getByTestId('item-list')).toBeVisible()
}

test.describe('a resident removes an item from a dossier', () => {
	test('Verwijderen on the first item forwards removeCollectionItem with its itemId', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-resident-removes-an-item
		const forwards = await signIn(page, request)
		await openDossier(page)

		const list = page.getByTestId('item-list')
		const rows = list.getByTestId('item-list-item')
		await expect(rows).toHaveCount(2)
		await expect(rows.first()).toContainText('Besluit fietspad Lindelaan')

		await rows.first().getByTestId('item-list-remove').click()

		await expect.poll(() => forwards.length).toBe(1)
		expect(forwards[0]).toEqual({
			dossier: DOSSIER_ID,
			action: 'removeCollectionItem',
			body: { itemId: 'item-1' },
		})
		await expect(rows).toHaveCount(1)
		await expect(rows.first()).toContainText('Kaart fietspad Lindelaan')
		await expect(list).not.toContainText('Besluit fietspad Lindelaan')
	})

	test('without a remove action the items offer no Verwijderen', async ({
		page,
		request,
	}) => {
		const forwards = await signIn(page, request, null)
		await openDossier(page)
		await expect(page.getByTestId('item-list-item')).toHaveCount(2)
		await expect(page.getByTestId('item-list-remove')).toHaveCount(0)
		expect(forwards).toHaveLength(0)
	})
})
