/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * admin-ui: who may open portaliq's Nextcloud app. A signed-in account that is
 * not staff is refused the app with a 403. Nothing is stubbed: the account is a
 * real Nextcloud user made through the provisioning API.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test admin-ui-staff-gating
 *
 * @spec openspec/specs/admin-ui/spec.md
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const HEADERS = {
	Authorization: `Basic ${Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const OCS = '/ocs/v2.php/cloud'
const STAMP = Date.now().toString(36)
const OUTSIDER = `buitenstaander-${STAMP}`
const PASSWORD = `Pw-${STAMP}-Zk39!x`

test.describe.configure({ mode: 'serial' })

test.describe('admin-ui: staff gating', () => {
	test.beforeAll(async ({ request }) => {
		const ok = async (
			res: Awaited<ReturnType<typeof request.post>>,
			what: string,
		) => expect(res.ok(), `${what}: ${await res.text()}`).toBeTruthy()
		for (const userid of [OUTSIDER]) {
			await ok(
				await request.post(`${OCS}/users`, {
					headers: HEADERS,
					data: { userid, password: PASSWORD },
				}),
				`user ${userid}`,
			)
		}
	})

	test.afterAll(async ({ request }) => {
		for (const userid of [OUTSIDER]) {
			await request.delete(`${OCS}/users/${userid}`, { headers: HEADERS })
		}
	})

	/**
	 * Sign in as a user made above.
	 *
	 * @param page the page.
	 * @param user the account.
	 * @return nothing.
	 */
	async function signIn(page: Page, user: string): Promise<void> {
		await page.addInitScript(() => {
			const original = Storage.prototype.getItem
			Storage.prototype.getItem = function getItem(key: string) {
				if (
					typeof key === 'string'
					&& (key.startsWith('cn-setup-wizard-dismissed:')
						|| key.startsWith('cn-support-dialog-shown:'))
				) {
					return '1'
				}
				if (
					typeof key === 'string'
					&& key.startsWith('cn-walkthrough-seen:')
				) {
					return '999.0.0'
				}
				return original.call(this, key)
			}
		})
		await page.setViewportSize({ width: 1440, height: 900 })
		await page.goto('/login')
		await page.fill('#user', user)
		await page.fill('#password', PASSWORD)
		await page.click('button[type=submit]')
		await page.waitForURL((url) => !url.pathname.endsWith('/login'), {
			timeout: 30_000,
		})
	}

	test('a signed-in account that is not staff is refused the app', async ({
		page,
	}) => {
		// @e2e admin-ui::a-signed-in-account-that-is-not-staff-is-refused-the-app
		await signIn(page, OUTSIDER)
		const res = await page.goto('/apps/portaliq/')
		expect(res!.status()).toBe(403)
	})
})
