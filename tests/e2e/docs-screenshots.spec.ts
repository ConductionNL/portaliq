/*!
 * SPDX-FileCopyrightText: 2026 Nextcloud App Template Contributors
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Documentation screenshot capture suite — portaliq.
 *
 * This spec is *not* a regression test — it drives the app's UI
 * through every flow documented under `docs/tutorials/{user,admin}/*.md`
 * and writes a fresh PNG into `docs/static/screenshots/tutorials/<track>/`
 * for each step the markdown references.
 *
 * Run manually whenever the UI changes and tutorial screenshots need
 * to be refreshed:
 *
 *     NEXTCLOUD_URL=http://localhost:8080 \
 *       npx playwright test --project docs-capture
 *
 * Excluded from the default regression run via the `docs-capture`
 * project flag in `playwright.config.ts` so PR pipelines don't
 * reshoot screenshots on every push.
 *
 * The tests below are SKELETONS — selectors are TODOs the team fills
 * in once the relevant Vue components have stable `data-testid`
 * attributes. Add a story by appending a new `test(...)` block — see
 * `/journeydoc-add-story`. Add testids with `/journeydoc-instrument`.
 *
 * Pattern reference: ADR-030 (hydra/openspec/architecture/).
 */

import type { Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import * as fs from 'fs'
import * as path from 'path'

/** Nextcloud admin, as exported by the shared quality.yml Playwright step. */
const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

/**
 * Sign in before capturing anything.
 *
 * THIS SPEC HAD NO LOGIN AT ALL, and the two tracks failed differently because
 * of it — one loudly, one silently:
 *
 *   - the admin track waited 90s for `#portaliq-settings .settings-section`,
 *     which an anonymous visitor can never be shown, and timed out;
 *   - the user track "passed" by screenshotting whatever `/apps/portaliq/`
 *     renders with no session — Nextcloud's LOGIN PAGE — and filing it as
 *     `01-first-launch.png`. A green test producing a documentation image of
 *     the wrong page is worse than the red one beside it, because nothing
 *     about it asks to be looked at.
 *
 * So the login is shared, and each track asserts it actually landed somewhere
 * authenticated before the shutter opens.
 */
async function signIn(page: Page): Promise<void> {
	// IDEMPOTENT ON PURPOSE. Playwright runs the outer `beforeEach` and then the
	// describe-level one, so this is called twice for the admin track. Posting
	// the login form again on an already-authenticated session does not sign in
	// twice — it re-enters a flow Nextcloud has already completed, and the
	// second pass is where the admin capture was hanging.
	await page.goto('/index.php/login')
	if (/\/login(\?|$|\/)/.test(page.url()) === false) {
		return
	}
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	// The global header renders only on authenticated pages.
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })
	expect(
		/\/login(\?|$|\/)/.test(page.url()),
		`sign-in failed — still on ${page.url()}, so every capture below would `
			+ 'photograph the login page and report success',
	).toBe(false)
}

const SHOT_ROOT = path.resolve(
	__dirname,
	'..',
	'..',
	'docs',
	'static',
	'screenshots',
	'tutorials',
)

/**
 * Save a screenshot under
 * `docs/static/screenshots/tutorials/<track>/<file>`.
 * Lives under `static/` so Docusaurus copies the PNG into the build
 * root — markdown image refs use `/screenshots/...` (root-absolute).
 */
async function shoot(
	page: Page,
	track: 'user' | 'admin',
	file: string,
): Promise<void> {
	const dir = path.join(SHOT_ROOT, track)
	if (!fs.existsSync(dir)) {
		fs.mkdirSync(dir, { recursive: true })
	}
	await page.screenshot({
		path: path.join(dir, file),
		fullPage: false,
		type: 'png',
	})
}

/** A full-page capture, for the site pages the tutorials walk through. */
async function shootFull(
	page: Page,
	track: 'user' | 'admin',
	file: string,
): Promise<void> {
	const dir = path.join(SHOT_ROOT, track)
	if (!fs.existsSync(dir)) {
		fs.mkdirSync(dir, { recursive: true })
	}
	await page.screenshot({
		path: path.join(dir, file),
		fullPage: true,
		type: 'png',
	})
}

