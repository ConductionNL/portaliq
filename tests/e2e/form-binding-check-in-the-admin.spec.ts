/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * "Check form" on the admin's Request forms list says which form an entry
 * opens today, or why it opens none (portal-intake-form):
 *
 *   - a binding naming an audience for which no form is published: the admin
 *     is told it resolves to no form, and the portal page shows a message
 *     and no fields
 *   - a binding whose form has a field with an `endpoint` condition: the admin
 *     reads that the form uses a condition the portal cannot check, and the
 *     resident sees that the form is not available
 *   - a binding in status `draft` whose form misses a required property of its
 *     destination (the binding's own, which requires `verplicht`; buildiq
 *     publishes the form against a destination that does not): it is saved,
 *     and Check form names the finding
 *
 * EVERYTHING HERE IS REAL: the forms are stored through buildiq's form API,
 * the bindings, the destination and the site page through OpenRegister's API;
 * the admin signs in in the browser and uses the list's own row action; the
 * answer comes from FormBindingAdminController's preview. Nothing is routed.
 * Everything is deleted afterwards. Needs buildiq (the form register).
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test form-binding-check-in-the-admin
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */

import type { APIRequestContext, Browser, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { BASE_URL } from './base-url.ts'
import {
	PORTAL_API,
	seedSiteSession,
	SITE_PORTAL,
	siteAddress,
} from './portal-nav.ts'

const OR_API = '/apps/openregister/api'
const OR_OBJECTS_BASE = `${OR_API}/objects`
const ADMIN_USER = process.env.ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? 'admin'
const ADMIN = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
const ADMIN_HEADERS = { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' }
const ORGANISATION = process.env.PORTALIQ_E2E_ORGANISATION || 'dev-org'

const STAMP = Date.now()
/** Where the forms write; nothing in it is required. */
const DESTINATION = `e2e-controle-${STAMP}`
/** A second destination that requires `verplicht`, for the draft binding. */
const STRICT = `e2e-controle-streng-${STAMP}`

const created: string[] = []
const destinationIds: Array<{ schema?: number; register?: number }> = []

/**
 * A destination a public visitor may create in.
 *
 * @param request The request fixture.
 * @param slug The register and schema slug.
 * @param required The required properties.
 */
async function seedDestination(
	request: APIRequestContext,
	slug: string,
	required: string[],
): Promise<void> {
	const ids: { schema?: number; register?: number } = {}
	destinationIds.push(ids)
	const schema = await request.post(`${OR_API}/schemas`, {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E ${slug}`,
			slug,
			properties: {
				caseType: { type: 'string' },
				subjectRef: { type: 'string' },
				onderwerp: { type: 'string' },
				woonplaats: { type: 'string' },
				verplicht: { type: 'string' },
			},
			required,
			authorization: { create: ['public'], read: ['admin'] },
		},
	})
	expect(schema.ok(), `destination schema: ${await schema.text()}`).toBeTruthy()
	ids.schema = (await schema.json()).id
	const register = await request.post(`${OR_API}/registers`, {
		headers: ADMIN_HEADERS,
		data: { title: `E2E ${slug}`, slug, schemas: [ids.schema] },
	})
	expect(
		register.ok(),
		`destination register: ${await register.text()}`,
	).toBeTruthy()
	ids.register = (await register.json()).id
}

/**
 * Store a form through buildiq's form API.
 *
 * @param request The request fixture.
 * @param form The form.
 */
async function seedForm(
	request: APIRequestContext,
	form: Record<string, unknown>,
): Promise<void> {
	const saved = await request.put('/apps/buildiq/api/registration-forms', {
		headers: ADMIN_HEADERS,
		data: {
			targetApp: 'portaliq',
			register: DESTINATION,
			schema: DESTINATION,
			typeProperty: 'caseType',
			isPublic: true,
			status: 'published',
			...form,
		},
	})
	expect(
		saved.ok(),
		`buildiq must store the form: ${await saved.text()}`,
	).toBeTruthy()
	const found = await request.get(`${OR_OBJECTS_BASE}/buildiq/registrationForm`, {
		headers: ADMIN_HEADERS,
		params: { name: String(form.name), _limit: '1' },
	})
	const id = String(((await found.json()).results ?? [])[0]?.id ?? '')
	expect(id, 'the stored form is listed').not.toBe('')
	created.push(`buildiq/registrationForm/${id}`)
}

/**
 * Create one portaliq object.
 *
 * @param request The request fixture.
 * @param schema The schema.
 * @param data The object.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await request.post(`${OR_OBJECTS_BASE}/portaliq/${schema}`, {
		headers: ADMIN_HEADERS,
		data,
	})
	expect(res.ok(), `${schema}: ${await res.text()}`).toBeTruthy()
	created.push(`portaliq/${schema}/${String((await res.json()).id)}`)
}

/**
 * A binding on the seeded portal, and a site page that shows it.
 *
 * @param request The request fixture.
 * @param name The case type and route suffix.
 * @param extra Binding fields that differ.
 * @return The binding's route and the page's route.
 */
async function seedBinding(
	request: APIRequestContext,
	name: string,
	extra: Record<string, unknown> = {},
): Promise<{ route: string; pageRoute: string }> {
	const route = `aanvragen/controle-${name}-${STAMP}`
	const pageRoute = `/e2e/controle-${name}-${STAMP}`
	await seed(request, 'portalFormBinding', {
		portal: SITE_PORTAL,
		route,
		typeRegister: 'portaliq',
		typeSchema: 'portalCaseType',
		typeId: `controle-${name}-${STAMP}`,
		audience: 'client',
		formRegister: 'buildiq',
		formSchema: 'registrationForm',
		destination: {
			register: DESTINATION,
			schema: DESTINATION,
			subjectField: 'subjectRef',
		},
		intakeKind: 'hosted',
		status: 'published',
		...extra,
	})
	await seed(request, 'page', {
		title: `Controle ${name} ${STAMP}`,
		route: pageRoute,
		portal: SITE_PORTAL,
		status: 'published',
		locale: 'nl',
		summary: 'Testpagina met een formulier.',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'formulier',
					widgetKey: 'intakeForm',
					slot: 'body',
					gridX: 0,
					gridY: 0,
					gridWidth: 12,
					gridHeight: 6,
					props: { route },
				},
			],
		},
	})
	return { route, pageRoute }
}

/**
 * The admin, signed in, presses "Check form" on the binding's row and the
 * sentence it shows is returned.
 *
 * @param page The page.
 * @param route The binding's route.
 */
async function checkForm(page: Page, route: string): Promise<void> {
	await page.goto('/index.php/login')
	await page.locator('input[name="user"]').fill(ADMIN_USER)
	await page.locator('input[name="password"]').fill(ADMIN_PASS)
	await page.locator('button[type="submit"], input[type="submit"]').first().click()
	await page.waitForSelector('#header, header.header', { timeout: 60_000 })

	await page.goto('/index.php/apps/portaliq/')
	await expect(page.locator('#content > *').first()).toBeVisible({
		timeout: 60_000,
	})
	const app = new URL(page.url()).pathname.replace(/\/+$/, '')
	await page.goto(`${app}/form-bindings`)
	await page.getByRole('searchbox', { name: 'Search in this list' }).fill(route)
	const row = page.locator('tr', { hasText: route }).first()
	await expect(row).toBeVisible({ timeout: 60_000 })
	await row.getByTestId('cn-row-actions').getByRole('button').first().click()
	const previewed = page.waitForResponse((res) =>
		/\/form-bindings\/preview/.test(res.url()),
	)
	await page
		.getByTestId(/^cn-action-item-(check-form|formulier-controleren)$/)
		.click()
	expect((await previewed).ok()).toBeTruthy()
}

/**
 * The resident on the binding's site page, signed in.
 *
 * @param browser The browser fixture.
 * @param pageRoute The page's route.
 * @return The page.
 */
async function residentOn(browser: Browser, pageRoute: string): Promise<Page> {
	const context = await browser.newContext({
		baseURL: BASE_URL,
		storageState: { cookies: [], origins: [] },
		locale: 'nl-NL',
	})
	const login = await context.request.post(`${PORTAL_API}/session/dev-login`, {
		data: {
			subjectRef: `e2e-controle-${Date.now()}`,
			audience: 'client',
			organisation: ORGANISATION,
		},
	})
	expect(login.ok(), 'dev-login must be enabled (ci-seed.sh)').toBeTruthy()
	const page = await context.newPage()
	await seedSiteSession(page, (await login.json()).token as string)
	await page.goto(siteAddress(pageRoute))
	await expect(page.getByTestId('intake-form')).toBeVisible({ timeout: 60_000 })
	return page
}

test.use({
	baseURL: BASE_URL,
	storageState: { cookies: [], origins: [] },
	locale: 'en-US',
})

test.describe('Check form on the Request forms list', () => {
	test.beforeAll(async ({ request }) => {
		const buildiq = await request.get(
			`${OR_OBJECTS_BASE}/buildiq/registrationForm?_limit=1`,
			{ headers: ADMIN_HEADERS },
		)
		test.skip(
			!buildiq.ok(),
			'buildiq (the form register) is not on this instance',
		)
		await seedDestination(request, DESTINATION, [])
		await seedDestination(request, STRICT, ['verplicht'])
	})

	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS_BASE}/${ref}`, {
				headers: ADMIN_HEADERS,
			})
		}
		for (const ids of destinationIds.splice(0)) {
			if (ids.register) {
				await request.delete(`${OR_API}/registers/${ids.register}`, {
					headers: ADMIN_HEADERS,
				})
			}
			if (ids.schema) {
				await request.delete(`${OR_API}/schemas/${ids.schema}`, {
					headers: ADMIN_HEADERS,
				})
			}
		}
	})

	test('a binding for an audience without a published form: the admin is told, the page shows no fields', async ({
		page,
		browser,
		request,
	}) => {
		// @e2e portal-intake-form::a-binding-that-resolves-to-no-form-says-so-in-the-admin
		// The form is published for suppliers only; the binding asks for clients.
		await seedForm(request, {
			typeValue: `controle-leeg-${STAMP}`,
			audience: 'supplier',
			name: `controle-leeg-${STAMP}-supplier`,
			fields: [{ name: 'onderwerp', label: 'Onderwerp', order: 1 }],
		})
		const { route, pageRoute } = await seedBinding(request, 'leeg')

		await checkForm(page, route)
		await expect(
			page.getByText(/This entry opens no form today\./).first(),
		).toBeVisible()

		const resident = await residentOn(browser, pageRoute)
		await expect(resident.getByTestId('intake-form-no-form')).toBeVisible()
		await expect(resident.locator('[data-testid^="intake-field-"]')).toHaveCount(
			0,
		)
		await resident.context().close()
	})

	test('a form with an endpoint condition: the admin reads why, the resident sees it is not available', async ({
		page,
		browser,
		request,
	}) => {
		// @e2e portal-intake-form::an-administrator-sees-why-the-form-is-not-shown
		await seedForm(request, {
			typeValue: `controle-endpoint-${STAMP}`,
			audience: 'client',
			name: `controle-endpoint-${STAMP}-client`,
			fields: [
				{ name: 'onderwerp', label: 'Onderwerp', order: 1 },
				{
					name: 'woonplaats',
					label: 'Woonplaats',
					order: 2,
					visibleWhen: {
						endpoint: '/apps/portaliq/api/geen-check',
						field: 'onderwerp',
					},
				},
			],
		})
		const { route, pageRoute } = await seedBinding(request, 'endpoint')

		await checkForm(page, route)
		await expect(
			page
				.getByText(
					'This form uses a condition the portal cannot check. Change it to a condition on another answer.',
				)
				.first(),
		).toBeVisible()

		const resident = await residentOn(browser, pageRoute)
		await expect(resident.getByTestId('intake-form')).toContainText(
			/niet beschikbaar/,
		)
		await expect(resident.locator('[data-testid^="intake-field-"]')).toHaveCount(
			0,
		)
		await resident.context().close()
	})

	test('a draft binding whose form misses a required property is saved, and Check form names it', async ({
		page,
		request,
	}) => {
		// @e2e portal-intake-form::a-draft-binding-saves-with-its-findings
		await seedForm(request, {
			typeValue: `controle-concept-${STAMP}`,
			audience: 'client',
			name: `controle-concept-${STAMP}-client`,
			fields: [{ name: 'onderwerp', label: 'Onderwerp', order: 1 }],
		})
		// Saved, although its destination requires `verplicht` and the form does not ask it.
		const { route } = await seedBinding(request, 'concept', {
			status: 'draft',
			formName: `controle-concept-${STAMP}-client`,
			destination: {
				register: STRICT,
				schema: STRICT,
				subjectField: 'subjectRef',
			},
		})

		await checkForm(page, route)
		const said = page.getByText(/cannot be published yet:/).first()
		await expect(said).toBeVisible()
		await expect(said).toContainText('verplicht')
	})
})
