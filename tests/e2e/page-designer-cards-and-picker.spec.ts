/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * How the page layout designer names its blocks, opens the widget picker and
 * configures a public block that has no form of its own
 * (portal-page-designer). The scenarios are written in Dutch, so the tests
 * run as their own Dutch-speaking admin, created before and deleted after.
 *
 * THE FIXTURE IS THIS FILE'S OWN: a published page at `/e2e-designer-cards`
 * in the seeded `open-tilburg` portal, with a full-width `nlHeading` and an
 * 8-column `nlLookupForm`.
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { configureWidget } from './kit-page-editor.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/page`
const USERS = `${BASE}/ocs/v2.php/cloud/users`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'
const EDITOR = 'e2e-designer-cards-nl'
const EDITOR_PASS = 'E2e-designer-cards-nl-1'

const ROUTE = '/e2e-designer-cards'
const PORTAL = 'open-tilburg'
const TITLE = 'E2E designer cards fixture'

let pageId = ''

/**
 * An admin API context authenticated with Basic auth.
 *
 * @return the context; the caller disposes it
 */
async function adminApi(): Promise<APIRequestContext> {
	const basic = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')

	return await request.newContext({
		baseURL: BASE,
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: `Basic ${basic}`,
			'Content-Type': 'application/json',
			Accept: 'application/json',
		},
	})
}

/**
 * Sign in as the Dutch editor and open the fixture in the designer.
 *
 * @param page the browser page
 */
async function openDesigner(page: Page): Promise<void> {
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
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(EDITOR)
	await page.locator('input[name="password"]').fill(EDITOR_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })

	await page.goto(`${BASE}/index.php/apps/portaliq/`)
	await expect(page.locator('#content > *').first()).toBeVisible({
		timeout: 60_000,
	})
	const app = new URL(page.url()).pathname.replace(/\/+$/, '')
	await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
	await expect(page.getByTestId('designer-title')).toHaveText(TITLE, {
		timeout: 30_000,
	})
}

test.beforeAll(async () => {
	const api = await adminApi()
	await api.delete(`${USERS}/${EDITOR}`)
	const user = await api.post(USERS, {
		data: { userid: EDITOR, password: EDITOR_PASS, groups: ['admin'] },
	})
	expect(user.ok(), `creating the editor failed: ${user.status()}`).toBe(true)
	const lang = await api.put(`${USERS}/${EDITOR}`, {
		data: { key: 'language', value: 'nl' },
	})
	expect(lang.ok(), `setting the editor's language failed: ${lang.status()}`).toBe(
		true,
	)

	const existing = await api.get(`${OBJECTS}?_limit=500`)
	if (existing.ok()) {
		for (const row of (await existing.json()).results ?? []) {
			if (row.route === ROUTE) {
				await api.delete(`${OBJECTS}/${row['@self']?.id ?? row.id}`)
			}
		}
	}
	const created = await api.post(OBJECTS, {
		data: {
			title: TITLE,
			route: ROUTE,
			portal: PORTAL,
			status: 'published',
			locale: 'nl',
			summary: 'Fixture page for the designer cards e2e.',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'cards-heading',
						widgetKey: 'nlHeading',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 12,
						gridHeight: 2,
						props: { text: 'Afval scheiden', level: 2 },
					},
					{
						id: 'cards-lookup',
						widgetKey: 'nlLookupForm',
						slot: 'body',
						gridX: 0,
						gridY: 2,
						gridWidth: 8,
						gridHeight: 3,
						props: { title: 'Zoek uw afvaldag' },
					},
				],
			},
		},
	})
	expect(created.ok(), `creating the fixture failed: ${created.status()}`).toBe(
		true,
	)
	const row = await created.json()
	pageId = row['@self']?.id ?? row.id
	expect(pageId).toBeTruthy()
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	if (pageId !== '') {
		await api.delete(`${OBJECTS}/${pageId}`)
	}
	await api.delete(`${USERS}/${EDITOR}`)
	await api.dispose()
})

