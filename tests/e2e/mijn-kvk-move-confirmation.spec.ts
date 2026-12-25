/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * KVK movie, step 'Verhuizing doorgeven': a business signed in to Mijn KVK
 * sends its new address and gets the confirmation with its kenmerk at once;
 * the case exists in that same request, so Mijn zaken lists it and its page
 * shows the case, not an empty 'Uw zaak'.
 *
 * Needs the KVK setup: `occ dossiq:package:install bezwaar-beroep
 * handelsregister-inschrijving handelsregister-mutaties handelsregister-kwaliteit`,
 * `occ portaliq:example-site:install mijn-kvk`, `occ openregister:example-set:install kvk`.
 * The test makes its own Mijn KVK account for Kwakkel Advies B.V. through the
 * clerk's 'Create account' route, as admin. Skips when the site is not installed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-kvk-move-confirmation
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/specs/portal-intake-form/spec.md#requirement-the-case-is-created-in-the-request-and-the-citizen-gets-its-reference-at-once-req-pifo-005
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'

const ADMIN = process.env.NC_ADMIN_USER || 'admin'
const ADMIN_PASS = process.env.NC_ADMIN_PASS || 'admin'
const SITE = '/index.php/apps/portaliq/site?portal=mijn-kvk'
const KVK_NUMBER = '90918342'

const adminHeaders = {
	Authorization:
		'Basic ' + Buffer.from(`${ADMIN}:${ADMIN_PASS}`).toString('base64'),
	'OCS-APIRequest': 'true',
}

/**
 * Make a fresh Mijn KVK account for the company with this KVK number.
 *
 * @param request The API context.
 * @return The login name and password, or null when the set is not there.
 */
async function businessAccount(
	request: APIRequestContext,
): Promise<{ login: string; password: string } | null> {
	const list = await request.get(
		`/index.php/apps/openregister/api/objects/dossiq/kvkCompany?kvkNumber=${KVK_NUMBER}&_limit=5`,
		{ headers: adminHeaders },
	)
	if (!list.ok()) {
		return null
	}
	const body = await list.json()
	const company = (body.results || []).find(
		(row: Record<string, unknown>) => String(row.kvkNumber) === KVK_NUMBER,
	)
	if (!company) {
		return null
	}
	const created = await request.post(
		'/index.php/apps/portaliq/api/accounts/for-object',
		{
			headers: { ...adminHeaders, 'Content-Type': 'application/json' },
			data: {
				register: 'dossiq',
				schema: 'kvkCompany',
				objectId: company.id ?? company['@self']?.id,
				email: `e2e-move-${Date.now()}@example.test`,
				displayName: 'Petra Kwakkel',
				audience: 'business',
				claimFields: { kvkNumber: 'kvkNumber', legalForm: 'legalForm' },
			},
		},
	)
	expect(created.ok(), await created.text()).toBe(true)
	const account = await created.json()
	return { login: account.loginName, password: account.initialPassword }
}

test('a business sends its move and sees its kenmerk at once, then finds the case in Mijn zaken', async ({
	page,
	request,
}) => {
	const start = await request.get(SITE)
	test.skip(
		!(await start.text()).includes('Mijn KVK'),
		'The mijn-kvk example site is not installed.',
	)
	const account = await businessAccount(request)
	test.skip(account === null, 'The kvk example set is not installed.')

	const pageErrors: string[] = []
	page.on('pageerror', (error) => pageErrors.push(error.message))

	await page.goto('/index.php/login')
	await page.fill('#user', account!.login)
	await page.fill('#password', account!.password)
	await page.locator('button[type=submit]').click()
	await page.waitForURL(/apps\//)
	await page.goto(
		`/index.php/apps/portaliq/portal/api/session/nextcloud?portal=mijn-kvk&returnTo=${encodeURIComponent(SITE)}`,
	)
	await expect(page.getByText('Kwakkel Advies B.V.').first()).toBeVisible()

	await page.goto(`${SITE}&route=${encodeURIComponent('/verhuizing-doorgeven')}`)
	await page.getByLabel('Postcode').fill('3812 PL')
	await page.getByLabel('Huisnummer').fill('14')
	await page.getByLabel('Straat').fill('Stationsplein')
	await page.getByLabel('Plaats').fill('Amersfoort')
	await page.getByLabel('Dag').fill('15')
	await page.getByLabel('Maand').fill('12')
	await page.getByLabel('Jaar').fill('2026')
	await page.getByTestId('intake-form-next').click()
	await expect(page.getByText('Stationsplein')).toBeVisible()

	const answered = page.waitForResponse((response) =>
		response.url().includes('/portal/api/intake/submit'),
	)
	await page.getByTestId('intake-form-submit').click()
	const submit = await answered
	expect(submit.status()).toBe(200)
	const sent = await submit.json()
	expect(sent.reference).toBeTruthy()
	expect(sent.id).toBeTruthy()

	// The confirmation replaces the review step, with the kenmerk the server gave.
	await expect(page.getByTestId('intake-form-done')).toBeVisible()
	await expect(page.getByTestId('intake-form-reference')).toHaveText(
		sent.reference,
	)
	await expect(page.getByTestId('intake-form-submit')).toHaveCount(0)

	// The case exists now, not after a cron run: Mijn zaken lists it and its page shows it.
	await page.goto(`${SITE}&route=${encodeURIComponent('/mijn/cases')}`)
	await expect(page.getByText(`Zaak ${sent.reference}`)).toBeVisible()
	await page.goto(
		`${SITE}&route=${encodeURIComponent(`/mijn/dossiq/mijnZaken/${sent.id}`)}`,
	)
	await expect(page.getByText(`Uw zaak · ${sent.reference}`)).toBeVisible()
	await expect(page.getByText('Ontvangen').first()).toBeVisible()
	expect(pageErrors).toEqual([])
})
