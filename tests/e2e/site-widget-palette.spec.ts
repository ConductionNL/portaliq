/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-widget-palette: placing a widget from the palette, with a pointer and
 * without one (site-nlds-widget-palette REQ-SNW-001, REQ-SNW-002).
 *
 * WHAT THE FIRST VERSION GOT WRONG, because the next reader will wonder:
 *
 * 1. It set `httpCredentials`, which is HTTP Basic. Nextcloud's web UI ignores
 *    that: every page answered the LOGIN FORM, and the failure read as "the
 *    palette button is missing" for all three tests. The browser needs a
 *    session, so this logs in through the form, as `app-chrome.spec.ts` does.
 * 2. It built the designer's address as `#/pages/layout?portal=…&page=…`. The
 *    route is `/pages/:id/layout` (src/manifest.json, the `PageLayout` page),
 *    and the view reads `$route.params.id`. A query string was never going to
 *    resolve a page.
 * 3. It assumed a page existed, named by a slug. The `page` schema has no
 *    slug, and which pages an instance holds is not this spec's business. So
 *    it SEEDS its own grid page through OpenRegister's object API and deletes
 *    it afterwards, the way the mijn omgeving specs seed theirs.
 *
 * Environment (all optional): PORTALIQ_E2E_PORTAL (default demo),
 * PORTALIQ_E2E_ADMIN (default admin:admin).
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'

const OR_OBJECTS_BASE = '/apps/openregister/api/objects'
const APP_BASE = '/index.php/apps/portaliq'
const ADMIN = process.env.PORTALIQ_E2E_ADMIN || 'admin:admin'
const [ADMIN_USER, ADMIN_PASS] = ADMIN.split(':')
const BASIC = Buffer.from(ADMIN).toString('base64')
const PORTAL = process.env.PORTALIQ_E2E_PORTAL || 'demo'

/** How long a presence check may wait: it is there, or it is not coming. */
const BRIEFLY = 3_000

/** How long the designer may take to paint, which is a real navigation. */
const A_WHILE = 30_000

/** What this run created, as `schema/id`, to delete afterwards. */
const created: string[] = []

/**
 * Sign in through the form, so the browser has a session.
 *
 * @param page The page.
 * @return nothing
 */
async function login(page: Page): Promise<void> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: A_WHILE })
}

/**
 * Close whatever modal is over the app, IF one is open: the first-run setup
 * wizard, or Portaliq's own onboarding tour ("Welkom bij Portaliq", with
 * Volgende and Close tour). They are two different overlays and both land on
 * a signed-in admin, so both are handled here.
 *
 * ⚠️ WAITING FOR IT IS WRONG. The wizard opens on a fresh instance and not on
 * one that has been set up, so a wait for its close button costs the default
 * timeout on every instance where there is nothing to close: three tests times
 * 90 seconds is a quarter of an hour to learn that a modal is absent. It is
 * looked for briefly, dismissed when it is there, and skipped when it is not.
 *
 * Its close control is looked up four ways because none of them is reliable
 * across locales and library versions: the instance here runs in Dutch, where
 * the accessible name is "Sluiten" rather than "Close", and Nextcloud's own
 * modal uses an icon button instead of a named one. Escape is the last resort
 * and usually the one that works.
 *
 * @param page The page.
 * @return nothing
 */
async function dismissSetupWizard(page: Page): Promise<void> {
	const modal = page
		.locator(
			'[data-testid="cn-modal"], .modal-container, [data-testid="cn-tour"]',
		)
		.first()
	if (!(await modal.isVisible({ timeout: BRIEFLY }).catch(() => false))) {
		return
	}

	const closers = [
		// The tour names its own way out, and it is not called "Close".
		page.getByRole('button', {
			name: /close tour|tour sluiten|tour afsluiten/i,
		}),
		modal.getByRole('button', {
			name: /close|sluiten|afsluiten|overslaan|skip/i,
		}),
		modal.locator('[aria-label*="luiten" i], [aria-label*="lose" i]'),
		modal.locator('button.icon-close, .modal-container__close'),
	]
	for (const closer of closers) {
		if (
			await closer
				.first()
				.isVisible({ timeout: BRIEFLY })
				.catch(() => false)
		) {
			await closer.first().click()
			break
		}
	}

	if (await modal.isVisible({ timeout: BRIEFLY }).catch(() => false)) {
		await page.keyboard.press('Escape')
	}

	// Say what it looked for and what it found, so a failure here is read as
	// "the wizard would not close" rather than as a missing test id later.
	const text =
		(await modal.textContent().catch(() => ''))?.trim().slice(0, 200) ?? ''
	await expect(
		modal,
		"a modal stayed open over the designer. Looked for the tour's own"
			+ ' "Close tour", a button named close/sluiten/afsluiten/overslaan,'
			+ " an aria-label with sluiten or close, Nextcloud's own icon-close,"
			+ ' then Escape. The modal reads: '
			+ text,
	).toBeHidden({ timeout: BRIEFLY })
}

