/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A guardian's conversations with school on the messages page
 * (portal-contribution-contract): a tab per child once there are two, the
 * newest conversation first with "Nieuw" while it holds an unread message, a
 * reply posted to the open conversation, and a new message to the teacher a
 * school names for one child's enrolment.
 *
 * What is real: the Zuiddrecht example site, the signed-in shell and the
 * messages page as the site draws it. What is routed: the resident's
 * messaging endpoints (threads, a thread's messages, contacts, a new thread,
 * a reply and the read mark), so the page's own behaviour is what is tested.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test messages-per-child
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-messages-page-groups-conversations-per-record-and-lets-a-resident-write-and-reply
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-resident-may-start-a-conversation-only-with-a-contact-of-their-own-record
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	timezoneId: 'Europe/Amsterdam',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

type Row = Record<string, unknown>

/** Fatima's conversation with Meester Daan about Vera: read. */
const ABOUT_VERA = {
	id: 't-vera',
	title: 'Spreekbeurt',
	staffName: 'Meester Daan',
	recordRef: 'enr-vera',
	recordLabel: 'Vera, Groep 7',
	createdAt: '2026-09-28T10:00:00+02:00',
	summary: {
		lastBody: 'Vera mag haar spreekbeurt op dinsdag houden.',
		lastSentAt: '2026-09-29T10:00:00+02:00',
		unread: 0,
	},
}

/** Fatima's conversation with Juf Esra about Sami: newer, one unread. */
const ABOUT_SAMI = {
	id: 't-sami',
	title: 'Schoolreis',
	staffName: 'Juf Esra',
	recordRef: 'enr-sami',
	recordLabel: 'Sami, Groep 3',
	createdAt: '2026-09-30T08:00:00+02:00',
	summary: {
		lastBody: 'Wilt u het toestemmingsformulier tekenen?',
		lastSentAt: '2026-10-02T08:30:00+02:00',
		unread: 1,
	},
}

/** The teachers the school names for each child's enrolment. */
const CONTACTS = [
	{
		staffRef: 'staff-daan',
		name: 'Meester Daan',
		role: 'Leerkracht',
		recordRef: 'enr-vera',
		recordLabel: 'Vera, Groep 7',
	},
	{
		staffRef: 'staff-esra',
		name: 'Juf Esra',
		role: 'Leerkracht',
		recordRef: 'enr-sami',
		recordLabel: 'Sami, Groep 3',
	},
]

type Setup = {
	threads: Array<Row>
	contacts?: Array<Row>
}

type Sent = { path: string; body: Row }

/**
 * Sign in, route the messaging endpoints and open the messages page. A new
 * thread is answered as `t-new` and joins the list the next read gets.
 *
 * @param page The page.
 * @param request The API request context, for the dev login.
 * @param setup The threads and contacts the resident has.
 */
async function open(
	page: Page,
	request: APIRequestContext,
	setup: Setup,
): Promise<{ sent: Array<Sent> }> {
	const token = await devLogin(
		request,
		`subject-guardian-${Date.now()}`,
		'citizen',
		'dev-org',
	)
	await seedSiteSession(page, token)
	const threads = [...setup.threads]
	const sent: Array<Sent> = []
	await page.route('**/apps/portaliq/api/messages/**', async (route: Route) => {
		const request = route.request()
		const path = new URL(request.url()).pathname.replace(
			/^.*\/api\/messages/,
			'',
		)
		if (request.method() === 'POST') {
			const body = (request.postDataJSON() ?? {}) as Row
			if (path.endsWith('/read')) {
				return route.fulfill({ json: { ok: true } })
			}
			sent.push({ path, body })
			if (path === '/threads') {
				const contact = (setup.contacts || []).find(
					(c) =>
						c.staffRef === body.staffRef
						&& c.recordRef === body.recordRef,
				)
				threads.unshift({
					id: 't-new',
					title: body.title || '',
					staffName: contact?.name,
					recordRef: body.recordRef,
					recordLabel: contact?.recordLabel,
					createdAt: '2026-10-05T09:00:00+02:00',
					summary: {
						lastBody: body.body,
						lastSentAt: '2026-10-05T09:00:00+02:00',
						unread: 0,
					},
				})
				return route.fulfill({ json: { id: 't-new' } })
			}
			return route.fulfill({ json: { id: 'm-new' } })
		}
		if (path === '/threads') {
			return route.fulfill({ json: threads })
		}
		if (path === '/contacts') {
			return route.fulfill({
				json: {
					composeLabel: 'Een bericht aan school',
					composeHint: 'De leerkracht antwoordt binnen twee schooldagen.',
					contacts: setup.contacts || [],
				},
			})
		}
		const opened = /^\/threads\/([^/]+)\/messages$/.exec(path)
		if (opened) {
			const thread = threads.find(
				(t) => t.id === decodeURIComponent(opened[1]),
			)
			const summary = (thread?.summary || {}) as Row
			return route.fulfill({
				json: [
					{
						id: `${opened[1]}-1`,
						body: summary.lastBody || '',
						sentAt: summary.lastSentAt || '',
						senderType: 'staff',
					},
				],
			})
		}
		return route.fallback()
	})
	const params = new URLSearchParams({ portal: PORTAL, route: '/mijn/messages' })
	await page.goto(`${SITE_PATH}?${params.toString()}`)
	await expect(page.getByTestId('messages-thread').first()).toBeVisible()
	return { sent }
}

