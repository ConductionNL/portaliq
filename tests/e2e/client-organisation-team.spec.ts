/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The portal team of a client organisation on mijn-conduction (board
 * conduction/PtTeam, client-organisation-users REQ-COU-002 to REQ-COU-004):
 * Fatima, the administrator of Gemeente Zuiddrecht's portal team, sees her
 * colleagues with their role and the seats in use, invites a colleague within
 * the seats, is told where to get more seats when none is free, and hears
 * that another administrator is needed first when the server keeps her role.
 *
 * What is real: the mijn-conduction example site (installed through the admin
 * API when the instance lacks it) with its /team page and the nlOwnTeam
 * block, the dev sign-in and the site's own drawing.
 *
 * What is routed: the team API (`/portal/api/team`, its invitations and role
 * change). The server side of those answers, the gate, the seat check, the
 * last-administrator guard and the audit entries, is covered by PHPUnit
 * (`ClientTeamServiceTest`, `ClientTeamControllerTest`); this spec checks
 * what the client reads.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test client-organisation-team
 *
 * @spec openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = 'mijn-conduction'
const ADMIN = Buffer.from('admin:admin').toString('base64')

type Person = {
	subjectRef: string
	name: string
	email: string
	role: 'administrator' | 'member'
	lastActive: string
	self?: boolean
}

/** Gemeente Zuiddrecht's portal team: Fatima administers, five colleagues are members. */
const TEAM: Person[] = [
	{ subjectRef: 'zd-fatima', name: 'Fatima El-Amrani', email: 'f.elamrani@zuiddrecht.nl', role: 'administrator', lastActive: '2026-12-24T09:12:00Z', self: true },
	{ subjectRef: 'zd-bram', name: 'Bram Kok', email: 'b.kok@zuiddrecht.nl', role: 'member', lastActive: '2026-12-23T14:30:00Z' },
	{ subjectRef: 'zd-sanne', name: 'Sanne de Wit', email: 's.dewit@zuiddrecht.nl', role: 'member', lastActive: '2026-12-22T08:05:00Z' },
	{ subjectRef: 'zd-joost', name: 'Joost Hendriks', email: 'j.hendriks@zuiddrecht.nl', role: 'member', lastActive: '2026-12-19T16:40:00Z' },
	{ subjectRef: 'zd-mila', name: 'Mila Verbeek', email: 'm.verbeek@zuiddrecht.nl', role: 'member', lastActive: '2026-12-18T10:00:00Z' },
	{ subjectRef: 'zd-ruud', name: 'Ruud Smits', email: 'r.smits@zuiddrecht.nl', role: 'member', lastActive: '' },
]

/**
 * Install the example site through the admin API when it is not there yet.
 *
 * @param request The request fixture.
 */
async function ensureSite(request: APIRequestContext): Promise<void> {
	const site = await request.get(
		`/apps/portaliq/api/content/site?portal=${PORTAL}`,
	)
	if (site.ok() && (await site.json()).slug === PORTAL) {
		return
	}
	const res = await request.post(
		`/apps/portaliq/api/example-sites/${PORTAL}/install`,
		{
			headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		},
	)
	expect(res.ok(), `example site ${PORTAL} must install`).toBeTruthy()
}

/**
 * Sign Fatima in and route the team API.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param seats The seats in use and the limit the reader answers.
 * @param seats.inUse Seats in use, open invitations included.
 * @param seats.limit The seat limit.
 * @param answers What the invitation and role-change endpoints answer.
 * @param answers.invite The invitation answer: status and result.
 * @param answers.invite.status The HTTP status.
 * @param answers.invite.result The result word.
 * @param answers.role The HTTP status of a role change.
 * @return The team as the routes hold it, so a test can see what was invited.
 */