/**
 * Seed an empty grid page for this run and answer its id.
 *
 * @param request The request fixture.
 * @return the page's id
 */
async function seedGridPage(request: APIRequestContext): Promise<string> {
	const stamp = Date.now()
	const res = await request.post(`${OR_OBJECTS_BASE}/portaliq/page`, {
		headers: { Authorization: `Basic ${BASIC}`, 'OCS-APIRequest': 'true' },
		data: {
			title: `Palette proef ${stamp}`,
			route: `/palette-proef-${stamp}`,
			portal: PORTAL,
			status: 'draft',
			body: { type: 'grid', widgets: [] },
		},
	})
	expect(
		res.ok(),
		`OpenRegister objects#create must be reachable for page: ${res.status()}`,
	).toBeTruthy()

	const body = await res.json()
	const id = (body.id ?? body['@self']?.id) as string
	expect(id, 'the seeded page must have an id').toBeTruthy()
	created.push(`page/${id}`)
	return id
}

/**
 * The designer's address for one page.
 *
 * ⚠️ NO HASH. `src/main.js` builds the router with `createWebHistory`, so the
 * route is a real path and `#/pages/<id>/layout` loads the app at its root,
 * which renders the Dashboard. That is what the second live run showed, and it
 * reads exactly like "the designer has no add button" unless something checks
 * the address, which `openDesigner` now does.
 *
 * @param id The page's id.
 * @return the path
 */
function designerAddress(id: string): string {
	return `${APP_BASE}/pages/${id}/layout`
}

/**
 * Open the designer on a page seeded for this test.
 *
 * @param page The page.
 * @param request The request fixture.
 * @return nothing
 */
async function openDesigner(page: Page, request: APIRequestContext): Promise<void> {
	const id = await seedGridPage(request)
	await login(page)
	await page.goto(designerAddress(id))
	await dismissSetupWizard(page)

	// THE ADDRESS FIRST, so the two failures read differently. Portaliq's
	// router sends a page the role may not use to the Dashboard
	// (`router.beforeEach` in src/main.js), and a wrong address lands there
	// too, so "it went to the dashboard" and "the designer opened without its
	// button" are different faults and should not share one message.
	await expect(
		page,
		`the designer must be the page on screen. A dashboard address here means the route`
			+ ` did not resolve for page ${id}: either the path is wrong or the role guard`
			+ ` sent it away.`,
	).toHaveURL(new RegExp(`/pages/${id}/layout`), { timeout: A_WHILE })

	await expect(
		page.getByTestId('designer-title'),
		'the designer must load the seeded page, not sit on an error card',
	).toBeVisible({ timeout: A_WHILE })

	await expect(
		page.getByTestId('designer-add-widget'),
		'the designer is open but offers no way to add a widget',
	).toBeVisible({ timeout: BRIEFLY })
}

/**
 * Open the shared widget picker from the designer's Add widget button.
 *
 * @param page The page.
 * @return the picker
 */
async function openPicker(page: Page): Promise<Locator> {
	await page.getByTestId('designer-add-widget').click()
	const picker = page.getByTestId('cn-widget-picker')
	await expect(picker.locator('.cn-widget-picker__card').first()).toBeVisible({
		timeout: A_WHILE,
	})
	return picker
}

