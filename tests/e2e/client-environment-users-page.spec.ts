/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-organisation-users, the client environment users page
 * (REQ-COU-007 to REQ-COU-010, REQ-COU-012): one test per scenario of
 * ConductionNL/portaliq#5355, in the browser.
 *
 * WHAT IS REAL. A CMS page on the seeded portal (ci-seed.sh) that places the
 * nlEnvironmentUsers block, created through OpenRegister's object API as the
 * admin and deleted afterwards; the dev sign-in, the site, the block, its
 * filters, the CSV download, its calls and its Dutch wording.
 *
 * WHAT IS ROUTED, AND WHY. The platform API broker is not on the test
 * instance, so the portal's own environment users routes
 * (`/portal/api/team/environment/...`) are answered by a fake that plays the
 * server's answers: the list with its counts, 503 when the environment does
 * not answer, and `no-consent` when the environment's consent is off. The
 * server side of each answer is covered by tests/Unit/Controller/EnvironmentUsersControllerTest.php.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test client-environment-users-page
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */

import type { APIRequestContext, Page, Request, Route } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { readFile } from 'node:fs/promises'
import { resolveBaseURL } from './base-url.ts'
import { devLogin, seedSiteSession, SITE_PORTAL } from './portal-nav.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const ROUTE = `/e2e-gebruikers-${STAMP}`
const TICKET = 'Vraag een wijziging aan met een ticket.'

const NOW = Math.floor(Date.now() / 1000)
const DAY = 86400

/**
 * One user of Noorderwaard's environment.
 *
 * @param index Its number.
 * @param group Its group.
 * @param lastLogin When it last signed in, in Unix seconds.
 * @return the user as the broker relays it
 */
function user(index: number, group: string, lastLogin: number): object {
	return {
		id: `user-${group.toLowerCase()}-${index}`,
		displayName: `${group} medewerker ${index}`,
		email: `medewerker${index}@${group.toLowerCase()}.noorderwaard.nl`,
		groups: [group],
		status: 'active',
		lastLogin,
	}
}

/** Burgerzaken: 48 users, seven of whom have not signed in for 90 days. */
const BURGERZAKEN = Array.from({ length: 48 }, (_, index) =>
	user(index + 1, 'Burgerzaken', index < 7 ? NOW - 120 * DAY : NOW - DAY),
)

