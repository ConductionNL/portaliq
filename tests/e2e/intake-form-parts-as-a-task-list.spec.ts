/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A form in parts shows its parts as a task list beside the form
 * (portal-intake-form, REQ-FTL-001, board frankendesk/PtForm): Mijn
 * Lindenmark's "Verhuizing doorgeven", bound with `progress: tasks`. On part
 * 3, "Nieuw adres", the list reads "2 van 4 onderdelen klaar", "1. Wie
 * verhuist Klaar", "2. Verhuisdatum Klaar", "3. Nieuw adres Bezig", "4. Bewijs
 * van het adres Nog doen" and "Controleer uw antwoorden Daarna", and the part
 * is headed "Onderdeel 3 van 4" and "Nieuw adres". Choosing "1. Wie verhuist"
 * opens part 1, and "Volgende stap" then brings her to part 2.
 *
 * WHAT IS REAL: the form and the binding are the frankendesk example set's
 * own (lib/Settings/example-sets/frankendesk.d/10-verhuizing-form.json, read
 * from the file), stored through buildiq's form API and OpenRegister's object
 * API; the site page, the dev sign-in and the site's drawing of the form.
 * WHAT IS CHANGED, AND WHY: the set's destination is dossiq's case and its
 * case type a lookup into dossiq's set, which a test instance does not carry,
 * so the form writes into this spec's own register and the binding sits on
 * the seeded portal's own route; nothing is sent. Everything is deleted
 * afterwards. Needs buildiq on the instance (the form register).
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test intake-form-parts-as-a-task-list
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-in-parts-may-show-its-parts-as-a-task-list-beside-the-form-req-ftl-001
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { readFileSync } from 'node:fs'
import { join } from 'node:path'
import { BASE_URL } from './base-url.ts'
import {
	PORTAL_API,
	seedSiteSession,
	SITE_PORTAL,
	siteAddress,
} from './portal-nav.ts'

const OR_API = '/apps/openregister/api'
const OR_OBJECTS_BASE = `${OR_API}/objects`
const ADMIN = Buffer.from(process.env.PORTALIQ_E2E_ADMIN || 'admin:admin').toString(
	'base64',
)
const ADMIN_HEADERS = { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' }

const STAMP = Date.now()
const ORGANISATION = process.env.PORTALIQ_E2E_ORGANISATION || 'dev-org'
const DESTINATION = `e2e-verhuizing-${STAMP}`
const ROUTE = `aanvragen/verhuizing-taken-${STAMP}`
const PAGE_ROUTE = `/e2e/verhuizing-taken-${STAMP}`

/** The example set's form and binding, as shipped. */
const SET = JSON.parse(
	readFileSync(
		join(
			__dirname,
			'..',
			'..',
			'lib',
			'Settings',
			'example-sets',
			'frankendesk.d',
			'10-verhuizing-form.json',
		),
		'utf8',
	),
) as { objects: Array<{ schema: string; data: Record<string, unknown> }> }

const created: string[] = []
const destinationIds: { schema?: number; register?: number } = {}

/**
 * The shipped object of one schema.
 *
 * @param schema The schema.
 * @return Its data, copied.
 */
function shipped(schema: string): Record<string, unknown> {
	const found = SET.objects.find((object) => object.schema === schema)
	expect(found, `the set ships a ${schema}`).toBeTruthy()
	return structuredClone(found!.data)
}

/**
 * The destination: every field of the form as a property, public create.
 *
 * @param request The request fixture.
 * @param fields The form's fields.
 */
async function seedDestination(
	request: APIRequestContext,
	fields: Array<{ name: string; type?: string }>,
): Promise<void> {
	const properties: Record<string, unknown> = {
		caseType: { type: 'string' },
		subjectRef: { type: 'string' },
	}
	const kinds: Record<string, string> = {
		addressNL: 'object',
		checkbox: 'boolean',
		file: 'file',
	}
	for (const field of fields) {
		properties[field.name] = { type: kinds[field.type ?? ''] ?? 'string' }
	}
	const schema = await request.post(`${OR_API}/schemas`, {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E verhuizing ${STAMP}`,
			slug: DESTINATION,
			properties,
			authorization: { create: ['public'], read: ['admin'] },
		},
	})
	expect(schema.ok(), `destination schema: ${await schema.text()}`).toBeTruthy()
	destinationIds.schema = (await schema.json()).id
	const register = await request.post(`${OR_API}/registers`, {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E verhuizing ${STAMP}`,
			slug: DESTINATION,
			schemas: [destinationIds.schema],
		},
	})
	expect(
		register.ok(),
		`destination register: ${await register.text()}`,
	).toBeTruthy()
	destinationIds.register = (await register.json()).id
}

