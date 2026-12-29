/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Editing a portal page: the floating control on the public site, and the
 * grid designer it opens.
 *
 * THE SPEC UNDER TEST IS SPLIT ACROSS TWO SURFACES ON PURPOSE, so the
 * assertions are too. The site owns the DOOR — who is offered editing, and for
 * which page — and the Nextcloud app owns the ROOM, because the grid engine
 * and the widget catalogue have no business in a bundle an anonymous visitor
 * downloads on a phone.
 *
 * THE FIXTURE IS THIS FILE'S OWN. It creates a published page at
 * `/e2e-designer`, drives it, and deletes it again, rather than editing the
 * seeded portal's home page — which every other site spec asserts against, and
 * which a failed publish here would leave rearranged for all of them.
 *
 * See tests/e2e/scenarios/portal-phase-two.md.
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { request } from '@playwright/test'
import { mkdirSync, readFileSync, writeFileSync } from 'fs'
import * as path from 'path'
import { resolveBaseURL } from './base-url.ts'
import { configureWidget, widgetMenu } from './kit-page-editor.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const CONTENT = `${BASE}/index.php/apps/portaliq/api/content`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/page`

/** Nextcloud admin, as exported by the shared quality.yml Playwright step. */
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

/** The route this file owns. */
const ROUTE = '/e2e-designer'

/** The id of the page created for this run. */
let pageId = ''

/**
 * An admin API context with its own cookie jar.
 *
 * @return the context; the caller disposes it
 */
async function adminApi(): Promise<APIRequestContext> {
	const basic = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')

	return await request.newContext({
		baseURL: BASE,
		// Nextcloud short-circuits its CSRF check on this header, and a
		// Basic-auth request carries no session cookie, so the precondition
		// for that short-circuit holds.
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: `Basic ${basic}`,
			'Content-Type': 'application/json',
		},
	})
}

/**
 * Sign the browser in to Nextcloud.
 *
 * @param page the page to sign in
 * @param user the account name
 * @param pass the password
 */
async function loginToNextcloud(
	page: Page,
	user: string,
	pass: string,
): Promise<void> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(user)
	await page.locator('input[name="password"]').fill(pass)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })
	expect(
		/\/login(\?|$|\/)/.test(page.url()),
		`login as ${user} failed — still on ${page.url()}`,
	).toBe(false)
}

/**
 * The path prefix the app's own router owns, read back rather than predicted.
 *
 * MEASURED, because guessing it costs a whole test. This instance rewrites, so
 * the router's base is `/apps/portaliq`; an instance without mod_rewrite serves
 * the same app at `/index.php/apps/portaliq`. A deep link built with the wrong
 * one does not 404 — vue-router simply matches nothing, its catch-all redirects
 * to `/`, and the run lands on the DASHBOARD looking like the designer failed
 * to render.
 *
 * @param page the page to navigate
 * @return the base path, without a trailing slash
 */
async function spaBase(page: Page): Promise<string> {
	await page.goto(`${BASE}/index.php/apps/portaliq/`)
	await expect(page.locator('#content > *').first()).toBeVisible({
		timeout: 60_000,
	})
	const settled = new URL(page.url()).pathname
	expect(
		settled,
		'the app root must settle inside the router base, not on a login or error page',
	).toContain('/apps/portaliq')

	return settled.replace(/\/+$/, '')
}

/**
 * The published widget placements of this file's page, from the PUBLIC API.
 *
 * Read through the public contract rather than the object API on purpose: what
 * a draft must not change, and what a publish must, is what a visitor sees.
 *
 * @param api the request context
 * @return the placements
 */
async function publishedWidgets(
	api: APIRequestContext,
): Promise<Array<Record<string, number | string>>> {
	const response = await api.get(
		`${CONTENT}/page?route=${encodeURIComponent(ROUTE)}&portal=open-tilburg`,
	)
	expect(response.status(), 'the fixture page must be publicly readable').toBe(200)
	const body = await response.json()

	return body.body?.widgets ?? []
}

/**
 * Open the shared widget picker from the host's add button.
 *
 * The kit's page editor mounts `CnWidgetPicker` (`cn-widget-picker`) in the
 * designer and on the portal alike, so the picker is found the same way in both.
 *
 * @param page the page
 * @param button the test id of the host's add button
 * @return the picker dialog
 */