// Capture flows are independent — each test navigates on its own (the user
// track from `/apps/portaliq/`) so a selector miss on one doesn't cascade.
// Selector misses are the expected first-run failure mode (UI markup
// drifts faster than docs); failures land per-test in `test-results/`
// rather than killing the suite.
test.describe.configure({ mode: 'default' })

// ---------------------------------------------------------------------------
// USER TRACK — see docs/tutorials/user/
// ---------------------------------------------------------------------------

test.describe('docs: user track', () => {
	test.beforeEach(async ({ page }) => {
		page.setViewportSize({ width: 1280, height: 800 })
		await signIn(page)
		await page.goto('/apps/portaliq/')
		// Assert the APP mounted, not merely that a document loaded — the whole
		// point of a first-launch screenshot is that it shows the app.
		await page.locator('#content > *').first().waitFor({ state: 'visible' })
	})

	test('UN first-launch', async ({ page }) => {
		// docs/tutorials/user/01-first-launch.md
		/* TODO: see /journeydoc-add-story — capture each numbered step.
		   Add data-testids first via /journeydoc-instrument. */
		await shoot(page, 'user', '01-first-launch.png')
	})
})

// ---------------------------------------------------------------------------
// RESIDENT AND STAFF TUTORIALS (FINISH-ORDER 2 Dec: every page built that day)
// docs/tutorials/user/02-resident-zuiddrecht.md and 03-staff-conversations.md.
//
// Needs the Zuiddrecht example site and set on the instance, and the demo
// sign-in switched on (docs/Installation/example-site-zuiddrecht.md):
//   occ portaliq:example-site:install zuiddrecht
//   occ dossiq:package:install --all
//   occ openregister:example-set:install zuiddrecht
//   occ config:app:set portaliq example_resident_demo_login --value=yes
// The public site is outside Nextcloud's own chrome, so these run without
// the admin session the hooks above start.
// ---------------------------------------------------------------------------

/** A page of the Zuiddrecht site, by its in-site route. */
function siteUrl(route: string): string {
	const query = route === '/' ? '' : `&route=${encodeURIComponent(route)}`
	return `/index.php/apps/portaliq/site?portal=zuiddrecht${query}`
}

/** Open a page of the site and wait until its blocks have rendered. */
async function openSitePage(
	page: Page,
	route: string,
	ready: string,
): Promise<void> {
	await page.goto(siteUrl(route), { waitUntil: 'load' })
	await page.locator(ready).first().waitFor({ state: 'visible', timeout: 90_000 })
	// Lists and counts arrive after the page itself.
	await page.waitForTimeout(2500)
}

/** Leave a form's start step, when it has one: go on without signing in when asked, press "Start", wait for the questions. */
async function startForm(page: Page): Promise<void> {
	const start = page.locator('[data-testid="form-intro-start"]')
	if (!(await start.isVisible().catch(() => false))) {
		return
	}
	const guest = page.locator('[data-testid="form-intro-guest"]')
	if (await guest.isVisible().catch(() => false)) {
		await guest.click()
	}
	await start.click()
	await page
		.locator('[data-testid^="intake-field-"]')
		.first()
		.waitFor({ state: 'visible', timeout: 90_000 })
	await page.waitForTimeout(1500)
}

/** The in-site route of the first link on the page whose address holds `part`. */
async function firstRoute(page: Page, part: string): Promise<string> {
	const href = await page
		.locator(`a[href*="${part}"]`)
		.first()
		.getAttribute('href', { timeout: 60_000 })
	return (
		new URL(String(href), 'http://site.invalid').searchParams.get('route') || '/'
	)
}

/** Sign in as Sanne de Vries through the demo sign-in, then land on Mijn overzicht. */
async function signInAsSanne(page: Page): Promise<void> {
	await page.goto(
		'/index.php/apps/portaliq/portal/api/session/example-resident?id=zuiddrecht&portal=zuiddrecht&resident=sanne',
		{ waitUntil: 'load' },
	)
	await page.waitForURL(/portal=zuiddrecht/, { timeout: 60_000 })
}

