/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * staff-screen-for-record-messages: the staff conversations page (RecordConversationsView, board
 * portaliq/PtRecordConversations). A teacher sees his threads with their
 * unread badges, filters on one pupil, opens a thread (it is marked read and
 * its badge goes), replies (the reply shows and the box empties), and a
 * refused reply keeps its text. A thread he is not party to says it was not
 * found, and with no threads the page says no resident has written yet.
 *
 * WHAT IS STUBBED. The four staff messaging endpoints under
 * `/apps/portaliq/api/staff/messages`, with page.route, so the threads and
 * messages are the board's and every call the page makes is recorded. The
 * page, the menu and the Nextcloud session are real; the endpoints
 * themselves are covered by MessageStaffControllerTest and by the live check.
 *
 * @spec openspec/specs/guardian-direct-messaging/spec.md#requirement-the-staff-conversations-page-shows-the-staff-members-record-threads-and-lets-them-reply
 */

import type { Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { readFileSync } from 'node:fs'

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

type Json = Record<string, any>

/** The app's setup wizard version: a dismissed wizard stays closed over the page. */
const SETUP_VERSION =
	JSON.parse(readFileSync(`${__dirname}/../../src/manifest.json`, 'utf8')).setup
		?.version ?? 0

/** The reply box's label, in English or Dutch. */
const REPLY = /Your reply|Uw antwoord/

/**
 * A moment some hours before now, so "today" and "yesterday" hold whenever the run is.
 *
 * @param hours how long ago
 * @return the moment
 */
function ago(hours: number): string {
	return new Date(Date.now() - hours * 60 * 60 * 1000).toISOString()
}

/**
 * The board's threads: Fatima about Vera with two unread, Mark about Lotte
 * with one, Priya about Sem answered.
 *
 * @return the threads
 */
function boardThreads(): Json[] {
	return [
		{
			id: 't-vera',
			kind: 'direct',
			participantRefs: ['fatima', ADMIN_USER],
			residentName: 'Fatima El-Amrani',
			recordRef: 'e-vera',
			recordLabel: 'Vera El-Amrani, Groep 7',
			recordUrl: '/apps/learniq/learner-profiles/e-vera',
			title: 'Vera komt dinsdag later',
			createdAt: ago(40),
			summary: {
				unread: 2,
				lastBody: 'En alvast bedankt voor het snelle antwoord.',
				lastSentAt: ago(1),
				lastFromMe: false,
			},
		},
		{
			id: 't-lotte',
			kind: 'direct',
			participantRefs: ['mark', ADMIN_USER],
			residentName: 'Mark de Vries',
			recordRef: 'e-lotte',
			recordLabel: 'Lotte de Vries, Groep 7',
			recordUrl: '',
			title: 'Lotte haar bril',
			createdAt: ago(30),
			summary: {
				unread: 1,
				lastBody: 'Ligt hij misschien in de klas?',
				lastSentAt: ago(2),
				lastFromMe: false,
			},
		},
		{
			id: 't-sem',
			kind: 'direct',
			participantRefs: ['priya', ADMIN_USER],
			residentName: 'Priya Bakker',
			recordRef: 'e-sem',
			recordLabel: 'Sem Bakker, Groep 7',
			recordUrl: '',
			title: 'Oudergesprek verzetten',
			createdAt: ago(50),
			summary: {
				unread: 0,
				lastBody: 'Dat kan, dinsdag 15:30.',
				lastSentAt: ago(3),
				lastFromMe: true,
			},
		},
	]
}

/** Vera's thread: his reply read by Fatima, then two messages he has not read. */
const VERA_MESSAGES: Json[] = [
	{
		id: 'm1',
		senderRef: 'fatima',
		body: 'Vera heeft dinsdag een afspraak bij de tandarts.',
		sentAt: ago(40),
		readBy: ['fatima', ADMIN_USER],
	},
	{
		id: 'm2',
		senderRef: ADMIN_USER,
		body: 'Komt ze zelf of brengt u haar?',
		sentAt: ago(38),
		readBy: [ADMIN_USER, 'fatima'],
		readAt: ago(36),
	},
	{
		id: 'm3',
		senderRef: 'fatima',
		body: 'Ik breng haar zelf.',
		sentAt: ago(1.2),
		readBy: ['fatima'],
	},
	{
		id: 'm4',
		senderRef: 'fatima',
		body: 'En alvast bedankt voor het snelle antwoord.',
		sentAt: ago(1),
		readBy: ['fatima'],
	},
]

/**
 * Stub the staff endpoints and record what the page calls.
 *
 * @param page the page
 * @param options the threads to answer, and whether a reply is refused
 * @param options.threads the threads
 * @param options.refuseReply whether posting a reply answers 404
 * @return the calls, as `METHOD path` and the posted bodies
 */
async function stubStaff(
	page: Page,
	options: { threads: Json[]; refuseReply?: boolean },
): Promise<{ calls: string[]; bodies: Json[] }> {
	const calls: string[] = []
	const bodies: Json[] = []
	await page.route(
		'**/apps/portaliq/api/staff/messages/**',
		async (route: Route) => {
			const request = route.request()
			const path = new URL(request.url()).pathname.replace(
				/^.*\/api\/staff\/messages/,
				'',
			)
			calls.push(`${request.method()} ${path}`)
			if (request.method() === 'GET' && path === '/threads') {
				return route.fulfill({ json: options.threads })
			}
			const match = path.match(/^\/threads\/([^/]+)\/(messages|read)$/)
			const known =
				match !== null && options.threads.some((t) => t.id === match[1])
			if (!known) {
				return route.fulfill({ status: 404, json: { error: 'not_found' } })
			}
			if (match[2] === 'read') {
				return route.fulfill({ status: 204, body: '' })
			}
			if (request.method() === 'GET') {
				return route.fulfill({
					json: match[1] === 't-vera' ? VERA_MESSAGES : [],
				})
			}
			bodies.push(request.postDataJSON())
			return options.refuseReply
				? route.fulfill({ status: 404, json: { error: 'not_found' } })
				: route.fulfill({ status: 204, body: '' })
		},
	)
	return { calls, bodies }
}

test.describe('staff conversations page (RecordConversationsView)', () => {
	test.beforeEach(async ({ page }) => {
		await page.addInitScript((version) => {
			window.localStorage.setItem(
				`cn-setup-wizard-dismissed:portaliq:${version}`,
				'1',
			)
		}, SETUP_VERSION)
		await page.goto('/login')
		await page.fill('#user', ADMIN_USER)
		await page.fill('#password', ADMIN_PASS)
		await page.click('button[type=submit]')
		await page.waitForURL((url) => !url.pathname.includes('/login'))
	})

	// @e2e guardian-direct-messaging::a-teacher-opens-a-parents-thread-and-replies
	test("A teacher opens a parent's thread and replies", async ({ page }) => {
		const { calls, bodies } = await stubStaff(page, { threads: boardThreads() })
		await page.goto('/apps/portaliq/conversations')

		await expect(page.getByTestId('cn-nav-count-ConversationsMenu')).toHaveText(
			'2',
		)
		const rows = page.getByTestId('conversation-row')
		await expect(rows).toHaveCount(3)
		await expect(rows.first()).toContainText('Fatima El-Amrani')
		await expect(rows.first().getByTestId('conversation-unread')).toHaveText('2')

		await rows.first().click()
		const thread = page.getByTestId('conversation-thread')
		await expect(thread.getByRole('heading', { level: 2 })).toHaveText(
			'Vera komt dinsdag later',
		)
		await expect(thread.getByTestId('conversation-new-marker')).toBeVisible()
		await expect(thread.getByTestId('conversation-message')).toHaveCount(4)
		await expect(thread.getByTestId('conversation-record-link')).toHaveAttribute(
			'href',
			/\/apps\/learniq\/learner-profiles\/e-vera$/,
		)
		await expect.poll(() => calls).toContain('POST /threads/t-vera/read')
		await expect(rows.first().getByTestId('conversation-unread')).toHaveCount(0)
		await expect(page.getByTestId('cn-nav-count-ConversationsMenu')).toHaveText(
			'1',
		)

		const reply = thread.getByRole('textbox', { name: REPLY })
		await reply.fill('Dat is goed')
		await thread.getByRole('button', { name: /Send|Versturen/ }).click()
		await expect(thread.getByTestId('conversation-message')).toHaveCount(5)
		await expect(
			thread.getByTestId('conversation-message').last(),
		).toContainText('Dat is goed')
		await expect(reply).toHaveValue('')
		expect(bodies).toEqual([{ body: 'Dat is goed' }])
	})

	test('A refused reply keeps its text and says so', async ({ page }) => {
		await stubStaff(page, { threads: boardThreads(), refuseReply: true })
		await page.goto('/apps/portaliq/conversations?thread=t-vera')

		const thread = page.getByTestId('conversation-thread')
		const reply = thread.getByRole('textbox', { name: REPLY })
		await reply.fill('Dat is goed')
		await thread.getByRole('button', { name: /Send|Versturen/ }).click()
		await expect(thread.getByTestId('conversation-refused')).toBeVisible()
		await expect(reply).toHaveValue('Dat is goed')
		await expect(thread.getByTestId('conversation-message')).toHaveCount(4)
	})

	// @e2e guardian-direct-messaging::filtering-on-one-pupil
	// @e2e guardian-direct-messaging::filtering-on-one-pupil
	test('Filtering on one pupil', async ({ page }) => {
		await stubStaff(page, { threads: boardThreads() })
		await page.goto('/apps/portaliq/conversations')

		await page.getByTestId('conversations-record').selectOption('e-vera')
		await expect(page.getByTestId('conversation-row')).toHaveCount(1)
		await expect(page.getByTestId('conversations-filter-all')).toContainText('1')
		await expect(page.getByTestId('conversations-filter-unread')).toContainText(
			'1',
		)
	})

	// @e2e guardian-direct-messaging::nothing-yet
	// @e2e guardian-direct-messaging::nothing-yet
	test('Nothing yet', async ({ page }) => {
		await stubStaff(page, { threads: [] })
		await page.goto('/apps/portaliq/conversations')

		await expect(page.getByTestId('conversations-empty')).toBeVisible()
		await expect(page.getByTestId('conversation-row')).toHaveCount(0)
		await expect(page.getByRole('textbox', { name: REPLY })).toHaveCount(0)
	})

	// @e2e guardian-direct-messaging::a-thread-the-teacher-is-not-party-to
	// @e2e guardian-direct-messaging::a-thread-the-teacher-is-not-party-to
	test('A thread the teacher is not party to', async ({ page }) => {
		await stubStaff(page, { threads: boardThreads() })
		await page.goto('/apps/portaliq/conversations?thread=t-not-mine')

		await expect(page.getByTestId('conversation-not-found')).toHaveText(
			/This conversation was not found|Dit gesprek is niet gevonden/,
		)
		await expect(page.getByRole('textbox', { name: REPLY })).toHaveCount(0)
	})
})