test.describe('site-widget-palette', () => {
	test.afterAll(async ({ request }) => {
		for (const entry of created.splice(0)) {
			await request.delete(`${OR_OBJECTS_BASE}/portaliq/${entry}`, {
				headers: {
					Authorization: `Basic ${BASIC}`,
					'OCS-APIRequest': 'true',
				},
			})
		}
	})

	// @e2e portal-page-designer::an-editor-looks-for-a-heading
	//
	// THE SHARED PICKER (nextcloud-vue CnWidgetPicker, pages-on-shared-widget-
	// gallery) replaced the palette: its kinds are the groups, its search
	// announces the hit count, and a search that finds nothing says so.
	test('the picker groups its widgets and says how many a search finds', async ({
		page,
		request,
	}) => {
		await openDesigner(page, request)
		const picker = await openPicker(page)

		const kinds = await picker
			.locator('[data-testid^="cn-widget-picker-kind-"]')
			.evaluateAll((els) => els.map((el) => el.getAttribute('data-testid')))
		expect(kinds.indexOf('cn-widget-picker-kind-content')).toBeGreaterThan(-1)
		expect(kinds.indexOf('cn-widget-picker-kind-content')).toBeLessThan(
			kinds.indexOf('cn-widget-picker-kind-layout'),
		)

		// An author types the word for the thing, not the component's name.
		await picker.getByTestId('cn-widget-picker-search').fill('kop')
		await expect(
			picker.getByTestId('cn-widget-picker-card-nlHeading'),
		).toBeVisible({
			timeout: BRIEFLY,
		})
		// THE PLURAL IS PART OF THE ASSERTION: "2 widget found" is the defect
		// this line exists to catch.
		await expect(
			picker.getByTestId('cn-widget-picker-hits'),
			'the hit count is announced and agrees in number, so a narrow search is not read as a broken one',
		).toHaveText(/\d+ widgets found/, { timeout: BRIEFLY })

		await picker.getByTestId('cn-widget-picker-search').fill('parkeervergunning')
		await expect(picker.getByTestId('cn-widget-picker-empty')).toBeVisible({
			timeout: BRIEFLY,
		})
	})

	// @e2e portal-page-designer::a-heading-dropped-at-the-top
	// @e2e portal-page-designer::the-grid-stays-reachable-while-the-palette-is-open
	// @e2e openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#the-grid-stays-reachable-while-the-palette-is-open
	//
	// THIS TEST WAS `fixme` FOR A DAY, ON A REAL DEFECT. The palette was an
	// `aria-modal` dialog with a full-screen backdrop, so while it was open the
	// canvas behind it took no pointer at ANY coordinate: the live run on 4 Oct
	// 2026 showed the dialog's own header intercepting the drop over
	// `designer-canvas`, after 164 retries. The tiles carried `draggable="true"`
	// and the canvas carried `@drop`, so the gesture was wired and unreachable,
	// and REQ-SNW-002 ("drag and key are the same act") held on the key half
	// alone. The palette is a non-modal panel beside the canvas now.
	//
	// ⚠️ IT ASKS WHETHER THE DROP POINT IS REACHABLE BEFORE IT DRAGS. 164
	// retries and a timeout is how the old failure read, and that reads exactly
	// like a slow page or a missing test id. `elementFromPoint` names the
	// element that would take the drop, so "something is over the canvas" and
	// "the drop did not place a widget" fail as two different sentences.
	test('a widget can be dragged onto the grid', async ({ page, request }) => {
		await openDesigner(page, request)
		const canvas = page.getByTestId('designer-canvas')
		await canvas.evaluate((el) => el.scrollIntoView({ block: 'start' }))
		const picker = await openPicker(page)
		await picker.getByTestId('cn-widget-picker-search').fill('kop')

		const box = await canvas.boundingBox()
		expect(box, 'the canvas is on screen').not.toBeNull()
		const x = box!.x + 40
		const y = box!.y + 12

		// THE PICKER FOLDS INTO ITS TRAY AT THE DRAG START (no backdrop), so the
		// canvas must take the pointer at the drop point; name what covers it
		// rather than time out on a drop that never lands.
		await picker.getByTestId('cn-widget-picker-card-nlHeading').hover()
		await page.mouse.down()
		await page.mouse.move(x, y, { steps: 12 })
		await expect(page.getByTestId('cn-widget-drop-outline')).toBeVisible({
			timeout: BRIEFLY,
		})
		const covering = await page.evaluate(
			([px, py]) => {
				const at = document.elementFromPoint(px, py)
				const canvasEl = document.querySelector(
					'[data-testid="designer-canvas"]',
				)
				if (at && canvasEl && canvasEl.contains(at)) {
					return ''
				}
				return at
					? `${at.tagName.toLowerCase()}[data-testid=${at.getAttribute('data-testid') || ''}]`
					: 'nothing'
			},
			[x, y],
		)
		expect(
			covering,
			'the canvas must take the pointer where this test drops; something else is on top of it',
		).toBe('')
		await page.mouse.move(x + 2, y + 2, { steps: 2 })
		await page.mouse.up()

		// Kop's text is required, so its settings open first.
		const dialog = page.getByTestId('designer-configure-dialog')
		await expect(dialog).toBeVisible({ timeout: BRIEFLY })
		await dialog.getByTestId('field-list-form-text').fill('Gesleepte kop')
		await dialog.getByTestId('cn-widget-style-save').click()
		await expect(dialog).toHaveCount(0)

		await expect(canvas.locator('[data-widget-key="nlHeading"]')).toBeVisible({
			timeout: BRIEFLY,
		})

		// THE PICKER IS BACK AFTER THE DROP, so the next widget costs no reopen.
		await expect(
			page.getByTestId('cn-widget-picker'),
			'the picker closed itself on the drop, so the next widget costs a reopen',
		).toBeVisible()
	})

	// @e2e portal-page-designer::cancel-on-a-new-widgets-first-dialog-removes-it
	//
	// A FORM CARD'S FIELDS ARE READ FROM FormBlock'S PROPS, so none is marked
	// required and the first-dialog rule never fired: the form landed with
	// nowhere to send to, and the visitor read "Dit formulier is niet
	// beschikbaar.". A form without a bound form row and without fields of its
	// own now opens the dialog, and Cancel there takes it off again.
	test('a new form with nowhere to send to opens its dialog, and Cancel removes it', async ({
		page,
		request,
	}) => {
		await openDesigner(page, request)
		const picker = await openPicker(page)
		await picker.getByTestId('cn-widget-picker-search').fill('form')
		const card = picker.getByTestId('cn-widget-picker-card-form')
		await expect(card).toBeVisible({ timeout: BRIEFLY })
		await card.click()
		await picker.getByTestId('cn-widget-picker-add').click()

		const canvas = page.getByTestId('designer-canvas')
		await expect(canvas.locator('[data-widget-key="form"]')).toHaveCount(1, {
			timeout: BRIEFLY,
		})
		const dialog = page.getByTestId('designer-configure-dialog')
		await expect(
			dialog,
			'a form placed with nowhere to send to must open its settings first',
		).toBeVisible({ timeout: BRIEFLY })
		await dialog.getByTestId('cn-widget-style-cancel').click()
		await expect(dialog).toHaveCount(0)
		await expect(
			canvas.locator('[data-widget-key="form"]'),
			'Cancel on the first dialog takes the new form off the page',
		).toHaveCount(0)
	})

	// @e2e portal-page-designer::escape-closes-the-palette-and-gives-focus-back
	// @e2e openspec/changes/archive/2026-11-30-site-nlds-widget-palette/specs/portal-page-designer/spec.md#escape-closes-the-palette-and-gives-focus-back
	//
	// A NON-MODAL PANEL TRAPS NOTHING, so Escape and the focus return are the
	// whole of what it owes the keyboard, and neither comes for free the way a
	// dialog's do. An author who presses Escape and is left with focus on the
	// document has lost their place on the page.
	test('the palette closes with Escape and gives focus back', async ({
		page,
		request,
	}) => {
		await openDesigner(page, request)
		await openPicker(page)

		// Opening the picker puts the caret where an author is going to type.
		await expect(
			page.getByTestId('cn-widget-picker-search'),
			'opening the palette must move focus to its search field',
		).toBeFocused({ timeout: BRIEFLY })

		await page.keyboard.press('Escape')
		await expect(page.getByTestId('cn-widget-picker')).toBeHidden({
			timeout: BRIEFLY,
		})
		await expect(
			page.getByTestId('designer-add-widget'),
			'closing the palette must put focus back on the button that opened it',
		).toBeFocused({ timeout: BRIEFLY })
	})

	// @e2e portal-page-designer::keyboard-only
	test('a widget can be placed with the keyboard alone', async ({
		page,
		request,
	}) => {
		await openDesigner(page, request)

		// Everything from here on is keys: no click, no drag. If any step needs
		// a pointer, this test cannot pass, which is the point of it.
		await page.getByTestId('designer-add-widget').press('Enter')
		const picker = page.getByTestId('cn-widget-picker')
		await expect(picker).toBeVisible({ timeout: BRIEFLY })

		// Search has focus; Tab reaches the cards, Enter chooses one and Enter
		// on Add widget places it at the first free spot.
		await page.keyboard.type('kop')
		await picker.getByTestId('cn-widget-picker-card-nlHeading').press('Enter')
		await picker.getByTestId('cn-widget-picker-add').press('Enter')

		// Kop's text is required, so its settings open; typed and saved by keys.
		const dialog = page.getByTestId('designer-configure-dialog')
		await expect(dialog).toBeVisible({ timeout: BRIEFLY })
		// The dialog places its own first focus once open; keys sent before
		// that land on whatever it then moves focus away from.
		await expect
			.poll(
				() => dialog.evaluate((el) => el.contains(document.activeElement)),
				{ timeout: BRIEFLY },
			)
			.toBe(true)
		await dialog.getByTestId('field-list-form-text').fill('Kop met toetsen')
		await dialog.getByTestId('cn-widget-style-save').press('Enter')
		await expect(dialog).toHaveCount(0)
		// THE EDITOR'S CELL, NOT THE SITE WIDGET. The designer renders one cell
		// per placement (`designer-widget-<id>` carrying `data-widget-key`) and
		// never mounts the site component, so `nl-heading` — which is the site
		// renderer's own test id — cannot appear here however well placement
		// works. Asserting it was asserting the wrong layer.
		await expect(
			page
				.getByTestId('designer-canvas')
				.locator('[data-widget-key="nlHeading"]'),
			'the widget is on the canvas, placed below everything so the author can see it',
		).toBeVisible({ timeout: BRIEFLY })
	})
})
