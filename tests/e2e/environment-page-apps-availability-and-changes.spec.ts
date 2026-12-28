/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-environment-status, the environment page's availability, apps and
 * changes blocks (REQ-CES-004, REQ-CES-005, REQ-CES-009): one test per
 * scenario of ConductionNL/portaliq#5325, in the browser.
 *
 * WHAT IS REAL. A CMS page on the seeded portal (ci-seed.sh) that places the
 * three blocks, created through OpenRegister's object API as the admin and
 * deleted afterwards; the dev sign-in, the site, the three widgets, their
 * readers and their Dutch wording.
 *
 * WHAT IS ROUTED, AND WHY. stackiq is not on the test instance, so its
 * contribution (`/portal/api/contributions`) and the visitor's environment,
 * availability and change rows are answered by the stub. The clock is fixed
 * on 12 December 2026, the day Fatima opens the page in the scenarios.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test environment-page-apps-availability-and-changes
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { devLogin, seedSiteSession, SITE_PORTAL } from './portal-nav.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const ROUTE = `/e2e-omgeving-${STAMP}`

/** stackiq's three collections, as its contribution declares them for this visitor. */
const COLLECTIONS = [
	{
		id: 'clientEnvironments',
		register: 'stackiq',
		schema: 'clientEnvironment',
		scopeField: 'organisation',
		label: 'Omgevingen',
		listable: true,
		fields: ['name', 'apps'],
	},
	{
		id: 'clientEnvironmentAvailability',
		register: 'stackiq',
		schema: 'clientEnvironmentAvailability',
		scopeField: 'organisation',
		label: 'Beschikbaarheid',
		listable: true,
		fields: ['environment', 'date', 'uptimePercent', 'downMinutes', 'incidents'],
	},
	{
		id: 'clientEnvironmentEvents',
		register: 'stackiq',
		schema: 'clientEnvironmentEvent',
		scopeField: 'organisation',
		label: 'Wijzigingen',
		listable: true,
		fields: ['environment', 'occurredAt', 'type', 'label', 'durationMinutes'],
	},
]

/** Dossiq 2.4.1 with 2.5.0 released and the update planned for 18 December. */
const DOSSIQ = {
	appId: 'dossiq',
	name: 'Dossiq',
	installedVersion: '2.4.1',
	availableVersion: '2.5.0',
	availableVersionState: 'update',
	state: 'planned',
	plannedFor: '2026-12-18',
}

/** One outage of 50 minutes on 26 November; the day after it ran clean. */
const AVAILABILITY = [
	{
		id: 'av-26',
		environment: 'env-1',
		date: '2026-11-26',
		uptimePercent: 96.5,
		downMinutes: 50,
		incidents: [{ startedAt: '2026-11-26T10:00:00Z', minutes: 50, text: '' }],
	},
	{ id: 'av-27', environment: 'env-1', date: '2026-11-27', uptimePercent: 100 },
]

/** The outage of 26 November and an app update on 5 December, sent oldest first. */
const EVENTS = [
	{
		id: 'ev-outage',
		environment: 'env-1',
		occurredAt: '2026-11-26T10:00:00Z',
		type: 'incident',
		label: 'Storing',
		durationMinutes: 50,
	},
	{
		id: 'ev-update',
		environment: 'env-1',
		occurredAt: '2026-12-05T08:00:00Z',
		type: 'change',
		label: 'Dossiq 2.4.1',
	},
]

/** What this run created, as `schema/id`, deleted afterwards. */
const created: string[] = []

/**
 * An admin API context; seeding and cleanup only.
 *
 * @return the context; the caller disposes it
 */
async function adminApi(): Promise<APIRequestContext> {
	const basic = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
	return await request.newContext({
		baseURL: BASE,
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: `Basic ${basic}`,
			'Content-Type': 'application/json',
		},
	})
}

/**
 * One block of the environment page, on its own grid row.
 *
 * @param id The placement's id.
 * @param widgetKey The widget.
 * @param gridY The row.
 * @param props The widget's props.
 * @return The placement.
 */
function block(id: string, widgetKey: string, gridY: number, props: object): object {
	return {
		id,
		widgetKey,
		slot: 'body',
		gridX: 0,
		gridY,
		gridWidth: 12,
		gridHeight: 4,
		props,
	}
}

