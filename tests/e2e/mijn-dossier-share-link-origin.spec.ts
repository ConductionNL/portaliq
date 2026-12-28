/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A share link on the site's own origin (portal-contribution-contract,
 * my dossiers): opencatalogi's `shareDossier` answers an absolute link on
 * the instance itself, which on a dev or intranet instance is plain http.
 * The resident runs "Delen" on a dossier and the link shows in the read-only
 * field; a link the action answers on another origin does not.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the collection table,
 * its row action button, the confirm step and the site's own check of the
 * answered link against the page's origin.
 *
 * What is routed, because opencatalogi is not on the test instance:
 * opencatalogi's contribution, the resident's dossier, and the row action
 * forward's answer.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-dossier-share-link-origin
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
const DOSSIER_ID = 'dossier-fietspad'

const DOSSIERS = {
	id: 'myDossiers',
	register: 'publication',
	schema: 'collection',
	scopeField: 'owner',
	label: 'Mijn dossiers',
	listable: true,
	fields: ['title'],
	columns: [{ field: 'title', label: 'Titel' }],
	rowActions: ['shareDossier'],
}

const SHARE = {
	id: 'shareDossier',
	type: 'endpoint',
	label: 'Delen',
	endpoint: '/apps/opencatalogi/api/portal/collections/share',
	rowField: 'collection',
	fields: [],
	confirmText: 'Iedereen met de link kan de openbare stukken lezen.',
}

/**
 * Sign a resident in and run Delen on the dossier, with the action
 * answering the given link.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param link The link the share action answers, given the page's origin.
 * @return The forwards seen.
 */
async function share(
	page: Page,
	request: APIRequestContext,
	link: (origin: string) => string,
): Promise<string[]> {
	const token = await devLogin(
		request,
		`subject-share-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	const forwards: string[] = []
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'opencatalogi',
						collections: [DOSSIERS],
						actions: [SHARE],
						pages: [
							{
								id: 'dossiers',
								label: 'Mijn dossiers',
								blocks: [
									{ type: 'collection', collection: 'myDossiers' },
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
			if (
				req.method() === 'POST'
				&& /\/actions\/shareDossier$/.test(url.pathname)
			) {
				forwards.push(url.pathname)
				const origin = new URL(page.url()).origin
				return route.fulfill({
					json: { link: link(origin), token: 'tok-1' },
				})
			}
			if (req.method() === 'GET' && url.pathname.endsWith('/collection')) {
				return route.fulfill({
					json: {
						objects: [{ id: DOSSIER_ID, title: 'Fietspad Lindelaan' }],
					},
				})
			}
			return route.fallback()
		},
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/opencatalogi/dossiers')}`,
	)
	await page
		.getByRole('row')
		.filter({ hasText: 'Fietspad Lindelaan' })
		.getByTestId('collection-table-action')
		.filter({ hasText: 'Delen' })
		.click()
	await expect(page.getByTestId('rowaction-confirm')).toBeVisible()
	await page.getByTestId('rowaction-continue').click()
	return forwards
}

test.describe("a share link on the site's own origin", () => {
	test('a plain http link on this instance shows in the read-only field', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-share-link-on-the-sites-own-origin
		const forwards = await share(
			page,
			request,
			(origin) =>
				`${origin}/index.php/apps/portaliq/site?route=/gedeeld-dossier/tok-1`,
		)
		const field = page.getByTestId('rowaction-link')
		await expect(field).toBeVisible()
		const origin = new URL(page.url()).origin
		expect(origin.startsWith('http://')).toBe(true)
		await expect(field).toHaveValue(
			`${origin}/index.php/apps/portaliq/site?route=/gedeeld-dossier/tok-1`,
		)
		await expect(field).toHaveAttribute('readonly', '')
		expect(forwards).toHaveLength(1)
		expect(decodeURIComponent(forwards[0])).toContain(
			`/collection/${DOSSIER_ID}/actions/shareDossier`,
		)
	})

	test('a link on another origin does not show', async ({ page, request }) => {
		const forwards = await share(page, request, () => 'http://evil.example/x')
		await expect.poll(() => forwards.length).toBe(1)
		await expect(page.getByTestId('rowaction-status')).not.toBeEmpty()
		await expect(page.getByTestId('rowaction-link')).toHaveCount(0)
		await expect(page.getByText('evil.example')).toHaveCount(0)
	})
})
