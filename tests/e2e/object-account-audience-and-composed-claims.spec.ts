/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for portal-identity-space REQ-PIS-OBJ-003 and REQ-PIS-OBJ-004:
 * an account a clerk creates for a register object takes the portal's
 * business audience unless the ask names one, and its claims can be composed
 * from the object (a `{path}` template, a list field with `where`).
 *
 * The objects live in a register and schema this spec creates through
 * OpenRegister's own API and removes again: the endpoint is generic over
 * registers, so the organisation rows need not be any app's.
 *
 * Requires the seeded instance tests/e2e/ci-seed.sh provisions. Run manually:
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test object-account-audience-and-composed-claims
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-an-account-for-a-register-object-takes-the-portals-business-audience-req-pis-obj-003
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OR_API = `${BASE}/index.php/apps/openregister/api`
const FOR_OBJECT = `${BASE}/index.php/apps/portaliq/api/accounts/for-object`
const OCS_USERS = `${BASE}/ocs/v2.php/cloud/users`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const REGISTER = `e2e-objacc-reg-${STAMP}`
const SCHEMA = `e2e-objacc-org-${STAMP}`
const BUSINESS_PORTAL = `e2e-objacc-business-${STAMP}`
const PLAIN_PORTAL = `e2e-objacc-plain-${STAMP}`

const CLAIM_FIELDS = {
	address:
		'{address.streetName} {address.houseNumber}, {address.postcode} {address.place}',
	activity: '{activityCodes.0.code} {activityCodes.0.description}',
	partners: { path: 'officers.*.name', where: { role: 'Vennoot' } },
}

const cleanup: string[] = []
const usersMade: string[] = []
let schemaId = ''
let registerId = ''
let groenwerk = ''
let bakkerij = ''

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
 * Post a row and return its id.
 *
 * @param admin the admin context
 * @param url where to post
 * @param data the row
 * @return the id
 */
async function create(
	admin: APIRequestContext,
	url: string,
	data: Record<string, unknown>,
): Promise<string> {
	const res = await admin.post(url, { data })
	expect(
		res.ok(),
		`creating at ${url}: ${res.status()} ${await res.text()}`,
	).toBeTruthy()
	const body = await res.json()
	const id = String(body.id ?? body['@self']?.id ?? '')
	expect(id).not.toBe('')
	return id
}

/**
 * The one portal account of this subject.
 *
 * @param admin the admin context
 * @param subjectRef the subject
 * @return the account
 */
async function accountOf(
	admin: APIRequestContext,
	subjectRef: string,
): Promise<Record<string, unknown>> {
	const res = await admin.get(`${OR_API}/objects/portaliq/portalAccount`, {
		params: { subjectRef, _limit: '20' },
	})
	expect(res.ok()).toBeTruthy()
	const body = await res.json()
	const rows = ((body.results ?? []) as Array<Record<string, unknown>>).filter(
		(row) => row.subjectRef === subjectRef,
	)
	expect(rows, `one account for ${subjectRef}`).toHaveLength(1)
	return rows[0]
}

/**
 * Create an account for an object and return the account row.
 *
 * @param admin the admin context
 * @param objectId the organisation row
 * @param portal the portal slug
 * @param extra more of the ask
 * @return the account
 */
async function provision(
	admin: APIRequestContext,
	objectId: string,
	portal: string,
	extra: Record<string, unknown> = {},
): Promise<Record<string, unknown>> {
	const email = `e2e-objacc-${usersMade.length}-${STAMP}@example.org`
	usersMade.push(email)
	const res = await admin.post(FOR_OBJECT, {
		data: {
			register: REGISTER,
			schema: SCHEMA,
			objectId,
			portal,
			email,
			...extra,
		},
	})
	expect(res.status(), await res.text()).toBe(200)
	return await accountOf(admin, email)
}

/**
 * The account's portaliq claims.
 *
 * @param account the account
 * @return the claims
 */
function claimsOf(account: Record<string, unknown>): Record<string, unknown> {
	return (
		((account.claims ?? {}) as Record<string, Record<string, unknown>>).portaliq
		?? {}
	)
}

