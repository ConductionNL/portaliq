/*
 * SPDX-FileCopyrightText: 2026 Nextcloud App Template Contributors
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Documentation screenshot capture suite — portaliq.
 *
 * This spec is *not* a regression test — it drives the app's UI
 * through every flow documented under `docs/tutorials/{user,admin,resident,staff}/*.md`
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
	track: 'user' | 'admin' | 'resident' | 'staff',
	file: string,
	fullPage = false,
): Promise<void> {
	const dir = path.join(SHOT_ROOT, track)
	if (!fs.existsSync(dir)) {
		fs.mkdirSync(dir, { recursive: true })
	}
	await page.screenshot({
		path: path.join(dir, file),
		fullPage,
		type: 'png',
	})
}

// Capture flows are independent — each test re-navigates from
// `/apps/portaliq/` so a selector miss on one doesn't cascade.
// Selector misses are the expected first-run failure mode (UI markup
// drifts faster than docs); failures land per-test in `test-results/`
// rather than killing the suite.
test.describe.configure({ mode: 'default' })

/**
 * Sign in to Nextcloud and wait for portaliq's admin app to mount. The user
 * and admin tracks start here; the resident track visits the public site
 * and signs in there, and the staff track signs in as its own user.
 */
async function openAdminApp(page: Page): Promise<void> {
	await page.setViewportSize({ width: 1280, height: 800 })
	await signIn(page)
	await page.goto('/apps/portaliq/')
	// Assert the APP mounted, not merely that a document loaded — the whole
	// point of a first-launch screenshot is that it shows the app.
	await page.locator('#content > *').first().waitFor({ state: 'visible' })
}

// ---------------------------------------------------------------------------
// USER TRACK — see docs/tutorials/user/
// ---------------------------------------------------------------------------

test.describe('docs: user track', () => {
	test.beforeEach(async ({ page }) => {
		await openAdminApp(page)
	})

	test('UN first-launch', async ({ page }) => {
		// docs/tutorials/user/01-first-launch.md
		/* TODO: see /journeydoc-add-story — capture each numbered step.
		   Add data-testids first via /journeydoc-instrument. */
		await shoot(page, 'user', '01-first-launch.png')
	})
})

// ---------------------------------------------------------------------------
// ADMIN TRACK — see docs/tutorials/admin/
// ---------------------------------------------------------------------------

