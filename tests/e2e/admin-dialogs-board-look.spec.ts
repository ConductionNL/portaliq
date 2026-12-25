/*!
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

import type { Page } from '@playwright/test'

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

const OR = '/apps/openregister/api/objects/portaliq'

test.describe('the media picker of the page layout designer', () => {
	const stamp = Date.now().toString(36)
	const slug = `media-${stamp}`
	const PAGE_TITLE = 'Afval scheiden en ophalen'
	let pageId = ''
	const mediaIds: string[] = []

	test.describe.configure({ mode: 'serial' })

	test.beforeAll(async ({ request }) => {
		const post = async (schema: string, data: Record<string, unknown>) => {
			const res = await request.post(`${OR}/${schema}`, {
				headers: HEADERS,
				data,
			})
			expect(res.ok(), `${schema}: ${await res.text()}`).toBeTruthy()
			return (await res.json()) as { id: string }
		}
		await post('portal', { slug, title: 'Mediaportaal', status: 'published' })
		pageId = (
			await post('page', {
				portal: slug,
				route: '/afval',
				title: PAGE_TITLE,
				status: 'published',
				body: { type: 'markdown', markdown: 'Tekst' },
			})
		).id
		const items = [
			{ title: 'Stadhuis', kind: 'image', alt: 'Het stadhuis aan de Markt' },
			{ title: 'Container', kind: 'image', alt: 'De grijze container' },
			{
				title: 'Afvalkalender',
				kind: 'file',
				alt: 'De afvalkalender als pdf',
			},
		]
		for (const item of items) {
			const created = await post('media', {
				portal: slug,
				title: item.title,
				kind: item.kind,
				status: 'published',
				alt: item.alt,
			})
			mediaIds.push(created.id)
		}
	})

	test.beforeAll(async ({ request }) => {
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
		for (const id of mediaIds) {
			await request.delete(`${OR}/media/${id}`, { headers: HEADERS })
		}
		await request.delete(`${OR}/page/${pageId}`, { headers: HEADERS })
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
		await page.context().grantPermissions(['clipboard-read', 'clipboard-write'])
	})

	/**
	 * Open the media picker of the seeded page in the layout designer.
	 *
	 * @param page the page.
	 * @return the picker dialog.
	 */
	async function openPicker(page: Page) {
		await page.goto(`/apps/portaliq/pages/${pageId}/layout`)
		await page.getByTestId('designer-media').click()
		const picker = page.getByTestId('media-picker')
		await expect(picker).toBeVisible({ timeout: 20_000 })
		await expect(page.getByTestId('media-picker-item').first()).toBeVisible({
			timeout: 20_000,
		})
		return picker
	}

	test('the media picker is the wide dialog and names the page', async ({
		page,
	}) => {
		// @e2e admin-dialogs-board-look::the-media-picker-is-the-wide-dialog
		// @e2e admin-dialogs-board-look::the-media-picker-names-the-page
		const picker = await openPicker(page)
		const box = (await page
			.locator('.modal-container:visible')
			.last()
			.boundingBox())!
		expect(Math.round(box.width)).toBe(720)
		await expect(picker.locator('[data-testid="cn-dialog-eyebrow"]')).toHaveText(
			`${PAGE_TITLE}, media kiezen`,
		)
	})

	// @e2e admin-dialogs-board-look::the-editor-picks-a-hero-image-from-the-cards
	test('the editor picks a hero image from the cards; a file offers only the text reference', async ({
		page,
	}) => {
		// The hero-image scenario also reads each card's file name, which needs
		// an upload and so files_antivirus; it stays untagged until a stack has one.
		// @e2e admin-dialogs-board-look::a-file-offers-only-the-text-reference
		await openPicker(page)
		const cards = page.getByTestId('media-picker-item')
		await expect(cards).toHaveCount(3)
		// The file names come from uploads, which the sandbox refuses without
		// files_antivirus, so the cards show the item titles here.
		await expect(page.getByTestId('media-picker-name')).toContainText([
			'Stadhuis',
			'Container',
			'Afvalkalender',
		])
		await expect(page.getByTestId('media-picker-alt')).toContainText([
			'Het stadhuis aan de Markt',
			'De grijze container',
			'De afvalkalender als pdf',
		])

		const image = cards.filter({ hasText: 'Het stadhuis aan de Markt' })
		await image.click()
		await expect(image).toHaveAttribute('aria-pressed', 'true')
		await expect(
			page.locator('[data-testid="media-picker-item"][aria-pressed="true"]'),
		).toHaveCount(1)
		await expect(page.getByTestId('media-picker-hero')).toBeVisible()
		await expect(page.getByTestId('media-picker-share')).toBeVisible()
		await expect(page.getByTestId('media-picker-reference')).toBeVisible()

		// Selecting the file leaves only the text reference.
		await cards.filter({ hasText: 'De afvalkalender als pdf' }).click()
		await expect(
			page.locator('[data-testid="media-picker-item"][aria-pressed="true"]'),
		).toHaveCount(1)
		await expect(page.getByTestId('media-picker-hero')).toHaveCount(0)
		await expect(page.getByTestId('media-picker-share')).toHaveCount(0)
		await page.getByTestId('media-picker-reference').click()
		await expect(
			page.getByRole('status').filter({ hasText: /Gekopieerd|Copied/ }),
		).toBeVisible()
	})
})