test.beforeAll(async () => {
	const api = await adminApi()
	const res = await api.post(`${OBJECTS}/page`, {
		data: {
			title: `Omgeving ${STAMP}`,
			route: ROUTE,
			portal: SITE_PORTAL,
			status: 'published',
			locale: 'nl',
			body: {
				type: 'grid',
				widgets: [
					block('omgeving-beschikbaarheid', 'nlOwnAvailability', 0, {
						label: 'Beschikbaarheid',
						app: 'stackiq',
						collection: 'clientEnvironmentAvailability',
						days: 30,
					}),
					block('omgeving-apps', 'nlOwnApps', 4, {
						label: 'Apps',
						app: 'stackiq',
						collection: 'clientEnvironments',
						appsField: 'apps',
					}),
					block('omgeving-wijzigingen', 'nlOwnChanges', 8, {
						label: 'Laatste wijzigingen',
						app: 'stackiq',
						collection: 'clientEnvironmentEvents',
						limit: 5,
					}),
				],
			},
		},
	})
	expect(
		res.ok(),
		`creating the page failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	created.push(`page/${row['@self']?.id ?? row.id}`)
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const ref of created.splice(0).reverse()) {
		await api.delete(`${OBJECTS}/${ref}`)
	}
	await api.dispose()
})

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

/**
 * Sign Fatima in, answer stackiq's reads and open the environment page on 12 December.
 *
 * @param page The page.
 * @param requestContext The request fixture.
 * @param apps The apps of her environment.
 */
async function openEnvironment(
	page: Page,
	requestContext: APIRequestContext,
	apps: object[],
): Promise<void> {
	await page.clock.setFixedTime(new Date('2026-12-12T09:00:00Z'))
	const token = await devLogin(
		requestContext,
		`subject-fatima-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'stackiq',
						collections: COLLECTIONS,
						actions: [],
						pages: [],
					},
				],
			},
		}),
	)
	const rows: Record<string, object[]> = {
		clientEnvironment: [{ id: 'env-1', name: 'Productie', apps }],
		clientEnvironmentAvailability: AVAILABILITY,
		clientEnvironmentEvent: EVENTS,
	}
	await page.route(
		/\/portal\/api\/collections\/stackiq\/([A-Za-z]+)(\?.*)?$/,
		(route: Route) => {
			const schema =
				new URL(route.request().url()).pathname.split('/').pop() || ''
			return route.fulfill({ json: { objects: rows[schema] ?? [] } })
		},
	)
	await page.goto(
		`${SITE}?portal=${SITE_PORTAL}&route=${encodeURIComponent(ROUTE)}`,
	)
}

test.describe("the environment page's apps, availability and changes", () => {
	test('An incident shows on its day', async ({ page, request: api }) => {
		// @e2e client-environment-status::an-incident-shows-on-its-day
		await openEnvironment(page, api, [DOSSIQ])

		const availability = page.getByTestId('nl-own-availability')
		const mark = (day: string) =>
			availability.locator(
				`[data-testid="nl-own-availability-mark"][data-day="${day}"]`,
			)
		await expect(mark('2026-11-26')).toHaveAttribute('data-tone', 'error')
		await expect(mark('2026-11-27')).toHaveAttribute('data-tone', 'success')
		const incident = availability.getByTestId('nl-own-availability-incident')
		await expect(incident).toHaveCount(1)
		await expect(incident).toContainText('50 min. storing op')
		await expect(incident).toContainText(/26 nov/i)
	})

	test('An app has an update planned', async ({ page, request: api }) => {
		// @e2e client-environment-status::an-app-has-an-update-planned
		await openEnvironment(page, api, [DOSSIQ])

		const row = page.getByTestId('nl-own-apps-row').filter({ hasText: 'Dossiq' })
		await expect(row).toHaveCount(1)
		await expect(row).toContainText('Geïnstalleerd 2.4.1')
		await expect(row).toContainText('Beschikbaar 2.5.0')
		await expect(row).toContainText(/Gepland 18 dec/i)
	})

	test('The app store does not answer', async ({ page, request: api }) => {
		// @e2e client-environment-status::the-app-store-does-not-answer
		await openEnvironment(page, api, [
			{
				...DOSSIQ,
				availableVersion: '',
				availableVersionState: 'unreadable',
				state: '',
			},
			{
				appId: 'opencatalogi',
				name: 'OpenCatalogi',
				installedVersion: '1.0.0',
				availableVersionState: 'unreadable',
			},
		])

		const rows = page.getByTestId('nl-own-apps-row')
		await expect(rows).toHaveCount(2)
		await expect(rows.nth(0)).toContainText('2.4.1')
		await expect(rows.nth(1)).toContainText('1.0.0')
		for (const index of [0, 1]) {
			await expect(rows.nth(index)).toContainText(
				'Kan nu niet worden gelezen.',
			)
		}
	})

	test('An incident stands out among changes', async ({ page, request: api }) => {
		// @e2e client-environment-status::an-incident-stands-out-among-changes
		await openEnvironment(page, api, [DOSSIQ])

		const rows = page.getByTestId('nl-own-changes-row')
		await expect(rows).toHaveCount(2)
		await expect(rows.nth(0)).toHaveAttribute('data-tone', 'change')
		await expect(rows.nth(0)).toContainText('5 dec')
		await expect(rows.nth(1)).toHaveAttribute('data-tone', 'incident')
		await expect(rows.nth(1)).toContainText('26 nov')
		await expect(rows.nth(1)).toContainText('50 min.')
	})
})
