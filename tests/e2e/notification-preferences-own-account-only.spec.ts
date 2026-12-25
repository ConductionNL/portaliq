/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for portal-notifications-and-preferences REQ-NAP-007: a resident
 * switches e-mail and push per kind for their own account only, through
 * `PATCH /portal/api/identity/notification-preferences`. A missing choice
 * reads as on; a body that names another account changes only the bearer's.
 *
 * Two `portalAccount` rows are written through OpenRegister's object API as
 * the admin, the first is signed in through the debug-gated dev-login, and
 * both rows are read back and removed again.
 *
 * Requires the seeded instance tests/e2e/ci-seed.sh provisions (dev-login on).
 * Run manually:
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test notification-preferences-own-account-only
 *
 * @spec openspec/specs/portal-notifications-and-preferences/spec.md#requirement-the-resident-chooses-per-kind-and-per-channel-req-nap-007
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const ACCOUNTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/portalAccount`
const PORTAL_API = `${BASE}/index.php/apps/portaliq/portal/api`
const PREFERENCES = `${PORTAL_API}/identity/notification-preferences`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const ORGANISATION = 'dev-org'
const OWN = `e2e-prefs-own-${STAMP}`
const OTHER = `e2e-prefs-other-${STAMP}`

const ids: string[] = []

/**
 * The admin's API context.
 *
 * @return the context
 */
async function adminApi(): Promise<APIRequestContext> {
	const basic = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
	return await request.newContext({
		baseURL: BASE,
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: `Basic ${basic}`,
			Accept: 'application/json',
		},
	})
}

/**
 * The stored row of one subject.
 *
 * @param admin the admin context
 * @param id the row id
 * @return the row
 */
async function row(
	admin: APIRequestContext,
	id: string,
): Promise<Record<string, unknown>> {
	const res = await admin.get(`${ACCOUNTS}/${id}`)
	expect(res.ok()).toBeTruthy()
	return await res.json()
}

test.describe('portal-notifications-and-preferences: choices per kind and channel', () => {
	test.beforeAll(async () => {
		const admin = await adminApi()
		try {
			for (const subjectRef of [OWN, OTHER]) {
				const made = await admin.post(ACCOUNTS, {
					data: {
						subjectRef,
						identityType: 'dev',
						identityRef: subjectRef,
						audience: 'client',
						organisation: ORGANISATION,
						status: 'active',
					},
				})
				expect(
					made.ok(),
					`writing ${subjectRef}: ${made.status()} ${await made.text()}`,
				).toBeTruthy()
				const body = await made.json()
				ids.push(String(body.id ?? body['@self']?.id ?? ''))
			}
		} finally {
			await admin.dispose()
		}
	})

	test.afterAll(async () => {
		const admin = await adminApi()
		try {
			for (const id of ids.filter(Boolean)) {
				await admin.delete(`${ACCOUNTS}/${id}`)
			}
		} finally {
			await admin.dispose()
		}
	})

	test("another account's choices are out of reach: only the bearer's own account changes", async () => {
		// @e2e openspec/specs/portal-notifications-and-preferences/spec.md#scenario-another-accounts-choices-are-out-of-reach
		const admin = await adminApi()
		const visitor = await request.newContext({ baseURL: BASE })
		try {
			const login = await visitor.post(`${PORTAL_API}/session/dev-login`, {
				data: {
					subjectRef: OWN,
					audience: 'client',
					organisation: ORGANISATION,
				},
			})
			expect(
				login.ok(),
				'dev-login must be enabled (see tests/e2e/ci-seed.sh)',
			).toBeTruthy()
			const { token } = await login.json()
			const headers = { Authorization: `Bearer ${token}` }

			// A missing choice means on.
			const before = await visitor.get(PREFERENCES, { headers })
			expect(before.status()).toBe(200)
			const offered = (await before.json()).preferences
			expect(offered['case.updated'].email).toBe(true)
			expect(offered['message.created'].email).toBe(true)

			// The body names the other account every way it could.
			const saved = await visitor.patch(PREFERENCES, {
				headers,
				data: {
					subjectRef: OTHER,
					account: ids[1],
					id: ids[1],
					preferences: {
						'case.updated': { email: false },
						subjectRef: OTHER,
					},
				},
			})
			expect(saved.status(), await saved.text()).toBe(200)
			expect((await saved.json()).preferences['case.updated'].email).toBe(
				false,
			)

			const own = await row(admin, ids[0])
			const other = await row(admin, ids[1])
			expect(
				(
					own.notificationPreferences as Record<
						string,
						Record<string, boolean>
					>
				)['case.updated'].email,
				"the bearer's own account changed",
			).toBe(false)
			const otherChoice = (
				other.notificationPreferences as Record<
					string,
					Record<string, boolean>
				> | null
			)?.['case.updated']?.email
			expect(otherChoice ?? true, 'the other account is untouched').toBe(true)

			// The bearer's own read answers the change; message choices stay on.
			const after = (
				await (await visitor.get(PREFERENCES, { headers })).json()
			).preferences
			expect(after['case.updated'].email).toBe(false)
			expect(after['message.created'].email).toBe(true)
		} finally {
			await visitor.dispose()
			await admin.dispose()
		}
	})
})
