/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-environment-status, the environment page's facts block and its
 * scoping (REQ-CES-001, REQ-CES-002): one test per scenario of
 * ConductionNL/portaliq#5324, in the browser.
 *
 * WHAT IS REAL. A CMS page on the seeded portal (ci-seed.sh) that places the
 * facts block, created through OpenRegister's object API as the admin and
 * deleted afterwards; the dev sign-in, the site, the route that hands a
 * trailing id to the page, the widget, its reader and its Dutch wording.
 *
 * WHAT IS ROUTED, AND WHY. stackiq is not on the test instance, so its
 * contribution (`/portal/api/contributions`) and the visitor's environment
 * rows are answered by the stub, which answers only the visitor's own
 * organisation's rows, as the shell's subject-scoped read does.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test environment-page-facts
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */

import type {
	APIRequestContext,
	ConsoleMessage,
	Page,
	Route,
} from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { devLogin, seedSiteSession, SITE_PORTAL } from './portal-nav.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const ROUTE = `/e2e-omgeving-feiten-${STAMP}`

/** stackiq's environments collection, as its contribution declares it for this visitor. */
const COLLECTIONS = [
	{
		id: 'clientEnvironments',
		register: 'stackiq',
		schema: 'clientEnvironment',
		scopeField: 'organisation',
		label: 'Omgevingen',
		listable: true,
		fields: [
			'host',
			'nextcloudVersion',
			'packageName',
			'hostingLocation',
			'testHost',
		],
	},
]

/** The facts the page shows, as a site writes them. */
const FACTS = [
	{ field: 'host', label: 'Adres', link: 'Open de werkplek' },
	{ field: 'nextcloudVersion', label: 'Nextcloud' },
	{ field: 'packageName', label: 'Pakket' },
	{
		field: 'hostingLocation',
		label: 'Locatie',
		valueLabels: { NL: 'Nederland' },
	},
	{ field: 'testHost', label: 'Testomgeving', link: 'Open de testomgeving' },
]

/** Gemeente Zuiddrecht's environment. */
const ZUIDDRECHT = {
	id: 'env-zuiddrecht',
	organisation: 'org-zuiddrecht',
	host: 'zuiddrecht.conduction.cloud',
	nextcloudVersion: '32.0.4',
	packageName: 'Gemeente',
	hostingLocation: 'NL',
}

/** Gemeente Noorderwaard's environment, with a test environment. */
const NOORDERWAARD = {
	id: 'env-noorderwaard',
	organisation: 'org-noorderwaard',
	host: 'noorderwaard.commonground.nu',
	nextcloudVersion: '33.0.1',
	packageName: 'Gemeente',
	hostingLocation: 'NL',
	testHost: 'test.noorderwaard.commonground.nu',
}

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
					{
						id: 'omgeving-feiten',
						widgetKey: 'nlOwnFacts',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 12,
						gridHeight: 4,
						props: {
							label: 'Je omgeving',
							app: 'stackiq',
							collection: 'clientEnvironments',
							fields: FACTS,
						},
					},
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
 * Sign a person in for one organisation, answer stackiq's read with that
 * organisation's environments only, and open the environment page.
 *
 * @param page The page.
 * @param requestContext The request fixture.
 * @param own The environments of the visitor's organisation.
 * @param record The trailing id the route names, or '' for the page itself.
 * @return Every console line the page wrote.
 */
async function openEnvironment(
	page: Page,
	requestContext: APIRequestContext,
	own: object[],
	record = '',
): Promise<string[]> {
	const lines: string[] = []
	page.on('console', (message: ConsoleMessage) => lines.push(message.text()))
	const token = await devLogin(
		requestContext,
		`subject-environment-${Date.now()}`,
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
	await page.route(
		/\/portal\/api\/collections\/stackiq\/clientEnvironment(\?.*)?$/,
		(route: Route) => route.fulfill({ json: { objects: own } }),
	)
	const path = record === '' ? ROUTE : `${ROUTE}/${record}`
	await page.goto(
		`${SITE}?portal=${SITE_PORTAL}&route=${encodeURIComponent(path)}`,
	)
	return lines
}

test.describe("the environment page's facts", () => {
	test("A person sees their own organisation's environment", async ({
		page,
		request: api,
	}) => {
		// @e2e client-environment-status::a-person-sees-their-own-organisations-environment
		await openEnvironment(page, api, [ZUIDDRECHT])

		const facts = page.getByTestId('nl-own-facts')
		await expect(facts.getByTestId('nl-own-facts-item').first()).toBeVisible()
		await expect(facts).toContainText('zuiddrecht.conduction.cloud')
		await expect(facts).not.toContainText('noorderwaard')
	})

	test("Another organisation's environment is not found", async ({
		page,
		request: api,
	}) => {
		// @e2e client-environment-status::another-organisations-environment-is-not-found
		const lines = await openEnvironment(page, api, [ZUIDDRECHT], NOORDERWAARD.id)

		const facts = page.getByTestId('nl-own-facts')
		// The same answer as for an id that does not exist: nothing to show.
		await expect(facts.getByTestId('nl-own-facts-none')).toBeVisible()
		await expect(facts.getByTestId('nl-own-facts-item')).toHaveCount(0)
		await expect(page.locator('main')).not.toContainText('zuiddrecht')
		await expect(page.locator('main')).not.toContainText('noorderwaard')
		expect(lines.filter((line) => /noorderwaard/i.test(line))).toEqual([])
	})

	test('The facts are shown with a way in', async ({ page, request: api }) => {
		// @e2e client-environment-status::the-facts-are-shown-with-a-way-in
		await openEnvironment(page, api, [NOORDERWAARD])

		const facts = page.getByTestId('nl-own-facts')
		const item = (label: string) =>
			facts.getByTestId('nl-own-facts-item').filter({ hasText: label })
		await expect(item('Adres')).toContainText('noorderwaard.commonground.nu')
		await expect(item('Nextcloud')).toContainText('33.0.1')
		await expect(item('Pakket')).toContainText('Gemeente')
		await expect(item('Locatie')).toContainText('Nederland')

		const links = facts.getByTestId('nl-own-facts-link')
		await expect(links.filter({ hasText: 'Open de werkplek' })).toHaveAttribute(
			'href',
			'https://noorderwaard.commonground.nu',
		)
		await expect(
			links.filter({ hasText: 'Open de testomgeving' }),
		).toHaveAttribute('href', 'https://test.noorderwaard.commonground.nu')
	})
})
