/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board conduction/PtTeam, "Inloggen via je organisatie": the team page of
 * mijn-conduction tells the client administrator which identity provider the
 * organisation signs in with, for which e-mail domain and since when, and its
 * "Ask for a change" link opens a new ticket. Without a provider it says the
 * organisation signs in with portal accounts. A member does not see the
 * sentence, and the reader answers her 403.
 *
 * What is real: the mijn-conduction example site, its team page and the block
 * drawn on it, and the reader itself for the member (a fresh dev-login subject
 * has no administrator account). What is routed: the reader's answer for the
 * administrator, because the test instance carries no client organisation
 * with a configured provider.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-conduction-team-sign-in
 *
 * @e2e openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#scenario-the-link-to-the-identity-provider-is-shown
 * @e2e openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#scenario-no-provider-configured-yet
 * @e2e openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#scenario-only-an-administrator-sees-the-block
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, PORTAL_API, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	serviceWorkers: 'block',
})

const PORTAL = 'mijn-conduction'
const ADMIN = Buffer.from(
	`admin:${process.env.PORTALIQ_E2E_ADMIN_PASS || 'admin'}`,
).toString('base64')

const ZUIDDRECHT = {
	configured: true,
	provider: 'Entra ID',
	domain: 'zuiddrecht.nl',
	since: '2024-05-02',
}

const NO_PROVIDER = { configured: false, provider: '', domain: '', since: '' }

/**
 * The example site must be installed: `occ portaliq:example-site:install mijn-conduction`.
 *
 * @param request The request fixture.
 */
async function ensureSite(request: APIRequestContext): Promise<void> {
	const site = await request.get(
		`/apps/portaliq/api/content/site?portal=${PORTAL}`,
		{ headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' } },
	)
	expect(
		site.ok() && (await site.json()).slug === PORTAL,
		`example site ${PORTAL} must be installed (occ portaliq:example-site:install ${PORTAL})`,
	).toBeTruthy()
}

/**
 * Sign a client in and open the team page, with the reader answering `link`
 * (routed) or, when `link` is null, the real reader.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param link The reader's answer to route, or null for the real one.
 * @return The bearer of the signed-in client.
 */
async function openTeam(
	page: Page,
	request: APIRequestContext,
	link: object | null,
): Promise<string> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-conduction-team-${Date.now()}`,
		'client',
		'conduction',
	)
	await seedSiteSession(page, token)
	if (link !== null) {
		await page.route('**/portal/api/team/sign-in', (route: Route) =>
			route.fulfill({ json: link }),
		)
	}
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&lang=nl&route=${encodeURIComponent('/team')}`,
	)
	return token
}

test.describe('the team page shows how the organisation signs in', () => {
	// @e2e openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#scenario-the-link-to-the-identity-provider-is-shown
	test('the administrator reads the provider, the domain and the date, and asks for a change through a ticket', async ({
		page,
		request,
	}) => {
		await openTeam(page, request, ZUIDDRECHT)
		const block = page.getByTestId('nl-own-sign-in')
		await expect(block.getByText('Inloggen via je organisatie')).toBeVisible()
		await expect(block.getByTestId('nl-own-sign-in-sentence')).toHaveText(
			'Je organisatie logt in via Entra ID van zuiddrecht.nl sinds 2 mei 2024.',
		)
		const change = block.getByTestId('nl-own-sign-in-change')
		await expect(change).toHaveText('Vraag een wijziging aan')
		await expect(change).toHaveAttribute('href', '/tickets/nieuw')
	})

	// @e2e openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#scenario-no-provider-configured-yet
	test('without a provider the block says portal accounts and still offers the ticket', async ({
		page,
		request,
	}) => {
		await openTeam(page, request, NO_PROVIDER)
		const block = page.getByTestId('nl-own-sign-in')
		await expect(block.getByTestId('nl-own-sign-in-sentence')).toHaveText(
			'Je organisatie logt in met portaalaccounts.',
		)
		await expect(block.getByTestId('nl-own-sign-in-change')).toHaveAttribute(
			'href',
			'/tickets/nieuw',
		)
	})

	// @e2e openspec/changes/client-organisation-users/specs/client-organisation-users/spec.md#scenario-only-an-administrator-sees-the-block
	test('a member does not see the link, and the reader answers her 403', async ({
		page,
		request,
	}) => {
		const token = await openTeam(page, request, null)
		const block = page.getByTestId('nl-own-sign-in')
		await expect(block.getByTestId('nl-own-sign-in-forbidden')).toBeVisible()
		await expect(block.getByTestId('nl-own-sign-in-sentence')).toHaveCount(0)
		await expect(block.getByTestId('nl-own-sign-in-change')).toHaveCount(0)

		const reader = await request.get(`${PORTAL_API}/team/sign-in`, {
			headers: {
				Authorization: `Bearer ${token}`,
				'X-Portaliq-Portal': PORTAL,
			},
		})
		expect(reader.status()).toBe(403)
	})
})
