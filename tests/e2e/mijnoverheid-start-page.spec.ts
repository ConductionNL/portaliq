/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * MijnOverheid (voorbeeld)'s public start page (example-site): a
 * visitor who is not signed in reads the portal's name, the button "Inloggen
 * met DigiD" with the note that no real DigiD is used, and the footer's
 * statement that the portal is an example.
 *
 * Nothing is routed: the mijnoverheid-voorbeeld example site is installed through the
 * admin API when the instance lacks it, and the page is the site's own drawing.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijnoverheid-start-page
 *
 * @e2e openspec/specs/example-site/spec.md#scenario-a-visitor-opens-the-start-page
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	serviceWorkers: 'block',
})

const PORTAL = 'mijnoverheid-voorbeeld'
const ADMIN = Buffer.from(
	`admin:${process.env.PORTALIQ_E2E_ADMIN_PASS || 'admin'}`,
).toString('base64')

/**
 * Install the example site when the instance does not carry it yet.
 *
 * @param request The request fixture.
 */
async function ensureSite(request: APIRequestContext): Promise<void> {
	const site = await request.get(
		`/apps/portaliq/api/content/site?portal=${PORTAL}`,
	)
	if (site.ok() && (await site.json()).slug === PORTAL) {
		return
	}
	const res = await request.post(
		`/apps/portaliq/api/example-sites/${PORTAL}/install`,
		{
			headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		},
	)
	expect(res.ok(), `example site ${PORTAL} must install`).toBeTruthy()
}

// @e2e openspec/specs/example-site/spec.md#scenario-a-visitor-opens-the-start-page
test('a visitor reads the portal name, the DigiD button with its demo note and the example statement', async ({
	page,
	request,
}) => {
	await ensureSite(request)
	await page.goto(`${SITE_PATH}?portal=${PORTAL}&lang=nl`)

	await expect(page.getByText('MijnOverheid (voorbeeld)').first()).toBeVisible()
	await expect(
		page.getByText('Inloggen met DigiD', { exact: true }).first(),
	).toBeVisible()
	await expect(
		page.getByText('Er wordt geen echte DigiD gebruikt.', { exact: false }),
	).toBeVisible()
	await expect(
		page
			.getByText('Het is geen website van de Rijksoverheid.', { exact: false })
			.last(),
	).toBeVisible()
})
