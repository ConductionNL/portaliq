/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Staff write, change and publish news on a News screen (portaliq-cms):
 *
 * - "A save without an audience is refused": staff choose "One or more
 *   groups", pick none and save; the dialog names what is missing and nothing
 *   is written (no call to the staff authoring route, no item stored).
 * - "Taking an item back clears the moment": a published item is taken back
 *   with "Take back" in its row menu; it is a draft without `publishedAt`.
 *
 * WHAT IS REAL. The screen is the admin app's News page; the published item is
 * written and published through the staff routes (POST /api/news, PUT
 * /api/news/{id}/publish) and deleted afterwards; "Take back" is the row
 * action in the list, read back from OpenRegister.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test staff-news-screen
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */
import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const APP = '/index.php/apps/portaliq'
const OR_OBJECTS = '/index.php/apps/openregister/api/objects/portaliq'
const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const ADMIN = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
const HEADERS = { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true', Accept: 'application/json' }

const STAMP = Date.now()
/** What this run created, as newsItem ids, deleted afterwards. */
const created: string[] = []

test.describe.configure({ mode: 'serial' })
test.setTimeout(180_000)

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

test.afterAll(async ({ request }) => {
	for (const id of created.splice(0)) {
		await request.delete(`${OR_OBJECTS}/newsItem/${id}`, { headers: HEADERS })
	}
})

test('a save with "One or more groups" and no group names what is missing and writes nothing', async ({ page, request }) => {
	// @e2e portaliq-cms::a-save-without-an-audience-is-refused
	const title = `Zonder publiek ${STAMP}`
	const writes: string[] = []
	page.on('request', (req) => {
		if (req.method() !== 'GET' && /\/apps\/portaliq\/api\/news(\/|$|\?)/.test(req.url())) {
			writes.push(`${req.method()} ${req.url()}`)
		}
	})

	await signIn(page)
	await page.goto(`${APP}/news`)
	await page.getByRole('button', { name: /^\s*(New news item|Nieuw nieuwsbericht)\s*$/ }).click()
	const dialog = page.getByRole('dialog', { name: /New news item|Nieuw nieuwsbericht/ })
	await expect(dialog).toBeVisible()
	await dialog.getByRole('textbox', { name: 'Title' }).fill(title)
	await dialog.getByRole('textbox', { name: 'Text' }).fill('Een bericht dat nergens heen kan.')
	await dialog.getByText('One or more groups').click()
	await dialog.getByRole('button', { name: 'Save' }).click()

	const missing = dialog.getByRole('alert')
	await expect(missing).toContainText('Choose at least one group.')
	await expect(missing).not.toContainText('Give the news item a title.')
	await expect(dialog, 'the dialog stays open to correct it').toBeVisible()
	expect(writes, 'nothing was sent to the authoring routes').toEqual([])

	const stored = await request.get(`${OR_OBJECTS}/newsItem?_search=${encodeURIComponent(title)}`, { headers: HEADERS })
	expect(stored.ok()).toBeTruthy()
	const rows = ((await stored.json()).results ?? []).filter((row: { title?: string }) => row.title === title)
	expect(rows, 'no news item was stored').toHaveLength(0)
})

test('"Take back" turns a published item into a draft without publishedAt', async ({ page, request }) => {
	// @e2e portaliq-cms::taking-an-item-back-clears-the-moment
	const title = `Terug te nemen ${STAMP}`
	const made = await request.post(`${APP}/api/news`, {
		headers: HEADERS,
		data: { title, body: 'Dit bericht gaat terug naar concept.', target: { schoolRef: `e2e-school-${STAMP}` } },
	})
	expect(made.ok(), `writing the item: ${made.status()} ${(await made.text()).slice(0, 200)}`).toBeTruthy()
	const item = await made.json()
	const id = String(item['@self']?.id ?? item.id ?? item.uuid)
	created.push(id)
	const published = await request.put(`${APP}/api/news/${id}/publish`, { headers: HEADERS })
	expect(published.ok(), `publishing the item: ${published.status()}`).toBeTruthy()
	const before = await (await request.get(`${OR_OBJECTS}/newsItem/${id}`, { headers: HEADERS })).json()
	expect(before.status).toBe('published')
	expect(before.publishedAt, 'publishing stamped the moment').toBeTruthy()

	await signIn(page)
	await page.goto(`${APP}/news`)
	await page.getByPlaceholder(/Search in this list|Zoek/).fill(title)
	const row = page.getByRole('row').filter({ hasText: title })
	await expect(row).toBeVisible({ timeout: 60_000 })
	await expect(row).toContainText(/Published|Gepubliceerd/)
	await row.getByRole('button', { name: /Actions|Acties/ }).click()
	await page.getByRole('menuitem', { name: /Take back|Terugnemen/ }).click()

	await expect(row).toContainText(/Draft|Concept/, { timeout: 30_000 })
	await expect.poll(async () => {
		const after = await (await request.get(`${OR_OBJECTS}/newsItem/${id}`, { headers: HEADERS })).json()
		return [after.status, after.publishedAt ?? null]
	}).toEqual(['draft', null])
})
