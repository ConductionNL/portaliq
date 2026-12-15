/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * admin-dialogs-board-look: the admin dialogs on the board look. Staff open
 * "Iemand uitnodigen" on the Invitations page and "Account uitgeven" on the
 * Accounts page, in Dutch, and read the board dialog: 640px wide, the header
 * with its close button, and the page it was opened from above the title.
 * Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test admin-dialogs-board-look
 *
 * @spec openspec/specs/admin-dialogs-board-look/spec.md
 */
import { expect, test } from '@playwright/test'

const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const HEADERS = {
	Authorization: `Basic ${Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const LANGUAGE = `/ocs/v2.php/cloud/users/${ADMIN_USER}`

test.describe.configure({ mode: 'serial' })

test.describe('admin dialogs on the board look', () => {
	test.beforeAll(async ({ request }) => {
		// The scenarios read in Dutch: put the admin on nl for this file.
		const res = await request.put(LANGUAGE, {
			headers: HEADERS,
			data: { key: 'language', value: 'nl' },
		})
		expect(res.ok(), await res.text()).toBeTruthy()
	})

	test.afterAll(async ({ request }) => {
		await request.put(LANGUAGE, {
			headers: HEADERS,
			data: { key: 'language', value: 'en' },
		})
	})

	test.beforeEach(async ({ page }) => {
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
		await page.fill('#user', ADMIN_USER)
		await page.fill('#password', ADMIN_PASS)
		await page.click('button[type=submit]')
		await page.waitForURL((url) => !url.pathname.endsWith('/login'))
	})

	test('the invite dialog is the 640px board dialog under the Invitations context line', async ({
		page,
	}) => {
		// @e2e admin-dialogs-board-look::the-invite-dialog-is-drawn-as-the-board-draws-it
		// @e2e admin-dialogs-board-look::the-invite-dialog-names-the-invitations-page
		await page.goto('/apps/portaliq/invitations')
		await page.getByRole('button', { name: 'Iemand uitnodigen' }).click()
		const dialog = page.getByRole('dialog').filter({
			has: page.locator('[data-testid="cn-dialog-eyebrow"]'),
		})
		await expect(dialog).toBeVisible({ timeout: 15_000 })

		// The context line stands above the title.
		const eyebrow = dialog.locator('[data-testid="cn-dialog-eyebrow"]')
		await expect(eyebrow).toHaveText('Uitnodigingen')
		const title = dialog.locator('[id^="cn-dialog-title"]').first()
		await expect(title).toHaveText('Iemand uitnodigen')
		expect((await eyebrow.boundingBox())!.y).toBeLessThan(
			(await title.boundingBox())!.y,
		)

		// 640px wide, with the board header's close button.
		const box = (await page
			.locator('.modal-container:visible')
			.last()
			.boundingBox())!
		expect(Math.round(box.width)).toBe(640)
		await expect(
			dialog.locator('[data-testid="cn-dialog-close"]').first(),
		).toBeVisible()
	})

	test('issuing an account opens the dialog in the board look', async ({
		page,
	}) => {
		// @e2e admin-dialogs-board-look::issuing-an-account-opens-the-board-dialog
		await page.goto('/apps/portaliq/accounts')
		await page.getByTestId('cn-index-header-button-issue-account').click()
		const dialog = page.getByRole('dialog').filter({
			has: page.locator('[data-testid="cn-dialog-eyebrow"]'),
		})
		await expect(dialog).toBeVisible({ timeout: 15_000 })
		// The board look shows as its context line above the title.
		await expect(dialog.locator('[data-testid="cn-dialog-eyebrow"]')).toHaveText(
			'Accounts',
		)
		await expect(
			dialog.locator('[data-testid="cn-dialog-close"]').first(),
		).toBeVisible()
		await expect(page.getByTestId('issue-account-organisation')).toBeVisible()
	})
})
