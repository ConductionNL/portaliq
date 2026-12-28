/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms REQ-PTB-011: an unknown app or page under `/diensten/` shows
 * the site's not-found state. A visitor opens `/diensten/portaliq/onbekend`,
 * a page no contribution declares, on the zuiddrecht site, and reads the
 * not-found page marked `data-portaliq-status="404"`, with the address it
 * asked for on it. A known site route on the same portal is the control: it
 * does not draw that state. Nothing is stubbed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-unknown-contributed-page
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-contributed-page-must-be-reachable-at-its-own-route-req-ptb-011
 */

import { expect, test } from '@playwright/test'
import { SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const UNKNOWN = '/diensten/portaliq/onbekend'

test('a page no contribution declares shows the not-found state', async ({
	page,
}) => {
	// @e2e portaliq-cms::an-unknown-page-is-not-found
	// The control: the portal's home draws no not-found state.
	await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
	await expect(page.locator('main')).toBeVisible()
	await expect(page.locator('[data-portaliq-status="404"]')).toHaveCount(0)

	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(UNKNOWN)}`,
	)
	const notFound = page.locator('[data-portaliq-status="404"]')
	await expect(notFound).toBeVisible()
	await expect(notFound).toHaveAttribute('data-portaliq-path', UNKNOWN)
})
