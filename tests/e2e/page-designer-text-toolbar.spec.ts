/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The "Tekst" block's toolbar in the page layout designer
 * (portal-page-designer: an editor MUST be able to shape a text block without
 * knowing markdown). Each test opens Configure on a placed `markdown` widget,
 * drives the toolbar or the keyboard, and reads the textarea back.
 *
 * THE FIXTURE IS THIS FILE'S OWN: a published page at `/e2e-designer-text`
 * in the seeded `open-tilburg` portal, created before and deleted after.
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { configureWidget } from './kit-page-editor.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/page`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const ROUTE = '/e2e-designer-text'
const PORTAL = 'open-tilburg'
const TITLE = 'E2E designer text toolbar fixture'
const WIDGET = 'text-intro'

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
		},
	})
}

/**
 * Sign in, open the fixture in the designer and open Configure on its text
 * block.
 *
 * @param page the browser page
 * @return the textarea of the block's dialog
 */
async function openTextDialog(page: Page): Promise<Locator> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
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

	await configureWidget(page, WIDGET)
	const dialog = page.getByTestId('designer-configure-dialog')
	await expect(dialog).toBeVisible()
	// The field is labelled "Tekst" (Dutch) or "Text", with a named toolbar above it.
	// (The accessible name reads "Text Text" today: the dialog's field row and
	// MarkdownField each label the textarea.)
	const area = dialog.getByTestId('designer-field-markdown')
	await expect(area).toBeVisible()
	await expect(area).toHaveAccessibleName(/\b(Tekst|Text)\b/)
	const toolbar = dialog.getByRole('toolbar')
	await expect(toolbar).toHaveAttribute('aria-label', /.+/)

	// The widget's "…" menu stays open behind the dialog until the next
	// outside click, and closing it hands the focus to its toggle, which the
	// dialog's trap turns into the close button (nextcloud-vue#3554 closes the
	// menu on choice). Close it here, inside the dialog, so the toolbar's own
	// focus handling is what the tests below measure.
	const leftover = page.locator('.v-popper__popper--shown')
	if ((await leftover.count()) > 0) {
		await dialog.getByText(TITLE).first().click()
		await expect(leftover).toHaveCount(0)
	}

	return area
}

/**
 * Put text in the textarea and select a range of it.
 *
 * @param area the textarea
 * @param value the text
 * @param start selection start
 * @param end selection end
 */
async function setText(
	area: Locator,
	value: string,
	start: number,
	end: number,
): Promise<void> {
	await area.fill(value)
	await area.evaluate(
		(el: HTMLTextAreaElement, [s, e]) => {
			el.focus()
			el.setSelectionRange(s as number, e as number)
		},
		[start, end],
	)
}

/**
 * The textarea's value, selected text and whether it has the focus.
 *
 * @param area the textarea
 * @return the state
 */
async function textState(
	area: Locator,
): Promise<{ value: string; selected: string; focused: boolean }> {
	return await area.evaluate((el: HTMLTextAreaElement) => ({
		value: el.value,
		selected: el.value.slice(el.selectionStart, el.selectionEnd),
		focused: document.activeElement === el,
	}))
}