test.describe('docs: resident tutorial (Zuiddrecht)', () => {
	test('RZ visitor pages', async ({ page }) => {
		await page.setViewportSize({ width: 1440, height: 900 })
		await openSitePage(page, '/', '[data-testid="nl-alert"]')
		await shootFull(page, 'user', 'resident-01-home.png')
	})

	// Both forms open on their start step (board FormStart); "Start" opens the
	// questions. A visitor who is not signed in first chooses DigiD or goes on
	// without; the Woo form is shot that way, the Buurtfeest form as Sanne.
	test('RZ forms', async ({ page }) => {
		test.setTimeout(300_000)
		await page.setViewportSize({ width: 1440, height: 900 })
		await openSitePage(
			page,
			'/woo-verzoek-indienen',
			'[data-testid="form-intro-start"]',
		)
		await shootFull(page, 'user', 'resident-07-woo-start.png')
		await startForm(page)
		await shootFull(page, 'user', 'resident-07-woo-form.png')
		await signInAsSanne(page)
		await openSitePage(
			page,
			'/buurtfeest-aanvragen',
			'[data-testid="form-intro-start"], [data-testid^="intake-field-"]',
		)
		await startForm(page)
		await shootFull(page, 'user', 'resident-06-buurtfeest-form.png')
	})

	test('RZ signed-in pages', async ({ page }) => {
		test.setTimeout(300_000)
		await page.setViewportSize({ width: 1440, height: 900 })
		await signInAsSanne(page)
		await openSitePage(page, '/mijn', '[data-testid="mijn-inbox-block"]')
		await shootFull(page, 'user', 'resident-02-mijn-overzicht.png')
		// The overview links a case and a message; take their routes before leaving it.
		const caseRoute = await firstRoute(page, 'mijnZaken%2F')
		const messageRoute = await firstRoute(page, 'inbox%2Fberichten%2F')
		await openSitePage(page, '/mijn/cases', 'main h1')
		await shootFull(page, 'user', 'resident-03-mijn-zaken.png')
		await openSitePage(page, caseRoute, 'main h1')
		await shootFull(page, 'user', 'resident-04-case.png')
		await openSitePage(page, messageRoute, 'main h1')
		await shootFull(page, 'user', 'resident-05-message.png')
		await openSitePage(page, '/mijn/thema/parkeren', 'main h1')
		await shootFull(page, 'user', 'resident-08-parkeren.png')
	})

	test('RZ public information', async ({ page }) => {
		// Woo search and one publication with its "Alle gegevens" block; needs at
		// least one published Woo publication from the example set.
		await page.setViewportSize({ width: 1440, height: 900 })
		await openSitePage(page, '/zoeken', 'main h1')
		await shootFull(page, 'user', 'resident-10-woo-search.png')
		const publication = await firstRoute(page, 'publicatie%2F')
		await openSitePage(page, publication, 'main h1')
		await page
			.getByRole('heading', { name: 'Alle gegevens' })
			.waitFor({ state: 'visible', timeout: 60_000 })
		await shootFull(page, 'user', 'resident-11-publication.png')
	})

	test('RZ dark mode', async ({ browser }) => {
		const context = await browser.newContext({
			colorScheme: 'dark',
			viewport: { width: 1440, height: 900 },
		})
		const page = await context.newPage()
		await openSitePage(page, '/afval', 'main h1')
		await shootFull(page, 'user', 'resident-09-dark-mode.png')
		await context.close()
	})
})