async function openPicker(page: Page, button: string): Promise<Locator> {
	await page.getByTestId(button).click()
	const picker = page.getByTestId('cn-widget-picker')
	await expect(picker.locator('.cn-widget-picker__card').first()).toBeVisible()
	return picker
}

/** One picker card as the journey reads it. */
interface CardState {
	testid: string
	greyed: boolean
	draggable: string
	reason: string
}

/**
 * Every card in the picker, in the order it shows them.
 *
 * @param picker the picker dialog
 * @return the cards
 */
async function cardStates(picker: Locator): Promise<CardState[]> {
	return await picker.locator('.cn-widget-picker__card').evaluateAll((els) =>
		els.map((el) => ({
			testid: el.getAttribute('data-testid') ?? '',
			greyed: el.getAttribute('aria-disabled') === 'true',
			draggable: el.getAttribute('draggable') ?? '',
			reason:
				el
					.querySelector('[data-testid="cn-widget-picker-card-reason"]')
					?.textContent?.trim() ?? '',
		})),
	)
}

/**
 * Fill the required text of a widget just placed, in the shared dialog that
 * opens on it, and submit.
 *
 * @param page the page
 * @param text the text to give the widget
 */
async function configureNewWidget(page: Page, text: string): Promise<void> {
	const dialog = page.getByTestId('designer-configure-dialog')
	await expect(dialog).toBeVisible()
	await dialog.getByTestId('field-list-form-text').fill(text)
	await dialog.getByTestId('cn-widget-style-save').click()
	await expect(dialog).toHaveCount(0)
}

/**
 * Drag a picker card onto the page with the pointer, the way an editor does:
 * the picker folds into its tray at the drag start, the drop outline follows
 * the pointer, and the drop places the widget where the outline stands.
 *
 * @param page the page
 * @param picker the picker dialog
 * @param card the card's test id
 * @param x the page x to drop at
 * @param y the page y to drop at
 */
async function dragCard(
	page: Page,
	picker: Locator,
	card: string,
	x: number,
	y: number,
): Promise<void> {
	await picker.getByTestId(card).hover()
	await page.mouse.down()
	await page.mouse.move(x, y, { steps: 12 })
	await expect(page.getByTestId('cn-widget-drop-outline')).toBeVisible()
	await page.mouse.move(x + 2, y + 2, { steps: 2 })
	await page.mouse.up()
}

test.beforeAll(async () => {
	const api = await adminApi()

	// Idempotent by route: a run that died before its cleanup must not leave a
	// second page at the same route, which would make `identify()` ambiguous
	// and this file's assertions depend on insertion order.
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
			title: 'E2E designer fixture',
			route: ROUTE,
			portal: 'open-tilburg',
			status: 'published',
			locale: 'nl',
			summary: 'Fixture page for the page-designer e2e.',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'fixture-intro',
						widgetKey: 'markdown',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 6,
						gridHeight: 3,
						props: { markdown: '## Fixture\n\nEen testpagina.' },
					},
				],
			},
		},
	})
	expect(
		created.ok(),
		`creating the fixture page failed: ${created.status()}`,
	).toBe(true)
	const row = await created.json()
	pageId = row['@self']?.id ?? row.id
	expect(pageId, 'the created page must report an id').toBeTruthy()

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

