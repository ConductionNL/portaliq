/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Mijn Zuidwaard's public start page (example-site, REQ-EXS-MZ-001): a
 * visitor who is not signed in reads the portal's name, the sign-in card with
 * its demo note, and the footer's statement that the company is an example.
 *
 * Nothing is routed: the mijn-zuidwaard example site is installed through the
 * admin API when the instance lacks it, and the page is the site's own drawing.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-zuidwaard-start-page
 *
 * @e2e openspec/specs/example-site/spec.md#scenario-a-visitor-opens-the-customer-portal-start-page
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	serviceWorkers: 'block',
})

const PORTAL = 'mijn-zuidwaard'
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

// @e2e openspec/specs/example-site/spec.md#scenario-a-visitor-opens-the-customer-portal-start-page
test('a visitor reads the portal name, the demo sign-in card and the example statement', async ({
	page,
	request,
}) => {
	await ensureSite(request)
	await page.goto(`${SITE_PATH}?portal=${PORTAL}&lang=nl`)

	await expect(
		page.getByRole('heading', { level: 1, name: 'Mijn Zuidwaard' }),
	).toBeVisible()
	await expect(
		page.getByRole('link', { name: 'Inloggen', exact: true }).first(),
	).toBeVisible()
	await expect(
		page.getByText('Dit is een demo. Er wordt geen echte inloglink verstuurd.', {
			exact: false,
		}),
	).toBeVisible()
	await expect(
		page.getByText(
			'Zuidwaard Installatietechniek bestaat niet: het is de voorbeeldonderneming van de workspace-demo.',
			{ exact: false },
		),
	).toBeVisible()
})
