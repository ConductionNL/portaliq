/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Placed widgets in the page layout designer (portal-page-designer): what
 * their settings offer, how the canvas draws a widget the public site does
 * not show, and what a Configure save and an unedited draft store.
 *
 * THE FIXTURE IS THIS FILE'S OWN: a published page at
 * `/e2e-designer-placed` in the seeded `open-tilburg` portal, created before
 * each test and deleted after.
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { configureWidget } from './kit-page-editor.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/page`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const ROUTE = '/e2e-designer-placed'
const PORTAL = 'open-tilburg'
const TITLE = 'E2E designer placed widgets fixture'

/** A placement in the fixture's body. */
interface Placement {
	id: string
	widgetKey: string
	slot: string
	gridX: number
	gridY: number
	gridWidth: number
	gridHeight: number
	props: Record<string, unknown>
}

/** The placements the fixture's body holds, in the stored order. */
const WIDGETS: Placement[] = [
	{
		id: 'nlHeading-1',
		widgetKey: 'nlHeading',
		slot: 'body',
		gridX: 0,
		gridY: 0,
		gridWidth: 12,
		gridHeight: 1,
		props: { text: 'Afval', level: 2 },
	},
	{
		id: 'placed-counts',
		widgetKey: 'nlPortalCounts',
		slot: 'body',
		gridX: 0,
		gridY: 1,
		gridWidth: 6,
		gridHeight: 3,
		props: { heading: 'Cijfers' },
	},
	{
		id: 'placed-tiles',
		widgetKey: 'nlStartTiles',
		slot: 'body',
		gridX: 6,
		gridY: 1,
		gridWidth: 6,
		gridHeight: 3,
		props: { heading: 'Tegels' },
	},
	{
		id: 'placed-languages',
		widgetKey: 'nlLanguageNav',
		slot: 'body',
		gridX: 0,
		gridY: 4,
		gridWidth: 3,
		gridHeight: 1,
		props: { label: 'Taal' },
	},
	{
		id: 'placed-search',
		widgetKey: 'federatedSearch',
		slot: 'body',
		gridX: 3,
		gridY: 4,
		gridWidth: 9,
		gridHeight: 3,
		props: { title: 'Zoek' },
	},
	{
		id: 'placed-form',
		widgetKey: 'form',
		slot: 'body',
		gridX: 0,
		gridY: 7,
		gridWidth: 6,
		gridHeight: 3,
		props: { title: 'Contact' },
	},
	{
		id: 'placed-report',
		widgetKey: 'report',
		slot: 'body',
		gridX: 6,
		gridY: 7,
		gridWidth: 6,
		gridHeight: 3,
		props: { intro: 'Meld het hier.' },
	},
	// Nextcloud's own activity widget: the public site mounts nothing for it.
	{
		id: 'placed-private',
		widgetKey: 'activity',
		slot: 'body',
		gridX: 0,
		gridY: 10,
		gridWidth: 6,
		gridHeight: 2,
		props: { limit: 5 },
	},
]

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
 * The fixture as stored.
 *
 * @param api the admin context
 * @return the page object
 */
async function storedPage(api: APIRequestContext): Promise<Record<string, unknown>> {
	const response = await api.get(`${OBJECTS}/${pageId}`)
	expect(response.ok(), `reading the fixture failed: ${response.status()}`).toBe(
		true,
	)

	return await response.json()
}

/**
 * Sign in as the admin and open the fixture in the designer.
 *
 * @param page the browser page
 */
async function openDesigner(page: Page): Promise<void> {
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
}

/**
 * Open Configure on a placed widget and close the widget menu it leaves open
 * behind the dialog (nextcloud-vue#3554).
 *
 * @param page the browser page
 * @param id the placement id
 * @return the dialog
 */
async function openConfigure(page: Page, id: string): Promise<Locator> {
	await configureWidget(page, id)
	const dialog = page.getByTestId('designer-configure-dialog')
	await expect(dialog).toBeVisible()
	const leftover = page.locator('.v-popper__popper--shown')
	if ((await leftover.count()) > 0) {
		await dialog.getByTestId('cn-dialog-eyebrow').click()
		await expect(leftover).toHaveCount(0)
	}

	return dialog
}

