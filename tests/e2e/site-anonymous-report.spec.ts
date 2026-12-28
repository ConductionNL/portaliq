/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A contributed action posts where its type is honoured (portaliq-cms,
 * REQ-PTB-012): a signed-out visitor sends the register seed's anonymous
 * `create` action ("Melding indienen" on /diensten/portaliq/meldingen) as one
 * request to the collection route without a bearer, and the report is stored;
 * a browser that holds a Nextcloud session as admin does not make admin the
 * report's owner; and an action of another type marked `anonymous` raises no
 * form, only the line that sign-in is needed.
 *
 * Everything is real: the register seed's contribution, the site, the
 * collection route and OpenRegister. The run seeds its own portal and one
 * contribution with an `update` action, and deletes what it created.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-anonymous-report
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-contributed-action-must-post-where-its-type-is-honoured-req-ptb-012
 */

import type { APIRequestContext, Page, Request } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-melding-${STAMP}`
/** The register seed's contributed page with its anonymous create action. */
const SEEDED = { page: 'meldingen', action: 'publicIntake' }
/** This run's contribution: an `update` action marked anonymous. */
const OTHER = { page: `wijzigen-${STAMP}`, action: `wijzig${STAMP}` }

/** What this run created, as `schema/id`, deleted afterwards in reverse. */
const created: string[] = []

/**
 * An admin API context, Basic auth with the OCS header so Nextcloud skips
 * its CSRF check. Seeding, reading back and cleanup only.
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
 * Create one row in portaliq's register and remember it for cleanup.
 *
 * @param api the admin context
 * @param schema the schema slug
 * @param data the row
 */
async function seed(
	api: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(
		res.ok(),
		`creating a ${schema} failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	created.push(`${schema}/${row['@self']?.id ?? row.id}`)
}

/**
 * The stored reports with this title, as admin reads them.
 *
 * @param title the report's title
 * @return the rows
 */
async function reportsTitled(title: string): Promise<Array<Record<string, any>>> {
	const api = await adminApi()
	const res = await api.get(`${OBJECTS}/exampleDocument`, {
		params: { title, _limit: 20 },
	})
	expect(res.ok(), `reading the reports failed: ${res.status()}`).toBe(true)
	const body = await res.json()
	await api.dispose()
	const rows = (body.results ?? body.objects ?? body) as Array<Record<string, any>>
	const mine = rows.filter((row) => row.title === title)
	for (const row of mine) {
		created.push(`exampleDocument/${row['@self']?.id ?? row.id}`)
	}
	return mine
}

/**
 * Open one contributed page of this run's portal.
 *
 * @param page the test's page
 * @param slug the contributed page's id under /diensten/portaliq/
 */
async function openContributed(page: Page, slug: string): Promise<void> {
	await page.goto(
		`${SITE}?portal=${PORTAL}&route=${encodeURIComponent(`/diensten/portaliq/${slug}`)}`,
	)
	await expect(page.getByTestId('contribution-page')).toBeVisible()
}

/**
 * Fill and send the seeded report form, and return the posts it made.
 *
 * @param page the test's page
 * @param title the report's title
 * @return the POST requests the form sent to the portal API
 */
async function sendReport(page: Page, title: string): Promise<Request[]> {
	const posts: Request[] = []
	page.on('request', (req) => {
		if (req.method() === 'POST' && req.url().includes('/portal/api/')) {
			posts.push(req)
		}
	})
	const form = page.getByTestId(`action-form-${SEEDED.action}`)
	await expect(form).toBeVisible()
	await form.getByLabel('title').fill(title)
	await form.getByLabel('status').fill('nieuw')
	const answer = page.waitForResponse(
		(res) =>
			res.request().method() === 'POST'
			&& res.url().includes('/portal/api/collections/'),
	)
	await form.getByRole('button').click()
	expect((await answer).ok(), 'the collection route takes the report').toBe(true)
	await expect(page.getByTestId(`action-result-${SEEDED.action}`)).toHaveAttribute(
		'role',
		'status',
	)
	return posts
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Meldingen ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(api, 'portalPage', {
		label: `Wijzigen ${STAMP}`,
		// Portaliq serves one stored contribution per audience; the register
		// seed's "Meldingen" holds `citizen`, so this one takes `business`.
		audience: 'business',
		status: 'active',
		collections: [],
		actions: [
			{
				id: OTHER.action,
				type: 'update',
				label: 'Gegevens wijzigen',
				register: 'portaliq',
				schema: 'exampleDocument',
				fields: ['title'],
				anonymous: true,
			},
		],
		pages: [
			{
				id: OTHER.page,
				label: 'Gegevens wijzigen',
				blocks: [
					{ type: 'richText', markdown: '## Wijzig je gegevens' },
					{ type: 'action', action: OTHER.action },
				],
			},
		],
	})
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const ref of created.splice(0).reverse()) {
		await api.delete(`${OBJECTS}/${ref}`)
	}
	await api.dispose()
})