test.describe("portal-identity-space: an object account's audience and composed claims", () => {
	test.describe.configure({ mode: 'serial' })

	test.beforeAll(async () => {
		const admin = await adminApi()
		try {
			schemaId = await create(admin, `${OR_API}/schemas`, {
				title: `E2E organisation ${STAMP}`,
				slug: SCHEMA,
				properties: {
					tradeName: { type: 'string' },
					address: { type: 'object' },
					activityCodes: { type: 'array', items: { type: 'object' } },
					officers: { type: 'array', items: { type: 'object' } },
				},
			})
			registerId = await create(admin, `${OR_API}/registers`, {
				title: `E2E objects ${STAMP}`,
				slug: REGISTER,
				schemas: [Number(schemaId)],
			})
			groenwerk = await create(
				admin,
				`${OR_API}/objects/${REGISTER}/${SCHEMA}`,
				{
					tradeName: 'Groenwerk Van Dijk & Zn. VOF',
					address: {
						streetName: 'Polderweg',
						houseNumber: '5',
						postcode: '8021 PD',
						place: 'Zwolle',
					},
					activityCodes: [{ code: '81301', description: 'Hoveniers' }],
					officers: [
						{ name: 'Gerrit van Dijk', role: 'Vennoot' },
						{ name: 'Mila van Dijk', role: 'Vennoot' },
						{ name: 'Joost Klerk', role: 'Procuratiehouder' },
					],
				},
			)
			bakkerij = await create(
				admin,
				`${OR_API}/objects/${REGISTER}/${SCHEMA}`,
				{
					tradeName: 'Bakkerij De Gouden Korst',
					address: {
						streetName: 'Kerkstraat',
						houseNumber: '12',
						postcode: '1234 AB',
						place: 'Lindenmark',
					},
					activityCodes: [
						{ code: '10711', description: 'Brood- en banketbakkerijen' },
					],
					officers: [{ name: 'Fenna de Bakker', role: 'Eigenaar' }],
				},
			)
			for (const [slug, registration] of [
				[BUSINESS_PORTAL, { businessAudience: 'business' }],
				[PLAIN_PORTAL, undefined],
			] as Array<[string, Record<string, string> | undefined]>) {
				const id = await create(admin, `${OR_API}/objects/portaliq/portal`, {
					slug,
					title: `Objectaccount ${slug}`,
					status: 'published',
					organisation: 'dev-org',
					authentication: registration
						? { modes: ['nextcloud'], registration }
						: { modes: ['nextcloud'] },
				})
				cleanup.push(`${OR_API}/objects/portaliq/portal/${id}`)
			}
		} finally {
			await admin.dispose()
		}
	})

	test.afterAll(async () => {
		const admin = await adminApi()
		try {
			for (const uid of usersMade) {
				const res = await admin.get(
					`${OR_API}/objects/portaliq/portalAccount`,
					{ params: { subjectRef: uid } },
				)
				const rows = res.ok()
					? (((await res.json()).results ?? []) as Array<
							Record<string, unknown>
						>)
					: []
				for (const row of rows.filter(
					(candidate) => candidate.subjectRef === uid,
				)) {
					await admin.delete(
						`${OR_API}/objects/portaliq/portalAccount/${String(row.id)}`,
					)
				}
				await admin.delete(`${OCS_USERS}/${encodeURIComponent(uid)}`)
			}
			for (const url of cleanup) {
				await admin.delete(url)
			}
			for (const id of [groenwerk, bakkerij].filter(Boolean)) {
				await admin.delete(`${OR_API}/objects/${REGISTER}/${SCHEMA}/${id}`)
			}
			if (registerId !== '') {
				await admin.delete(`${OR_API}/registers/${registerId}`)
			}
			if (schemaId !== '') {
				await admin.delete(`${OR_API}/schemas/${schemaId}`)
			}
		} finally {
			await admin.dispose()
		}
	})

	test('the portal names a business audience: the account takes it', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-the-portal-names-a-business-audience
		const admin = await adminApi()
		try {
			expect(
				(await provision(admin, groenwerk, BUSINESS_PORTAL)).audience,
			).toBe('business')
		} finally {
			await admin.dispose()
		}
	})

	test('the portal names none: the account is a supplier', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-the-portal-names-none
		const admin = await adminApi()
		try {
			expect((await provision(admin, groenwerk, PLAIN_PORTAL)).audience).toBe(
				'supplier',
			)
		} finally {
			await admin.dispose()
		}
	})

	test("the ask names an audience: it wins over the portal's", async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-the-ask-names-an-audience
		const admin = await adminApi()
		try {
			expect(
				(
					await provision(admin, groenwerk, BUSINESS_PORTAL, {
						audience: 'supplier',
					})
				).audience,
			).toBe('supplier')
		} finally {
			await admin.dispose()
		}
	})

	test("Groenwerk's card: address, activity and partners are composed from the object", async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-groenwerks-card
		const admin = await adminApi()
		try {
			const claims = claimsOf(
				await provision(admin, groenwerk, BUSINESS_PORTAL, {
					claimFields: CLAIM_FIELDS,
				}),
			)
			expect(claims.organisationName).toBe('Groenwerk Van Dijk & Zn. VOF')
			expect(claims.address).toBe('Polderweg 5, 8021 PD Zwolle')
			expect(claims.activity).toBe('81301 Hoveniers')
			expect(claims.partners, 'only the officers whose role is Vennoot').toBe(
				'Gerrit van Dijk, Mila van Dijk',
			)
		} finally {
			await admin.dispose()
		}
	})

	test('a sole trader has no partners: no partners claim', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-a-sole-trader-has-no-partners
		const admin = await adminApi()
		try {
			const claims = claimsOf(
				await provision(admin, bakkerij, BUSINESS_PORTAL, {
					claimFields: CLAIM_FIELDS,
				}),
			)
			expect(claims.address).toBe('Kerkstraat 12, 1234 AB Lindenmark')
			expect(claims).not.toHaveProperty('partners')
		} finally {
			await admin.dispose()
		}
	})
})