test.describe('the messages page per child', () => {
	test('two children give two tabs, and the newest conversation leads with Nieuw', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::two-children-two-tabs
		await open(page, request, { threads: [ABOUT_VERA, ABOUT_SAMI] })

		const tabs = page.getByTestId('messages-tab')
		await expect(tabs).toHaveText(['Alle berichten', 'Over Vera', 'Over Sami'])
		await expect(tabs.nth(0)).toHaveAttribute('aria-pressed', 'true')

		const cards = page.getByTestId('messages-thread')
		await expect(cards).toHaveCount(2)
		await expect(cards.nth(0)).toContainText('Schoolreis')
		await expect(cards.nth(0)).toContainText('over Sami')
		await expect(cards.nth(0)).toContainText('Nieuw')
		await expect(cards.nth(1)).toContainText('Spreekbeurt')
		await expect(cards.nth(1)).not.toContainText('Nieuw')

		// The child's tab shows that child's conversation only.
		await tabs.filter({ hasText: 'Over Vera' }).click()
		await expect(tabs.nth(1)).toHaveAttribute('aria-pressed', 'true')
		await expect(cards).toHaveCount(1)
		await expect(cards.first()).toContainText('Meester Daan')
		await expect(cards.first()).toContainText('over Vera')
	})

	test('a reply in an open conversation is posted to it and empties the form', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-reply-in-an-open-conversation
		const { sent } = await open(page, request, {
			threads: [ABOUT_VERA, ABOUT_SAMI],
		})

		const esra = page
			.getByTestId('messages-thread')
			.filter({ hasText: 'Juf Esra' })
		await esra.getByTestId('messages-open').click()
		await expect(esra).toContainText('Wilt u het toestemmingsformulier tekenen?')
		const form = esra.getByTestId('messages-reply')
		const field = form.getByRole('textbox')
		await field.fill('Dank u wel!')
		await form.getByRole('button').click()

		await expect.poll(() => sent.length).toBe(1)
		expect(sent[0]).toEqual({
			path: '/threads/t-sami/messages',
			body: { body: 'Dank u wel!' },
		})
		await expect(field).toHaveValue('')
		await expect(form.getByRole('status')).toHaveText('Uw bericht is verstuurd.')
	})

	test('a new message to Meester Daan about Vera starts a conversation over Vera', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fatima-writes-to-meester-daan-about-vera
		const { sent } = await open(page, request, {
			threads: [ABOUT_SAMI],
			contacts: CONTACTS,
		})

		const compose = page.getByTestId('messages-compose')
		await expect(compose.getByRole('heading')).toHaveText(
			'Een bericht aan school',
		)
		const to = compose.getByTestId('messages-compose-to')
		await to.selectOption({ label: 'Meester Daan, over Vera (Groep 7)' })
		await compose
			.getByTestId('messages-compose-body')
			.fill('Vera is morgen bij de tandarts.')
		await compose.getByRole('button').click()

		await expect.poll(() => sent.length).toBe(1)
		expect(sent[0].path).toBe('/threads')
		expect(sent[0].body).toMatchObject({
			staffRef: 'staff-daan',
			recordRef: 'enr-vera',
			body: 'Vera is morgen bij de tandarts.',
		})
		await expect(compose.getByTestId('messages-compose-notice')).toHaveText(
			'Uw bericht is verstuurd.',
		)
		// The new conversation is listed, about Vera, with Meester Daan.
		const daan = page
			.getByTestId('messages-thread')
			.filter({ hasText: 'Meester Daan' })
		await expect(daan).toHaveCount(1)
		await expect(daan).toContainText('over Vera')
		await expect(daan).toContainText('Vera is morgen bij de tandarts.')
	})
})
