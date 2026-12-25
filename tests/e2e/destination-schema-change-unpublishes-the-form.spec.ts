/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * submit-creates-the-case-directly 6b.2: a published request form whose
 * destination schema loses a property the form writes is taken offline by
 * the schema save itself.
 *
 * The spec seeds its own destination (register and schema a public visitor
 * may create in), a published buildiq form with one field, and a published
 * portaliq binding onto that destination. It then saves the schema without
 * that field, acknowledging the breaking change, and checks:
 *  - the save answers with the binding under `affectedForms`, unpublished,
 *    with the finding on the field;
 *  - the binding reads `draft`;
 *  - the binding's owner (the admin who created it) has the "taken offline"
 *    notification.
 * Everything it seeds is deleted again afterwards.
 *
 * Environment (all optional): PORTALIQ_E2E_PORTAL (default open-tilburg),
 * PORTALIQ_E2E_ADMIN (default admin:admin).
 *
 * @spec openspec/changes/archive/2026-12-07-submit-creates-the-case-directly/tasks.md#6b.2
 */

import type { APIRequestContext } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { SITE_PORTAL } from './portal-nav.ts'

const OR_OBJECTS_BASE = '/apps/openregister/api/objects'
const ADMIN = Buffer.from(process.env.PORTALIQ_E2E_ADMIN || 'admin:admin').toString(
	'base64',
)
const ADMIN_HEADERS = { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' }

const STAMP = Date.now()
const DESTINATION = `e2e-schema-change-${STAMP}`
const CASE_TYPE = `schema-change-${STAMP}`
const FORM_NAME = `${CASE_TYPE}-client`

/** The destination's properties; the save under test drops `omschrijving`. */
const KEPT = {
	caseType: { type: 'string' },
	reference: { type: 'string', 'x-openregister': { reference: true } },
	subjectRef: { type: 'string' },
}
const AUTHORIZATION = { create: ['public'], read: ['admin'] }

const seeded: {
	schema?: number
	register?: number
	binding?: string
	form?: string
} = {}

/**
 * Create the destination register and schema.
 *
 * @param request The request fixture.
 */
async function seedDestination(request: APIRequestContext): Promise<void> {
	const schema = await request.post('/apps/openregister/api/schemas', {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E ${DESTINATION}`,
			slug: DESTINATION,
			properties: { ...KEPT, omschrijving: { type: 'string' } },
			authorization: AUTHORIZATION,
		},
	})
	expect(
		schema.ok(),
		`the destination schema must be created: ${await schema.text()}`,
	).toBeTruthy()
	seeded.schema = (await schema.json()).id
	const register = await request.post('/apps/openregister/api/registers', {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E ${DESTINATION}`,
			slug: DESTINATION,
			schemas: [seeded.schema],
		},
	})
	expect(
		register.ok(),
		`the destination register must be created: ${await register.text()}`,
	).toBeTruthy()
	seeded.register = (await register.json()).id
}

/**
 * A published buildiq form with one field, and a published binding onto the
 * destination. The binding names the form, so it renders a hosted form.
 *
 * @param request The request fixture.
 */
async function seedFormAndBinding(request: APIRequestContext): Promise<void> {
	const form = await request.put('/apps/buildiq/api/registration-forms', {
		headers: ADMIN_HEADERS,
		data: {
			targetApp: 'portaliq',
			typeProperty: 'caseType',
			typeValue: CASE_TYPE,
			caseType: CASE_TYPE,
			audience: 'client',
			name: FORM_NAME,
			status: 'published',
			register: DESTINATION,
			schema: DESTINATION,
			isPublic: true,
			fields: [{ name: 'omschrijving', order: 1, required: true }],
		},
	})
	expect(
		form.ok(),
		`buildiq must store the published form: ${await form.text()}`,
	).toBeTruthy()
	const formBody = await form.json()
	seeded.form = String(formBody?.form?.id ?? formBody?.id ?? '')

	const binding = await request.post(
		`${OR_OBJECTS_BASE}/portaliq/portalFormBinding`,
		{
			headers: ADMIN_HEADERS,
			data: {
				portal: SITE_PORTAL,
				route: `aanvragen/${CASE_TYPE}`,
				typeRegister: 'portaliq',
				typeSchema: 'portalCaseType',
				typeId: CASE_TYPE,
				audience: 'client',
				formRegister: 'buildiq',
				formSchema: 'registrationForm',
				formName: FORM_NAME,
				destination: { register: DESTINATION, schema: DESTINATION },
				intakeKind: 'hosted',
				status: 'published',
			},
		},
	)
	expect(
		binding.ok(),
		`the binding must be created: ${await binding.text()}`,
	).toBeTruthy()
	const bindingBody = await binding.json()
	seeded.binding = String(bindingBody.id ?? bindingBody['@self']?.id)
	expect(seeded.binding).toBeTruthy()
}

