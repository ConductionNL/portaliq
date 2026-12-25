/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * mijn-page-editing: an editor converts a Mijn page to the grid by editing it
 * in place, previews it as an account the portal offers, places a paragraph
 * beside the cases and publishes; the resident then sees the grid with their
 * own cases; restoring the standard layout brings the blocks back
 * (mijn-pages-on-grid task 8, REQ-MPG-005, REQ-MPG-006, REQ-MPG-009).
 *
 * THE FIXTURE IS THIS FILE'S OWN. It seeds a portalPage for an audience of
 * its own (one cases block), one case and one portal account for that
 * audience, and offers that account for preview on the seeded portal. The
 * portal's `previewAccounts` is put back and every seeded row, the page's
 * grid included, is deleted afterwards. The account stands in for an example
 * resident: an example set's residents depend on the instance, a listed
 * account does not, and both reach the same preview path.
 *
 * Environment (all optional): PORTALIQ_E2E_PORTAL, PORTALIQ_E2E_ORG,
 * PORTALIQ_E2E_AUDIENCE, PORTALIQ_E2E_ADMIN, as in site-mijn-switching.spec.ts.
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { configureWidget } from './kit-page-editor.ts'
import { pageFixture } from './mijn-fixtures.ts'
import {
	devLogin,
	PORTAL_API,
	seedSiteSession,
	SITE_PORTAL,
	siteAddress,
} from './portal-nav.ts'

