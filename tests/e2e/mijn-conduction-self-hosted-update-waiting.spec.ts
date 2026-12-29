/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Bram of Veldhuis Engineering, who hosts their own Nextcloud, opens the
 * Mijn Conduction overview after Pipelinq 1.6 is released
 * (client-environment-status, REQ-CES-012): the apps card says the update is
 * ready and links its release notes, and the maintenance card, which only
 * means something for an environment the operator runs, is left out.
 *
 * What is real: the mijn-conduction example site (tests/e2e/ci-seed.sh), so
 * the overview's blocks and their `shownWhen` gate come normalised from the
 * server. What is routed, because stackiq is not on the test instance: its
 * contribution and the collections the overview reads, in the shapes the
 * portal's own routes answer (the app lines already marked against the app
 * store, as AppStoreLines does).
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-conduction-self-hosted-update-waiting
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-a-self-hosted-client-sees-apps-against-the-app-store-only-req-ces-012
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	timezoneId: 'Europe/Amsterdam',
	serviceWorkers: 'block',
})

const ENVIRONMENTS = {
	id: 'clientEnvironments',
	register: 'stackiq',
	schema: 'clientEnvironment',
	label: 'My environments',
	listable: true,
}
const MAINTENANCE = {
	id: 'clientMaintenance',
	register: 'stackiq',
	schema: 'maintenanceWindow',
	label: 'Maintenance',
	listable: true,
}

const PIPELINQ = {
	appId: 'pipelinq',
	name: 'Pipelinq',
	installedVersion: '1.5.0',
	availableVersion: '1.6.0',
	availableVersionState: 'update',
	releaseNotesUrl: 'https://apps.nextcloud.com/apps/pipelinq/releases',
}

/**
 * Sign Bram in on Mijn Conduction and open the overview.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param kind Who runs the environment (stackiq `kind`).
 */
async function openOverview(
	page: Page,
	request: APIRequestContext,
	kind: string,
): Promise<void> {
	const site = await request.get(
		`${SITE_PATH}?portal=mijn-conduction&route=${encodeURIComponent('/mijn')}`,
	)
	test.skip(!site.ok(), 'The mijn-conduction example site is not installed.')
	const token = await devLogin(
		request,
		`subject-veldhuis-${kind}-${Date.now()}`,
		'client',
		'conduction',
	)
	await seedSiteSession(page, token)
	await page.clock.install({ time: new Date(2026, 11, 7, 9, 15, 0) })

	await page.route('**/portal/api/contributions', (route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'stackiq',
						collections: [ENVIRONMENTS, MAINTENANCE],
						actions: [],
						pages: [],
					},
				],
			},
		}),
	)
	await page.route(
		'**/portal/api/collections/stackiq/clientEnvironment?*',
		(route) =>
			route.fulfill({
				json: {
					objects: [
						{
							id: 'env-veldhuis',
							host: 'cloud.veldhuis-engineering.nl',
							kind,
							nextcloudVersion: '32.0.3',
							usersTotal: 18,
							apps: [PIPELINQ],
						},
					],
				},
			}),
	)
	await page.route(
		'**/portal/api/collections/stackiq/maintenanceWindow?*',
		(route) =>
			route.fulfill({
				json: {
					objects: [
						{
							id: 'mw-1',
							environment: 'env-veldhuis',
							status: 'planned',
							title: 'Nextcloud 32.0.4',
							startsAt: '2026-12-12T22:00:00+01:00',
							endsAt: '2026-12-12T23:00:00+01:00',
						},
					],
				},
			}),
	)

	await page.goto(
		`${SITE_PATH}?portal=mijn-conduction&route=${encodeURIComponent('/mijn')}`,
	)
	// The overview's block wrapper sets its own test id on the widget's root,
	// so wait for the apps card's rows.
	await expect(page.getByTestId('nl-own-apps-row').first()).toBeVisible()
}

// The maintenance widget is found by its class: the block wrapper replaces
// the test id on a widget's root.
test.describe('a self-hosted client and the app store', () => {
	test('A self-hosted client sees an update waiting', async ({
		page,
		request,
	}) => {
		// @e2e client-environment-status::a-self-hosted-client-sees-an-update-waiting
		await openOverview(page, request, 'self-hosted')
		const pipelinq = page
			.getByTestId('nl-own-apps-row')
			.filter({ hasText: 'Pipelinq' })
		await expect(pipelinq).toBeVisible()
		await expect(
			pipelinq.getByTestId('nl-own-apps-release-notes'),
		).toHaveAttribute('href', PIPELINQ.releaseNotesUrl)
		await expect(page.locator('.nl-own-maintenance')).toHaveCount(0)
	})

	test('A client whose environment the operator runs still sees maintenance', async ({
		page,
		request,
	}) => {
		await openOverview(page, request, 'instance')
		await expect(page.locator('.nl-own-maintenance')).toBeVisible()
	})
})
