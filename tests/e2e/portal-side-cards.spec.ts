/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A portal's side cards read as drawn (portaliq-cms, REQ-PND-002): the
 * domain card names the portal's languages in words ("Nederlands", not "nl")
 * and the administrators card lists each person with their initials, name and
 * role.
 *
 * WHAT IS REAL. The portal is an OpenRegister object written as the portal
 * details form writes it; Pieter is a real Nextcloud user with Dutch as his
 * language, signed in through the login form; the cards are the manifest's
 * PortalSummaryCard widgets on the PortalDetail page. Nothing is stubbed.
 *
 * Pieter is put in the admin group so he can open the portal's page; the
 * scenario is about what the cards say, not about who may open them.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test portal-side-cards
 *
 * @spec openspec/specs/portaliq-cms/spec.md
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'

const OR_OBJECTS = '/index.php/apps/openregister/api/objects/portaliq'
const OCS_USERS = '/ocs/v2.php/cloud/users'
const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const ADMIN = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
const HEADERS = {
	Authorization: `Basic ${ADMIN}`,
	'OCS-APIRequest': 'true',
	Accept: 'application/json',
}

const STAMP = Date.now()
const PIETER = `pieter-${STAMP}`
const PIETER_PASSWORD = `Pnd-${STAMP}-pieter!`
const SLUG = `pnd-zuiddrecht-${STAMP}`

const state = { portal: '' }

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1000 },
})
test.describe.configure({ mode: 'serial' })

/**
 * One OCS provisioning call as the administrator, failing on a refusal.
 *
 * @param request the request fixture
 * @param method the HTTP method
 * @param path the path under the users endpoint
 * @param form the form fields
 */
async function ocs(
	request: APIRequestContext,
	method: 'post' | 'put',
	path: string,
	form: Record<string, string>,
): Promise<void> {
	const res = await request[method](`${OCS_USERS}${path}`, {
		headers: HEADERS,
		form,
	})
	expect(
		res.ok(),
		`${method} ${path}: ${res.status()} ${(await res.text()).slice(0, 200)}`,
	).toBeTruthy()
}

test.beforeAll(async ({ request }) => {
	await ocs(request, 'post', '', {
		userid: PIETER,
		password: PIETER_PASSWORD,
		displayName: 'Pieter Jansen',
	})
	await ocs(request, 'put', `/${PIETER}`, { key: 'language', value: 'nl' })
	await ocs(request, 'post', `/${PIETER}/groups`, { groupid: 'admin' })

	const res = await request.post(`${OR_OBJECTS}/portal`, {
		headers: HEADERS,
		data: {
			title: 'Gemeente Zuiddrecht',
			slug: SLUG,
			status: 'draft',
			locales: ['nl'],
			domains: [{ hostname: `${SLUG}.example.nl` }],
			editors: [
				{
					userId: PIETER,
					displayName: 'Pieter Jansen',
					role: 'chief-editor',
				},
			],
		},
	})
	expect(
		res.ok(),
		`seeding the portal: ${res.status()} ${(await res.text()).slice(0, 200)}`,
	).toBeTruthy()
	const body = await res.json()
	state.portal = String(body.id ?? body.uuid ?? body['@self']?.id)
})

test.afterAll(async ({ request }) => {
	if (state.portal) {
		await request.delete(`${OR_OBJECTS}/portal/${state.portal}`, {
			headers: HEADERS,
		})
	}
	await request.delete(`${OCS_USERS}/${PIETER}`, { headers: HEADERS })
})

test('Pieter opens Gemeente Zuiddrecht: Taal "Nederlands" and "PJ Pieter Jansen, Hoofdredacteur"', async ({
	page,
}) => {
	// @e2e portaliq-cms::the-side-cards-of-gemeente-zuiddrecht
	await page.goto('/index.php/login')
	await page.fill('#user', PIETER)
	await page.fill('#password', PIETER_PASSWORD)
	await page.click('button[type=submit]')
	await page.waitForURL((url) => !url.pathname.includes('/login'))

	await page.goto(`/index.php/apps/portaliq/portals/${state.portal}`)

	const domain = page.getByTestId('portal-summary-domain')
	await expect(domain).toBeVisible()
	const language = domain.locator('.portal-summary__terms dt', { hasText: 'Taal' })
	await expect(language).toHaveCount(1)
	await expect(language.locator('xpath=following-sibling::dd[1]')).toHaveText(
		'Nederlands',
	)
	await expect(domain.locator('dd', { hasText: /^\s*nl\s*$/ })).toHaveCount(0)

	const people = page.getByTestId('portal-summary-editors')
	const person = people.locator('.portal-summary__person')
	await expect(person).toHaveCount(1)
	await expect(person.locator('.portal-summary__initials')).toHaveText('PJ')
	await expect(person.locator('.portal-summary__name')).toHaveText('Pieter Jansen')
	await expect(person.locator('.portal-summary__muted')).toHaveText(
		'Hoofdredacteur',
	)
})
