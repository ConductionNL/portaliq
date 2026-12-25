/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * End-to-end for intake-conditional-questions-and-drafts: a question that
 * shows only when another answer applies, on the site's intake widget and in
 * the embedded form, and a submission from a site page that is accepted
 * without the hidden required question.
 *
 * WHAT THIS FILE ANCHORS, AND WHAT IT DOES NOT.
 *
 * Anchored here:
 *   - a question appears when it applies and disappears again (REQ-ICQ-001)
 *   - the embedded form behaves the same (REQ-ICQ-001)
 *   - a hidden required question does not block submitting (REQ-ICQ-002)
 *   - a resident submits from a site page and sees the reference (REQ-ICQ-004)
 *
 * NOT anchored here:
 *   - a hidden answer never reaches the case: PortalFormValidatorTest
 *     (testHiddenAnswerIsDropped)
 *   - a condition the portal cannot check: PortalFormBindingResolverTest
 *     (testNonLocalConditionResolvesToNoForm)
 *   - saving creates no case, and a wrong code says nothing: the draft
 *     routes' PHPUnit tests (PortalIntakeDraftControllerTest)
 *
 * Save and continue later (REQ-ICQ-005) seeds a published journey in
 * buildiq's `journey` schema and names it as the binding's `journeyRef`, the
 * way buildiq's POST /api/registration-forms/{id}/journey authors one. The
 * signed-in scenario needs openregister#11444 (a run owned by the portal
 * subject) and portaliq's dev login.
 *
 * Every visitor here is anonymous: each test opens its own browser context
 * with an empty storage state. The spec seeds its own published form, binding
 * and site page, and deletes them afterwards. The instance comes from the
 * environment (BASE_URL / PLAYWRIGHT_BASE_URL, see base-url.ts).
 *
 * Environment (optional): PORTALIQ_E2E_PORTAL, PORTALIQ_E2E_ORGANISATION,
 * PORTALIQ_E2E_ADMIN.
 *
 * @spec openspec/changes/archive/2026-11-30-intake-conditional-questions-and-drafts/specs/portal-intake-form/spec.md
 */

