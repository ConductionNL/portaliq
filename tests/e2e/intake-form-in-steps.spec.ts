/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A published form with steps, as a resident fills it in (portal-intake-form,
 * REQ-SMF-010 and REQ-SMF-011): the Woo request in four steps, "Uw vraag",
 * "Periode en documenten", "Uw gegevens" and "Controleren en versturen".
 *
 *   - step 2 of 4: step 1 done, step 2 current with aria-current="step", its
 *     heading "Stap 2 van 4: periode en documenten" focused
 *   - "Volgende stap" with the required start date empty keeps the resident on
 *     step 2 and the error summary names the start date
 *   - "Vorige stap" does not validate
 *   - a step whose fields are all hidden by the answers is skipped both ways
 *   - on a phone the progress reads "Stap 2 van 4", the list behind a button
 *   - "Stap 2 wijzigen" on the review, a new end date, "Volgende stap": the
 *     review shows the new end date
 *   - the confirmation's heading has focus and it names the reference the
 *     server answered and the form's confirmation text
 *
 * EVERYTHING HERE IS REAL: the spec seeds its own published form through
 * buildiq's form API, its binding, a destination a public visitor may create
 * in and a site page with the intake widget on that binding, all deleted
 * afterwards. The resident signs in with the debug-gated dev login (a portal
 * form is only served to a portal session). Nothing is routed; the submit
 * creates a real object in the spec's own destination.
 *
 * Needs buildiq on the instance (the binding resolver's default form
 * register), like form-flow-repeating-groups.spec.ts.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test intake-form-in-steps
 *
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-published-form-with-steps-must-be-filled-in-one-step-at-a-time-with-visible-progress-req-smf-010
 * @spec openspec/specs/portal-intake-form/spec.md#requirement-a-form-with-steps-must-end-with-a-review-and-a-confirmation-req-smf-011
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
const ADMIN = Buffer.from(process.env.PORTALIQ_E2E_ADMIN || 'admin:admin').toString(
	'base64',
)
const ADMIN_HEADERS = { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' }
const EMPTY_STATE = { cookies: [], origins: [] }

const STAMP = Date.now()

/** The organisation the resident's session belongs to: CI seeds `dev-org`. */
const ORGANISATION = process.env.PORTALIQ_E2E_ORGANISATION || 'dev-org'

/** The spec's own destination, which a public visitor may create in. */
const DESTINATION = `e2e-woo-stappen-${STAMP}`
const ROUTE = `aanvragen/woo-stappen-${STAMP}`
const PAGE_ROUTE = `/e2e/woo-stappen-${STAMP}`

const CONFIRMATION = 'Wij nemen uw Woo-verzoek in behandeling.'

/** What this run created, as `register/schema/id`, to delete afterwards. */
const created: string[] = []

/** The destination's schema and register ids, to delete afterwards. */
const destinationIds: { schema?: number; register?: number } = {}

/**
 * Create one object through OpenRegister's own object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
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
	expect(res.ok(), `objects#create ${schema}: ${await res.text()}`).toBeTruthy()
	const body = await res.json()
	const id = String(body.id ?? body['@self']?.id ?? '')
	expect(id).not.toBe('')
	created.push(`portaliq/${schema}/${id}`)
}

/**
 * The destination: a public visitor may create, only an administrator reads.
 * Its `reference` property is the case reference the confirmation names.
 *
 * @param request The request fixture.
 */
async function seedDestination(request: APIRequestContext): Promise<void> {
	const schema = await request.post(`${OR_API}/schemas`, {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E Woo in stappen ${STAMP}`,
			slug: DESTINATION,
			properties: {
				caseType: { type: 'string' },
				onderwerp: { type: 'string' },
				anoniem: { type: 'string' },
				startdatum: { type: 'string' },
				einddatum: { type: 'string' },
				naam: { type: 'string' },
				reference: { type: 'string', 'x-openregister': { reference: true } },
				subjectRef: { type: 'string' },
			},
			authorization: { create: ['public'], read: ['admin'] },
		},
	})
	expect(schema.ok(), `destination schema: ${await schema.text()}`).toBeTruthy()
	destinationIds.schema = (await schema.json()).id
	const register = await request.post(`${OR_API}/registers`, {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E Woo in stappen ${STAMP}`,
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
 * The Woo request form in four steps, its binding and the page that shows it.
 * "Uw gegevens" asks only the name, and only when the resident does not ask
 * anonymously, so that step can be hidden as a whole.
 *
 * @param request The request fixture.
 */
async function seedWooRequest(request: APIRequestContext): Promise<void> {
	await seedDestination(request)
	const caseType = `woo-stappen-${STAMP}`
	const form = {
		caseType,
		targetApp: 'portaliq',
		register: DESTINATION,
		schema: DESTINATION,
		typeProperty: 'caseType',
		typeValue: caseType,
		isPublic: true,
		audience: 'client',
		name: `${caseType}-client`,
		status: 'published',
		confirmationText: CONFIRMATION,
		fields: [
			{
				name: 'onderwerp',
				label: 'Waar gaat uw verzoek over?',
				order: 1,
				required: true,
			},
			{
				name: 'anoniem',
				label: 'Wilt u anoniem blijven?',
				order: 2,
				required: true,
				options: ['Ja', 'Nee'],
			},
			{
				name: 'startdatum',
				label: 'Begindatum',
				type: 'date',
				order: 3,
				required: true,
			},
			{ name: 'einddatum', label: 'Einddatum', type: 'date', order: 4 },
			{
				name: 'naam',
				label: 'Uw naam',
				order: 5,
				visibleWhen: { field: 'anoniem', op: 'eq', value: 'Nee' },
			},
		],
		steps: [
			{ id: 'vraag', title: 'Uw vraag', fields: ['onderwerp', 'anoniem'] },
			{
				id: 'periode',
				title: 'Periode en documenten',
				fields: ['startdatum', 'einddatum'],
			},
			{ id: 'gegevens', title: 'Uw gegevens', fields: ['naam'] },
			{ id: 'controleren', title: 'Controleren en versturen', review: true },
		],
	}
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
		params: { name: form.name, _limit: '1' },
	})
	const id = String(((await found.json()).results ?? [])[0]?.id ?? '')
	expect(id, 'the stored form is listed').not.toBe('')
	created.push(`buildiq/registrationForm/${id}`)

	await seed(request, 'portalFormBinding', {
		portal: SITE_PORTAL,
		route: ROUTE,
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
		status: 'published',
	})
	await seed(request, 'page', {
		title: `Woo-verzoek ${STAMP}`,
		route: PAGE_ROUTE,
		portal: SITE_PORTAL,
		status: 'published',
		locale: 'nl',
		summary: 'Testpagina met het Woo-verzoek in stappen.',
		body: {
			type: 'grid',
			widgets: [
				{
					id: 'woo',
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
	})
}

/**
 * The form in a fresh, signed-in context.
 *
 * @param browser The browser fixture.
 * @param viewport The screen size.
 * @return The page.
 */
async function openForm(
	browser: Browser,
	viewport = { width: 1280, height: 1000 },
): Promise<Page> {
	const context = await browser.newContext({
		baseURL: BASE_URL,
		storageState: EMPTY_STATE,
		locale: 'nl-NL',
		viewport,
	})
	const login = await context.request.post(`${PORTAL_API}/session/dev-login`, {
		data: {
			subjectRef: `e2e-woo-stappen-${STAMP}-${Math.floor(Math.random() * 1e6)}`,
			audience: 'client',
			organisation: ORGANISATION,
		},
	})
	expect(login.ok(), 'dev-login must be enabled (ci-seed.sh)').toBeTruthy()
	const page = await context.newPage()
	await seedSiteSession(page, (await login.json()).token as string)
	await page.goto(siteAddress(PAGE_ROUTE))
	await expect(page.getByTestId('intake-form')).toBeVisible({ timeout: 60_000 })
	await expect(heading(page)).toContainText('uw vraag', { timeout: 30_000 })
	return page
}

/**
 * The current step's heading.
 *
 * @param page The page.
 * @return The heading.
 */
function heading(page: Page) {
	return page.getByTestId('intake-form-step-heading')
}

/**
 * Step 1 answered, then "Volgende stap".
 *
 * @param page The page.
 * @param anoniem The answer to "Wilt u anoniem blijven?".
 */
async function answerStepOne(page: Page, anoniem: 'Ja' | 'Nee'): Promise<void> {
	await page
		.getByTestId('intake-field-onderwerp')
		.fill('Besluiten over de Dijkweg')
	await page.getByTestId('intake-field-anoniem').selectOption(anoniem)
	await page.getByTestId('intake-form-next').click()
	await expect(heading(page)).toContainText('eriode en documenten')
}

/**
 * Fill a date's three boxes, Dag, Maand and Jaar.
 *
 * @param page The page.
 * @param field The field name.
 * @param value The date as dd-mm-jjjj.
 */
async function typeDate(page: Page, field: string, value: string): Promise<void> {
	const [day, month, year] = value.split('-')
	const id = `pq-intake-field-${field}`
	await page.getByTestId(`intake-field-${field}`).fill(day)
	await page.getByTestId(`${id}-month`).fill(month)
	await page.getByTestId(`${id}-year`).fill(year)
}

test.describe('the Woo request in steps', () => {
	test.beforeAll(async ({ request }) => {
		const buildiq = await request.get(
			`${OR_OBJECTS_BASE}/buildiq/registrationForm?_limit=1`,
			{ headers: ADMIN_HEADERS },
		)
		test.skip(
			!buildiq.ok(),
			'buildiq (the form register) is not on this instance',
		)
		await seedWooRequest(request)
	})

	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS_BASE}/${ref}`, {
				headers: ADMIN_HEADERS,
			})
		}
		const sent = await request.get(
			`${OR_OBJECTS_BASE}/${DESTINATION}/${DESTINATION}?_limit=100`,
			{ headers: ADMIN_HEADERS },
		)
		if (sent.ok()) {
			for (const row of ((await sent.json()).results ?? []) as Array<{
				id?: string
			}>) {
				await request.delete(
					`${OR_OBJECTS_BASE}/${DESTINATION}/${DESTINATION}/${row.id}`,
					{
						headers: ADMIN_HEADERS,
					},
				)
			}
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

	test('step 2 of 4, going back without a check, and a missing start date keeps her there', async ({
		browser,
	}) => {
		// @e2e portal-intake-form::step-2-of-4
		// @e2e portal-intake-form::going-back-does-not-validate
		// @e2e portal-intake-form::a-missing-answer-keeps-the-resident-on-the-step
		const page = await openForm(browser)
		await answerStepOne(page, 'Nee')

		await expect(heading(page)).toHaveText('Stap 2 van 4: periode en documenten')
		await expect(heading(page)).toBeFocused()
		await expect(page.getByTestId('form-progress-tick-0')).toBeVisible()
		await expect(page.getByTestId('form-progress-step-1')).toHaveAttribute(
			'aria-current',
			'step',
		)
		await expect(page.getByTestId('form-progress-step-0')).not.toHaveAttribute(
			'aria-current',
			'step',
		)

		// "Vorige stap" with the required start date still empty: no check.
		await page.getByTestId('intake-form-previous').click()
		await expect(heading(page)).toHaveText('Stap 1 van 4: uw vraag')
		await expect(page.getByTestId('error-summary')).toHaveCount(0)

		await page.getByTestId('intake-form-next').click()
		await expect(heading(page)).toHaveText('Stap 2 van 4: periode en documenten')
		// "Volgende stap" with it empty: she stays, and the summary names it.
		await page.getByTestId('intake-form-next').click()
		const summary = page.getByTestId('error-summary')
		await expect(summary).toBeVisible()
		await expect(summary).toContainText('Begindatum')
		await expect(heading(page)).toHaveText('Stap 2 van 4: periode en documenten')
		await page.context().close()
	})

	test('a step whose questions are all hidden is skipped both ways', async ({
		browser,
	}) => {
		// @e2e portal-intake-form::a-step-whose-fields-are-all-hidden-is-skipped
		const page = await openForm(browser)
		await answerStepOne(page, 'Ja')
		await typeDate(page, 'startdatum', '01-01-2026')
		await page.getByTestId('intake-form-next').click()
		// "Uw gegevens" asks only the name, hidden for an anonymous request.
		await expect(heading(page)).toContainText('ontroleren en versturen')
		await expect(page.getByTestId('review-list')).toBeVisible()
		await expect(page.getByTestId('intake-field-naam')).toHaveCount(0)

		await page.getByTestId('intake-form-previous').click()
		await expect(heading(page)).toContainText('eriode en documenten')
		await page.context().close()
	})

	test('on a phone the progress reads "Stap 2 van 4", the list behind a button', async ({
		browser,
	}) => {
		// @e2e portal-intake-form::a-phone-shows-the-short-progress
		const page = await openForm(browser, { width: 375, height: 800 })
		await answerStepOne(page, 'Nee')
		const progress = page.getByTestId('form-progress')
		await expect(progress.getByTestId('form-progress-short')).toHaveText(
			'Stap 2 van 4',
		)
		const toggle = progress.getByTestId('form-progress-toggle')
		await expect(toggle).toBeVisible()
		await expect(toggle).toHaveAttribute('aria-expanded', 'false')
		await expect(progress.getByTestId('form-progress-list')).toBeHidden()
		await toggle.click()
		await expect(toggle).toHaveAttribute('aria-expanded', 'true')
		await expect(progress.getByTestId('form-progress-list')).toBeVisible()
		await expect(progress.getByTestId('form-progress-step-3')).toContainText(
			'Controleren en versturen',
		)
		await page.context().close()
	})

	test('the period corrected from the review, then sent: the confirmation names the reference', async ({
		browser,
	}) => {
		// @e2e portal-intake-form::the-resident-corrects-the-period-from-the-review
		// @e2e portal-intake-form::the-confirmation-names-the-reference
		const page = await openForm(browser)
		await answerStepOne(page, 'Nee')
		await typeDate(page, 'startdatum', '01-01-2026')
		await typeDate(page, 'einddatum', '31-03-2026')
		await page.getByTestId('intake-form-next').click()
		await expect(heading(page)).toContainText('uw gegevens')
		await page.getByTestId('intake-field-naam').fill('Esther van Dam')
		await page.getByTestId('intake-form-next').click()
		await expect(page.getByTestId('review-list')).toBeVisible()
		const end = page.getByTestId('review-answer-einddatum')
		await expect(end).toContainText('2026')
		await expect(end).toContainText(/31|maart/)

		// "Stap 2 wijzigen", a new end date, "Volgende stap": back on the review.
		const edit = page.getByTestId('review-edit-1')
		await expect(edit).toHaveAccessibleName(/Stap 2 wijzigen/i)
		await edit.click()
		await expect(heading(page)).toContainText('eriode en documenten')
		await typeDate(page, 'einddatum', '30-06-2026')
		await page.getByTestId('intake-form-next').click()
		await expect(page.getByTestId('review-list')).toBeVisible()
		await expect(end).toContainText(/30|juni/)
		await expect(end).not.toContainText(/31|maart/)

		const answered = page.waitForResponse(
			(res) =>
				res.request().method() === 'POST'
				&& /\/intake\/submit/.test(res.url()),
		)
		await page.getByTestId('intake-form-submit').click()
		const response = await answered
		expect(response.ok(), await response.text()).toBeTruthy()
		const reference = String((await response.json()).reference ?? '')
		expect(reference).not.toBe('')

		const done = page.getByTestId('intake-form-done')
		await expect(done).toBeVisible()
		await expect(page.getByTestId('intake-form-done-heading')).toBeFocused()
		await expect(page.getByTestId('intake-form-reference')).toHaveText(reference)
		await expect(done).toContainText(CONFIRMATION)
		await page.context().close()
	})
})