test.describe("the designer names its blocks in the author's words", () => {
	// @e2e portal-page-designer::a-lookup-form-8-columns-wide
	test('a lookup form 8 columns wide reads "Opzoekformulier" over "8 kolommen"', async ({
		page,
	}) => {
		await openDesigner(page)
		const card = page.getByTestId('designer-widget-cards-lookup')
		await expect(card).toBeVisible()
		await expect(card).toHaveAccessibleName(
			'Selecteer de widget Opzoekformulier',
		)
		await expect(card).toHaveText('Opzoekformulier8 kolommen')
		// The name stands over the width, each in an element of its own.
		const name = card.getByText('Opzoekformulier', { exact: true })
		const width = card.getByText('8 kolommen', { exact: true })
		await expect(name).toBeVisible()
		await expect(width).toBeVisible()
		const nameBox = await name.boundingBox()
		const widthBox = await width.boundingBox()
		expect(
			nameBox && widthBox && nameBox.y + nameBox.height <= widthBox.y + 1,
			'the name stands over the width',
		).toBe(true)
		// The block's code is not its name, and 12 columns read as the full width.
		await expect(card).not.toContainText('nlLookupForm')
		await expect(
			page.getByTestId('designer-widget-cards-heading'),
		).toContainText('Kopover de hele breedte')
	})

	// @e2e portal-page-designer::blok-toevoegen-opens-the-picker
	test('"Blok toevoegen" opens the widget picker with the page title as kicker', async ({
		page,
	}) => {
		await openDesigner(page)
		const add = page.getByRole('button', { name: 'Blok toevoegen', exact: true })
		await expect(add).toBeVisible()
		await add.click()

		const picker = page.getByTestId('cn-widget-picker')
		await expect(picker).toBeVisible()
		await expect(
			page.getByRole('dialog', { name: 'Widget toevoegen' }),
		).toBeVisible()
		// The kicker is the page's title, standing above the picker's own heading.
		const kicker = picker.getByText(TITLE, { exact: true })
		await expect(kicker).toBeVisible()
		const heading = picker.getByRole('heading', { name: 'Widget toevoegen' })
		const kickerBox = await kicker.boundingBox()
		const headingBox = await heading.boundingBox()
		expect(
			kickerBox && headingBox && kickerBox.y < headingBox.y,
			'the kicker stands above the heading',
		).toBe(true)
	})

	// @e2e portal-page-designer::no-widget-is-named-by-its-key-alone
	test('the picker names the site menu and the form in Dutch, not by their key', async ({
		page,
	}) => {
		await openDesigner(page)
		await page.getByTestId('designer-add-widget').click()
		const picker = page.getByTestId('cn-widget-picker')
		const menu = picker.getByTestId('cn-widget-picker-card-siteNavigation')
		const form = picker.getByTestId('cn-widget-picker-card-form')
		await expect(menu).toBeVisible({ timeout: 30_000 })
		await expect(menu).toHaveAccessibleName(/^Menu van de site\b/)
		await expect(form).toHaveAccessibleName(/^Formulier\b/)
		for (const card of [menu, form]) {
			await expect(card).not.toContainText(
				/Site navigation|siteNavigation|\bForm\b/,
			)
		}
	})

	// @e2e portal-page-designer::a-public-block-without-a-form-keeps-its-fields
	test('Configure on a heading shows its own fields "Tekst" and "Niveau 1 tot 6", and no appearance section', async ({
		page,
	}) => {
		await openDesigner(page)
		await configureWidget(page, 'cards-heading')
		const dialog = page.getByTestId('designer-configure-dialog')
		await expect(dialog).toBeVisible()
		await expect(dialog.getByRole('textbox', { name: /^Tekst\b/ })).toHaveValue(
			'Afval scheiden',
		)
		await expect(
			dialog.getByRole('spinbutton', { name: 'Niveau 1 tot 6' }),
		).toHaveValue('2')
		await expect(dialog).not.toContainText(/Weergave|Appearance/)
		// No text toolbar either: that belongs to the "Tekst" block's own form.
		await expect(dialog.getByRole('toolbar')).toHaveCount(0)
	})
})
