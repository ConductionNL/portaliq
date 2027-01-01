/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * staff-screen-for-record-messages: the staff conversations page, a manifest
 * chat page (board portaliq/PtRecordConversations). A teacher sees his threads
 * with their unread counts, narrows them to the unread or waiting ones, marks
 * them all read, and opens a thread to read its messages. With no threads the
 * list is empty.
 *
 * WHAT IS STUBBED. The staff chat endpoints under
 * `/apps/portaliq/api/staff/messages/chat`, with page.route, so the threads are
 * the board's and every call the page makes is recorded. The page, the menu
 * and the Nextcloud session are real; the endpoints themselves are covered by
 * MessageStaffControllerTest.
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

/** The board's threads as the chat endpoint lists them: two unread, one answered. */
const THREADS: Json[] = [
	{ id: 't-vera', title: 'Fatima El-Amrani - Vera El-Amrani, Groep 7', unread: 2 },
	{ id: 't-lotte', title: 'Mark de Vries - Lotte de Vries, Groep 7', unread: 1 },
	{ id: 't-sem', title: 'Priya Bakker - Sem Bakker, Groep 7', unread: 0 },
]

/** The threads still waiting for the staff member's reply. */
const WAITING = ['t-vera', 't-sem']

/**
 * The threads the list endpoint answers for a filter, with the read state.
 *
 * @param threads the board's threads
 * @param filter the `?filter=` value, or null
 * @param allRead whether Mark all as read was called
 * @return the rows
 */
function listThreads(threads: Json[], filter: string | null, allRead: boolean): Json[] {
	const rows = threads.map((thread) => ({
		...thread,
		unread: allRead ? 0 : thread.unread,
	}))
	if (filter === 'unread') {
		return rows.filter((thread) => thread.unread > 0)
	}
	if (filter === 'waiting') {
		return rows.filter((thread) => WAITING.includes(thread.id))
	}
	return rows
}

/**
 * Stub the staff chat endpoints and record what the page calls.
 *
 * @param page the page
 * @param threads the threads the list answers
 * @return the calls, as `METHOD path?query`
 */
async function stubStaffChat(page: Page, threads: Json[]): Promise<string[]> {
	const calls: string[] = []
	let allRead = false
	await page.route(
		'**/apps/portaliq/api/staff/messages/chat/**',
		async (route: Route) => {
			const url = new URL(route.request().url())
			const path = url.pathname.replace(/^.*\/api\/staff\/messages\/chat/, '')
			const method = route.request().method()
			calls.push(`${method} ${path}${url.search}`)
			if (method === 'POST' && path === '/threads/read') {
				allRead = true
				return route.fulfill({ status: 204, body: '' })
			}
			const list = path === '/threads' && method === 'GET'
			return route.fulfill({
				json: list ? listThreads(threads, url.searchParams.get('filter'), allRead) : [],
			})
		},
	)
	return calls
}

test.describe('staff conversations page (manifest chat page)', () => {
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

	// @e2e guardian-direct-messaging::a-teacher-sees-his-threads-with-their-unread-counts
	test('A teacher sees his threads with their unread counts', async ({ page }) => {
		await stubStaffChat(page, THREADS)
		await page.goto('/apps/portaliq/conversations')

		const rows = page.getByTestId('cn-chat-page-thread')
		await expect(rows).toHaveCount(3)
		await expect(rows.first()).toContainText('Fatima El-Amrani')
		await expect(rows.first().getByTestId('cn-chat-page-unread')).toHaveText('2')
		await expect(rows.nth(2).getByTestId('cn-chat-page-unread')).toHaveCount(0)
	})

	// @e2e guardian-direct-messaging::filtering-the-list-to-unread-and-waiting-threads
	test('Filtering to the unread and waiting threads', async ({ page }) => {
		const calls = await stubStaffChat(page, THREADS)
		await page.goto('/apps/portaliq/conversations')

		const filters = page.getByTestId('cn-chat-page-filter')
		await expect(filters).toHaveCount(2)
		await filters.nth(0).click()
		await expect(page.getByTestId('cn-chat-page-thread')).toHaveCount(2)
		expect(calls).toContain('GET /threads?filter=unread')

		await filters.nth(1).click()
		await expect(page.getByTestId('cn-chat-page-thread')).toHaveCount(2)
		expect(calls).toContain('GET /threads?filter=waiting')
	})

	// @e2e guardian-direct-messaging::mark-all-as-read
	test('Mark all as read clears every unread count', async ({ page }) => {
		const calls = await stubStaffChat(page, THREADS)
		await page.goto('/apps/portaliq/conversations')
		await expect(page.getByTestId('cn-chat-page-unread')).toHaveCount(2)

		await page.getByTestId('cn-chat-page-mark-all-read').click()

		await expect(page.getByTestId('cn-chat-page-unread')).toHaveCount(0)
		expect(calls).toContain('POST /threads/read')
	})

	// @e2e guardian-direct-messaging::nothing-yet
	test('Nothing yet', async ({ page }) => {
		await stubStaffChat(page, [])
		await page.goto('/apps/portaliq/conversations')

		await expect(page.getByTestId('cn-chat-page')).toBeVisible()
		await expect(page.getByTestId('cn-chat-page-thread')).toHaveCount(0)
	})
})
