/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq#5772, REQ-COU-007: an operator administrator sets how each client
 * organisation signs in (its identity provider, e-mail domain and since when)
 * on the portal's Settings tab, removes it again, and a staff member who is
 * not an operator administrator is refused with the link unchanged.
 *
 * What is real: the mijn-conduction example site and its operator
 * organisation, the "Client sign-in links" section on the portal's page
 * (`PortalClientSignin`) and the routes behind it
 * (`/api/portals/{slug}/client-signin`). The client organisation key is this
 * run's own, so a run never changes a link another test reads.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test client-sign-in-link-settings
 *
 * Needs `occ portaliq:example-site:install mijn-conduction` and the admin's
 * password in PORTALIQ_E2E_ADMIN_PASS (default admin).
 *
 * @e2e openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#scenario-the-operator-sets-a-clients-sign-in-link
 * @e2e openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#scenario-the-operator-removes-a-link
 * @e2e openspec/changes/client-sign-in-link-settings/specs/client-organisation-users/spec.md#scenario-only-an-operator-administrator-may-change-it
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { openDetailTab } from './detail-tab.ts'

const PORTAL = 'mijn-conduction'
const ADMIN_PASS = process.env.PORTALIQ_E2E_ADMIN_PASS || 'admin'
const ADMIN = {
	Authorization: `Basic ${Buffer.from(`admin:${ADMIN_PASS}`).toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const STAMP = Date.now()
/** This run's own client organisation. */
const CLIENT = `zuiddrecht-${STAMP}`
/** A staff member who administers no portal. */
const STAFF = `cou7-staff-${STAMP}`
const STAFF_PASS = `Cou7-${STAMP}-pass!`
const STAFF_AUTH = {
	Authorization: `Basic ${Buffer.from(`${STAFF}:${STAFF_PASS}`).toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const ROUTE = `/index.php/apps/portaliq/api/portals/${PORTAL}/client-signin`

/**
 * The links the server holds for this run's client.
 *
 * @param request The request fixture.
 * @return The links of CLIENT.
 */
async function linksOfClient(
	request: APIRequestContext,
): Promise<Array<Record<string, string>>> {
	const response = await request.get(ROUTE, { headers: ADMIN })
	expect(response.status(), 'the operator reads the links').toBe(200)
	const body = await response.json()
	return (body.links || []).filter(
		(link: Record<string, string>) => link.clientOrganisation === CLIENT,
	)
}

/**
 * Sign in as admin and open the Settings tab of mijn-conduction's portal page.
 *
 * @param page The page.
 */
async function openPortalSettings(page: Page): Promise<void> {
	await page.goto('/login')
	await page.fill('#user', 'admin')
	await page.fill('#password', ADMIN_PASS)
	await page.click('button[type=submit]')
	await page.goto('/apps/portaliq/portals')
	const row = page.locator('tbody tr', { hasText: PORTAL }).first()
	await expect(row).toBeVisible({ timeout: 60_000 })
	await row.click()
	await expect(page).toHaveURL(/\/portals\/[^/]+/)
	await openDetailTab(page, /Settings|Instellingen/)
	await expect(page.getByTestId('portal-client-signin')).toBeVisible({
		timeout: 60_000,
	})
}

test.describe('client-sign-in-link-settings', () => {
	test.setTimeout(180_000)

	test.beforeAll(async ({ request }) => {
		const site = await request.get(
			`/index.php/apps/portaliq/api/content/site?portal=${PORTAL}`,
			{ headers: ADMIN },
		)
		expect(
			site.ok() && (await site.json()).slug === PORTAL,
			'run occ portaliq:example-site:install mijn-conduction first',
		).toBe(true)
		const created = await request.post('/ocs/v2.php/cloud/users?format=json', {
			headers: ADMIN,
			form: { userid: STAFF, password: STAFF_PASS },
		})
		expect(created.ok(), 'the staff member is created').toBe(true)
	})

	test.afterAll(async ({ request }) => {
		await request.put(ROUTE, {
			headers: ADMIN,
			data: { clientOrganisation: CLIENT, provider: '' },
		})
		await request.delete(`/ocs/v2.php/cloud/users/${STAFF}?format=json`, {
			headers: ADMIN,
		})
	})

	test('the operator sets a client sign-in link on the Settings tab, and removes it', async ({
		page,
		request,
	}) => {
		await openPortalSettings(page)
		const screen = page.getByTestId('portal-client-signin')
		await screen
			.getByTestId('portal-client-signin-client')
			.locator('input')
			.fill(CLIENT)
		await screen
			.getByTestId('portal-client-signin-provider')
			.locator('input')
			.fill('Entra ID')
		await screen
			.getByTestId('portal-client-signin-domain')
			.locator('input')
			.fill('zuiddrecht.nl')
		await screen
			.getByTestId('portal-client-signin-since')
			.locator('input')
			.fill('2024-05-02')
		await screen.getByTestId('portal-client-signin-save').click()

		const row = screen
			.getByTestId('portal-client-signin-row')
			.filter({ hasText: CLIENT })
		await expect(row).toContainText('Entra ID')
		await expect(row).toContainText('zuiddrecht.nl')
		expect(await linksOfClient(request)).toEqual([
			{
				clientOrganisation: CLIENT,
				provider: 'Entra ID',
				domain: 'zuiddrecht.nl',
				since: '2024-05-02',
			},
		])

		await row.getByTestId('portal-client-signin-remove').click()
		await expect(row).toHaveCount(0)
		expect(
			await linksOfClient(request),
			'the team page reads portal accounts again',
		).toEqual([])
	})

	test('a staff member who is not an operator administrator is refused and the link stays', async ({
		request,
	}) => {
		const set = await request.put(ROUTE, {
			headers: ADMIN,
			data: {
				clientOrganisation: CLIENT,
				provider: 'Entra ID',
				domain: 'zuiddrecht.nl',
				since: '2024-05-02',
			},
		})
		expect(set.status()).toBe(200)

		const refused = await request.put(ROUTE, {
			headers: STAFF_AUTH,
			data: { clientOrganisation: CLIENT, provider: '' },
		})
		expect(refused.status(), 'the save is refused').toBe(404)
		expect(
			(await request.get(ROUTE, { headers: STAFF_AUTH })).status(),
			'the links are not even read',
		).toBe(404)
		expect(await linksOfClient(request), 'the link is unchanged').toEqual([
			{
				clientOrganisation: CLIENT,
				provider: 'Entra ID',
				domain: 'zuiddrecht.nl',
				since: '2024-05-02',
			},
		])
	})
})