test.describe('portal page editing', () => {
	// @e2e portal-page-designer::an-editor-sees-the-control-and-reaches-the-designer
	test('S0: the link the server hands out is the route the manifest declares', async () => {
		// TWO HALVES OF ONE DEEP LINK, WRITTEN IN DIFFERENT FILES. The floating
		// control's target is built server-side by CmsEditorController, and the
		// screen it opens exists only because src/manifest.json routes
		// `/pages/:id/layout` to the PageLayoutDesigner component. Nothing
		// connects them at build time.
		//
		// When they disagree the failure is silent in the worst way: vue-router
		// matches nothing, its catch-all redirects to `/`, and the editor lands
		// on the DASHBOARD — a working screen, so it reads as "the designer did
		// not load" rather than "the link was wrong". This run hit exactly that
		// while being written, from a base-path mismatch.
		const manifest = JSON.parse(
			readFileSync(
				path.join(__dirname, '..', '..', 'src', 'manifest.json'),
				'utf8',
			),
		)
		const declared = manifest.pages.find(
			(entry: Record<string, string>) => entry.id === 'PageLayout',
		)
		expect(
			declared,
			'the manifest must declare the PageLayout page',
		).toBeTruthy()
		expect(declared.component).toBe('PageLayoutDesigner')

		const api = await adminApi()
		const probe = await api.get(
			`${BASE}/index.php/apps/portaliq/api/cms/editing-context?route=${encodeURIComponent(ROUTE)}&portal=open-tilburg`,
		)
		expect(probe.status()).toBe(200)
		const context = await probe.json()
		expect(context.canEdit).toBe(true)
		expect(context.pageId).toBe(pageId)

		const expected = declared.route.replace(':id', pageId)
		expect(
			context.designerUrl.endsWith(expected),
			`the server offers ${context.designerUrl}, which does not end in the manifest's ${expected}`,
		).toBe(true)

		await api.dispose()
	})

	// @e2e portal-page-designer::an-anonymous-visitor-sees-no-control
	test('S1: an anonymous visitor is offered no editing control at all', async ({
		page,
	}) => {
		await page.goto(`${SITE}?route=${encodeURIComponent(ROUTE)}`)
		await expect(page.getByTestId('site-title')).toBeVisible()

		// ABSENT, not hidden. A control that exists in the document with
		// `display: none` is still in several screen readers' trees and still
		// tells a reader of the source that an editing surface is there.
		await expect(page.getByTestId('site-buildiq-square')).toHaveCount(0)
		await expect(page.getByTestId('cn-buildiq-square')).toHaveCount(0)
	})

	// @e2e portal-page-designer::an-editor-sees-the-control-and-reaches-the-designer
	test('S2: an editor is offered the control, and it opens the designer for this page', async ({
		page,
	}) => {
		await loginToNextcloud(page, ADMIN_USER, ADMIN_PASS)
		await page.goto(`${SITE}?route=${encodeURIComponent(ROUTE)}`)

		const button = page.getByTestId('cn-buildiq-square')
		await expect(button).toBeVisible({ timeout: 30_000 })
		await expect(button).toHaveAttribute('aria-expanded', 'false')

		// In the header row beside the signed-in pill (REQ-PGW-004).
		await expect(
			page.getByTestId('site-header').getByTestId('cn-buildiq-square'),
		).toBeVisible()

		await button.click()
		await expect(button).toHaveAttribute('aria-expanded', 'true')
		await expect(page.getByTestId('cn-buildiq-square-menu')).toHaveAttribute(
			'role',
			'menu',
		)

		// "Pagina bewerken" edits in place (portal-in-place-editing); the
		// admin designer is the menu's last entry (REQ-PGW-004).
		await expect(page.getByTestId('cn-buildiq-square-action-edit')).toBeVisible()
		await page.getByTestId('cn-buildiq-square-action-designer').click()
		await expect(page).toHaveURL(new RegExp(`/pages/${pageId}/layout$`))
		await expect(page.getByTestId('designer-title')).toHaveText(
			'E2E designer fixture',
		)
	})

	// @e2e portal-page-designer::a-saved-draft-does-not-change-the-public-page
	// @e2e portal-page-designer::publishing-promotes-the-draft
	// @e2e portal-page-designer::a-moved-widget-keeps-its-new-cell
	// @e2e portal-page-designer::the-grid-may-be-edited-without-a-pointer
	test('S3: a draft leaves the published page alone; publishing changes it', async ({
		page,
	}) => {
		const api = await adminApi()
		const before = await publishedWidgets(api)
		expect(before[0].gridX, 'the fixture starts in column 0').toBe(0)

		await loginToNextcloud(page, ADMIN_USER, ADMIN_PASS)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
		await expect(page.getByTestId('designer-title')).toBeVisible({
			timeout: 30_000,
		})

		// MOVED BY KEYBOARD, deliberately: the pointer drag is GridStack's own
		// and is covered by the library, while the keyboard path is the one
		// this app promises and the one a drag-only grid silently lacks.
		const item = page.locator('.grid-stack-item', {
			has: page.getByTestId('designer-widget-fixture-intro'),
		})
		await item.focus()
		await page.keyboard.press('ArrowRight')
		await expect(item).toHaveAttribute('gs-x', '1')
		await expect(page.getByTestId('designer-unsaved')).toBeVisible()

		await page.getByTestId('designer-save-draft').click()
		await expect(page.getByTestId('designer-notice')).toBeVisible()
		await expect(page.getByTestId('designer-has-draft')).toBeVisible()

		// THE PUBLISHED PAGE IS UNTOUCHED. This is the assertion the whole
		// draft field exists for; without it, "save" and "publish" are two
		// buttons doing one thing.
		const afterDraft = await publishedWidgets(api)
		expect(
			afterDraft[0].gridX,
			'a draft must not move the published widget',
		).toBe(0)
		expect(
			JSON.stringify(afterDraft),
			'no part of the draft may appear in the public response',
		).not.toContain('draftBody')

		await page.getByTestId('designer-publish').click()
		// Publishing a page asks first: it makes the page public (page-public-on-purpose).
		await page.getByTestId('cn-publish-page-confirm').click()
		await expect(page.getByTestId('designer-notice')).toBeVisible()
		await expect(page.getByTestId('designer-has-draft')).toHaveCount(0)

		const afterPublish = await publishedWidgets(api)
		expect(
			afterPublish[0].gridX,
			'publishing must move the published widget',
		).toBe(1)

		await api.dispose()
	})

	// @e2e portal-page-designer::a-widget-is-added-from-the-palette
	// @e2e portal-page-designer::a-non-public-widget-is-marked
	// @e2e portal-page-designer::a-public-widget-is-offered-normally
	// @e2e portal-page-designer::an-editor-looks-for-a-heading
	// @e2e portal-page-designer::a-click-only-selects
	test('S4: the picker offers the whole catalogue, marks what a public page will not show, and a click only selects', async ({
		page,
	}) => {
		await loginToNextcloud(page, ADMIN_USER, ADMIN_PASS)
		const app = await spaBase(page)
		await page.goto(`${BASE}${app}/pages/${pageId}/layout`)
		await expect(page.getByTestId('designer-title')).toBeVisible({
			timeout: 30_000,
		})

		const picker = await openPicker(page, 'designer-add-widget')

		// The seven kinds of REQ-SNW-001, in the board's order.
		const kinds = await picker
			.locator('[data-testid^="cn-widget-picker-kind-"]')
			.evaluateAll((els) => els.map((el) => el.getAttribute('data-testid')))
		expect(kinds).toEqual(
			['all', 'content', 'nav', 'forms', 'feedback', 'mijn', 'layout'].map(
				(id) => `cn-widget-picker-kind-${id}`,
			),
		)

		// Both halves of "the whole catalogue, marked": the greyed cards are
		// shown, after every card that can be placed, each with its reason.
		const cards = await cardStates(picker)
		const greyed = cards.filter((card) => card.greyed)
		expect(
			greyed.length,
			'the app catalogue must be offered, not hidden',
		).toBeGreaterThan(0)
		const lastPlaceable = cards.map((card) => card.greyed).lastIndexOf(false)
		const firstGreyed = cards.findIndex((card) => card.greyed)
		expect(
			firstGreyed,
			'greyed cards stand after the available ones',
		).toBeGreaterThan(lastPlaceable)
		for (const card of greyed) {
			expect(card.reason, `${card.testid} says why`).not.toBe('')
			expect(card.draggable, `${card.testid} cannot be dragged`).toBe('false')
		}

		// A greyed card cannot even be chosen.
		const grey = picker.getByTestId(greyed[0].testid)
		await grey.click({ force: true })
		await expect(grey).toHaveAttribute('aria-pressed', 'false')
		await expect(picker.getByTestId('cn-widget-picker-add')).toBeDisabled()

		// The search finds the heading by its Dutch synonym.
		await picker.getByRole('textbox').first().fill('kop')
		await expect(
			picker.getByTestId('cn-widget-picker-card-nlHeading'),
		).toBeVisible()
		await expect(picker.getByTestId('cn-widget-picker-hits')).not.toBeEmpty()

		// A click only selects: nothing lands on the page.
		const heading = picker.getByTestId('cn-widget-picker-card-nlHeading')
		await heading.click()
		await expect(heading).toHaveAttribute('aria-pressed', 'true')
		await expect(page.getByTestId('designer-widget-nlHeading-1')).toHaveCount(0)

		// "Widget toevoegen" places it; its required text is empty, so the
		// shared dialog opens on it, and Cancel there takes it off again.
		await picker.getByTestId('cn-widget-picker-add').click()
		await expect(page.getByTestId('designer-widget-nlHeading-1')).toBeVisible()
		const dialog = page.getByTestId('designer-configure-dialog')
		await expect(dialog).toBeVisible()
		await dialog.getByTestId('cn-widget-style-cancel').click()
		await expect(dialog).toHaveCount(0)
		await expect(page.getByTestId('designer-widget-nlHeading-1')).toHaveCount(0)

		// Placed again and configured through the dialog this time.
		await picker.getByTestId('cn-widget-picker-add').click()
		await configureNewWidget(page, 'Welkom in Tilburg')
		await expect(page.getByTestId('designer-widget-nlHeading-1')).toContainText(
			'Welkom in Tilburg',
		)

		// Left as an unsaved draft on purpose: nothing here was saved, so the
		// published page this file created is still the one S3 left behind.
	})
})

