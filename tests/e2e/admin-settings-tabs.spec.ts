/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The admin page is one shell with tabs (change admin-settings-tabs, hydra
 * row 4, ADR-004 Settings). The open tab is the address fragment, and a
 * link to a section (as lib/Settings/connections.json declares) opens the
 * tab that holds it.
 *
 * @e2e admin-ui::a-fragment-opens-its-tab
 * @e2e admin-ui::a-link-to-a-section-opens-its-tab
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'
const ADMIN = '/index.php/settings/admin/portaliq'

/**
 * Sign in to Nextcloud with the login form.
 *
 * @param page The page.
 */
async function login(page: Page): Promise<void> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })
}

test.describe('admin settings tabs', () => {
	test('a fragment opens its tab, a click writes the fragment', async ({
		page,
	}) => {
		await login(page)
		await page.goto(`${ADMIN}#access`)
		const tabs = page.getByTestId('cn-admin-settings-tabs')
		await expect(tabs).toBeVisible({ timeout: 60_000 })
		await expect(page.locator('#section-portal-auth-edge')).toBeVisible()
		await expect(page.locator('#section-email-link')).toBeVisible()
		await expect(page.locator('#section-visitor-geography')).toHaveCount(0)

		await tabs.getByRole('tab', { name: 'Actions' }).click()
		await expect(page).toHaveURL(/#actions$/)
		await expect(page.locator('#section-portal-auth-edge')).toHaveCount(0)
	})

	test('a link to a section opens its tab', async ({ page }) => {
		await login(page)
		await page.goto(`${ADMIN}#section-visitor-geography`)
		await expect(page).toHaveURL(/\/settings\/admin\/portaliq#visitors$/)
		await expect(page.locator('#section-visitor-geography')).toBeInViewport({
			timeout: 60_000,
		})
	})
})
