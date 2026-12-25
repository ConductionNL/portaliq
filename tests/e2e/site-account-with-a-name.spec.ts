/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portaliq-cms: the header names the signed-in person, never their
 * reference. The twin of site-account-without-a-name.spec.ts: a portal
 * account that DOES carry a display name signs in through the dev login, and
 * the designed header's account pill shows that name with its initials,
 * while the pill's accessible name reads "Ingelogd als {name}, naar {own
 * area}". The subject reference shows nowhere.
 *
 * The portal is the seeded Zuiddrecht example site (ci-seed.sh), whose
 * header is the designed one with the pill and whose own area is called
 * "Mijn Zuiddrecht". The account is this file's own, created through
 * OpenRegister's object API as the Nextcloud admin and deleted afterwards.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-account-with-a-name
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-header-must-name-the-signed-in-person-never-their-reference
 */

import { expect, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

const BASE = resolveBaseURL()
const ACCOUNTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/portalAccount`
const PORTAL = process.env.PORTALIQ_E2E_NAMED_PORTAL || 'zuiddrecht'
const OWN_AREA = process.env.PORTALIQ_E2E_NAMED_OWN_AREA || 'Mijn Zuiddrecht'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'citizen'

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'
const ADMIN_HEADERS = {
	Authorization: `Basic ${Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')}`,
	'OCS-APIRequest': 'true',
}

const NAME = 'Fatima Hulstkamp'
const SUBJECT = `metnaam-${Date.now()}`

/** The account this run created, deleted afterwards. */
let accountId = ''

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

test.afterAll(async ({ request }) => {
	if (accountId !== '') {
		await request.delete(`${ACCOUNTS}/${accountId}`, { headers: ADMIN_HEADERS })
	}
})

test('an account with a name is shown by that name and its initials, never by its reference', async ({
	page,
	request,
}) => {
	// @e2e portaliq-cms::a-parent-with-a-name-on-her-account
	const created = await request.post(ACCOUNTS, {
		headers: ADMIN_HEADERS,
		data: {
			audience: AUDIENCE,
			subjectRef: SUBJECT,
			organisation: ORGANISATION,
			displayName: NAME,
			status: 'active',
		},
	})
	expect(created.ok(), `creating the account failed: ${created.status()}`).toBe(
		true,
	)
	const row = await created.json()
	accountId = String(row['@self']?.id ?? row.id ?? '')
	expect(accountId).toBeTruthy()

	const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(`${BASE}/index.php${SITE_PATH}?portal=${PORTAL}`)

	const pill = page.getByTestId('site-header').getByTestId('site-own-area')
	await expect(pill).toBeVisible()
	await expect(pill.getByTestId('site-auth-subject')).toHaveText(NAME)
	await expect(pill).toContainText('FH')
	await expect(pill).toHaveAttribute(
		'aria-label',
		`Ingelogd als ${NAME}, naar ${OWN_AREA}`,
	)
	await expect(page.getByTestId('site-auth-person-icon')).toHaveCount(0)
	await expect(page.getByText(SUBJECT)).toHaveCount(0)
})