/*
 * EDITING IN PLACE ON THE PORTAL (portal-in-place-editing A2, REQ-PIE-006,
 * REQ-PIE-007; regions from portal-theme-blocks-and-contributed-pages task 8).
 *
 * Its own fixture page, so the designer scenarios above keep theirs: this one
 * carries a widget in the `hero` region and a cleared `footer`, which a save
 * from the portal edit mode must write back untouched.
 */
const IN_PLACE_ROUTE = '/e2e-in-place'
let inPlaceId = ''

/**
 * The stored page object, read through the object API as admin.
 *
 * @param api the request context
 * @return the object
 */
async function storedPage(api: APIRequestContext): Promise<Record<string, any>> {
	const response = await api.get(`${OBJECTS}/${inPlaceId}`)
	expect(response.ok(), 'the in-place fixture must be readable').toBe(true)
	return await response.json()
}

test.describe('portal page editing in place', () => {
	test.beforeAll(async () => {
		const api = await adminApi()
		const existing = await api.get(`${OBJECTS}?_limit=500`)
		if (existing.ok()) {
			for (const row of (await existing.json()).results ?? []) {
				if (row.route === IN_PLACE_ROUTE) {
					await api.delete(`${OBJECTS}/${row['@self']?.id ?? row.id}`)
				}
			}
		}

		const created = await api.post(OBJECTS, {
			data: {
				title: 'E2E in-place fixture',
				route: IN_PLACE_ROUTE,
				portal: 'open-tilburg',
				status: 'published',
				locale: 'nl',
				body: {
					type: 'grid',
					clearedRegions: ['footer'],
					widgets: [
						{
							id: 'fixture-hero',
							widgetKey: 'hero',
							slot: 'hero',
							gridX: 0,
							gridY: 0,
							gridWidth: 12,
							gridHeight: 5,
							props: { title: 'Held van de fixture' },
						},
						{
							id: 'fixture-text',
							widgetKey: 'markdown',
							slot: 'body',
							gridX: 0,
							gridY: 0,
							gridWidth: 6,
							gridHeight: 3,
							props: { markdown: '## In place\n\nEen testpagina.' },
						},
					],
				},
			},
		})
		expect(
			created.ok(),
			`creating the in-place fixture failed: ${created.status()}`,
		).toBe(true)
		const row = await created.json()
		inPlaceId = row['@self']?.id ?? row.id
		await api.dispose()
	})

	test.afterAll(async () => {
		if (inPlaceId === '') {
			return
		}
		const api = await adminApi()
		await api.delete(`${OBJECTS}/${inPlaceId}`)
		await api.dispose()
	})

	// @e2e portal-in-place-editing::an-editor-edits-the-page-they-are-reading
	// @e2e portal-in-place-editing::leaving-edit-mode-shows-the-page-again
	// @e2e portal-in-place-editing::the-entry-stays-under-budget
	// @e2e portal-page-designer::a-heading-dropped-at-the-top
	// @e2e portal-in-place-editing::concept-opslaan-saves-a-draft
	test('S5: an editor enters through the buildiq square, adds widgets from the picker by click and by drag, configures one, saves a draft, publishes, and the hero region and the cleared footer survive', async ({
		page,
	}) => {
		const api = await adminApi()
		await loginToNextcloud(page, ADMIN_USER, ADMIN_PASS)

		// The editor bundle is fetched only now, never with the page.
		const editorRequests: string[] = []
		page.on('request', (r) => {
			if (r.url().includes('portaliq-site-editor')) {
				editorRequests.push(r.url())
			}
		})

		await page.goto(`${SITE}?route=${encodeURIComponent(IN_PLACE_ROUTE)}`)
		const button = page.getByTestId('cn-buildiq-square')
		await expect(button).toBeVisible({ timeout: 30_000 })
		expect(editorRequests, 'a page view must not load the editor').toEqual([])

		await button.click()
		await page.getByTestId('cn-buildiq-square-action-edit').click()
		await expect(page.getByTestId('site-edit-mode')).toBeVisible({
			timeout: 60_000,
		})
		expect(
			editorRequests.length,
			'choosing to edit loads the editor bundle',
		).toBeGreaterThan(0)

		// The grid shows the main region only; the hero stays out of it.
		await expect(page.getByTestId('designer-widget-fixture-text')).toBeVisible()
		await expect(page.getByTestId('designer-widget-fixture-hero')).toHaveCount(0)

		const item = page.locator('.grid-stack-item', {
			has: page.getByTestId('designer-widget-fixture-text'),
		})
		await item.focus()
		await page.keyboard.press('ArrowRight')
		await expect(item).toHaveAttribute('gs-x', '1')

		// BY CLICK: choose the Tekst card, then "Widget toevoegen", which
		// places it at the first free spot.
		let picker = await openPicker(page, 'site-edit-add')
		await picker.getByTestId('cn-widget-picker-card-nlParagraph').click()
		await expect(page.getByTestId('designer-widget-nlParagraph-1')).toHaveCount(
			0,
		)
		await picker.getByTestId('cn-widget-picker-add').click()
		await expect(page.getByTestId('designer-widget-nlParagraph-1')).toBeVisible()
		await picker.getByTestId('cn-widget-picker-cancel').click()
		await expect(picker).toHaveCount(0)

		// CONFIGURED THROUGH THE DIALOG: Configure on the placed paragraph.
		await configureWidget(page, 'nlParagraph-1')
		const dialog = page.getByTestId('designer-configure-dialog')
		await expect(dialog).toBeVisible()
		await dialog.getByTestId('field-list-form-text').fill('Tekst uit de kiezer')
		await dialog.getByTestId('cn-widget-style-save').click()
		await expect(dialog).toHaveCount(0)
		await expect(
			page.getByTestId('designer-widget-nlParagraph-1'),
		).toContainText('Tekst uit de kiezer')

		// BY DRAG: the Kop card dropped on the first row of the grid. Its
		// text is required and empty, so the dialog opens on it.
		await page
			.getByTestId('designer-canvas')
			.evaluate((el) => el.scrollIntoView({ block: 'start' }))
		picker = await openPicker(page, 'site-edit-add')
		const grid = await page.getByTestId('designer-canvas').boundingBox()
		expect(grid, 'the grid is on screen').not.toBeNull()
		await dragCard(
			page,
			picker,
			'cn-widget-picker-card-nlHeading',
			grid!.x + 40,
			grid!.y + 12,
		)
		await configureNewWidget(page, 'Kop uit de kiezer')
		await expect(page.getByTestId('designer-widget-nlHeading-1')).toContainText(
			'Kop uit de kiezer',
		)
		// The tray is gone and the picker is back after the drop.
		await expect(page.getByTestId('cn-widget-picker-tray')).toHaveCount(0)
		await picker.getByTestId('cn-widget-picker-cancel').click()
		await expect(picker).toHaveCount(0)

		await page.getByTestId('site-edit-save').click()
		await expect(page.getByTestId('site-edit-notice')).toBeVisible()

		const drafted = await storedPage(api)
		const draftHeading = drafted.draftBody.widgets.find(
			(w: any) => w.widgetKey === 'nlHeading',
		)
		expect(draftHeading?.props?.text, 'the draft holds the dragged widget').toBe(
			'Kop uit de kiezer',
		)
		expect(draftHeading?.gridY, 'dropped on the first row').toBe(0)
		const draftParagraph = drafted.draftBody.widgets.find(
			(w: any) => w.widgetKey === 'nlParagraph',
		)
		expect(
			draftParagraph?.props?.text,
			'the draft holds the clicked widget',
		).toBe('Tekst uit de kiezer')
		expect(
			drafted.body.widgets.some((w: any) =>
				['nlHeading', 'nlParagraph'].includes(w.widgetKey),
			),
			'the live body has none of the new widgets',
		).toBe(false)
		const draftText = drafted.draftBody.widgets.find(
			(w: any) => w.id === 'fixture-text',
		)
		expect(draftText.gridX, 'the draft holds the move').toBe(1)
		expect(
			drafted.body.widgets.find((w: any) => w.id === 'fixture-text').gridX,
			'the live body is untouched',
		).toBe(0)
		expect(
			drafted.draftBody.widgets.some(
				(w: any) => w.id === 'fixture-hero' && w.slot === 'hero',
			),
		).toBe(true)
		expect(drafted.draftBody.clearedRegions).toEqual(['footer'])

		await page.getByTestId('site-edit-publish').click()
		await page.getByTestId('cn-publish-page-confirm').click()
		await expect(page.getByTestId('cn-publish-page-dialog')).toHaveCount(0)
		await expect(page.getByTestId('site-edit-notice')).toBeVisible()

		const published = await storedPage(api)
		expect(published.draftBody ?? null, 'publishing clears the draft').toBeNull()
		expect(
			published.body.widgets.find((w: any) => w.id === 'fixture-text').gridX,
		).toBe(1)
		expect(
			published.body.widgets.filter((w: any) =>
				['nlHeading', 'nlParagraph'].includes(w.widgetKey),
			).length,
			'publishing puts both new widgets on the live page',
		).toBe(2)
		const hero = published.body.widgets.find((w: any) => w.id === 'fixture-hero')
		expect(hero?.slot, 'the hero region survives a save from the portal').toBe(
			'hero',
		)
		expect(hero?.props?.title).toBe('Held van de fixture')
		expect(published.body.clearedRegions, 'the cleared footer survives').toEqual(
			['footer'],
		)

		// Leaving is Annuleren in the buildiq square (REQ-PGW-004).
		await page.getByTestId('cn-buildiq-square').click()
		await page.getByTestId('cn-buildiq-square-action-cancel').click()
		await expect(page.getByTestId('site-edit-mode')).toHaveCount(0)
		await expect(page.getByTestId('site-page')).toBeVisible()

		await api.dispose()
	})

	// The kit's remove flow (hydra shared-page-editor-kit 5.2): Remove asks
	// first in the shared dialog; Cancel keeps the widget, Remove takes it off
	// the draft only, and the live page keeps it until a publish.
	test('S5b: Remove on a placed widget asks first; Cancel keeps it, Remove takes it off the draft and the live page keeps it', async ({
		page,
	}) => {
		const api = await adminApi()
		await loginToNextcloud(page, ADMIN_USER, ADMIN_PASS)
		await page.goto(`${SITE}?route=${encodeURIComponent(IN_PLACE_ROUTE)}`)
		await page.getByTestId('cn-buildiq-square').click()
		await page.getByTestId('cn-buildiq-square-action-edit').click()
		await expect(page.getByTestId('site-edit-mode')).toBeVisible({
			timeout: 60_000,
		})
		const widget = page.getByTestId('designer-widget-fixture-text')
		await expect(widget).toBeVisible()

		await widgetMenu(page, 'fixture-text', 'remove')
		const dialog = page.getByTestId('cn-remove-widget-dialog')
		await expect(dialog).toBeVisible()
		await dialog.getByTestId('cn-remove-widget-cancel').click()
		await expect(dialog).toHaveCount(0)
		await expect(widget, 'Cancel keeps the widget').toBeVisible()

		await widgetMenu(page, 'fixture-text', 'remove')
		await expect(dialog).toBeVisible()
		await dialog.getByTestId('cn-remove-widget-confirm').click()
		await expect(dialog).toHaveCount(0)
		await expect(widget, 'Remove takes it off the grid').toHaveCount(0)

		await page.getByTestId('site-edit-save').click()
		await expect(page.getByTestId('site-edit-notice')).toBeVisible()
		const stored = await storedPage(api)
		expect(
			stored.draftBody.widgets.some((w: any) => w.id === 'fixture-text'),
			'the draft no longer holds the removed widget',
		).toBe(false)
		expect(
			stored.body.widgets.some((w: any) => w.id === 'fixture-text'),
			'the live page keeps it until a publish',
		).toBe(true)

		await page.getByTestId('cn-buildiq-square').click()
		await page.getByTestId('cn-buildiq-square-action-cancel').click()
		await expect(page.getByTestId('site-edit-mode')).toHaveCount(0)
		await api.dispose()
	})

	// @e2e portal-in-place-editing::the-palette-offers-public-widgets-only
	test('S6: on the portal every card that can be chosen is a public widget, and the rest are greyed, not hidden', async ({
		page,
	}) => {
		await loginToNextcloud(page, ADMIN_USER, ADMIN_PASS)
		await page.goto(`${SITE}?route=${encodeURIComponent(IN_PLACE_ROUTE)}`)
		await page.getByTestId('cn-buildiq-square').click()
		await page.getByTestId('cn-buildiq-square-action-edit').click()
		await expect(page.getByTestId('site-edit-mode')).toBeVisible({
			timeout: 60_000,
		})

		const picker = await openPicker(page, 'site-edit-add')
		const cards = await cardStates(picker)
		const greyed = cards.filter((card) => card.greyed)
		expect(
			greyed.length,
			'the other widgets are shown, not hidden',
		).toBeGreaterThan(0)
		for (const card of greyed) {
			expect(card.reason, `${card.testid} says why`).not.toBe('')
			expect(card.draggable, `${card.testid} cannot be dragged`).toBe('false')
		}
		for (const card of cards.filter((c) => !c.greyed)) {
			expect(card.draggable, `${card.testid} can be placed`).toBe('true')
		}

		// A greyed card is never chosen, so it can never be added.
		const grey = picker.getByTestId(greyed[0].testid)
		await grey.click({ force: true })
		await expect(grey).toHaveAttribute('aria-pressed', 'false')
		await expect(picker.getByTestId('cn-widget-picker-add')).toBeDisabled()
	})
})