async function signInAsFatima(
	page: Page,
	request: APIRequestContext,
	seats: { inUse: number, limit: number },
	answers: { invite?: { status: number, result: string }, role?: number } = {},
): Promise<{ people: Person[], invited: string[] }> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-zuiddrecht-fatima-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)

	const state = { people: [...TEAM], invited: [] as string[] }
	await page.route('**/portal/api/team', (route: Route) =>
		route.fulfill({
			json: {
				people: state.people,
				seats: { inUse: seats.inUse + state.invited.length, limit: seats.limit },
			},
		}),
	)
	await page.route('**/portal/api/team/invitations', async (route: Route) => {
		const invite = answers.invite ?? { status: 200, result: 'invited' }
		if (invite.result === 'invited') {
			const { email } = route.request().postDataJSON() as { email: string }
			state.invited.push(email)
			state.people.push({ subjectRef: `zd-new-${state.invited.length}`, name: email, email, role: 'member', lastActive: '' })
		}
		await route.fulfill({ status: invite.status, json: { result: invite.result } })
	})
	await page.route('**/portal/api/team/*/role', (route: Route) =>
		route.fulfill({
			status: answers.role ?? 200,
			json: { result: (answers.role ?? 200) === 409 ? 'last_administrator' : 'changed' },
		}),
	)
	return state
}

/**
 * Open the team page of the site.
 *
 * @param page The page.
 */
async function openTeam(page: Page): Promise<void> {
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/team')}`,
	)
	await expect(page.getByTestId('nl-own-team-table')).toBeVisible()
}

test.describe('The portal team of a client organisation', () => {
	test('the administrator sees the team with roles, last activity and the seats', async ({ page, request }) => {
		// @e2e client-organisation-users::the-team-with-its-seats
		await signInAsFatima(page, request, { inUse: 6, limit: 10 })
		await openTeam(page)

		await expect(page.getByTestId('nl-own-team-row')).toHaveCount(6)
		await expect(page.getByTestId('nl-own-team-seats')).toHaveText('6 van 10 plekken in gebruik')
		const fatima = page.getByTestId('nl-own-team-row').filter({ hasText: 'Fatima El-Amrani' })
		await expect(fatima).toContainText('Beheerder')
		await expect(fatima.getByTestId('nl-own-team-self')).toBeVisible()
		const ruud = page.getByTestId('nl-own-team-row').filter({ hasText: 'Ruud Smits' })
		await expect(ruud).toContainText('Lid')
		await expect(ruud).toContainText('Nog niet ingelogd')
	})

	test('an invitation within the seats is sent and the colleague shows in the team', async ({ page, request }) => {
		// @e2e client-organisation-users::an-invitation-within-the-seats
		const state = await signInAsFatima(page, request, { inUse: 6, limit: 10 })
		await openTeam(page)

		await page.getByTestId('nl-own-team-invite-email').fill('b.kok@zuiddrecht.nl')
		await page.getByTestId('nl-own-team-invite-submit').click()

		await expect(page.getByTestId('nl-own-team-invite-note')).toHaveText('De uitnodiging is verstuurd.')
		expect(state.invited).toEqual(['b.kok@zuiddrecht.nl'])
		await expect(page.getByTestId('nl-own-team-row')).toHaveCount(7)
		await expect(page.getByTestId('nl-own-team-seats')).toHaveText('7 van 10 plekken in gebruik')
	})

	test('with no seat free the portal says so and points to ordering more', async ({ page, request }) => {
		// @e2e client-organisation-users::no-seat-is-free
		const state = await signInAsFatima(page, request, { inUse: 10, limit: 10 }, { invite: { status: 409, result: 'no_seat' } })
		await openTeam(page)

		await page.getByTestId('nl-own-team-invite-email').fill('k.mulder@zuiddrecht.nl')
		await page.getByTestId('nl-own-team-invite-submit').click()

		const note = page.getByTestId('nl-own-team-invite-note')
		await expect(note).toHaveText('Er is geen vrije plek voor nog een collega. Vraag via een ticket om meer plekken.')
		await expect(note).toHaveAttribute('role', 'alert')
		expect(state.invited).toEqual([])
		await expect(page.getByTestId('nl-own-team-row')).toHaveCount(6)
	})

	test('a change that would leave no administrator says another administrator is needed first', async ({ page, request }) => {
		// @e2e client-organisation-users::the-last-administrator-stays
		await signInAsFatima(page, request, { inUse: 6, limit: 10 }, { role: 409 })
		await openTeam(page)

		await page.getByTestId('nl-own-team-row').filter({ hasText: 'Bram Kok' }).getByTestId('nl-own-team-role').click()

		await expect(page.getByTestId('nl-own-team-action-failed')).toHaveText('Maak eerst een andere collega beheerder.')
	})
})