import type { APIRequestContext, Browser, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { BASE_URL } from './base-url.ts'
import {
	devLogin,
	oneOf,
	seedSiteSession,
	SITE_PORTAL,
	siteAddress,
} from './portal-nav.ts'

const OR_OBJECTS_BASE = '/apps/openregister/api/objects'
const EMBED_PATH = '/apps/portaliq/portal/embed'
const ADMIN = Buffer.from(process.env.PORTALIQ_E2E_ADMIN || 'admin:admin').toString(
	'base64',
)
const ADMIN_HEADERS = { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' }
const EMPTY_STATE = { cookies: [], origins: [] }
/** The organisation the dev login signs a resident in for (portal-nav.ts devLogin). */
const ORGANISATION = process.env.PORTALIQ_E2E_ORGANISATION || 'dev-org'

/** The condition under test: the partner's name only for those who live together. */
const LIVES_TOGETHER = { field: 'samenwonen', op: 'eq', value: 'Ja' }

/** What this run created, as `schema/id`, to delete afterwards. */
const created: string[] = []

/**
 * Create one portaliq object through OpenRegister's own object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
 * @param data The object.
 * @return The id.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<string> {
	return seedIn(request, 'portaliq', schema, data)
}

/**
 * Create one object in any register through OpenRegister's object API, as the admin.
 *
 * @param request The request fixture.
 * @param register The register.
 * @param schema The schema.
 * @param data The object.
 * @return The id.
 */
async function seedIn(
	request: APIRequestContext,
	register: string,
	schema: string,
	data: Record<string, unknown>,
): Promise<string> {
	const res = await request.post(`${OR_OBJECTS_BASE}/${register}/${schema}`, {
		headers: ADMIN_HEADERS,
		data,
	})
	expect(
		res.ok(),
		`OpenRegister objects#create must be reachable for ${register}/${schema}`,
	).toBeTruthy()
	const body = await res.json()
	const id = (body.id ?? body['@self']?.id) as string
	expect(id).toBeTruthy()
	created.push(`${register}/${schema}/${id}`)
	return id
}

/**
 * Store a published form through buildiq's own form API, the way its form
 * designer does, and remember its id for the clean-up.
 *
 * Not through OpenRegister's `objects/buildiq/registrationForm` route: a form
 * carries `register` and `schema` properties (where its answers go), and a
 * JSON body's `register` and `schema` replace the route's own parameters in
 * Nextcloud's request, so that write would land in the destination register.
 *
 * @param request The request fixture.
 * @param form The form.
 */
async function seedRegistrationForm(
	request: APIRequestContext,
	form: Record<string, unknown>,
): Promise<void> {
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
	const rows = ((await found.json()).results ?? []) as Array<
		Record<string, unknown>
	>
	const id = String(rows[0]?.id ?? '')
	expect(id, `the stored form ${String(form.name)} is listed`).not.toBe('')
	created.push(`buildiq/registrationForm/${id}`)
}

/**
 * The register and schema the answers go to. A portal submit is an anonymous
 * write, so the form points at a schema that lets a public visitor create; the
 * spec makes its own and removes it afterwards. (A registrationForm's
 * `register` and `schema` also name where OpenRegister writes the form row,
 * so they cannot point at portalCase, which requires a subject.)
 */
const DESTINATION = `e2e-samenwonen-${Date.now()}`
const destinationIds: { schema?: number; register?: number } = {}

/**
 * Create the destination register and schema, once for the run.
 *
 * @param request The request fixture.
 */
async function seedDestination(request: APIRequestContext): Promise<void> {
	if (destinationIds.register) {
		return
	}
	const schema = await request.post('/apps/openregister/api/schemas', {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E ${DESTINATION}`,
			slug: DESTINATION,
			properties: {
				caseType: { type: 'string' },
				samenwonen: { type: 'string' },
				partnerNaam: { type: 'string' },
				reference: { type: 'string', 'x-openregister': { reference: true } },
				subjectRef: { type: 'string' },
			},
			authorization: { create: ['public'], read: ['admin'] },
		},
	})
	expect(
		schema.ok(),
		`the destination schema must be created: ${await schema.text()}`,
	).toBeTruthy()
	destinationIds.schema = (await schema.json()).id
	const register = await request.post('/apps/openregister/api/registers', {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E ${DESTINATION}`,
			slug: DESTINATION,
			schemas: [destinationIds.schema],
		},
	})
	expect(
		register.ok(),
		`the destination register must be created: ${await register.text()}`,
	).toBeTruthy()
	destinationIds.register = (await register.json()).id
}

/**
 * A published form with a conditional required question, its binding (also
 * embeddable), and a site page with the intake widget on that binding.
 *
 * @param request The request fixture.
 * @return The binding's route and the page's route.
 */
async function seedConditionalForm(
	request: APIRequestContext,
	binding: Record<string, unknown> = {},
): Promise<{ route: string; pageRoute: string }> {
	const stamp = Date.now()
	const caseType = `samenwonen-${stamp}`
	const route = `aanvragen/samenwonen-${stamp}`
	const pageRoute = `/e2e/samenwonen-${stamp}`

	await seedDestination(request)
	// The published form lives in buildiq, the binding resolver's default
	// form register; portaliq declares no registrationForm schema.
	await seedRegistrationForm(request, {
		targetApp: 'portaliq',
		register: DESTINATION,
		schema: DESTINATION,
		typeProperty: 'caseType',
		typeValue: caseType,
		isPublic: true,
		audience: 'client',
		name: `${caseType}-client`,
		status: 'published',
		fields: [
			{
				name: 'samenwonen',
				label: 'Woont u samen?',
				order: 1,
				required: true,
				options: ['Ja', 'Nee'],
			},
			{
				name: 'partnerNaam',
				label: 'Naam van uw partner',
				order: 2,
				required: true,
				visibleWhen: LIVES_TOGETHER,
			},
		],
	})
	await seed(request, 'portalFormBinding', {
		portal: SITE_PORTAL,
		route,
		typeRegister: 'portaliq',
		typeSchema: 'portalCaseType',
		typeId: caseType,
		audience: 'client',
		formRegister: 'buildiq',
		formSchema: 'registrationForm',
		destination: {
			register: DESTINATION,
			schema: DESTINATION,
			subjectField: 'subjectRef',
		},
		intakeKind: 'hosted',
		allowedOrigins: ['https://www.gemeente.nl'],
		status: 'published',
		...binding,
	})
	await seed(request, 'page', {
		title: `Samenwonen ${stamp}`,
		route: pageRoute,
		portal: SITE_PORTAL,
		status: 'published',
		locale: 'nl',
		summary:
			'Testpagina met een aanvraagformulier met een voorwaardelijke vraag.',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'aanvraag',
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
 * A published one-step journey over the conditional form's fields, writing a
 * portal case, as buildiq authors one for a bound form.
 *
 * @param request The request fixture.
 * @param access Who may run it: `anonymous` or `authenticated`.
 * @return The journey's id, for the binding's `journeyRef`.
 */
async function seedJourney(
	request: APIRequestContext,
	access: 'anonymous' | 'authenticated',
): Promise<string> {
	await seedDestination(request)
	const name = `samenwonen-journey-${Date.now()}`
	return seedIn(request, 'buildiq', 'journey', {
		title: name,
		name,
		status: 'published',
		access,
		steps: [
			{
				id: 'form',
				type: 'form',
				fields: ['samenwonen', 'partnerNaam'],
				writes: [
					{
						register: DESTINATION,
						schema: DESTINATION,
						mapping: {
							fields: [
								{ field: 'samenwonen', property: 'samenwonen' },
								{ field: 'partnerNaam', property: 'partnerNaam' },
							],
						},
					},
				],
			},
		],
	})
}

/**
 * A page in a fresh anonymous context.
 *
 * @param browser The browser fixture.
 * @return The page.
 */
async function anonymousPage(browser: Browser): Promise<Page> {
	const context = await browser.newContext({
		baseURL: BASE_URL,
		storageState: EMPTY_STATE,
	})
	return context.newPage()
}

test.describe('intake-conditional-questions-and-drafts', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			const path = ref.split('/').length === 3 ? ref : `portaliq/${ref}`
			await request.delete(`${OR_OBJECTS_BASE}/${path}`, {
				headers: ADMIN_HEADERS,
			})
		}
		if (destinationIds.register) {
			await request.delete(
				`/apps/openregister/api/registers/${destinationIds.register}`,
				{
					headers: ADMIN_HEADERS,
				},
			)
		}
		if (destinationIds.schema) {
			await request.delete(
				`/apps/openregister/api/schemas/${destinationIds.schema}`,
				{
					headers: ADMIN_HEADERS,
				},
			)
		}
	})

	// @e2e portal-intake-form::a-question-appears-when-it-applies
	test('a question appears when it applies, and disappears again', async ({
		browser,
		request,
	}) => {
		const { pageRoute } = await seedConditionalForm(request)
		const page = await anonymousPage(browser)

		await page.goto(siteAddress(pageRoute))
		const form = page.getByTestId('intake-form')
		await expect(form).toBeVisible()
		const livesTogether = page.getByTestId('intake-field-samenwonen')
		const partner = page.getByTestId('intake-field-partnerNaam')

		// Nothing answered yet: the condition is false, the question is not asked.
		await expect(livesTogether).toBeVisible()
		await expect(partner).toHaveCount(0)

		await livesTogether.selectOption('Ja')
		await expect(partner).toBeVisible()

		await livesTogether.selectOption('Nee')
		await expect(partner).toHaveCount(0)

		await page.context().close()
	})

	// @e2e portal-intake-form::the-embedded-form-behaves-the-same
	test('the embedded form behaves the same', async ({ browser, request }) => {
		const { route } = await seedConditionalForm(request)
		const page = await anonymousPage(browser)

		// A browser sends no Origin on an iframe's document GET, only the
		// Referer of the framing page; the binding allows www.gemeente.nl
		// (embed-frame-reads-the-referer-origin, REQ-EIF-006).
		await page.goto(`${EMBED_PATH}?route=${encodeURIComponent(route)}`, {
			referer: 'https://www.gemeente.nl/loket/samenwonen',
		})
		await expect(page.getByTestId('embed-form')).toBeVisible()
		const livesTogether = page.getByTestId('embed-field-samenwonen')
		const partner = page.getByTestId('embed-field-partnerNaam')

		await livesTogether.fill('Nee')
		await expect(partner).toHaveCount(0)

		await livesTogether.fill('Ja')
		await expect(partner).toBeVisible()

		await page.context().close()
	})

	// @e2e portal-intake-form::a-hidden-required-question-does-not-block-submitting
	// @e2e portal-intake-form::a-resident-submits-a-request-from-a-site-page
	test('a resident submits from a site page without the hidden question, and sees the reference', async ({
		browser,
		request,
	}) => {
		const { pageRoute } = await seedConditionalForm(request)
		// A site page sends a request for a signed-in resident; an anonymous
		// visitor is asked to sign in first (POST /intake/submit answers 401).
		const token = await devLogin(
			request,
			'bsn:999993653',
			'client',
			ORGANISATION,
		)
		const page = await anonymousPage(browser)
		await seedSiteSession(page, token)

		await page.goto(siteAddress(pageRoute))
		await expect(page.getByTestId('intake-form')).toBeVisible()
		await page.getByTestId('intake-field-samenwonen').selectOption('Nee')
		await expect(page.getByTestId('intake-field-partnerNaam')).toHaveCount(0)

		await page.getByTestId('intake-form-submit').click()

		// The hidden required question raised no error, and the case got a reference.
		await expect(page.getByTestId('intake-form-done')).toBeVisible()
		await expect(page.getByTestId('intake-form-reference')).not.toBeEmpty()
		await expect(page.getByTestId('intake-form-error')).toHaveCount(0)
		await expect(page.getByTestId('intake-form-done')).not.toContainText(
			oneOf(
				'Naam van uw partner is verplicht',
				'Name of your partner is required',
			),
		)

		await page.context().close()
	})

	// @e2e portal-intake-form::a-visitor-resumes-with-the-code
	test('a visitor saves, keeps the code, and resumes in another browser', async ({
		browser,
		request,
	}) => {
		const journeyRef = await seedJourney(request, 'anonymous')
		const { pageRoute } = await seedConditionalForm(request, { journeyRef })

		const first = await anonymousPage(browser)
		await first.goto(siteAddress(pageRoute))
		await first.getByTestId('intake-field-samenwonen').selectOption('Ja')
		await first.getByTestId('intake-field-partnerNaam').fill('Sam de Vries')
		await first.getByTestId('intake-draft-save-button').click()
		const code = first.getByTestId('intake-draft-code-value')
		await expect(code).not.toHaveValue('')
		await expect(first.getByTestId('intake-draft-saved')).toContainText(
			'Bewaar deze code om verder te gaan.',
		)
		const kept = await code.inputValue()
		// Saving created no case: the form is still open, with no reference.
		await expect(first.getByTestId('intake-form-done')).toHaveCount(0)
		await first.context().close()

		const second = await anonymousPage(browser)
		await second.goto(siteAddress(pageRoute))
		await second
			.getByTestId('intake-draft-code-entry')
			.locator('summary')
			.click()
		await second.getByTestId('intake-draft-code-input').fill('not-the-code')
		await second.getByTestId('intake-draft-code-continue').click()
		await expect(second.getByTestId('intake-draft-code-not-found')).toHaveText(
			'We konden geen antwoorden vinden bij deze code.',
		)
		await second.getByTestId('intake-draft-code-input').fill(kept)
		await second.getByTestId('intake-draft-code-continue').click()
		await expect(second.getByTestId('intake-field-samenwonen')).toHaveValue('Ja')
		await expect(second.getByTestId('intake-field-partnerNaam')).toHaveValue(
			'Sam de Vries',
		)
		await second.context().close()
	})

	// @e2e portal-intake-form::a-signed-in-resident-continues-the-next-day
	test('a signed-in resident saves and is asked to continue when they come back', async ({
		browser,
		request,
	}) => {
		const journeyRef = await seedJourney(request, 'authenticated')
		const { pageRoute } = await seedConditionalForm(request, { journeyRef })
		const token = await devLogin(
			request,
			'bsn:999993653',
			'client',
			ORGANISATION,
		)

		const first = await anonymousPage(browser)
		await seedSiteSession(first, token)
		await first.goto(siteAddress(pageRoute))
		await first.getByTestId('intake-field-samenwonen').selectOption('Nee')
		await first.getByTestId('intake-draft-save-button').click()
		await expect(first.getByTestId('intake-draft-saved')).toContainText(
			'We hebben uw antwoorden opgeslagen.',
		)
		await expect(first.getByTestId('intake-draft-code')).toHaveCount(0)
		await first.context().close()

		const later = await anonymousPage(browser)
		await seedSiteSession(later, token)
		await later.goto(siteAddress(pageRoute))
		await expect(later.getByTestId('intake-draft-unsent')).toContainText(
			'U heeft nog niet verstuurde antwoorden van',
		)
		await later.getByTestId('intake-draft-continue').click()
		await expect(later.getByTestId('intake-field-samenwonen')).toHaveValue('Nee')
		await later.context().close()
	})
})
