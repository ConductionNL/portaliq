/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * admin-ui: saving from a list keeps the list where it was. Staff sit on page 2
 * of the News list, sorted by title, publish an item on that page, and the list
 * still shows page 2, sorted by title, with the item published. The items are
 * written through the staff routes and deleted afterwards. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test news-list-keeps-its-place
 *
 * @spec openspec/specs/admin-ui/spec.md
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const APP = '/index.php/apps/portaliq'
const OR_OBJECTS = '/index.php/apps/openregister/api/objects/portaliq'
const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const HEADERS = {
	Authorization: `Basic ${Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')}`,
	'OCS-APIRequest': 'true',
	Accept: 'application/json',
}
const STAMP = Date.now()
const COUNT = 12
const title = (n: number) => `AAA pagina ${STAMP} ${String(n).padStart(2, '0')}`
const created: string[] = []

test.setTimeout(180_000)

test.beforeAll(async ({ request }) => {
	for (let n = 1; n <= COUNT; n++) {
		const made = await request.post(`${APP}/api/news`, {
			headers: HEADERS,
			data: {
				title: title(n),
				body: 'Een bericht voor de paginering.',
				target: { schoolRef: `e2e-school-${STAMP}` },
			},
		})
		expect(made.ok(), `item ${n}: ${made.status()}`).toBeTruthy()
		const item = await made.json()
		created.push(String(item['@self']?.id ?? item.id ?? item.uuid))
	}
})

test.afterAll(async ({ request }) => {
	for (const id of created.splice(0)) {
		await request.delete(`${OR_OBJECTS}/newsItem/${id}`, { headers: HEADERS })
	}
})

/**
 * Sign in to Nextcloud as the administrator, who is staff.
 *
 * @param page the page
 */
async function signIn(page: Page): Promise<void> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })
}

test('publishing an item on page 2 keeps page 2 and the title sort', async ({
	page,
}) => {
	// @e2e admin-ui::publishing-on-page-2
	await signIn(page)
	await page.goto(`${APP}/news`)
	await page.getByRole('columnheader', { name: /^Title/ }).click()
	await expect(page.locator('tr', { hasText: title(1) })).toBeVisible({
		timeout: 30_000,
	})

	// Page 2: the seventh item leads it.
	await page.getByTestId('cn-pagination-next').first().click()
	const row = page.locator('tr', { hasText: title(7) })
	await expect(row).toBeVisible({ timeout: 30_000 })
	await expect(page.locator('tr', { hasText: title(1) })).toHaveCount(0)

	let reloaded = false
	page.on('load', () => {
		reloaded = true
	})
	await row
		.getByRole('button', { name: /actions/i })
		.first()
		.click()
	await page.getByRole('menuitem', { name: 'Publish' }).click()

	// The item is published, and the list is still page 2.
	await expect(row).toContainText('Published', { timeout: 30_000 })
	await expect(page.locator('tr', { hasText: title(1) })).toHaveCount(0)
	await expect(row).toBeVisible()
	await expect(page.locator('tr', { hasText: title(12) })).toBeVisible()
	const titles = await page
		.locator('tr', { hasText: `AAA pagina ${STAMP}` })
		.allTextContents()
	const order = titles.map((t) =>
		Number(/(\d\d)\b/.exec(t.replace(String(STAMP), ''))?.[1]),
	)
	expect(order, 'rows still sorted by title').toEqual(
		[...order].sort((a, b) => a - b),
	)
	expect(reloaded, 'no browser page reload').toBe(false)
})