test.describe('a destination schema change takes a portal form offline', () => {
	test.afterAll(async ({ request }) => {
		if (seeded.binding) {
			await request.delete(
				`${OR_OBJECTS_BASE}/portaliq/portalFormBinding/${seeded.binding}`,
				{ headers: ADMIN_HEADERS },
			)
		}
		if (seeded.form) {
			await request.delete(
				`${OR_OBJECTS_BASE}/buildiq/registrationForm/${seeded.form}`,
				{ headers: ADMIN_HEADERS },
			)
		}
		if (seeded.register) {
			await request.delete(
				`/apps/openregister/api/registers/${seeded.register}`,
				{ headers: ADMIN_HEADERS },
			)
		}
		if (seeded.schema) {
			await request.delete(`/apps/openregister/api/schemas/${seeded.schema}`, {
				headers: ADMIN_HEADERS,
			})
		}
	})

	test('the save lists the binding, the binding reads draft and its owner is told', async ({
		request,
	}) => {
		await seedDestination(request)
		await seedFormAndBinding(request)

		const saved = await request.put(
			`/apps/openregister/api/schemas/${seeded.schema}`,
			{
				headers: ADMIN_HEADERS,
				data: {
					title: `E2E ${DESTINATION}`,
					slug: DESTINATION,
					acknowledgeBreaking: true,
					// OpenRegister picked `omschrijving` as the description field; it goes too.
					configuration: { objectDescriptionField: null },
					properties: KEPT,
					authorization: AUTHORIZATION,
				},
			},
		)
		expect(
			saved.ok(),
			`the schema save must succeed: ${await saved.text()}`,
		).toBeTruthy()
		const body = await saved.json()
		const affected = (body.affectedForms ?? []) as Array<Record<string, unknown>>
		const ours = affected.find(
			(entry) => entry.app === 'portaliq' && entry.id === seeded.binding,
		)
		expect(
			ours,
			`the save must list the binding under affectedForms: ${JSON.stringify(affected)}`,
		).toBeTruthy()
		expect(ours?.outcome).toBe('unpublished')
		expect(JSON.stringify(ours?.findings)).toContain('omschrijving')

		const binding = await request.get(
			`${OR_OBJECTS_BASE}/portaliq/portalFormBinding/${seeded.binding}`,
			{ headers: ADMIN_HEADERS },
		)
		expect(binding.ok()).toBeTruthy()
		expect((await binding.json()).status).toBe('draft')

		const notifications = await request.get(
			'/ocs/v2.php/apps/notifications/api/v2/notifications',
			{
				headers: { ...ADMIN_HEADERS, Accept: 'application/json' },
			},
		)
		expect(notifications.ok(), 'the notifications API must answer').toBeTruthy()
		const subjects = ((await notifications.json())?.ocs?.data ?? []).map(
			(n: { subject?: string }) => String(n.subject ?? ''),
		)
		expect(
			subjects.some(
				(subject: string) =>
					subject.includes(FORM_NAME)
					&& /offline|offline gehaald/i.test(subject),
			),
			`the owner must be told the form was taken offline: ${JSON.stringify(subjects.slice(0, 5))}`,
		).toBeTruthy()
	})
})