test.beforeAll(async () => {
	const api = await adminApi()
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
			summary: 'Fixture page for the text toolbar e2e.',
			body: {
				type: 'grid',
				widgets: [
					{
						id: WIDGET,
						widgetKey: 'markdown',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 6,
						gridHeight: 3,
						props: { markdown: 'Een testpagina.' },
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
	if (pageId === '') {
		return
	}
	const api = await adminApi()
	await api.delete(`${OBJECTS}/${pageId}`)
	await api.dispose()
})

test.describe('the text block toolbar in the designer', () => {
	// @e2e portal-page-designer::a-heading-without-typing-markdown
	test('Kop turns the line with the cursor into a heading, stored as markdown', async ({
		page,
	}) => {
		const area = await openTextDialog(page)
		const text = 'Inleiding\nFietspad Lindelaan\nSlot'
		// Cursor in the middle of the second line, nothing selected.
		const caret = text.indexOf('Lindelaan')
		await setText(area, text, caret, caret)

		await page.getByTestId('designer-text-heading').click()

		const state = await textState(area)
		expect(state.value).toBe('Inleiding\n## Fietspad Lindelaan\nSlot')
		expect(state.focused, 'the cursor is back in the text').toBe(true)

		// The block keeps storing markdown in props.markdown.
		const dialog = page.getByTestId('designer-configure-dialog')
		await dialog.getByTestId('cn-widget-style-save').click()
		await expect(dialog).toHaveCount(0)
		await page.getByTestId('designer-save-draft').click()
		await expect(page.getByTestId('designer-has-draft')).toBeVisible()
		const api = await adminApi()
		const stored = await (await api.get(`${OBJECTS}/${pageId}`)).json()
		const widget = (stored.draftBody?.widgets ?? []).find(
			(w: { id: string }) => w.id === WIDGET,
		)
		expect(widget?.props?.markdown).toBe(
			'Inleiding\n## Fietspad Lindelaan\nSlot',
		)
		await page.getByTestId('designer-discard-draft').click()
		await expect(page.getByTestId('designer-has-draft')).toHaveCount(0)
		await api.dispose()
	})

	// @e2e portal-page-designer::bold-and-italic-from-the-keyboard
	test('Ctrl+B and Ctrl+I wrap the selected word and keep it selected', async ({
		page,
	}) => {
		const area = await openTextDialog(page)
		await setText(area, 'Fietspad Lindelaan', 0, 'Fietspad'.length)
		await page.keyboard.press('Control+b')
		let state = await textState(area)
		expect(state.value).toBe('**Fietspad** Lindelaan')
		expect(state.selected).toBe('Fietspad')
		expect(state.focused).toBe(true)

		const from = state.value.indexOf('Lindelaan')
		await area.evaluate(
			(el: HTMLTextAreaElement, [s, e]) =>
				el.setSelectionRange(s as number, e as number),
			[from, from + 'Lindelaan'.length],
		)
		await page.keyboard.press('Control+i')
		state = await textState(area)
		expect(state.value).toBe('**Fietspad** _Lindelaan_')
		expect(state.selected).toBe('Lindelaan')
	})

	// @e2e portal-page-designer::the-toolbar-is-one-tab-stop-and-the-arrows-move-along-it
	test("Left on Kop wraps to Link, which becomes the toolbar's only Tab stop", async ({
		page,
	}) => {
		await openTextDialog(page)
		const toolbar = page
			.getByTestId('designer-configure-dialog')
			.getByRole('toolbar')
		const buttons = toolbar.getByRole('button')
		await expect(buttons).toHaveCount(5)
		const heading = page.getByTestId('designer-text-heading')
		const link = page.getByTestId('designer-text-link')
		// One Tab stop to start with: the first button.
		await expect(toolbar.locator('button[tabindex="0"]')).toHaveCount(1)
		await expect(heading).toHaveAttribute('tabindex', '0')

		await heading.focus()
		await page.keyboard.press('ArrowLeft')
		await expect(link).toBeFocused()
		await expect(link).toHaveAttribute('tabindex', '0')
		await expect(toolbar.locator('button[tabindex="0"]')).toHaveCount(1)
		await expect(heading).toHaveAttribute('tabindex', '-1')

		// Right wraps back to the first; End and Home reach both ends.
		await page.keyboard.press('ArrowRight')
		await expect(heading).toBeFocused()
		await page.keyboard.press('End')
		await expect(link).toBeFocused()
		await page.keyboard.press('Home')
		await expect(heading).toBeFocused()
		await page.keyboard.press('ArrowRight')
		await expect(page.getByTestId('designer-text-bold')).toBeFocused()

		// Tab leaves the toolbar in one step, into the text.
		await page.keyboard.press('Tab')
		await expect(page.getByTestId('designer-field-markdown')).toBeFocused()
	})

	// @e2e portal-page-designer::a-list-from-several-lines
	test('Lijst prefixes the selected lines with text and leaves the empty one empty', async ({
		page,
	}) => {
		const area = await openTextDialog(page)
		const text = 'Afval\n\nParkeren'
		await setText(area, text, 0, text.length)

		await page.getByTestId('designer-text-list').click()

		const state = await textState(area)
		expect(state.value).toBe('- Afval\n\n- Parkeren')
		expect(state.focused).toBe(true)
	})

	// @e2e portal-page-designer::a-link-asks-for-its-address-in-the-panel
	test('Link asks for the address inline and writes [words](address), with no browser prompt', async ({
		page,
	}) => {
		const prompts: string[] = []
		page.on('dialog', async (dialog) => {
			prompts.push(dialog.type())
			await dialog.dismiss()
		})
		const area = await openTextDialog(page)
		const text = 'Lees de afvalkalender voor uw straat.'
		const from = text.indexOf('de afvalkalender')
		await setText(area, text, from, from + 'de afvalkalender'.length)

		await page.getByTestId('designer-text-link').click()
		const form = page.getByTestId('designer-text-link-form')
		await expect(form).toBeVisible()
		const url = page.getByTestId('designer-text-link-url')
		await expect(url).toBeFocused()
		await url.fill('https://www.tilburg.nl/afval')
		await page.getByTestId('designer-text-link-insert').click()

		await expect(form).toHaveCount(0)
		const state = await textState(area)
		expect(state.value).toBe(
			'Lees [de afvalkalender](https://www.tilburg.nl/afval) voor uw straat.',
		)
		expect(state.focused).toBe(true)
		expect(prompts, 'no browser prompt, alert or confirm').toEqual([])
	})
})