test.describe('docs: staff tutorial (conversations)', () => {
	test('SC conversations', async ({ page }) => {
		await page.setViewportSize({ width: 1440, height: 900 })
		await signIn(page)
		await page.goto('/index.php/apps/portaliq/conversations', {
			waitUntil: 'load',
		})
		await page
			.waitForLoadState('domcontentloaded', { timeout: 30_000 })
			.catch(() => {})
		await page.waitForTimeout(2000)
		// A fresh instance opens the app's setup dialog and Nextcloud's own
		// first-run wizard over the page; close both before the shutter opens.
		// Each app may open its own setup dialog on a fresh instance (portaliq,
		// thematiq), one after the other, and portaliq its tour.
		const closers = [
			'button:has-text("Later")',
			'[role="dialog"] button:has-text("Cancel")',
			'.cn-walkthrough__close',
			'button:has-text("Skip")',
		]
		for (let round = 0; round < 3; round++) {
			for (const closer of closers) {
				const button = page.locator(closer).first()
				if (await button.isVisible().catch(() => false)) {
					// A covered button is left for the next round.
					await button.click({ timeout: 3000 }).catch(() => {})
					await page.waitForTimeout(800)
				}
			}
		}
		await page
			.getByRole('heading', { name: 'Conversations' })
			.first()
			.waitFor({ state: 'visible', timeout: 60_000 })
		await page.waitForTimeout(1500)
		await shoot(page, 'user', 'staff-01-conversations.png')
	})
})

/**
 * One conversation opened, as a staff member who has one: set DOCS_STAFF_USER
 * and DOCS_STAFF_PASSWORD (for example Meester Daan of learniq's `po` set, in
 * group portaliq-medewerkers, after a parent wrote to him). Skipped without.
 */
test.describe('docs: staff tutorial (one conversation)', () => {
	const staffUser = process.env.DOCS_STAFF_USER ?? ''
	const staffPass = process.env.DOCS_STAFF_PASSWORD ?? ''

	test('SC one conversation', async ({ page }) => {
		test.skip(
			staffUser === '' || staffPass === '',
			'DOCS_STAFF_USER and DOCS_STAFF_PASSWORD name a staff member with conversations',
		)
		await page.setViewportSize({ width: 1440, height: 900 })
		await page.goto('/index.php/login')
		await page.locator('input[name="user"]').fill(staffUser)
		await page.locator('input[name="password"]').fill(staffPass)
		await page
			.locator('button[type="submit"], input[type="submit"]')
			.first()
			.click()
		await page.waitForURL((url) => !/\/login(\?|$|\/)/.test(url.pathname))
		await page.goto('/index.php/apps/portaliq/conversations', {
			waitUntil: 'load',
		})
		const rows = page.getByTestId('conversation-row')
		await rows.first().waitFor({ state: 'visible', timeout: 60_000 })
		// Close a tour or a dialog a fresh account opens over the page.
		await page.waitForTimeout(2500)
		for (let round = 0; round < 6; round++) {
			if (
				(await page
					.locator('.cn-walkthrough, [data-testid="cn-modal"]')
					.count()) === 0
			) {
				break
			}
			await page.keyboard.press('Escape')
			await page.waitForTimeout(500)
		}
		await rows.first().click()
		await page
			.getByTestId('conversation-message')
			.first()
			.waitFor({ state: 'visible', timeout: 60_000 })
		await shoot(page, 'user', 'staff-02-conversation.png')
	})
})

// ---------------------------------------------------------------------------
// ADMIN TRACK — see docs/tutorials/admin/
// ---------------------------------------------------------------------------

test.describe('docs: admin track', () => {
	test.beforeEach(async ({ page }) => {
		await signIn(page)
		await page.goto('/settings/admin/portaliq', {
			waitUntil: 'domcontentloaded',
		})
		// Wait for CONTENT, not for the container. `#portaliq-settings` is the
		// empty mount div `templates/settings/admin.php` emits — it is present
		// in the very first byte of HTML, so waiting on it would be satisfied
		// before Vue has rendered anything and the capture would be a
		// screenshot of an empty page. `NcSettingsSection` renders the heading
		// only after `src/settings.js` has mounted AdminRoot.vue.
		await page
			.locator('#portaliq-settings .settings-section')
			.first()
			.waitFor({ state: 'visible' })
	})

	test('AN admin-settings', async ({ page }) => {
		// docs/tutorials/admin/01-admin-settings.md
		/* TODO: see /journeydoc-add-story — capture each numbered step.
		   Add data-testids first via /journeydoc-instrument. */
		await shoot(page, 'admin', '01-admin-settings.png')
	})
})