test.describe('docs: admin track', () => {
	test.beforeEach(async ({ page }) => {
		await openAdminApp(page)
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

// ---------------------------------------------------------------------------
// RESIDENT TRACK — see docs/tutorials/resident/
// ---------------------------------------------------------------------------
//
// The public site of the Zuiddrecht example, as a resident sees it. Needs:
//   occ portaliq:example-site:install zuiddrecht
//   occ openregister:example-set:install zuiddrecht   (with dossiq, buildiq,
//       opencatalogi and pipelinq enabled; see docs/Installation/example-site-zuiddrecht.md)
//   occ config:app:set portaliq example_resident_demo_login --value=yes
// The one-click demo card signs in as Sanne de Vries; no Nextcloud session.

/** The portal the resident track photographs. */
const RESIDENT_PORTAL = process.env.DOCS_PORTAL ?? 'zuiddrecht'

/** The resident the demo sign-in card names. */
const RESIDENT_NAME = process.env.DOCS_RESIDENT ?? 'Sanne de Vries'

/**
 * A page of the public site: `/index.php/apps/portaliq/site?portal=<slug>`,
 * with `route` for any page but the home page.
 *
 * @param route The site route, for example `/mijn/cases`; '' for the home page.
 */
function siteUrl(route = ''): string {
	const base = `/index.php/apps/portaliq/site?portal=${encodeURIComponent(RESIDENT_PORTAL)}`
	return route === '' ? base : `${base}&route=${encodeURIComponent(route)}`
}

/**
 * Wait until the site rendered its main content and the fonts settled, so a
 * capture never shows a half-drawn page.
 */
async function settled(page: Page): Promise<void> {
	await page.locator('main').first().waitFor({ state: 'visible' })
	await page.waitForLoadState('networkidle', { timeout: 5000 }).catch(() => undefined)
	// A block still loading shows grey skeleton bars; wait for them to go.
	await expect(page.locator('main [class*="skeleton"]')).toHaveCount(0, { timeout: 20_000 }).catch(() => undefined)
	await page.evaluate(() => document.fonts.ready)
}

/**
 * Sign in on the site with the demo card of the example resident. Fails with
 * the reason when the card is absent, instead of photographing a sign-in page.
 */
async function signInResident(page: Page): Promise<void> {
	await page.goto(siteUrl('/mijn'))
	const card = page.getByRole('link', { name: `Inloggen als ${RESIDENT_NAME}` })
	await expect(
		card,
		'no demo sign-in card: install the example set and set example_resident_demo_login=yes',
	).toBeVisible({ timeout: 30_000 })
	await card.click()
	await expect(page.getByRole('link', { name: RESIDENT_NAME }).first()).toBeVisible({ timeout: 30_000 })
	await settled(page)
}

test.describe('docs: resident track', () => {
	test.beforeEach(async ({ page }) => {
		await page.setViewportSize({ width: 1280, height: 800 })
	})

	test('RN home and sign-in', async ({ page }) => {
		// docs/tutorials/resident/01-find-your-way.md
		await page.goto(siteUrl())
		await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
		await settled(page)
		await shoot(page, 'resident', '01-home.png')
		await page.getByRole('link', { name: /^Mijn / }).first().click()
		await expect(page.getByRole('link', { name: `Inloggen als ${RESIDENT_NAME}` })).toBeVisible()
		await settled(page)
		await shoot(page, 'resident', '02-sign-in.png')
	})

	test('RN own area: overview, cases, a case, a message', async ({ page }) => {
		// docs/tutorials/resident/02-follow-your-cases.md
		await signInResident(page)
		await shoot(page, 'resident', '03-my-overview.png')

		await page.goto(siteUrl('/mijn/cases'))
		await expect(page.getByRole('link', { name: 'Dakkapel Lindelaan 14' }).first()).toBeVisible({ timeout: 30_000 })
		await settled(page)
		await shoot(page, 'resident', '04-my-cases.png')

		await page.getByRole('link', { name: 'Dakkapel Lindelaan 14' }).first().click()
		await expect(page.getByRole('heading', { name: /Dakkapel Lindelaan 14/ }).first()).toBeVisible()
		await settled(page)
		await shoot(page, 'resident', '05-case-page.png')

		await page.goto(siteUrl('/mijn/inbox'))
		await page.getByRole('link', { name: 'Wij hebben nog een bouwtekening van u nodig' }).first().click()
		await expect(page.getByRole('heading', { name: /bouwtekening/ }).first()).toBeVisible()
		await settled(page)
		await shoot(page, 'resident', '06-message.png')

		await page.goto(siteUrl('/mijn/thema/parkeren'))
		await expect(page.getByRole('heading', { name: /Parkeren/ }).first()).toBeVisible()
		await settled(page)
		await shoot(page, 'resident', '07-theme-parking.png')
	})

	test('RN forms: neighbourhood party and Woo request', async ({ page }) => {
		// docs/tutorials/resident/03-send-a-request.md
		await signInResident(page)
		await page.goto(siteUrl('/buurtfeest-aanvragen'))
		await expect(page.locator('main form, main [role="form"]').first()).toBeVisible({ timeout: 30_000 })
		await settled(page)
		await shoot(page, 'resident', '08-form-neighbourhood-party.png')

		await page.goto(siteUrl('/woo-verzoek-indienen'))
		await expect(page.locator('main form, main [role="form"]').first()).toBeVisible({ timeout: 30_000 })
		await settled(page)
		await shoot(page, 'resident', '09-form-woo-request.png')
	})

	test('RN a publication with all its details', async ({ page }) => {
		// docs/tutorials/resident/04-read-public-information.md
		await page.goto(siteUrl('/zoeken'))
		await settled(page)
		const result = page.locator('main a[href*="route="]').filter({ hasText: /\S/ }).nth(0)
		await expect(result, 'no publication on the search page: install the example set').toBeVisible({ timeout: 30_000 })
		await shoot(page, 'resident', '10-public-information.png')
		await result.click()
		await settled(page)
		await shoot(page, 'resident', '11-publication-all-details.png', true)
	})

	test('RN the site in dark mode', async ({ page }) => {
		// docs/tutorials/resident/01-find-your-way.md, "Light or dark"
		await page.emulateMedia({ colorScheme: 'dark' })
		await page.goto(siteUrl())
		await expect(page.getByRole('heading', { level: 1 })).toBeVisible()
		await settled(page)
		await shoot(page, 'resident', '12-home-dark.png')
	})
})

// ---------------------------------------------------------------------------
// STAFF TRACK — see docs/tutorials/staff/
// ---------------------------------------------------------------------------
//
// The Conversations page in portaliq's Nextcloud app, as a staff member who
// is party to record threads sees it. The defaults photograph the admin; set
// DOCS_STAFF_USER / DOCS_STAFF_PASSWORD to a teacher with threads (for
// example Meester Daan of the learniq `po` set, in group portaliq-medewerkers,
// after a parent wrote to him) for the pictures the tutorial shows.

const STAFF_USER = process.env.DOCS_STAFF_USER ?? ADMIN_USER
const STAFF_PASS = process.env.DOCS_STAFF_PASSWORD ?? ADMIN_PASS

/** Close a first-run walkthrough or a support dialog that covers the page. */
async function closeOverlays(page: Page): Promise<void> {
	for (let i = 0; i < 6; i++) {
		const tour = page.locator('.cn-walkthrough')
		if (await tour.count()) {
			const skip = tour.getByRole('button', { name: /Skip|Overslaan|Close|Sluiten|Done|Klaar/ }).first()
			if (await skip.count()) {
				await skip.click()
			} else {
				await page.keyboard.press('Escape')
			}
			continue
		}
		if (await page.getByTestId('cn-modal').count()) {
			await page.keyboard.press('Escape')
			continue
		}
		return
	}
}

test.describe('docs: staff track', () => {
	test.beforeEach(async ({ page }) => {
		await page.setViewportSize({ width: 1280, height: 800 })
		await page.goto('/index.php/login')
		await page.locator('input[name="user"]').fill(STAFF_USER)
		await page.locator('input[name="password"]').fill(STAFF_PASS)
		await page.locator('button[type="submit"], input[type="submit"]').first().click()
		await page.waitForURL((url) => !/\/login(\?|$|\/)/.test(url.pathname))
	})

	test('SN conversations', async ({ page }) => {
		// docs/tutorials/staff/01-answer-residents.md
		await page.goto('/apps/portaliq/conversations')
		await expect(
			page.getByTestId('conversation-row').first().or(page.getByTestId('conversations-empty')),
		).toBeVisible({ timeout: 30_000 })
		await page.waitForTimeout(1500)
		await closeOverlays(page)
		await shoot(page, 'staff', '01-conversations.png')

		const rows = page.getByTestId('conversation-row')
		test.skip((await rows.count()) === 0, `${STAFF_USER} has no conversations to open`)
		await rows.first().click()
		await expect(page.getByTestId('conversation-thread')).toBeVisible()
		await expect(page.getByTestId('conversation-message').first()).toBeVisible({ timeout: 30_000 })
		await shoot(page, 'staff', '02-conversation-open.png')
	})
})