const BASE = resolveBaseURL()
const OBJECTS = '/apps/openregister/api/objects/portaliq'
const ADMIN_PAIR = process.env.PORTALIQ_E2E_ADMIN || 'admin:admin'
const [ADMIN_USER, ADMIN_PASS] = ADMIN_PAIR.split(':')
const ADMIN_HEADERS = {
	Authorization: `Basic ${Buffer.from(ADMIN_PAIR).toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE_BASE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

/** This run's stamp, audience, page and case reference. */
const STAMP = Date.now()
const AUDIENCE = `${AUDIENCE_BASE}-mpe-${STAMP}`
const PAGE_ID = `overzicht-${STAMP}`
const SUBJECT = `subject-mpe-${STAMP}`
const CASE_REFERENCE = `MPE-${STAMP}`
const ACCOUNT_NAME = `Fenna Roelofs ${STAMP}`

/** The paragraph's default content (portalWidgetEntries.js `markdown`). */
const PARAGRAPH = 'Afval scheiden'

/**
 * A request that reads a resident's data, which sample content must not send.
 * The preview read (`/api/cms/preview`) counts; the list of accounts an editor
 * may preview as (`/api/cms/preview-accounts`: names and roles, no resident
 * data), which the edit mode asks when it opens, does not. A `\b` after
 * `preview` matched before that hyphen.
 */
const SUBJECT_READ =
	/\/portal\/api\/(objects|my-cases|tasks|inbox|contributions|timeline)\b|\/api\/cms\/preview(?![\w-])/

/** What this run created, as `schema/id`, to delete afterwards. */
const created: string[] = []

/** The seeded portal's id and its `previewAccounts` before this run. */
let portalId = ''
let previewBefore: unknown[] = []

/** The preview account's id, the resident's bearer and the page's route. */
let accountId = ''
let token = ''
let route = ''

/**
 * An admin API context.
 *
 * @return the context; the caller disposes it
 */
async function adminApi(): Promise<APIRequestContext> {
	return await request.newContext({
		baseURL: BASE,
		extraHTTPHeaders: ADMIN_HEADERS,
	})
}

/**
 * Create one object through OpenRegister's object API.
 *
 * @param api the admin context
 * @param schema the portaliq schema
 * @param data the object
 * @return the id
 */
async function seed(
	api: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<string> {
	const res = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(res.ok(), `creating ${schema} failed: ${res.status()}`).toBe(true)
	const body = await res.json()
	const id = (body.id ?? body['@self']?.id) as string
	expect(id, `${schema} must report an id`).toBeTruthy()
	created.push(`${schema}/${id}`)
	return id
}

/**
 * Sign the browser in to Nextcloud as the admin, a page editor.
 *
 * @param page the page to sign in
 */
async function signInEditor(page: Page): Promise<void> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })
}

/**
 * Open the edit mode on this run's Mijn page from the buildiq square.
 *
 * @param page the editor's page, signed in
 */
async function openEditMode(page: Page): Promise<void> {
	await page.goto(siteAddress(route))
	const square = page.getByTestId('cn-buildiq-square')
	await expect(
		square,
		'an editor is offered the square on a Mijn page',
	).toBeVisible({
		timeout: 60_000,
	})
	await square.click()
	await page.getByTestId('cn-buildiq-square-action-edit').click()
	await expect(page.getByTestId('site-edit-mode')).toBeVisible({ timeout: 60_000 })
}

/**
 * The grid rows stored for this run's page, as `portalPageGrid/<id>`.
 *
 * @param api the admin context
 * @return the refs
 */
async function gridRows(api: APIRequestContext): Promise<string[]> {
	const res = await api.get(
		`${OBJECTS}/portalPageGrid?page=${encodeURIComponent(PAGE_ID)}&_limit=50`,
	)
	if (!res.ok()) {
		return []
	}
	return ((await res.json()).results ?? [])
		.filter((row: Record<string, unknown>) => row.page === PAGE_ID)
		.map(
			(row: Record<string, any>) =>
				`portalPageGrid/${row['@self']?.id ?? row.id}`,
		)
}

test.describe.configure({ mode: 'serial' })

test.beforeAll(async () => {
	const api = await adminApi()

	await seed(api, 'portalPage', pageFixture('case-cards', STAMP, AUDIENCE))
	await seed(api, 'portalCase', {
		subjectRef: SUBJECT,
		organisation: ORGANISATION,
		reference: CASE_REFERENCE,
	})
	accountId = await seed(api, 'portalAccount', {
		subjectRef: SUBJECT,
		audience: AUDIENCE,
		organisation: ORGANISATION,
		displayName: ACCOUNT_NAME,
		status: 'active',
	})

	const portals = await api.get(
		`${OBJECTS}/portal?slug=${encodeURIComponent(SITE_PORTAL)}`,
	)
	expect(portals.ok(), 'the seeded portal must be readable').toBe(true)
	const portal = ((await portals.json()).results ?? []).find(
		(row: Record<string, unknown>) => row.slug === SITE_PORTAL,
	)
	expect(portal, `portal ${SITE_PORTAL} must exist`).toBeTruthy()
	portalId = portal['@self']?.id ?? portal.id
	previewBefore = Array.isArray(portal.previewAccounts)
		? portal.previewAccounts
		: []
	const offered = await api.patch(`${OBJECTS}/portal/${portalId}`, {
		data: {
			previewAccounts: [
				...previewBefore,
				{ account: accountId, role: 'eigenaar' },
			],
		},
	})
	expect(offered.ok(), `offering the account failed: ${offered.status()}`).toBe(
		true,
	)

	token = await devLogin(api, SUBJECT, AUDIENCE, ORGANISATION)
	const answer = await api.get(`${PORTAL_API}/contributions`, {
		headers: { Authorization: `Bearer ${token}` },
	})
	expect(answer.ok(), 'the resident must read their contributions').toBe(true)
	const contributions = (await answer.json()).contributions as Array<{
		app: string
		pages?: Array<{ id: string }>
	}>
	const owner = contributions.find((entry) =>
		(entry.pages ?? []).some((candidate) => candidate.id === PAGE_ID),
	)
	expect(owner, 'the seeded page must reach the resident').toBeTruthy()
	route = `/mijn/${owner!.app}/${PAGE_ID}`

	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	if (portalId !== '') {
		await api.patch(`${OBJECTS}/portal/${portalId}`, {
			data: { previewAccounts: previewBefore },
		})
	}
	for (const ref of [...(await gridRows(api)), ...created.splice(0).reverse()]) {
		await api.delete(`${OBJECTS}/${ref}`)
	}
	await api.dispose()
})

test.describe('mijn page editing', () => {
	// @e2e portal-mijn-page-grid::an-editor-opens-a-mijn-page
	// @e2e portal-mijn-page-grid::previewed-as-fenna-roelofs
	// @e2e portal-mijn-page-grid::a-paragraph-beside-the-cases
	test('an editor converts the page, previews it as an account, places a paragraph and publishes', async ({
		page,
	}) => {
		await signInEditor(page)
		const reads: string[] = []
		const recordReads = (sent: { url(): string }): void => {
			if (SUBJECT_READ.test(sent.url())) {
				reads.push(sent.url())
			}
		}
		page.on('request', recordReads)
		await openEditMode(page)

		await expect(
			page.getByTestId('site-edit-converted'),
			'an unconverted page says it was converted from blocks',
		).toBeVisible()
		const canvas = page.getByTestId('designer-canvas')
		await expect(
			canvas.getByTestId('mijn-block-sample').first(),
			'without a chosen account the blocks show sample content',
		).toBeVisible()
		await expect(canvas).not.toContainText(CASE_REFERENCE)
		expect(
			reads,
			"sample content sends no request for a resident's data",
		).toEqual([])
		page.off('request', recordReads)

		await page
			.getByTestId('site-edit-preview-account')
			.selectOption(`account:${accountId}`)
		await expect(page.getByTestId('site-edit-viewed-as')).toContainText(
			ACCOUNT_NAME,
		)
		await expect(page.getByTestId('site-edit-viewed-as')).toContainText(
			'eigenaar',
		)
		await expect(
			canvas,
			"the preview draws the account's own case",
		).toContainText(CASE_REFERENCE, { timeout: 30_000 })

		// The kit editor's picker dialog (`cn-widget-picker`), as in
		// site-page-editing.spec.ts.
		await page.getByTestId('site-edit-add').click()
		const picker = page.getByTestId('cn-widget-picker')
		await expect(picker.locator('.cn-widget-picker__card').first()).toBeVisible()
		await picker.getByTestId('cn-widget-picker-card-markdown').click()
		await picker.getByTestId('cn-widget-picker-add').click()
		await expect(
			canvas.locator('[data-testid^="designer-widget-markdown"]'),
		).toHaveCount(1)
		// The picker stays open after an add, for the next one; close it.
		await picker.getByTestId('cn-widget-picker-cancel').click()
		await expect(picker).toHaveCount(0)
		// A text block is placed empty (the card's sample is only its preview):
		// give it the paragraph through Configure, as site-page-editing does.
		await configureWidget(page, 'markdown-1')
		const configure = page.getByTestId('designer-configure-dialog')
		await expect(configure).toBeVisible()
		await configure.getByTestId('designer-field-markdown').fill(PARAGRAPH)
		await configure.getByTestId('cn-widget-style-save').click()
		await expect(configure).toHaveCount(0)
		await expect(canvas.getByTestId('designer-widget-markdown-1')).toContainText(
			PARAGRAPH,
		)

		await page.getByTestId('site-edit-publish').click()
		await page.getByTestId('cn-publish-page-confirm').click()
		await expect(page.getByTestId('cn-publish-page-dialog')).toHaveCount(0)
		await expect(page.getByTestId('site-edit-notice')).toBeVisible()
		await expect(page.getByTestId('site-edit-error')).toHaveCount(0)

		const api = await adminApi()
		expect(
			await gridRows(api),
			'publishing stores one grid for the page',
		).toHaveLength(1)
		await api.dispose()
	})

	// @e2e portal-mijn-page-grid::a-paragraph-beside-the-cases
	test('the resident sees the published grid with their own case and the paragraph', async ({
		browser,
	}) => {
		const context = await browser.newContext({
			storageState: { cookies: [], origins: [] },
		})
		const page = await context.newPage()
		await seedSiteSession(page, token)
		await page.goto(siteAddress(route))

		const grid = page.getByTestId('contribution-page-grid')
		await expect(grid).toBeVisible({ timeout: 60_000 })
		await expect(grid).toContainText(CASE_REFERENCE)
		await expect(grid).toContainText(PARAGRAPH)
		await expect(page.getByTestId('cn-buildiq-square')).toHaveCount(0)

		await context.close()
	})

	// @e2e portal-mijn-page-grid::back-to-the-standard-layout
	test('restoring the standard layout deletes the grid and brings the blocks back', async ({
		page,
		browser,
	}) => {
		await signInEditor(page)
		await openEditMode(page)

		await page.getByTestId('site-edit-restore-layout').click()
		await page
			.getByTestId('site-edit-restore-confirm')
			.getByTestId('cn-confirm-dialog-confirm')
			.click()
		await expect(page.getByTestId('site-edit-error')).toHaveCount(0)

		const api = await adminApi()
		await expect
			.poll(async () => (await gridRows(api)).length, {
				message: "the page's grid is deleted",
				timeout: 30_000,
			})
			.toBe(0)
		await api.dispose()

		const context = await browser.newContext({
			storageState: { cookies: [], origins: [] },
		})
		const resident = await context.newPage()
		await seedSiteSession(resident, token)
		await resident.goto(siteAddress(route))
		await expect(resident.getByTestId('contribution-page')).toContainText(
			CASE_REFERENCE,
			{ timeout: 60_000 },
		)
		await expect(resident.getByTestId('contribution-page-grid')).toHaveCount(0)
		await expect(resident.getByTestId('contribution-page')).not.toContainText(
			PARAGRAPH,
		)
		await context.close()
	})
})
