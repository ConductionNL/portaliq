/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms: the header names the signed-in person, never their
 * reference. A portal account without a display name signs in through the
 * dev login: the session answers an empty `displayName`, and the header
 * reads "Ingelogd" with the way to the own area and "Uitloggen", and shows
 * the subject reference nowhere.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-account-without-a-name
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import { expect, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import {
	devLogin,
	PORTAL_API,
	seedSiteSession,
	SITE_PATH,
	SITE_PORTAL,
} from './portal-nav.ts'

const BASE = resolveBaseURL()
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'citizen'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

test('an account without a name is shown as Ingelogd, never by its reference', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::an-account-without-a-name
	const subject = `zondernaam-${Date.now()}`
	const token = await devLogin(request, subject, AUDIENCE, ORGANISATION)

	// The session endpoint knows no name for this account.
	const session = await request.get(`${BASE}/index.php${PORTAL_API}/session`, {
		headers: { Authorization: `Bearer ${token}` },
	})
	expect(session.ok(), await session.text()).toBe(true)
	const body = await session.json()
	expect(body.displayName ?? '').toBe('')

	await seedSiteSession(page, token)
	await page.goto(`${BASE}/index.php${SITE_PATH}?portal=${SITE_PORTAL}`)

	const header = page.getByTestId('site-header')
	await expect(header.getByTestId('site-auth-subject')).toHaveText('Ingelogd')
	await expect(header.getByTestId('site-own-area')).toBeVisible()
	await expect(header.getByTestId('site-signout')).toHaveText('Uitloggen')
	await expect(header).not.toContainText(subject)
	await expect(page.getByText(subject)).toHaveCount(0)
})
