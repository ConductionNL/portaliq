/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * "Toegang tot zaken" on the site's signed-in area (site-portal-parity): the
 * page reads in Dutch for a Dutch resident, and asking for access to a
 * company's cases with a reason lists the request as waiting, on the page,
 * without a reload.
 *
 * Everything is real: a provisioned citizen account signed in through
 * dev-login, the access-request API behind the page.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-access-to-cases-page
 *
 * @spec openspec/specs/site-portal-parity/spec.md
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, PORTAL_API, seedSiteSession, siteAddress } from './portal-nav.ts'

const ADMIN = Buffer.from('admin:admin').toString('base64')
const STAFF_HEADERS = {
	Authorization: `Basic ${ADMIN}`,
	'OCS-APIRequest': 'true',
	requesttoken: 'x',
}

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

/**
 * A provisioned citizen, signed in through dev-login.
 *
 * @param request The request fixture.
 * @param stamp A unique stamp.
 * @return The bearer.
 */
async function signedInCitizen(
	request: APIRequestContext,
	stamp: number,
): Promise<string> {
	const provisioned = await request.post('/apps/portaliq/api/accounts/provision', {
		headers: STAFF_HEADERS,
		data: {
			audience: 'citizen',
			organisation: 'dev-org',
			identityType: 'digid',
			identityRef: `e2e-access-page-${stamp}`,
			displayName: 'Jan de Vries',
			email: `access-page-${stamp}@example.nl`,
		},
	})
	expect(provisioned.ok(), 'staff can provision a portal account').toBeTruthy()
	const { subjectRef } = await provisioned.json()
	return devLogin(request, subjectRef, 'citizen', 'dev-org')
}

test('Toegang tot zaken reads in Dutch and a new request is listed as waiting', async ({
	page,
	request,
}) => {
	// @e2e site-portal-parity::toegang-tot-zaken-in-dutch
	// @e2e site-portal-parity::a-new-request
	const stamp = Date.now()
	const token = await signedInCitizen(request, stamp)
	await seedSiteSession(page, token)

	await page.goto(siteAddress('/mijn/access'))
	const section = page.getByTestId('access-requests')
	await expect(
		section.getByRole('heading', { level: 1, name: 'Toegang tot zaken' }),
	).toBeVisible()
	await expect(
		section.getByText(
			'Wie zaken voor u mag regelen, en voor wie u zaken regelt.',
			{ exact: true },
		),
	).toBeVisible()
	await expect(
		section
			.getByTestId('access-digid-machtigen')
			.getByRole('heading', { name: 'Machtigen via DigiD Machtigen' }),
	).toBeVisible()
	// No English words from the shell on this Dutch page.
	await expect(section.getByText('Access to cases', { exact: true })).toHaveCount(
		0,
	)
	await expect(
		section.getByText('Mandates through DigiD Machtigen', { exact: true }),
	).toHaveCount(0)

	// A new request: a company and a reason.
	await expect(section.getByTestId('access-requests-empty')).toBeVisible()
	const party = `Bakkerij De Korenschoof ${String(stamp).slice(-5)}`
	await section.getByTestId('access-request-party').fill(party)
	await section
		.getByLabel('Waarom hebt u toegang nodig?')
		.fill('Ik doe de boekhouding van dit bedrijf.')
	await section.getByTestId('access-request-submit').click()

	const row = section.getByTestId('access-request-row').filter({ hasText: party })
	await expect(row).toHaveCount(1)
	await expect(row.getByTestId('access-request-state')).toHaveText(
		'Wacht op antwoord',
	)
	await expect(section.getByTestId('access-requests-empty')).toHaveCount(0)

	// The page tells what it shows: the request the server keeps, as pending.
	const mine = await request.get(`${PORTAL_API}/identity/access-requests`, {
		headers: { Authorization: `Bearer ${token}` },
	})
	expect(mine.ok()).toBeTruthy()
	const body = await mine.json()
	const rows = (
		Array.isArray(body) ? body : (body.results ?? body.requests ?? [])
	) as Array<{ onBehalfOf: string; state: string }>
	expect(rows.find((r) => r.onBehalfOf === party)?.state).toBe('pending')
})