/** The whole environment: 412 users. */
const EVERYONE = [
	...BURGERZAKEN,
	...Array.from({ length: 364 }, (_, index) =>
		user(index + 1, 'Sociaal', NOW - 2 * DAY),
	),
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

test.beforeAll(async () => {
	const api = await adminApi()
	const res = await api.post(`${OBJECTS}/page`, {
		data: {
			title: `Gebruikers ${STAMP}`,
			route: ROUTE,
			portal: SITE_PORTAL,
			status: 'published',
			locale: 'nl',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'omgeving-gebruikers',
						widgetKey: 'nlEnvironmentUsers',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 12,
						gridHeight: 8,
						props: {
							ticketText: TICKET,
							ticketLabel: 'Ticket aanmaken',
							ticketHref: '/tickets/nieuw',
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
	acceptDownloads: true,
})

/**
 * The list answer for one group, or for everyone, with its counts.
 *
 * @param users The users of the environment.
 * @param group The group asked for, or ''.
 * @return the server's answer
 */
function listAnswer(users: object[], group: string): object {
	const rows = users.filter(
		(row) =>
			group === '' || (row as { groups: string[] }).groups.includes(group),
	)
	const inactive = rows.filter(
		(row) => NOW - (row as { lastLogin: number }).lastLogin >= 90 * DAY,
	).length
	return {
		state: 'read',
		users: rows,
		counts: {
			active: rows.length - inactive,
			notSignedIn: inactive,
			invited: 0,
		},
		actions: true,
	}
}

/**
 * Sign Sanne in as a client administrator, route the environment users calls
 * to the given answer, and open the users page.
 *
 * @param page The page.
 * @param requestContext The request fixture.
 * @param answer Answers a read: status and body.
 * @return the environment users requests the page made
 */
async function openUsers(
	page: Page,
	requestContext: APIRequestContext,
	answer: (group: string) => { status: number; json: object },
): Promise<Request[]> {
	const calls: Request[] = []
	const token = await devLogin(
		requestContext,
		`subject-environment-users-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route(
		/\/portal\/api\/team\/environment\/users(\?.*)?$/,
		(route: Route) => {
			calls.push(route.request())
			const group =
				new URL(route.request().url()).searchParams.get('group') ?? ''
			const { status, json } = answer(group)
			return route.fulfill({ status, json })
		},
	)
	await page.goto(
		`${SITE}?portal=${SITE_PORTAL}&route=${encodeURIComponent(ROUTE)}`,
	)
	return calls
}

test.describe('the client environment users page', () => {
	test('Filter on one group', async ({ page, request: api }) => {
		// @e2e client-organisation-users::filter-on-one-group
		const calls = await openUsers(page, api, (group) => ({
			status: 200,
			json: listAnswer(EVERYONE, group),
		}))
		const block = page.getByTestId('nl-environment-users')
		await expect(block.getByTestId('nl-environment-users-row')).toHaveCount(412)

		await block.getByTestId('nl-environment-users-group').fill('Burgerzaken')
		await block.getByTestId('nl-environment-users-group').blur()

		await expect(block.getByTestId('nl-environment-users-row')).toHaveCount(48)
		await expect(block.getByTestId('nl-environment-users-counts')).toHaveText(
			'41 actief, 7 niet ingelogd in 90 dagen, 0 uitgenodigd',
		)
		await expect(
			block.getByTestId('nl-environment-users-row').first(),
		).toContainText('Niet ingelogd in 90 dagen')
		await expect(
			block.getByTestId('nl-environment-users-row').last(),
		).toContainText('Actief')
		expect(calls.some((call) => call.url().includes('group=Burgerzaken'))).toBe(
			true,
		)
	})

	test('Export the list', async ({ page, request: api }) => {
		// @e2e client-organisation-users::export-the-list
		await openUsers(page, api, (group) => ({
			status: 200,
			json: listAnswer(EVERYONE, group),
		}))
		const block = page.getByTestId('nl-environment-users')
		await block.getByTestId('nl-environment-users-group').fill('Burgerzaken')
		await block.getByTestId('nl-environment-users-group').blur()
		await expect(block.getByTestId('nl-environment-users-row')).toHaveCount(48)

		const [download] = await Promise.all([
			page.waitForEvent('download'),
			block.getByRole('button', { name: 'Download als CSV' }).click(),
		])
		const csv = await readFile(await download.path(), 'utf8')
		const lines = csv.trim().split('\r\n')
		expect(lines[0]).toBe('"Gebruiker","E-mailadres","Groep"')
		expect(lines).toHaveLength(49)
		expect(lines.slice(1).every((line) => line.endsWith('"Burgerzaken"'))).toBe(
			true,
		)
	})

	test('Revoke the licences of inactive users', async ({ page, request: api }) => {
		// @e2e client-organisation-users::revoke-the-licences-of-inactive-users
		let revoked: string[] = []
		await page.route(
			'**/portal/api/team/environment/licences/revoke',
			(route: Route) => {
				const body = route.request().postDataJSON() as { userIds: string[] }
				revoked = body.userIds
				return route.fulfill({
					json: { result: 'done', revoked: body.userIds, nextMonth: 405 },
				})
			},
		)
		await openUsers(page, api, (group) => ({
			status: 200,
			json: listAnswer(
				EVERYONE.filter(
					(row) => !revoked.includes((row as { id: string }).id),
				),
				group,
			),
		}))
		const block = page.getByTestId('nl-environment-users')
		await expect(block.getByTestId('nl-environment-users-row')).toHaveCount(412)

		await block.getByTestId('nl-environment-users-revoke').click()

		await expect(block.getByTestId('nl-environment-users-note')).toHaveText(
			'7 licenties ingetrokken; hun bestanden blijven. Volgende maand telt 405.',
		)
		expect(revoked).toHaveLength(7)
		await expect(block.getByTestId('nl-environment-users-row')).toHaveCount(405)
	})

	test('A guest from another municipality', async ({ page, request: api }) => {
		// @e2e client-organisation-users::a-guest-from-another-municipality
		let invited: { email: string } | null = null
		await page.route('**/portal/api/team/environment/guests', (route: Route) => {
			invited = route.request().postDataJSON() as { email: string }
			return route.fulfill({ json: { result: 'done' } })
		})
		const kees = {
			id: 'kees.mulder',
			displayName: 'Kees Mulder',
			email: 'kees.mulder@westerbrug.nl',
			groups: [],
			status: 'guest',
			lastLogin: NOW - DAY,
		}
		await openUsers(page, api, (group) => ({
			status: 200,
			json: listAnswer(
				invited === null ? BURGERZAKEN : [...BURGERZAKEN, kees],
				group,
			),
		}))
		const block = page.getByTestId('nl-environment-users')
		await expect(block.getByTestId('nl-environment-users-row')).toHaveCount(48)

		await block.locator('input[type="email"]').fill('kees.mulder@westerbrug.nl')
		await block.getByRole('button', { name: 'Gast uitnodigen' }).click()

		await expect(block.getByTestId('nl-environment-users-note')).toHaveText(
			'Gast uitgenodigd. Bij het inloggen volgt een tweede stap.',
		)
		expect(invited).toEqual({ email: 'kees.mulder@westerbrug.nl', name: '' })
		const row = block
			.getByTestId('nl-environment-users-row')
			.filter({ hasText: 'Kees Mulder' })
		await expect(row).toContainText('Gast')
	})

	test('The environment does not answer', async ({ page, request: api }) => {
		// @e2e client-organisation-users::the-environment-does-not-answer
		await openUsers(page, api, () => ({
			status: 503,
			json: { state: 'unavailable', users: [], actions: false },
		}))
		const block = page.getByTestId('nl-environment-users')

		await expect(
			block.getByTestId('nl-environment-users-unavailable'),
		).toHaveText('De gebruikers van je omgeving kunnen nu niet worden gelezen.')
		await expect(block.getByTestId('nl-environment-users-table')).toHaveCount(0)
		await expect(block.getByTestId('nl-environment-users-revoke')).toHaveCount(0)
		await expect(
			block.getByRole('button', { name: 'Gast uitnodigen' }),
		).toHaveCount(0)
	})

	test('No consent for this environment', async ({ page, request: api }) => {
		// @e2e client-organisation-users::no-consent-for-this-environment
		await openUsers(page, api, () => ({
			status: 200,
			json: { state: 'no-consent', users: [], actions: false },
		}))
		const block = page.getByTestId('nl-environment-users')

		await expect(block.getByTestId('nl-environment-users-ticket')).toHaveText(
			TICKET,
		)
		await expect(
			block.getByRole('link', { name: 'Ticket aanmaken' }),
		).toHaveAttribute('href', '/tickets/nieuw')
		await expect(block.getByTestId('nl-environment-users-table')).toHaveCount(0)
		await expect(block.getByTestId('nl-environment-users-revoke')).toHaveCount(0)
	})
})