/**
 * The set's form and binding on this spec's own destination and route.
 *
 * @param request The request fixture.
 */
async function seedVerhuizing(request: APIRequestContext): Promise<void> {
	const caseType = `verhuizing-taken-${STAMP}`
	const form = shipped('registrationForm')
	await seedDestination(
		request,
		form.fields as Array<{ name: string; type?: string }>,
	)
	Object.assign(form, {
		name: `${String(form.name)}-${STAMP}`,
		register: DESTINATION,
		schema: DESTINATION,
		typeProperty: 'caseType',
		typeValue: caseType,
	})
	const saved = await request.put('/apps/buildiq/api/registration-forms', {
		headers: ADMIN_HEADERS,
		data: form,
	})
	expect(
		saved.ok(),
		`buildiq must store the form: ${await saved.text()}`,
	).toBeTruthy()
	const found = await request.get(`${OR_OBJECTS_BASE}/buildiq/registrationForm`, {
		headers: ADMIN_HEADERS,
		params: { name: String(form.name), _limit: '1' },
	})
	const formId = String(((await found.json()).results ?? [])[0]?.id ?? '')
	expect(formId, 'the stored form is listed').not.toBe('')
	created.push(`buildiq/registrationForm/${formId}`)

	const binding = shipped('portalFormBinding')
	expect(binding.progress, 'the set binds it with progress: tasks').toBe('tasks')
	Object.assign(binding, {
		portal: SITE_PORTAL,
		route: ROUTE,
		typeRegister: 'portaliq',
		typeSchema: 'portalCaseType',
		typeId: caseType,
		formName: form.name,
		destination: {
			register: DESTINATION,
			schema: DESTINATION,
			subjectField: 'subjectRef',
		},
	})
	const res = await request.post(`${OR_OBJECTS_BASE}/portaliq/portalFormBinding`, {
		headers: ADMIN_HEADERS,
		data: binding,
	})
	expect(res.ok(), `binding: ${await res.text()}`).toBeTruthy()
	created.push(`portaliq/portalFormBinding/${String((await res.json()).id)}`)

	const page = await request.post(`${OR_OBJECTS_BASE}/portaliq/page`, {
		headers: ADMIN_HEADERS,
		data: {
			title: `Verhuizing ${STAMP}`,
			route: PAGE_ROUTE,
			portal: SITE_PORTAL,
			status: 'published',
			locale: 'nl',
			summary: 'Testpagina met de verhuizing in onderdelen.',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'verhuizing',
						widgetKey: 'intakeForm',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 12,
						gridHeight: 6,
						props: { route: ROUTE },
					},
				],
			},
		},
	})
	expect(page.ok(), `page: ${await page.text()}`).toBeTruthy()
	created.push(`portaliq/page/${String((await page.json()).id)}`)
}

/**
 * Noor, signed in, on part 3 "Nieuw adres" after parts 1 and 2.
 *
 * @param page The page.
 */