test.beforeEach(async () => {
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
			summary: 'Fixture page for the designer placed-widgets e2e.',
			body: { type: 'grid', widgets: WIDGETS },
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

test.afterEach(async () => {
	if (pageId === '') {
		return
	}
	const api = await adminApi()
	await api.delete(`${OBJECTS}/${pageId}`)
	await api.dispose()
	pageId = ''
})

/**
 * Save the designer's draft and read it back.
 *
 * @param page the browser page
 * @return the stored page with its draft
 */
async function saveDraft(page: Page): Promise<{
	body: { widgets: Placement[] }
	draftBody: { type: string; widgets: Placement[] }
}> {
	await page.getByTestId('designer-save-draft').click()
	await expect(page.getByTestId('designer-has-draft')).toBeVisible()
	const api = await adminApi()
	const stored = (await storedPage(api)) as unknown as {
		body: { widgets: Placement[] }
		draftBody: { type: string; widgets: Placement[] }
	}
	await api.dispose()
	expect(stored.draftBody, 'the draft is stored').toBeTruthy()

	return stored
}

/**
 * A placement as the editor stores it, compared on what the page format
 * holds.
 *
 * @param w the placement
 * @return its id, key, slot, geometry and props
 */
function shape(w: Placement): Placement {
	return {
		id: w.id,
		widgetKey: w.widgetKey,
		slot: w.slot,
		gridX: w.gridX,
		gridY: w.gridY,
		gridWidth: w.gridWidth,
		gridHeight: w.gridHeight,
		props: w.props,
	}
}

test.describe('placed widgets in the designer', () => {
	// @e2e portal-page-designer::a-sample-is-never-a-setting
	test('the settings of a placed widget offer no sample field', async ({
		page,
	}) => {
		await openDesigner(page)
		let offered = 0
		// The form, the report and the search in publications each take a
		// sample prop for their picker miniature (sampleFields, sampleReport,
		// sampleAnswer); the counts and the tiles take sampleCounts and
		// sampleTiles. None of them is a setting.
		for (const w of WIDGETS.filter((x) => x.widgetKey !== 'activity')) {
			const dialog = await openConfigure(page, w.id)
			await expect(dialog.getByTestId('field-list-form')).toBeVisible()
			const names = await dialog
				.locator('[data-testid^="field-list-form-"]')
				.evaluateAll((els) =>
					els.map((e) =>
						(e.getAttribute('data-testid') ?? '').replace(
							'field-list-form-',
							'',
						),
					),
				)
			offered += names.length
			expect(
				names.filter((n) => /^sample/i.test(n)),
				`${w.widgetKey} offers a sample field`,
			).toEqual([])
			await expect(
				dialog.getByTestId('field-list-form'),
				`${w.widgetKey} labels a sample field`,
			).not.toContainText(/\bsample/i)
			await dialog.getByTestId('cn-widget-style-cancel').click()
			await expect(dialog).toHaveCount(0)
		}
		// The dialogs do offer settings: the check above is not vacuous.
		expect(
			offered,
			'settings offered across the placed widgets',
		).toBeGreaterThan(20)
	})

	// @e2e portal-page-designer::the-preview-stays-the-public-one
	test('a widget the public site does not show says so in its cell; a public one draws itself', async ({
		page,
	}) => {
		await openDesigner(page)
		const cell = page.getByTestId('designer-widget-placed-private')
		await expect(cell).toBeVisible()
		await expect(
			page.getByTestId('designer-placeholder-placed-private'),
		).toHaveText(
			/^\s*(This widget is not shown on a public page\.|Deze widget wordt niet getoond op een openbare pagina\.)\s*$/,
		)
		// The public heading draws what the visitor sees, not the placeholder.
		const heading = page.getByTestId('designer-widget-nlHeading-1')
		await expect(
			heading.getByRole('heading', { name: 'Afval', level: 2 }),
		).toBeVisible()
		await expect(
			page.getByTestId('designer-placeholder-nlHeading-1'),
		).toHaveCount(0)
	})

	// @e2e portal-page-designer::a-headings-text-changes-and-nothing-else
	test("changing a heading's text in Configure changes its text in the draft and nothing else", async ({
		page,
	}) => {
		await openDesigner(page)
		const dialog = await openConfigure(page, 'nlHeading-1')
		const text = dialog.getByTestId('field-list-form-text')
		await expect(text).toHaveValue('Afval')
		await text.fill('Afval scheiden')
		await dialog.getByTestId('cn-widget-style-save').click()
		await expect(dialog).toHaveCount(0)
		await expect(
			page
				.getByTestId('designer-widget-nlHeading-1')
				.getByRole('heading', { name: 'Afval scheiden', level: 2 }),
		).toBeVisible()

		const stored = await saveDraft(page)
		expect(stored.draftBody.type).toBe('grid')
		const heading = stored.draftBody.widgets.find((w) => w.id === 'nlHeading-1')
		expect(heading, 'nlHeading-1 is in the draft').toBeTruthy()
		expect(shape(heading as Placement)).toEqual({
			...shape(WIDGETS[0]),
			props: { text: 'Afval scheiden', level: 2 },
		})
		// Every other placement is as it was.
		expect(
			stored.draftBody.widgets
				.filter((w) => w.id !== 'nlHeading-1')
				.map(shape),
		).toEqual(WIDGETS.slice(1).map(shape))
		// The published body is untouched.
		expect(stored.body.widgets.map(shape)).toEqual(WIDGETS.map(shape))
	})

	// @e2e portal-page-designer::an-older-page-opens-unchanged
	test('a page saved before the shared editor opens and saves as a draft without a change', async ({
		page,
	}) => {
		await openDesigner(page)
		// Every placement of the stored body is on the canvas.
		for (const w of WIDGETS) {
			await expect(page.getByTestId(`designer-widget-${w.id}`)).toBeVisible()
		}
		const stored = await saveDraft(page)
		expect(stored.draftBody.widgets).toEqual(stored.body.widgets)
		expect(stored.draftBody.widgets.map(shape)).toEqual(WIDGETS.map(shape))
	})
	// @e2e portal-page-designer::a-date-field-in-a-contact-form
	test("a date field added in a form's Configure draws a day, month and year group with its label as legend", async ({
		page,
	}) => {
		await openDesigner(page)
		const dialog = await openConfigure(page, 'placed-form')
		await expect(dialog.getByTestId('designer-form-fields')).toContainText(
			/This form has no fields yet|Dit formulier heeft nog geen velden/,
		)
		await dialog.getByTestId('designer-form-field-add').click()
		await dialog
			.getByTestId('form-row-fields-type')
			.selectOption({ label: 'Datum' })
		await dialog.getByTestId('form-row-fields-add').click()
		const label = dialog.getByTestId('designer-form-field-date-label')
		await expect(label).toBeVisible()
		await label.fill('Geboortedatum')
		await label.press('Tab')
		await expect(dialog.getByTestId('designer-form-field-date')).toContainText(
			'Geboortedatum',
		)
		await dialog.getByTestId('cn-widget-style-save').click()
		await expect(dialog).toHaveCount(0)

		// The canvas draws the form as the visitor gets it: one group for the
		// date, named by its label, with a day, a month and a year.
		const cell = page.getByTestId('designer-widget-placed-form')
		const group = cell.getByRole('group', { name: 'Geboortedatum' })
		await expect(group).toBeVisible()
		await expect(group.locator('legend')).toContainText('Geboortedatum')
		for (const part of [/^(Dag|Day)$/, /^(Maand|Month)$/, /^(Jaar|Year)$/]) {
			await expect(
				group.getByLabel(part),
				`the group has a ${part} part`,
			).toBeVisible()
		}
	})
	// @e2e portal-page-designer::both-ways-in-place-the-same-widget
	test('a heading dropped on the second row and one added from the picker get the same size, their own ids and no settings', async ({
		page,
	}) => {
		const api = await adminApi()
		/** Two pages with one widget in the first row: one per way in. */
		const ids: string[] = []
		try {
			for (const way of ['drop', 'add']) {
				const created = await api.post(OBJECTS, {
					data: {
						title: `E2E designer two ways ${way}`,
						route: `${ROUTE}-${way}`,
						portal: PORTAL,
						status: 'published',
						locale: 'nl',
						summary: 'Fixture page for the designer placed-widgets e2e.',
						body: {
							type: 'grid',
							widgets: [
								{
									...WIDGETS[0],
									id: 'first-row',
									props: { text: 'Eerste rij', level: 2 },
								},
							],
						},
					},
				})
				expect(
					created.ok(),
					`creating the ${way} fixture failed: ${created.status()}`,
				).toBe(true)
				const row = await created.json()
				ids.push(row['@self']?.id ?? row.id)
			}

			await openDesigner(page)
			const app = new URL(page.url()).pathname.replace(/\/pages\/.*$/, '')
			const placed: Placement[] = []
			let nextRow = -1
			for (const [index, way] of ['drop', 'add'].entries()) {
				await page.goto(`${BASE}${app}/pages/${ids[index]}/layout`)
				await expect(page.getByTestId('designer-title')).toHaveText(
					`E2E designer two ways ${way}`,
					{ timeout: 30_000 },
				)
				const canvas = page.getByTestId('designer-canvas')
				const first = page.getByTestId('designer-widget-first-row')
				await expect(first).toBeVisible()
				await page.getByTestId('designer-add-widget').click()
				const picker = page.getByTestId('cn-widget-picker')
				const card = picker.getByTestId('cn-widget-picker-card-nlHeading')
				await card.scrollIntoViewIfNeeded()
				await expect(card).toBeVisible()

				if (way === 'drop') {
					// The next row: just under the first widget, wherever the
					// canvas draws its bottom (a heading is drawn two rows tall).
					const item = page.locator('.grid-stack-item', { has: first })
					const row = await item.boundingBox()
					const box = await canvas.boundingBox()
					expect(
						row && box,
						'the canvas and its first row are on screen',
					).toBeTruthy()
					const [top, rows] = (
						await item.evaluate((e) => [
							e.getAttribute('gs-y'),
							e.getAttribute('gs-h'),
						])
					).map((v) => Number(v ?? 1))
					nextRow = top + rows
					const x = box!.x + 40
					const y = row!.y + row!.height + row!.height / rows / 2
					await card.hover()
					await page.mouse.down()
					await page.mouse.move(x, y, { steps: 12 })
					await expect(
						page.getByTestId('cn-widget-drop-outline'),
					).toBeVisible()
					await page.mouse.move(x + 2, y + 2, { steps: 2 })
					await page.mouse.up()
				} else {
					await card.click()
					await expect(card).toHaveAttribute('aria-pressed', 'true')
					await picker.getByTestId('cn-widget-picker-add').click()
				}

				// The heading's text is required, so its settings open first:
				// nothing is set on the new placement yet.
				const dialog = page.getByTestId('designer-configure-dialog')
				await expect(dialog).toBeVisible()
				await expect(dialog.getByTestId('field-list-form-text')).toHaveValue(
					'',
				)
				await expect(
					dialog.getByTestId('field-list-form-level'),
				).toHaveValue('')
				await dialog
					.getByTestId('field-list-form-text')
					.fill(`Kop via ${way}`)
				await dialog.getByTestId('cn-widget-style-save').click()
				await expect(dialog).toHaveCount(0)
				const leftPicker = page.getByTestId('cn-widget-picker')
				if (await leftPicker.isVisible()) {
					await page.keyboard.press('Escape')
				}

				await page.getByTestId('designer-save-draft').click()
				await expect(page.getByTestId('designer-has-draft')).toBeVisible()
				const stored = await (
					await api.get(`${OBJECTS}/${ids[index]}`)
				).json()
				const headings = (stored.draftBody?.widgets ?? []).filter(
					(w: Placement) =>
						w.widgetKey === 'nlHeading' && w.id !== 'first-row',
				)
				expect(headings, `one heading placed by ${way}`).toHaveLength(1)
				placed.push(headings[0])
			}

			const [dropped, added] = placed
			// The drop landed on the row it was dropped on, under the first widget.
			expect(nextRow, "the first widget's bottom was read").toBeGreaterThan(0)
			expect(
				dropped.gridY,
				'the dropped heading is on the row under the first widget',
			).toBe(nextRow)
			// The same size both ways.
			expect({ w: dropped.gridWidth, h: dropped.gridHeight }).toEqual({
				w: added.gridWidth,
				h: added.gridHeight,
			})
			// Their own identifiers: a fresh id on each page, never the
			// neighbour's (ids are per page, so both may read nlHeading-1).
			for (const p of placed) {
				expect(p.id).toMatch(/^nlHeading-\d+$/)
				expect(p.id).not.toBe('first-row')
			}
			// Only what the dialog set: the text, nothing else carried over.
			expect(dropped.props).toEqual({ text: 'Kop via drop' })
			expect(added.props).toEqual({ text: 'Kop via add' })
		} finally {
			for (const id of ids) {
				await api.delete(`${OBJECTS}/${id}`)
			}
			await api.dispose()
		}
	})
	// @e2e portal-page-designer::existing-pages-keep-working
	test('a text block written before the toolbar shows its markdown in the textarea and renders it on the site', async ({
		page,
		browser,
	}) => {
		const api = await adminApi()
		const route = `${ROUTE}-older-text`
		// Stored the way a page was written before the toolbar: a plain
		// markdown string on the `markdown` prop.
		const markdown =
			'## Afval scheiden\n\nGooi glas in de **glasbak** en papier in de *papierbak*.\n\n- Glas\n- Papier\n\nZie [de afvalkalender](https://example.org/afval).'
		const created = await api.post(OBJECTS, {
			data: {
				title: 'E2E designer older text',
				route,
				portal: PORTAL,
				status: 'published',
				locale: 'nl',
				summary: 'Fixture page for the designer placed-widgets e2e.',
				body: {
					type: 'grid',
					widgets: [
						{
							id: 'older-text',
							widgetKey: 'markdown',
							slot: 'body',
							gridX: 0,
							gridY: 0,
							gridWidth: 12,
							gridHeight: 4,
							props: { markdown },
						},
					],
				},
			},
		})
		expect(
			created.ok(),
			`creating the fixture failed: ${created.status()}`,
		).toBe(true)
		const row = await created.json()
		const id = row['@self']?.id ?? row.id
		try {
			// In the editor: the same markdown in the textarea.
			await openDesigner(page)
			const app = new URL(page.url()).pathname.replace(/\/pages\/.*$/, '')
			await page.goto(`${BASE}${app}/pages/${id}/layout`)
			await expect(page.getByTestId('designer-title')).toHaveText(
				'E2E designer older text',
				{ timeout: 30_000 },
			)
			const dialog = await openConfigure(page, 'older-text')
			await expect(dialog.getByTestId('designer-field-markdown')).toHaveValue(
				markdown,
			)
			await dialog.getByTestId('cn-widget-style-cancel').click()
			await expect(dialog).toHaveCount(0)

			// On the site, for a visitor: rendered, not shown as markdown.
			const visitor = await browser.newContext()
			try {
				const site = await visitor.newPage()
				await site.goto(
					`${BASE}/index.php/apps/portaliq/site?route=${encodeURIComponent(route)}&portal=${PORTAL}`,
				)
				await expect(
					site.getByRole('heading', { name: 'Afval scheiden', level: 2 }),
				).toBeVisible({ timeout: 30_000 })
				await expect(
					site.locator('strong', { hasText: 'glasbak' }),
				).toBeVisible()
				await expect(
					site.locator('em', { hasText: 'papierbak' }),
				).toBeVisible()
				await expect(
					site.getByRole('listitem').filter({ hasText: /^Glas$/ }),
				).toBeVisible()
				await expect(
					site.getByRole('listitem').filter({ hasText: /^Papier$/ }),
				).toBeVisible()
				await expect(
					site.getByRole('link', { name: 'de afvalkalender' }),
				).toHaveAttribute('href', 'https://example.org/afval')
				await expect(site.getByText('**glasbak**')).toHaveCount(0)
			} finally {
				await visitor.close()
			}

			// The stored prop did not change by being opened.
			const stored = await (await api.get(`${OBJECTS}/${id}`)).json()
			expect(stored.body.widgets[0].props).toEqual({ markdown })
		} finally {
			await api.delete(`${OBJECTS}/${id}`)
			await api.dispose()
		}
	})
})
