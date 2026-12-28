/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for portal-identity-space: what `GET /portal/api/session` serves
 * of the signed-in person's own account.
 *   - REQ-PIS-GL-001: `organisationFacts`, the text and number claims of the
 *     first claim namespace with an `organisationName`, and nothing of another
 *     namespace.
 *   - The person's salutation: `salutation` and `salutations` per language,
 *     a value of digits only or a key that is no language code left out.
 *
 * Each test writes a `portalAccount` through OpenRegister's object API as the
 * admin (standing in for provisioning), signs in through the debug-gated
 * dev-login under that account's subject, reads the session with the bearer
 * and removes the account again.
 *
 * Requires the seeded instance tests/e2e/ci-seed.sh provisions (dev-login on).
 * Run manually:
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test session-organisation-facts-and-salutation
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-session-serves-the-companys-claims-req-pis-gl-001
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const ACCOUNTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq/portalAccount`
const PORTAL_API = `${BASE}/index.php/apps/portaliq/portal/api`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const ORGANISATION = 'dev-org'

/**
 * The admin's API context.
 *
 * @return the context
 */
async function adminApi(): Promise<APIRequestContext> {
	const basic = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
	return await request.newContext({
		baseURL: BASE,
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: `Basic ${basic}`,
			Accept: 'application/json',
		},
	})
}

/**
 * Write an active supplier account, sign in as its subject and read the
 * session; the account is removed again afterwards.
 *
 * @param subjectRef the account's subject
 * @param fields the account fields under test
 * @return the session answer
 */
async function sessionOf(
	subjectRef: string,
	fields: Record<string, unknown>,
): Promise<Record<string, unknown>> {
	const admin = await adminApi()
	const visitor = await request.newContext({ baseURL: BASE })
	let id = ''
	try {
		const made = await admin.post(ACCOUNTS, {
			data: {
				subjectRef,
				identityType: 'dev',
				identityRef: subjectRef,
				audience: 'supplier',
				organisation: ORGANISATION,
				status: 'active',
				...fields,
			},
		})
		expect(
			made.ok(),
			`writing the account: ${made.status()} ${await made.text()}`,
		).toBeTruthy()
		const body = await made.json()
		id = String(body.id ?? body['@self']?.id ?? '')

		const login = await visitor.post(`${PORTAL_API}/session/dev-login`, {
			data: { subjectRef, audience: 'supplier', organisation: ORGANISATION },
		})
		expect(
			login.ok(),
			'dev-login must be enabled (see tests/e2e/ci-seed.sh)',
		).toBeTruthy()
		const { token } = await login.json()

		const session = await visitor.get(`${PORTAL_API}/session`, {
			headers: { Authorization: `Bearer ${token}` },
		})
		expect(session.status()).toBe(200)
		const answer = await session.json()
		expect(answer.authenticated).toBe(true)
		expect(answer.subjectRef).toBe(subjectRef)
		return answer
	} finally {
		if (id !== '') {
			await admin.delete(`${ACCOUNTS}/${id}`)
		}
		await visitor.dispose()
		await admin.dispose()
	}
}

test.describe('portal-identity-space: what the session serves of the account', () => {
	test("a business account: organisationFacts are the company's claims and nothing of another namespace", async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-a-business-account
		const answer = await sessionOf(`e2e-facts-${STAMP}`, {
			claims: {
				portaliq: {
					organisationName: '  Bakkerij De Gouden Korst ',
					kvkNumber: '90012345',
					empty: '',
					'bad key': 'x',
				},
				other: { secret: 'x' },
			},
		})
		expect(answer.organisationFacts).toEqual({
			organisationName: 'Bakkerij De Gouden Korst',
			kvkNumber: '90012345',
		})
	})

	test('no company: organisationFacts is empty', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-no-company
		const answer = await sessionOf(`e2e-nofacts-${STAMP}`, {
			claims: { portaliq: { kvkNumber: '90012345' } },
		})
		const facts = answer.organisationFacts
		expect(
			Array.isArray(facts)
				? facts.length
				: Object.keys(facts as object).length,
		).toBe(0)
	})

	test("Esther's salutation: salutation and salutations per language", async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-esthers-salutation
		const answer = await sessionOf(`e2e-salutation-${STAMP}`, {
			salutation: ' mevrouw Van Dam ',
			salutations: { en: 'Ms Van Dam', de: '12345', 'not a language': 'x' },
		})
		expect(answer.salutation).toBe('mevrouw Van Dam')
		expect(answer.salutations).toEqual({ en: 'Ms Van Dam' })
	})

	test("an account without one: salutation '' and salutations {}", async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-an-account-without-one
		const answer = await sessionOf(`e2e-nosalutation-${STAMP}`, {})
		expect(answer.salutation).toBe('')
		const salutations = answer.salutations
		expect(
			Array.isArray(salutations)
				? salutations.length
				: Object.keys(salutations as object).length,
		).toBe(0)
	})
})
