/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "A portal without a published home page MUST be reported as
 * a configuration error": the draft case, in the admin's own browser.
 *
 * A portal whose only page at `/` is still a draft serves nothing at its
 * root. The administrator who opens that portal's page must read that the
 * home page exists but is a draft (not that it is absent), see the draft
 * named, and be able to open exactly that page to publish it.
 *
 * The fixture is this file's own: one portal and one draft page at `/`,
 * created through OpenRegister's object API as the Nextcloud admin and
 * deleted afterwards. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test portal-home-page-draft-report
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-portal-without-a-published-home-page-must-be-reported-as-a-configuration-error
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL_SLUG = `e2e-concept-${STAMP}`
const PORTAL_TITLE = `Concept ${STAMP}`
const DRAFT_TITLE = `Startpagina in concept ${STAMP}`

/** What this run created, as `schema/id`, deleted afterwards in reverse. */
const created: string[] = []

/** The ids the test opens. */
const ids = { portal: '', page: '' }

/**
 * An admin API context, Basic auth with the OCS header so Nextcloud skips its
 * CSRF check. Seeding and cleanup only; the browser signs in on its own.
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
 * Create one portaliq object and remember it for cleanup.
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
	expect(res.ok(), `creating a ${schema} failed: ${res.status()}`).toBe(true)
	const row = await res.json()
	const id = String(row['@self']?.id ?? row.id ?? '')
	expect(id, `a created ${schema} must report an id`).toBeTruthy()
	created.push(`${schema}/${id}`)
	return id
}

test.beforeAll(async () => {
	const api = await adminApi()
	ids.portal = await seed(api, 'portal', {
		title: PORTAL_TITLE,
		slug: PORTAL_SLUG,
		status: 'published',
		domains: [],
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	ids.page = await seed(api, 'page', {
		title: DRAFT_TITLE,
		route: '/',
		portal: PORTAL_SLUG,
		status: 'draft',
		locale: 'nl',
		body: { type: 'markdown', markdown: 'Nog niet klaar.' },
	})
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const ref of created.splice(0).reverse()) {
		await api.delete(`${OBJECTS}/${ref}`)
	}

	await api.dispose()
})

test('a draft at the root is reported as a draft, named, and opens to be published', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-draft-at-the-root-is-reported-as-a-draft-not-as-absent
	await page.goto('/login')
	await page.fill('#user', ADMIN_USER)
	await page.fill('#password', ADMIN_PASS)
	await page.click('button[type=submit]')
	await expect(page).not.toHaveURL(/\/login/)

	await page.goto(`/apps/portaliq/portals/${ids.portal}`)

	const report = page.getByTestId('portal-home-page-draft')
	await expect(report).toBeVisible()
	// A draft, not absent: the missing state never shows for this portal.
	await expect(page.getByTestId('portal-home-page-missing')).toHaveCount(0)
	await expect(report).toContainText(
		`${PORTAL_TITLE} has a home page, but it is still a draft.`,
	)
	await expect(report).toContainText(`Publish ${DRAFT_TITLE} to put it live.`)

	// It names the draft page and opens exactly that page.
	const open = page.getByTestId('portal-home-page-open')
	await expect(open).toHaveText(/Open this page/)
	await open.click()
	await expect(page).toHaveURL(new RegExp(`/pages/${ids.page}$`))
})