async function toPartThree(page: Page): Promise<void> {
	const login = await page.request.post(`${PORTAL_API}/session/dev-login`, {
		data: {
			subjectRef: `e2e-noor-${STAMP}-${Math.floor(Math.random() * 1e6)}`,
			audience: 'client',
			organisation: ORGANISATION,
		},
	})
	expect(login.ok(), 'dev-login must be enabled (ci-seed.sh)').toBeTruthy()
	await seedSiteSession(page, (await login.json()).token as string)
	await page.goto(siteAddress(PAGE_ROUTE))
	await expect(page.getByTestId('form-tasks')).toBeVisible({ timeout: 60_000 })

	await page.getByText('Alleen ikzelf', { exact: true }).click()
	await page.getByTestId('intake-form-next').click()
	await expect(page.getByTestId('intake-form-step-heading')).toHaveText(
		'Verhuisdatum',
	)
	await page.getByTestId('intake-field-verhuisdatum').fill('15')
	await page.getByTestId('pq-intake-field-verhuisdatum-month').fill('1')
	await page.getByTestId('pq-intake-field-verhuisdatum-year').fill('2027')
	await page.getByTestId('intake-form-next').click()
	await expect(page.getByTestId('intake-form-step-heading')).toHaveText(
		'Nieuw adres',
	)
}

test.use({
	baseURL: BASE_URL,
	storageState: { cookies: [], origins: [] },
	locale: 'nl-NL',
	viewport: { width: 1280, height: 1000 },
})

test.describe('the form in parts as a task list', () => {
	test.beforeAll(async ({ request }) => {
		const buildiq = await request.get(
			`${OR_OBJECTS_BASE}/buildiq/registrationForm?_limit=1`,
			{ headers: ADMIN_HEADERS },
		)
		test.skip(
			!buildiq.ok(),
			'buildiq (the form register) is not on this instance',
		)
		await seedVerhuizing(request)
	})

	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS_BASE}/${ref}`, {
				headers: ADMIN_HEADERS,
			})
		}
		if (destinationIds.register) {
			await request.delete(`${OR_API}/registers/${destinationIds.register}`, {
				headers: ADMIN_HEADERS,
			})
		}
		if (destinationIds.schema) {
			await request.delete(`${OR_API}/schemas/${destinationIds.schema}`, {
				headers: ADMIN_HEADERS,
			})
		}
	})

	test('on part 3 the list says which parts are done, now and to do', async ({
		page,
	}) => {
		// @e2e portal-intake-form::board-frankendeskptform-part-3-of-4
		await toPartThree(page)
		const tasks = page.getByTestId('form-tasks')
		await expect(tasks.getByTestId('form-tasks-count')).toHaveText(
			'2 van 4 onderdelen klaar',
		)
		const rows = [
			['1. Wie verhuist', 'Klaar'],
			['2. Verhuisdatum', 'Klaar'],
			['3. Nieuw adres', 'Bezig'],
			['4. Bewijs van het adres', 'Nog doen'],
			['Controleer uw antwoorden', 'Daarna'],
		]
		for (const [index, [title, tag]] of rows.entries()) {
			const row = tasks.getByTestId(`form-task-${index}`)
			await expect(row.locator('.pq-form-tasks__title')).toHaveText(title)
			await expect(row.locator('.pq-form-tasks__tag')).toHaveText(tag)
		}
		await expect(tasks.getByTestId('form-task-2')).toHaveAttribute(
			'aria-current',
			'step',
		)
		await expect(page.getByTestId('intake-form-part')).toHaveText(
			'Onderdeel 3 van 4',
		)
		await expect(page.getByTestId('intake-form-step-heading')).toHaveText(
			'Nieuw adres',
		)
	})

	test('a finished part opens from the list, and "Volgende stap" goes on to the part after it', async ({
		page,
	}) => {
		// @e2e portal-intake-form::back-to-a-finished-part
		await toPartThree(page)
		await page.getByTestId('form-task-open-0').click()
		await expect(page.getByTestId('intake-form-step-heading')).toHaveText(
			'Wie verhuist',
		)
		await expect(page.getByTestId('intake-form-part')).toHaveText(
			'Onderdeel 1 van 4',
		)
		await page.getByTestId('intake-form-next').click()
		await expect(page.getByTestId('intake-form-step-heading')).toHaveText(
			'Verhuisdatum',
		)
		await expect(page.getByTestId('review-list')).toHaveCount(0)
	})
})
