/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * identity-display-scheme: the display scheme a resident chooses is stored on
 * their own portal account, so a second session (another device) reads the
 * same choice. Driven over the bearer routes the site calls
 * (src/site/displayScheme.js); applying the scheme to the page is pinned by
 * tests/display-scheme.spec.mjs.
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'

const API_BASE = '/apps/portaliq/portal/api'

const ADMIN = Buffer.from('admin:admin').toString('base64')

const STAFF_HEADERS = {
	Authorization: `Basic ${ADMIN}`,
	'OCS-APIRequest': 'true',
	requesttoken: 'x',
}

/**
 * A provisioned resident, returning their subject reference.
 *
 * @param request The request fixture.
 * @return The subject reference.
 */
async function resident(request: APIRequestContext): Promise<string> {
	const provisioned = await request.post('/apps/portaliq/api/accounts/provision', {
		headers: STAFF_HEADERS,
		data: {
			audience: 'client',
			organisation: 'dev-org',
			identityType: 'digid',
			identityRef: `pairwise-${Date.now()}-${Math.random()}`,
			email: '',
			verifiedEmail: false,
			displayName: 'Ans de Vries',
		},
	})
	expect(provisioned.ok()).toBeTruthy()
	return (await provisioned.json()).subjectRef
}

/**
 * Sign the resident in once more, as from a new device, returning the bearer.
 *
 * @param request The request fixture.
 * @param subjectRef The resident.
 * @return The bearer of this session.
 */
async function signIn(
	request: APIRequestContext,
	subjectRef: string,
): Promise<string> {
	const login = await request.post(`${API_BASE}/session/dev-login`, {
		data: { subjectRef, audience: 'client', organisation: 'dev-org' },
	})
	expect(
		login.ok(),
		'dev-login must be enabled (see tests/e2e/ci-seed.sh)',
	).toBeTruthy()
	return (await login.json()).token
}

test.describe('identity-display-scheme', () => {
	test('without a bearer no scheme is read or written', async ({ request }) => {
		expect(
			(await request.get(`${API_BASE}/identity/display-scheme`)).status(),
		).toBe(401)
		expect(
			(
				await request.put(`${API_BASE}/identity/display-scheme`, {
					data: { displayScheme: 'dark' },
				})
			).status(),
		).toBe(401)
	})

	// @e2e portal-profile::the-choice-holds-everywhere
	test('a resident who chose dark reads dark from another session', async ({
		request,
	}) => {
		const subjectRef = await resident(request)
		const first = await signIn(request, subjectRef)

		const before = await request.get(`${API_BASE}/identity/display-scheme`, {
			headers: { Authorization: `Bearer ${first}` },
		})
		expect(before.ok()).toBeTruthy()
		expect((await before.json()).displayScheme).toBe('device')

		const chosen = await request.put(`${API_BASE}/identity/display-scheme`, {
			headers: { Authorization: `Bearer ${first}` },
			data: { displayScheme: 'dark' },
		})
		expect(chosen.ok()).toBeTruthy()
		expect((await chosen.json()).displayScheme).toBe('dark')

		const second = await signIn(request, subjectRef)
		const elsewhere = await request.get(`${API_BASE}/identity/display-scheme`, {
			headers: { Authorization: `Bearer ${second}` },
		})
		expect(elsewhere.ok()).toBeTruthy()
		expect((await elsewhere.json()).displayScheme).toBe('dark')
	})

	test('an unknown scheme is refused and the choice stays', async ({
		request,
	}) => {
		const subjectRef = await resident(request)
		const token = await signIn(request, subjectRef)
		const headers = { Authorization: `Bearer ${token}` }

		await request.put(`${API_BASE}/identity/display-scheme`, {
			headers,
			data: { displayScheme: 'light' },
		})
		const refused = await request.put(`${API_BASE}/identity/display-scheme`, {
			headers,
			data: { displayScheme: 'sepia' },
		})
		expect(refused.status()).toBe(400)

		const after = await request.get(`${API_BASE}/identity/display-scheme`, {
			headers,
		})
		expect((await after.json()).displayScheme).toBe('light')
	})
})
