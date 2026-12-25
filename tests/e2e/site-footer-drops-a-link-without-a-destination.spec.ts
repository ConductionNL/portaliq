/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms REQ-PTB-005: the content contract drops a social link that has
 * a label but no destination, so the footer never draws an icon that goes
 * nowhere. The portal below authors two social links, one complete and one
 * with a label only; the visitor's footer carries the complete one and
 * nothing for the other.
 *
 * The fixture is this file's own: one portal with a root page, created
 * through OpenRegister's object API as the Nextcloud admin and deleted
 * afterwards. The visitor reads anonymously. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-footer-drops
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-footer-must-be-a-block-whose-bands-are-styled-by-role-req-ptb-005
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const PORTAL = `e2e-voettekst-${STAMP}`
const COMPLETE = {
	label: 'Mastodon',
	href: `https://social.example.org/@gemeente-${STAMP}`,
}
const WITHOUT_HREF = { label: `Zonder adres ${STAMP}` }

/** What this run created, as `schema/id`, deleted afterwards in reverse. */
const created: string[] = []

/**
 * An admin API context, Basic auth with the OCS header so Nextcloud skips its
 * CSRF check. Seeding and cleanup only; the browser never holds it.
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
 */
async function seed(
	api: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await api.post(`${OBJECTS}/${schema}`, { data })
	expect(res.ok(), `creating a ${schema} failed: ${res.status()}`).toBe(true)
	const row = await res.json()
	const id = row['@self']?.id ?? row.id
	expect(id, `a created ${schema} must report an id`).toBeTruthy()
	created.push(`${schema}/${id}`)
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Voettekst ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl'],
		authentication: { modes: ['public'] },
		footer: {
			description: 'De gemeente voor iedereen.',
			socials: [COMPLETE, WITHOUT_HREF],
		},
	})
	await seed(api, 'page', {
		title: `Welkom ${STAMP}`,
		route: '/',
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: { type: 'markdown', markdown: 'Welkom op de site.' },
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

test('a social link without a destination is absent from the footer', async ({
	browser,
}) => {
	// @e2e portaliq-cms::a-link-without-a-destination-is-dropped
	const context = await browser.newContext({
		storageState: { cookies: [], origins: [] },
		serviceWorkers: 'block',
	})
	const page = await context.newPage()
	await page.goto(`${SITE}?portal=${PORTAL}`)
	await expect(page.getByTestId('site-footer-description')).toHaveText(
		'De gemeente voor iedereen.',
	)

	const socials = page.getByTestId('site-footer-socials')
	await expect(socials.getByRole('link')).toHaveCount(1)
	await expect(
		socials.getByRole('link', { name: COMPLETE.label }),
	).toHaveAttribute('href', COMPLETE.href)
	await expect(page.getByText(WITHOUT_HREF.label)).toHaveCount(0)

	await context.close()
})
