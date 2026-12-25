/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms REQ-PTB-011, "A contributed page MUST be reachable at its own
 * route": an entry of the contributions block whose app declares a page for
 * it is a link to that page.
 *
 *   - An anonymous action whose contribution declares a page with a
 *     `richText` and an `action` block is a link; following it opens
 *     `/diensten/portaliq/{page}` and both blocks render. This uses the
 *     "Meldingen" contribution the register seed ships (lib/Settings/
 *     portaliq_register.json): page `meldingen` with a richText and the
 *     `publicIntake` action.
 *   - An entry whose contribution declares no page for it is plain text,
 *     never a link to a 404, even beside the seed's Meldingen contribution
 *     of the same app: this file adds an active landing-page `form` of its
 *     portal, which the app folds into the contributions as a submission
 *     action with no page (#4359 keys each contribution on its own, so its
 *     entry cannot borrow Meldingen's link).
 *
 * The portal whose home page places the contributions block is this file's
 * own, created through OpenRegister's object API as the Nextcloud admin and
 * deleted afterwards. The visitor reads anonymously. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-contributions-entry-links
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-contributed-page-must-be-reachable-at-its-own-route-req-ptb-011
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
const PORTAL = `e2e-diensten-${STAMP}`
/** The register seed's own contribution (lib/Settings/portaliq_register.json). */
const SEEDED = {
	action: 'publicIntake',
	label: 'Melding indienen',
	page: 'meldingen',
	heading: 'Meld een probleem',
}
/** This run's own page-less entry. */
const PAGELESS_LABEL = `Aanmelden voor de nieuwsbrief ${STAMP}`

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
	expect(
		res.ok(),
		`creating a ${schema} failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	const id = row['@self']?.id ?? row.id
	expect(id, `a created ${schema} must report an id`).toBeTruthy()
	created.push(`${schema}/${id}`)
}

test.beforeAll(async () => {
	const api = await adminApi()
	await seed(api, 'portal', {
		title: `Diensten ${STAMP}`,
		slug: PORTAL,
		status: 'published',
		domains: [],
		locales: ['nl'],
		authentication: { modes: ['public'] },
	})
	await seed(api, 'page', {
		title: `Welkom ${STAMP}`,
		route: '/',
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'diensten',
					widgetKey: 'contributions',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 4,
					props: { title: 'Van onze diensten' },
				},
			],
		},
	})
	// A landing-page form of this portal: the app folds its submission into
	// the contributions as an action, and no contribution declares a page
	// for it.
	await seed(api, 'form', {
		title: `Aanmelden ${STAMP}`,
		portal: PORTAL,
		sourceApp: 'portaliq',
		pageRoute: `/campagne/e2e-${STAMP}`,
		status: 'active',
		submitLabel: PAGELESS_LABEL,
		fields: [{ id: 'naam', type: 'text', label: 'Naam' }],
		destination: { register: 'portaliq', schema: 'exampleDocument' },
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

test.use({
	storageState: { cookies: [], origins: [] },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

test('an entry whose page is declared links to it, and the page renders both its blocks', async ({
	page,
}) => {
	// @e2e portaliq-cms::an-index-entry-opens-its-page
	await page.goto(`${SITE}?portal=${PORTAL}`)
	const block = page.getByTestId('site-contributions')
	await expect(block).toBeVisible()

	const entry = block.getByRole('link', { name: SEEDED.label })
	await expect(entry).toHaveAttribute(
		'href',
		new RegExp(`/diensten/portaliq/${SEEDED.page}`),
	)
	await entry.click()

	const contributed = page.getByTestId('contribution-page')
	await expect(contributed).toBeVisible()
	await expect(
		contributed.getByRole('heading', { name: SEEDED.heading }),
	).toBeVisible()
	await expect(
		contributed.getByTestId(`action-form-${SEEDED.action}`),
	).toBeVisible()
})

test('an entry whose contribution declares no page is text, not a link', async ({
	page,
}) => {
	// @e2e portaliq-cms::an-entry-without-a-page-stays-text
	await page.goto(`${SITE}?portal=${PORTAL}`)
	const block = page.getByTestId('site-contributions')
	await expect(block).toBeVisible()

	const plain = block
		.getByTestId('contribution-entry')
		.filter({ hasText: PAGELESS_LABEL })
	await expect(plain).toHaveCount(1)
	await expect(plain.locator('a')).toHaveCount(0)

	// The control: the seed's entry with a page beside it is still a link.
	await expect(block.getByRole('link', { name: SEEDED.label })).toHaveAttribute(
		'href',
		new RegExp(`/diensten/portaliq/${SEEDED.page}`),
	)
})
