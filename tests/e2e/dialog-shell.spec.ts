/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Portaliq's dialogs on the shared dialog shell (nextcloud-vue change
 * dialog-shell, task 4.3: one confirm and one form dialog per app).
 *
 * - Confirm: the Glossary's Delete (the library's CnDeleteDialog), opened from
 *   the row actions. A danger confirm: the title and the close button on one
 *   header line, named by the title alone, Cancel before Delete, the focus on
 *   Cancel when it opens (nextcloud-vue#3509), Escape closes it and keeps the
 *   row.
 * - Form: New portal (NewPortalDialog): the same header line under its
 *   "Portals" kicker, named by its title, Cancel before the primary.
 */

import type { Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const OR_OBJECTS = '/index.php/apps/openregister/api/objects/portaliq'
const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const HEADERS = {
	Authorization: `Basic ${Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const TERM = `Dialoogtest ${Date.now().toString(36)}`

let termId: string | null = null

test.describe.configure({ mode: 'serial' })

test.beforeAll(async ({ request }) => {
	const res = await request.post(`${OR_OBJECTS}/glossaryTerm`, {
		headers: HEADERS,
		data: {
			term: TERM,
			definition: 'Een term voor de dialog-shell e2e.',
			portal: 'dialog-shell-e2e',
		},
	})
	expect(res.ok(), await res.text()).toBeTruthy()
	const body = await res.json()
	termId = (body.id ?? body['@self']?.id) as string
})

test.afterAll(async ({ request }) => {
	if (termId) {
		await request.delete(`${OR_OBJECTS}/glossaryTerm/${termId}`, {
			headers: HEADERS,
		})
	}
})

/**
 * Sign in as the admin and open a Portaliq page.
 *
 * @param page the page.
 * @param path the Portaliq path, e.g. `/glossary`.
 * @return nothing.
 */
async function openAs(page: Page, path: string): Promise<void> {
	// The first-visit support dialog, setup wizard and tour are not under test.
	await page.addInitScript(() => {
		const original = Storage.prototype.getItem
		Storage.prototype.getItem = function getItem(key: string) {
			if (typeof key === 'string') {
				if (
					key.startsWith('cn-setup-wizard-dismissed:')
					|| key.startsWith('cn-support-dialog-shown:')
				) {
					return '1'
				}
				if (key.startsWith('cn-walkthrough-seen:')) {
					return '999.0.0'
				}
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
	await page.goto(`/apps/portaliq${path}`, { waitUntil: 'domcontentloaded' })
}

/**
 * Assert the shell header: the title and the close button share one line.
 *
 * @param dialog the dialog.
 * @param title the expected title.
 * @return nothing.
 */
async function expectHeaderLine(dialog: Locator, title: string): Promise<void> {
	const heading = dialog.locator('[id^="cn-dialog-title"]').first()
	await expect(heading).toHaveText(title)
	const titleBox = (await heading.boundingBox())!
	const closeBox = (await dialog
		.locator('[data-testid="cn-dialog-close"]')
		.first()
		.boundingBox())!
	const closeMiddle = closeBox.y + closeBox.height / 2
	expect(closeMiddle, 'close on the title line').toBeGreaterThanOrEqual(
		titleBox.y - 12,
	)
	expect(closeMiddle, 'close on the title line').toBeLessThanOrEqual(
		titleBox.y + titleBox.height + 12,
	)
	expect(closeBox.x, 'close right of the title').toBeGreaterThan(
		titleBox.x + titleBox.width,
	)
}

test('the Glossary delete is a danger confirm on the shell: header line, Cancel first and focused, Escape closes', async ({
	page,
}) => {
	await openAs(page, '/glossary')
	const row = page.locator('tr', { hasText: TERM })
	await expect(row).toBeVisible({ timeout: 30_000 })
	await row
		.getByRole('button', { name: /actions/i })
		.first()
		.click()
	await page.getByRole('menuitem', { name: 'Delete' }).click()

	const confirm = page.getByRole('dialog', { name: 'Delete item', exact: true })
	await expect(confirm).toBeVisible({ timeout: 10_000 })
	await expectHeaderLine(confirm, 'Delete item')

	const cancel = confirm.getByRole('button', { name: 'Cancel' })
	const remove = confirm.locator('[data-testid="cn-delete-dialog-confirm"]')
	expect((await cancel.boundingBox())!.x, 'Cancel left of Delete').toBeLessThan(
		(await remove.boundingBox())!.x,
	)

	// A danger confirm opens on its safe answer.
	await expect(cancel).toBeFocused()

	await page.keyboard.press('Escape')
	await expect(confirm).toBeHidden()
	await expect(row).toBeVisible()
})

test('New portal draws the shell: kicker, header line, named by its title, Cancel before the primary', async ({
	page,
}) => {
	await openAs(page, '/portals')
	await page.getByRole('button', { name: 'New portal' }).click()
	const dialog = page.getByRole('dialog', { name: 'New portal', exact: true })
	await expect(dialog).toBeVisible({ timeout: 10_000 })
	await expect(dialog.locator('[data-testid="cn-dialog-eyebrow"]')).toHaveText(
		'Portals',
	)
	await expectHeaderLine(dialog, 'New portal')

	const buttons = dialog.locator('.dialog__actions button')
	await expect(buttons.first()).toHaveText(/Cancel/)
	expect(await buttons.count(), 'Cancel and a primary').toBeGreaterThanOrEqual(2)

	await page.keyboard.press('Escape')
	await expect(dialog).toBeHidden()
})
