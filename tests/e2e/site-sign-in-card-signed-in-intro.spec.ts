/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms, "The page wrote a text for a signed-in visitor": a sign-in
 * card (`nlSignIn`, `display: card`) with an authored `signedInIntro` shows
 * its `intro` to an anonymous visitor, and that other text instead of the
 * intro once the visitor is signed in.
 *
 * The page is this file's own route on the seeded portal (the one the dev
 * login signs a portal account into, ci-seed.sh), created through
 * OpenRegister's object API as the Nextcloud admin and deleted afterwards.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-sign-in-card-signed-in-intro
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-sign-in-card-does-not-invite-a-signed-in-visitor-to-sign-in
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { devLogin, seedSiteSession, SITE_PORTAL } from './portal-nav.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const INTRO = `Log in om uw zaken te zien ${STAMP}.`
const SIGNED_IN_INTRO = `U bent ingelogd en uw zaken staan klaar ${STAMP}.`
/** The intro of a card that wrote nothing for a signed-in visitor. */
const PUBLICATION_INTRO = 'Log in om deze publicatie in uw eigen dossier te bewaren.'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'citizen'
/** The seeded portal the dev login signs into; the page is this file's own route on it. */
const PORTAL = SITE_PORTAL
const ROUTE = `/e2e-aanmelden-${STAMP}`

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
	await seed(api, 'page', {
		title: `Inloggen ${STAMP}`,
		route: ROUTE,
		portal: PORTAL,
		status: 'published',
		locale: 'nl',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'inloggen',
					widgetKey: 'nlSignIn',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 6,
					gridHeight: 3,
					props: {
						display: 'card',
						heading: 'Mijn omgeving',
						intro: INTRO,
						signedInIntro: SIGNED_IN_INTRO,
					},
				},
				{
					id: 'bewaren',
					widgetKey: 'nlSignIn',
					slot: 'body',
					gridX: 6,
					gridY: 0,
					gridWidth: 6,
					gridHeight: 3,
					props: {
						display: 'card',
						heading: 'Mijn dossier',
						intro: PUBLICATION_INTRO,
					},
				},
			],
		},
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

test('a signed-out visitor reads the intro', async ({ page }) => {
	await page.goto(`${SITE}?portal=${PORTAL}&route=${encodeURIComponent(ROUTE)}`)
	const card = page.getByTestId('widget-inloggen')
	await expect(card.getByText(INTRO)).toBeVisible()
	await expect(card.getByText(SIGNED_IN_INTRO)).toHaveCount(0)
})

test('a signed-in visitor reads the text the page wrote for them instead of the intro', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::the-page-wrote-a-text-for-a-signed-in-visitor
	const token = await devLogin(
		request,
		`aanmelden-${STAMP}`,
		AUDIENCE,
		ORGANISATION,
	)
	await seedSiteSession(page, token)
	await page.goto(`${SITE}?portal=${PORTAL}&route=${encodeURIComponent(ROUTE)}`)
	await expect(
		page.getByTestId('site-header').getByTestId('site-signout'),
	).toBeVisible()

	const card = page.getByTestId('widget-inloggen')
	await expect(card.getByText(SIGNED_IN_INTRO)).toBeVisible()
	await expect(card.getByText(INTRO)).toHaveCount(0)
})

test('a signed-in visitor sees no intro on a card that wrote none for them, and its button leads to their own area', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::a-resident-opens-a-publication
	const route = `${SITE}?portal=${PORTAL}&route=${encodeURIComponent(ROUTE)}`

	// Signed out, the invitation stands on the card.
	await page.goto(route)
	const card = page.getByTestId('widget-bewaren')
	await expect(card.getByText(PUBLICATION_INTRO)).toBeVisible()

	const token = await devLogin(request, `bewaren-${STAMP}`, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(route)
	await expect(
		page.getByTestId('site-header').getByTestId('site-signout'),
	).toBeVisible()

	// No intro at all: the invitation to sign in is not repeated.
	await expect(card.getByTestId('nl-sign-in')).toBeVisible()
	await expect(card.getByText(PUBLICATION_INTRO)).toHaveCount(0)
	await expect(card.locator('.nl-signin-card__intro')).toHaveCount(0)

	// The one button goes to the visitor's own area, not to a way in.
	const button = card.getByRole('link', { name: /Mijn dossier/ })
	await expect(button).toHaveCount(1)
	await expect(button).toHaveAttribute('href', /(route=%2Fmijn|\/mijn)$/)
	await button.click()
	await expect(page).toHaveURL(/(route=%2Fmijn|\/mijn)$/)
	await expect(page.getByTestId('site-signin-title')).toHaveCount(0)
})
