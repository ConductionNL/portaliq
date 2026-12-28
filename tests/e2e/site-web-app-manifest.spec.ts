/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-portal-parity REQ-SRP-044: the site page links a web app manifest for
 * the portal named in its address, so an installed app opens on this site
 * with the same portal. The browser follows the page's own
 * `<link rel="manifest">`, as an install prompt does, and the manifest it
 * reads starts on `/apps/portaliq/site?portal=<portal>`.
 *
 * Runs on the seed of seed-cms.sh (portal open-tilburg). The controller's
 * fallbacks (no portal, no organisation name) are pinned by
 * PortalManifestControllerTest.
 */

import { expect, test } from '@playwright/test'
import { BASE } from './lib/traffic.ts'

const PORTAL = 'open-tilburg'

test.use({ storageState: { cookies: [], origins: [] } })

test('the manifest the site links starts the installed app on this portal', async ({
	page,
}) => {
	// @e2e site-portal-parity::the-manifest-names-the-site
	await page.goto(`${BASE}/index.php/apps/portaliq/site?portal=${PORTAL}`)
	await expect(page.getByTestId('site-page')).toBeVisible({ timeout: 20_000 })

	const link = page.locator('link[rel="manifest"]')
	await expect(link).toHaveCount(1)
	const href = await link.getAttribute('href')
	expect(href, 'the page links a manifest').toBeTruthy()
	expect(href).toContain(`portal=${PORTAL}`)

	const answer = await page.request.get(new URL(href!, page.url()).toString())
	expect(answer.status()).toBe(200)
	expect(answer.headers()['content-type']).toContain('application/manifest+json')
	const manifest = await answer.json()

	expect(manifest.start_url).toMatch(
		new RegExp(`/apps/portaliq/site\\?portal=${PORTAL}$`),
	)
	// The installed app stays inside the site.
	expect(manifest.start_url.startsWith(manifest.scope)).toBe(true)
	expect(String(manifest.name)).not.toBe('')
	expect(String(manifest.name)).not.toMatch(/Nextcloud/)
})
