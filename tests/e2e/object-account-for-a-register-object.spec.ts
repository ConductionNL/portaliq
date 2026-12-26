/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for portal-identity-space REQ-PIS-OBJ-001 and REQ-PIS-OBJ-002:
 * a clerk with `portal.provision` creates a portal account for a register
 * object through `POST /api/accounts/for-object`, and
 * `GET /api/accounts/for-object` tells an app whether to draw its button.
 *
 * Request-level on purpose: the button lives in the owning app (for example
 * an organisation page); what portaliq promises is the endpoint's answer and
 * what it writes. The object is a portaliq `portal` row the admin can read,
 * because the endpoint is generic over registers (it SHALL NOT be named after
 * any one register) and that row exists on every instance this suite runs on.
 *
 * Requires the seeded instance tests/e2e/ci-seed.sh provisions (the admin and
 * the non-admin `e2e-reader`). Run manually:
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test object-account-for-a-register-object
 *
 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const BASE = resolveBaseURL()
const OR_OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`
const FOR_OBJECT = `${BASE}/index.php/apps/portaliq/api/accounts/for-object`
const OCS_USERS = `${BASE}/ocs/v2.php/cloud/users`
const APP_CONFIG = `${BASE}/ocs/v2.php/apps/provisioning_api/api/v1/config/apps/portaliq/object_account_portal`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'
const READER_USER = process.env.PORTALIQ_E2E_USER ?? 'e2e-reader'
const READER_PASS = process.env.PORTALIQ_E2E_PASS ?? 'e2e-reader-pw-2026'

const STAMP = Date.now()
const NC_PORTAL = `e2e-objacc-nc-${STAMP}`
const DIGID_PORTAL = `e2e-objacc-digid-${STAMP}`
const OBJECT_TITLE = `Bakkerij De Gouden Korst ${STAMP}`

const portalIds: string[] = []
const usersMade: string[] = []
let objectId = ''

/**
 * An API context signed in with basic auth.
 *
 * @param user the login
 * @param pass the password
 * @return the context
 */
async function api(user: string, pass: string): Promise<APIRequestContext> {
	const basic = Buffer.from(`${user}:${pass}`).toString('base64')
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
 * Create a published portal offering the given sign-in modes.
 *
 * @param admin the admin context
 * @param slug the portal's slug
 * @param modes the modes it offers
 * @return the portal's id
 */
async function createPortal(
	admin: APIRequestContext,
	slug: string,
	modes: string[],
): Promise<string> {
	const created = await admin.post(`${OR_OBJECTS}/portal`, {
		data: {
			slug,
			title: slug === NC_PORTAL ? OBJECT_TITLE : `Objectaccount ${slug}`,
			status: 'published',
			organisation: 'dev-org',
			locales: ['nl', 'en'],
			authentication: { modes },
		},
	})
	expect(
		created.ok(),
		`creating portal ${slug}: ${created.status()} ${await created.text()}`,
	).toBeTruthy()
	const body = await created.json()
	const id = String(body.id ?? body.uuid ?? body['@self']?.id ?? '')
	expect(id, `portal ${slug} has an id`).not.toBe('')
	portalIds.push(id)
	return id
}

/**
 * Whether a Nextcloud user exists, read through the provisioning API.
 *
 * @param admin the admin context
 * @param uid the user id
 * @return true when it exists
 */
async function userExists(admin: APIRequestContext, uid: string): Promise<boolean> {
	const res = await admin.get(
		`${OCS_USERS}/${encodeURIComponent(uid)}?format=json`,
	)
	return res.status() === 200
}

/**
 * The portal accounts whose subject is this address.
 *
 * @param admin the admin context
 * @param subjectRef the subject
 * @return the account rows
 */
async function accountsOf(
	admin: APIRequestContext,
	subjectRef: string,
): Promise<Array<Record<string, unknown>>> {
	const res = await admin.get(`${OR_OBJECTS}/portalAccount`, {
		params: { subjectRef, _limit: '20' },
	})
	expect(res.ok(), `reading portalAccount: ${res.status()}`).toBeTruthy()
	const body = await res.json()
	const rows = (body.results ?? body.objects ?? []) as Array<
		Record<string, unknown>
	>
	return rows.filter((row) => String(row.subjectRef ?? '') === subjectRef)
}

/**
 * Set or clear the deployment's object-account portal.
 *
 * @param admin the admin context
 * @param value the slug, or '' to clear it
 */
async function setConfiguredPortal(
	admin: APIRequestContext,
	value: string,
): Promise<void> {
	const res =
		value === ''
			? await admin.delete(APP_CONFIG)
			: await admin.post(APP_CONFIG, { form: { value } })
	expect(res.ok(), `setting object_account_portal: ${res.status()}`).toBeTruthy()
}

test.describe("portal-identity-space: an account for a register object, and the clerk's button", () => {
	test.describe.configure({ mode: 'serial' })

	test.beforeAll(async () => {
		const admin = await api(ADMIN_USER, ADMIN_PASS)
		try {
			objectId = await createPortal(admin, NC_PORTAL, ['nextcloud'])
			await createPortal(admin, DIGID_PORTAL, ['digid'])
		} finally {
			await admin.dispose()
		}
	})

	test.afterAll(async () => {
		const admin = await api(ADMIN_USER, ADMIN_PASS)
		try {
			await setConfiguredPortal(admin, '')
			for (const uid of usersMade) {
				for (const row of await accountsOf(admin, uid)) {
					const id = String(row.id ?? row['@self']?.id ?? '')
					if (id !== '') {
						await admin.delete(`${OR_OBJECTS}/portalAccount/${id}`)
					}
				}
				await admin.delete(`${OCS_USERS}/${encodeURIComponent(uid)}`)
			}
			for (const id of portalIds) {
				await admin.delete(`${OR_OBJECTS}/portal/${id}`)
			}
		} finally {
			await admin.dispose()
		}
	})

	/**
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	test('without the right: 403 forbidden and nothing is read or written', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-without-the-right
		const reader = await api(READER_USER, READER_PASS)
		const admin = await api(ADMIN_USER, ADMIN_PASS)
		const email = `e2e-noright-${STAMP}@example.org`
		try {
			const res = await reader.post(FOR_OBJECT, {
				data: {
					register: 'portaliq',
					schema: 'portal',
					objectId,
					portal: NC_PORTAL,
					email,
				},
			})
			expect(res.status()).toBe(403)
			expect((await res.json()).error).toBe('forbidden')
			expect(await userExists(admin, email), 'no user is written').toBe(false)
			expect(
				await accountsOf(admin, email),
				'no account is written',
			).toHaveLength(0)
		} finally {
			await reader.dispose()
			await admin.dispose()
		}
	})

	/**
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	test('an object the clerk cannot read: 404 unknown_object and no user or account', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-an-object-the-clerk-cannot-read
		const admin = await api(ADMIN_USER, ADMIN_PASS)
		const email = `e2e-noobject-${STAMP}@example.org`
		try {
			const res = await admin.post(FOR_OBJECT, {
				data: {
					register: 'portaliq',
					schema: 'portal',
					objectId: '00000000-0000-4000-8000-000000000000',
					portal: NC_PORTAL,
					email,
				},
			})
			expect(res.status()).toBe(404)
			expect((await res.json()).error).toBe('unknown_object')
			expect(await userExists(admin, email), 'no user is written').toBe(false)
			expect(
				await accountsOf(admin, email),
				'no account is written',
			).toHaveLength(0)
		} finally {
			await admin.dispose()
		}
	})

	/**
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	test('the provisioner refuses: 409 mode_not_offered and the user this call created is deleted', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-the-provisioner-refuses
		const admin = await api(ADMIN_USER, ADMIN_PASS)
		const email = `e2e-nomode-${STAMP}@example.org`
		usersMade.push(email)
		try {
			const res = await admin.post(FOR_OBJECT, {
				data: {
					register: 'portaliq',
					schema: 'portal',
					objectId,
					portal: DIGID_PORTAL,
					email,
				},
			})
			expect(res.status()).toBe(409)
			expect((await res.json()).error).toBe('mode_not_offered')
			expect(
				await userExists(admin, email),
				'the user this call created is deleted',
			).toBe(false)
			expect(await accountsOf(admin, email)).toHaveLength(0)
		} finally {
			await admin.dispose()
		}
	})

	/**
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	test('a new business account: user, active account, claims and the initial password', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-a-new-business-account
		const admin = await api(ADMIN_USER, ADMIN_PASS)
		const email = `Fenna-${STAMP}@Example.org`
		const uid = email.toLowerCase()
		usersMade.push(uid)
		try {
			const res = await admin.post(FOR_OBJECT, {
				data: {
					register: 'portaliq',
					schema: 'portal',
					objectId,
					portal: NC_PORTAL,
					email,
					claimFields: { portalSlug: 'slug' },
				},
			})
			expect(res.status(), await res.text()).toBe(200)
			const answer = await res.json()
			expect(answer.loginName).toBe(uid)
			expect(String(answer.initialPassword)).not.toBe('')
			expect(answer.organisationName).toBe(OBJECT_TITLE)

			const user = await admin.get(
				`${OCS_USERS}/${encodeURIComponent(uid)}?format=json`,
			)
			expect(
				user.status(),
				'a Nextcloud user with the lower-cased address as id',
			).toBe(200)
			expect((await user.json()).ocs.data.email).toBe(uid)

			const accounts = await accountsOf(admin, uid)
			expect(accounts).toHaveLength(1)
			expect(accounts[0].status).toBe('active')
			const claims =
				(
					(accounts[0].claims ?? {}) as Record<
						string,
						Record<string, unknown>
					>
				).portaliq ?? {}
			expect(claims.organisationName).toBe(OBJECT_TITLE)
			expect(claims.objectId).toBe(objectId)
			expect(claims.portalSlug, 'a mapped claimFields value').toBe(NC_PORTAL)
		} finally {
			await admin.dispose()
		}
	})

	/**
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-a-clerk-may-create-an-account-for-a-register-object-req-pis-obj-001
	 */
	test('the user already exists: no password is set or returned', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-the-user-already-exists
		const admin = await api(ADMIN_USER, ADMIN_PASS)
		const uid = `e2e-existing-${STAMP}@example.org`
		usersMade.push(uid)
		try {
			const made = await admin.post(`${OCS_USERS}?format=json`, {
				form: {
					userid: uid,
					password: `Existing-pw-${STAMP}!`,
					displayName: 'Fenna Bestaand',
					email: uid,
				},
			})
			expect(made.ok(), `creating ${uid}: ${made.status()}`).toBeTruthy()

			const res = await admin.post(FOR_OBJECT, {
				data: {
					register: 'portaliq',
					schema: 'portal',
					objectId,
					portal: NC_PORTAL,
					email: uid,
					displayName: 'Iemand Anders',
				},
			})
			expect(res.status(), await res.text()).toBe(200)
			expect((await res.json()).initialPassword).toBe('')

			const user = await (
				await admin.get(
					`${OCS_USERS}/${encodeURIComponent(uid)}?format=json`,
				)
			).json()
			expect(user.ocs.data.displayname, 'the name is unchanged').toBe(
				'Fenna Bestaand',
			)
			expect(user.ocs.data.email, 'the address is unchanged').toBe(uid)
		} finally {
			await admin.dispose()
		}
	})

	/**
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-clerks-button-shows-only-where-a-portal-is-named-req-pis-obj-002
	 */
	test('no portal named: available is false', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-no-portal-named
		const admin = await api(ADMIN_USER, ADMIN_PASS)
		try {
			await setConfiguredPortal(admin, '')
			const res = await admin.get(FOR_OBJECT)
			expect(res.status()).toBe(200)
			expect(await res.json()).toEqual({ available: false, portal: '' })
		} finally {
			await admin.dispose()
		}
	})

	/**
	 * @spec openspec/specs/portal-identity-space/spec.md#requirement-the-clerks-button-shows-only-where-a-portal-is-named-req-pis-obj-002
	 */
	test('the named portal: available for a clerk, not for a user without the right, and a create without portal uses it', async () => {
		// @e2e openspec/specs/portal-identity-space/spec.md#scenario-the-kvk-deployment
		const admin = await api(ADMIN_USER, ADMIN_PASS)
		const reader = await api(READER_USER, READER_PASS)
		const uid = `e2e-named-${STAMP}@example.org`
		usersMade.push(uid)
		try {
			await setConfiguredPortal(admin, NC_PORTAL)
			expect(await (await admin.get(FOR_OBJECT)).json()).toEqual({
				available: true,
				portal: NC_PORTAL,
			})
			expect(await (await reader.get(FOR_OBJECT)).json()).toEqual({
				available: false,
				portal: '',
			})

			const res = await admin.post(FOR_OBJECT, {
				data: {
					register: 'portaliq',
					schema: 'portal',
					objectId,
					email: uid,
				},
			})
			expect(res.status(), await res.text()).toBe(200)
			const accounts = await accountsOf(admin, uid)
			expect(accounts).toHaveLength(1)
			expect(
				accounts[0].organisation,
				"written in the named portal's organisation",
			).toBe('dev-org')

			// With no portal named, the same create without `portal` has none to use.
			await setConfiguredPortal(admin, '')
			const other = `e2e-unnamed-${STAMP}@example.org`
			usersMade.push(other)
			const refused = await admin.post(FOR_OBJECT, {
				data: {
					register: 'portaliq',
					schema: 'portal',
					objectId,
					email: other,
				},
			})
			expect(refused.ok(), 'no named portal, no account').toBe(false)
			expect(await accountsOf(admin, other)).toHaveLength(0)
		} finally {
			await setConfiguredPortal(admin, '')
			await reader.dispose()
			await admin.dispose()
		}
	})
})