/*
 * THE VISITOR'S PAGE IS PIXEL-IDENTICAL (REQ-PGW-003).
 *
 * A comparison of two builds, so it runs on request only: once with
 * `PORTALIQ_PIXELS=before` against the build before the change, which writes
 * the screenshots to `PORTALIQ_PIXELS_DIR`, and once with
 * `PORTALIQ_PIXELS=after` against the build under test, which compares. The
 * PNGs come from the same browser and the same data, so equal pixels give
 * equal bytes; a pair that differs is kept beside the baseline to look at.
 */
const PIXELS = process.env.PORTALIQ_PIXELS ?? ''
const PIXELS_DIR =
	process.env.PORTALIQ_PIXELS_DIR
	?? path.join(__dirname, 'test-results', 'site-pixels')
const WIDTHS = [1440, 390]

test.describe('the example site before and after', () => {
	test.skip(
		PIXELS !== 'before' && PIXELS !== 'after',
		'set PORTALIQ_PIXELS=before|after to compare two builds',
	)

	// @e2e portal-page-designer::the-example-site-looks-the-same
	test('S7: every published page of the example site renders the same at 1440 px and 390 px', async ({
		browser,
	}) => {
		const api = await adminApi()
		const listed = await api.get(`${CONTENT}/pages?portal=open-tilburg`)
		expect(listed.ok()).toBe(true)
		const routes: string[] = ((await listed.json()).pages ?? [])
			.map((p: Record<string, string>) => p.route)
			.filter((route: string) => !/e2e|probe/.test(route))
		await api.dispose()
		expect(
			routes.length,
			'the example site has published pages',
		).toBeGreaterThan(0)

		mkdirSync(PIXELS_DIR, { recursive: true })
		const differing: string[] = []
		for (const width of WIDTHS) {
			// A visitor: no session, so no buildiq square either.
			const context = await browser.newContext({
				viewport: { width, height: 900 },
			})
			const page = await context.newPage()
			for (const route of routes) {
				await page.goto(`${SITE}?route=${encodeURIComponent(route)}`)
				await expect(page.getByTestId('site-page')).toBeVisible({
					timeout: 30_000,
				})
				// The site polls, so the network never idles; fonts and a short
				// settle let the late blocks (news, counts) draw first.
				await page.evaluate(async () => {
					await document.fonts.ready
				})
				await page.waitForTimeout(5_000)
				const shot = await page.screenshot({
					fullPage: true,
					animations: 'disabled',
					caret: 'hide',
				})
				const name = `${width}${route.replace(/\//g, '_') || '_'}.png`
				const baseline = path.join(PIXELS_DIR, name)
				if (PIXELS === 'before') {
					writeFileSync(baseline, shot)
				} else if (!readFileSync(baseline).equals(shot)) {
					writeFileSync(baseline.replace(/\.png$/, '.after.png'), shot)
					differing.push(name)
				}
			}
			await context.close()
		}
		expect(differing, 'pages whose pixels changed').toEqual([])
	})
})