test.describe('signed out', () => {
	test.use({
		storageState: { cookies: [], origins: [] },
		locale: 'nl-NL',
		serviceWorkers: 'block',
	})

	test('an anonymous report goes as one request to the collection route without a bearer, and is stored', async ({
		page,
	}) => {
		// @e2e portaliq-cms::an-anonymous-report-is-sent-without-a-session
		await openContributed(page, SEEDED.page)
		await expect(page.getByTestId('action-anonymous-note')).toBeVisible()

		const title = `Losse stoeptegel ${STAMP}`
		const posts = await sendReport(page, title)

		expect(posts, 'exactly one request leaves the form').toHaveLength(1)
		expect(posts[0].url()).toMatch(
			/\/portal\/api\/collections\/portaliq\/exampleDocument(\?|$)/,
		)
		expect(
			await posts[0].headerValue('authorization'),
			'no Authorization header',
		).toBeNull()
		await expect(
			page.getByTestId(`action-result-${SEEDED.action}`),
		).toContainText(/Anoniem verstuurd|Sent anonymously/)

		const stored = await reportsTitled(title)
		expect(stored, 'the report is stored once').toHaveLength(1)
		expect(stored[0].status).toBe('nieuw')
	})

	test('an update action marked anonymous raises no form, only that sign-in is needed', async ({
		page,
	}) => {
		// @e2e portaliq-cms::the-flag-on-another-type-raises-no-form
		await openContributed(page, OTHER.page)
		const action = page.locator(
			`section.pq-action[data-action="${OTHER.action}"]`,
		)
		await expect(
			action.getByRole('heading', { name: 'Gegevens wijzigen' }),
		).toBeVisible()
		await expect(action.getByTestId('action-signin-required')).toBeVisible()
		await expect(action.locator('form')).toHaveCount(0)
		await expect(page.getByTestId(`action-form-${OTHER.action}`)).toHaveCount(0)

		// The control: the seed's create action on its own page does draw its form.
		await openContributed(page, SEEDED.page)
		await expect(page.getByTestId(`action-form-${SEEDED.action}`)).toBeVisible()
	})
})

test.describe('with a Nextcloud session as admin', () => {
	test.use({ locale: 'nl-NL', serviceWorkers: 'block' })

	test('the anonymous report is not owned by admin', async ({ page }) => {
		// @e2e portaliq-cms::a-nextcloud-session-does-not-claim-an-anonymous-report
		await page.goto(`${BASE}/index.php/login`)
		await page.locator('#user').fill(ADMIN_USER)
		await page.locator('#password').fill(ADMIN_PASS)
		await page.locator('#password').press('Enter')
		await page.waitForURL((url) => !url.pathname.endsWith('/login'))
		const cookies = await page.context().cookies()
		expect(
			cookies.some(
				(cookie) =>
					cookie.name === 'nc_username' || cookie.name.startsWith('oc'),
			),
			'the browser holds a Nextcloud session',
		).toBe(true)

		await openContributed(page, SEEDED.page)
		const title = `Kapotte lantaarnpaal ${STAMP}`
		await sendReport(page, title)

		const stored = await reportsTitled(title)
		expect(stored, 'the report is stored once').toHaveLength(1)
		const owner = stored[0]['@self']?.owner ?? stored[0]._owner ?? null
		expect(owner).not.toBe(ADMIN_USER)
	})
})
