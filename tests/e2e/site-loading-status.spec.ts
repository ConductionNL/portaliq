/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-portal-parity REQ-SRP-012: while the site waits for a slow content
 * answer, a polite `role="status"` region says "Loading…" in the site's
 * language, and it goes away once the page is there.
 *
 * Runs on the seed of seed-cms.sh (portal open-tilburg, Dutch). The content
 * answers are held back in the browser; nothing on the server changes. The
 * source rule that every loading indicator is such a region is
 * tests/portal-live-regions.spec.mjs.
 */

import type { Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { APP, ENABLED } from './lib/traffic.ts'

test.use({ storageState: { cookies: [], origins: [] }, locale: 'nl-NL' })

test('a slow content answer is announced as Laden… until the page arrives', async ({
	page,
}) => {
	// @e2e site-portal-parity::loading-a-page
	let release: () => void = () => {}
	const held = new Promise<void>((resolve) => {
		release = resolve
	})
	await page.route('**/apps/portaliq/api/content/**', async (route: Route) => {
		await held
		await route.continue()
	})

	await page.goto(`${APP}/site?portal=${ENABLED}`, {
		waitUntil: 'domcontentloaded',
	})

	const status = page.getByTestId('site-loading')
	await expect(status).toBeVisible({ timeout: 20_000 })
	await expect(status).toHaveAttribute('role', 'status')
	await expect(page.getByRole('status').filter({ hasText: 'Laden…' })).toHaveCount(
		1,
	)
	await expect(status).not.toHaveText('Loading…')

	release()
	await expect(page.getByTestId('site-page')).toBeVisible({ timeout: 20_000 })
	await expect(status).toHaveCount(0)
})
