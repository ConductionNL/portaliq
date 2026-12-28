/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A destination that is down refuses, it does not queue (portal-intake-form,
 * REQ-PIFO-005): the destination is taken away between the render and the
 * submit; the page says the request was not sent and to try again later, and
 * the answers stay in the form.
 *
 * EVERYTHING HERE IS REAL: the spec seeds its own published form through
 * buildiq's form API, its binding, a destination a public visitor may create
 * in and a site page with the intake widget; the resident signs in with the
 * dev login. "Down" is the destination register deleted through
 * OpenRegister's API after the form rendered. Nothing is routed. Everything is
 * deleted afterwards. Needs buildiq (the form register), like the other
 * intake specs.
 *
 * Not here: "a value only the destination refuses" and "a failed create is
 * visible". A binding is no longer published onto a destination whose
 * constraint the form does not carry (enum-unconstrained, constraint-looser),
 * and tightening the destination afterwards unpublishes the binding, so a
 * resident cannot reach that state through the product.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test intake-form-destination-down
 *
 * @spec openspec/specs/portal-intake-form/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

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
const ORGANISATION = process.env.PORTALIQ_E2E_ORGANISATION || 'dev-org'

/** One seeded form, its destination and its page. */
interface Seeded {
	destination: string
	pageRoute: string
	schemaId?: number
	registerId?: number
	created: string[]
}

const seeded: Seeded[] = []

/**
 * A form with `onderwerp` and a free-text `kleur`, bound to a destination
 * whose `kleur` only takes "rood" or "blauw".
 *
 * @param request The request fixture.
 * @param name A short name for this seed.
 * @return What was seeded.
 */
async function seedForm(request: APIRequestContext, name: string): Promise<Seeded> {
	const stamp = `${Date.now()}-${name}`
	const s: Seeded = {
		destination: `e2e-weigering-${stamp}`,
		pageRoute: `/e2e/weigering-${stamp}`,
		created: [],
	}
	seeded.push(s)
	const route = `aanvragen/weigering-${stamp}`
	const caseType = `weigering-${stamp}`

	const schema = await request.post(`${OR_API}/schemas`, {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E weigering ${stamp}`,
			slug: s.destination,
			properties: {
				caseType: { type: 'string' },
				subjectRef: { type: 'string' },
				onderwerp: { type: 'string' },
				kleur: { type: 'string' },
			},
			authorization: { create: ['public'], read: ['admin'] },
		},
	})
	expect(schema.ok(), `destination schema: ${await schema.text()}`).toBeTruthy()
	s.schemaId = (await schema.json()).id
	const register = await request.post(`${OR_API}/registers`, {
		headers: ADMIN_HEADERS,
		data: {
			title: `E2E weigering ${stamp}`,
			slug: s.destination,
			schemas: [s.schemaId],
		},
	})
	expect(
		register.ok(),
		`destination register: ${await register.text()}`,
	).toBeTruthy()
	s.registerId = (await register.json()).id

	const form = {
		caseType,
		targetApp: 'portaliq',
		register: s.destination,
		schema: s.destination,
		typeProperty: 'caseType',
		typeValue: caseType,
		isPublic: true,
		audience: 'client',
		name: `${caseType}-client`,
		status: 'published',
		fields: [
			{ name: 'onderwerp', label: 'Onderwerp', order: 1, required: true },
			{
				name: 'kleur',
				label: 'Kleur van de container',
				order: 2,
				required: true,
			},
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
	const formId = String(((await found.json()).results ?? [])[0]?.id ?? '')
	expect(formId, 'the stored form is listed').not.toBe('')
	s.created.push(`buildiq/registrationForm/${formId}`)

	for (const [schemaName, data] of [
		[
			'portalFormBinding',
			{
				portal: SITE_PORTAL,
				route,
				typeRegister: 'portaliq',
				typeSchema: 'portalCaseType',
				typeId: caseType,
				audience: 'client',
				formRegister: 'buildiq',
				formSchema: 'registrationForm',
				destination: {
					register: s.destination,
					schema: s.destination,
					subjectField: 'subjectRef',
				},
				intakeKind: 'hosted',
				status: 'published',
			},
		],
		[
			'page',
			{
				title: `Weigering ${stamp}`,
				route: s.pageRoute,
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
			},
		],
	] as const) {
		const res = await request.post(`${OR_OBJECTS_BASE}/portaliq/${schemaName}`, {
			headers: ADMIN_HEADERS,
			data,
		})
		expect(res.ok(), `${schemaName}: ${await res.text()}`).toBeTruthy()
		s.created.push(`portaliq/${schemaName}/${String((await res.json()).id)}`)
	}
	return s
}

/**
 * The form, signed in, with both answers filled.
 *
 * @param page The page.
 * @param s The seed.
 * @param kleur The colour answered.
 */
async function fillForm(page: Page, s: Seeded, kleur: string): Promise<void> {
	const login = await page.request.post(`${PORTAL_API}/session/dev-login`, {
		data: {
			subjectRef: `e2e-weigering-${Date.now()}`,
			audience: 'client',
			organisation: ORGANISATION,
		},
	})
	expect(login.ok(), 'dev-login must be enabled (ci-seed.sh)').toBeTruthy()
	await seedSiteSession(page, (await login.json()).token as string)
	await page.goto(siteAddress(s.pageRoute))
	await expect(page.getByTestId('intake-field-onderwerp')).toBeVisible({
		timeout: 60_000,
	})
	await page.getByTestId('intake-field-onderwerp').fill('Container kapot')
	await page.getByTestId('intake-field-kleur').fill(kleur)
}

/**
 * Press "Versturen" and return the submit's answer.
 *
 * @param page The page.
 * @return The response.
 */
async function send(page: Page) {
	const answered = page.waitForResponse(
		(res) =>
			res.request().method() === 'POST' && /\/intake\/submit/.test(res.url()),
	)
	await page.getByTestId('intake-form-submit').click()
	return await answered
}

test.use({
	baseURL: BASE_URL,
	storageState: { cookies: [], origins: [] },
	locale: 'nl-NL',
})

test.describe('the destination refuses, or is gone', () => {
	test.beforeAll(async ({ request }) => {
		const buildiq = await request.get(
			`${OR_OBJECTS_BASE}/buildiq/registrationForm?_limit=1`,
			{ headers: ADMIN_HEADERS },
		)
		test.skip(
			!buildiq.ok(),
			'buildiq (the form register) is not on this instance',
		)
	})

	test.afterAll(async ({ request }) => {
		for (const s of seeded.splice(0)) {
			for (const ref of s.created.reverse()) {
				await request.delete(`${OR_OBJECTS_BASE}/${ref}`, {
					headers: ADMIN_HEADERS,
				})
			}
			if (s.registerId) {
				await request.delete(`${OR_API}/registers/${s.registerId}`, {
					headers: ADMIN_HEADERS,
				})
			}
			if (s.schemaId) {
				await request.delete(`${OR_API}/schemas/${s.schemaId}`, {
					headers: ADMIN_HEADERS,
				})
			}
		}
	})

	test('a destination that is gone: not sent, try again later, the answers kept', async ({
		page,
		request,
	}) => {
		// @e2e portal-intake-form::a-destination-that-is-down-refuses-it-does-not-queue
		const s = await seedForm(request, 'weg')
		await fillForm(page, s, 'rood')
		// The destination goes away between the render and the submit.
		const gone = await request.delete(`${OR_API}/registers/${s.registerId}`, {
			headers: ADMIN_HEADERS,
		})
		expect(
			gone.ok(),
			`the destination register is removed: ${await gone.text()}`,
		).toBeTruthy()
		s.registerId = undefined

		const response = await send(page)
		expect(response.ok()).toBe(false)
		const error = page.getByTestId('intake-form-error')
		await expect(error).toBeVisible()
		await expect(error).toContainText('Het versturen is niet gelukt.')
		await expect(error).toContainText(
			'Uw antwoorden staan nog in dit formulier.',
		)
		await expect(page.getByTestId('intake-form-send-retry')).toBeVisible()
		await expect(page.getByTestId('intake-field-onderwerp')).toHaveValue(
			'Container kapot',
		)
		await expect(page.getByTestId('intake-field-kleur')).toHaveValue('rood')
		await expect(page.getByTestId('intake-form-done')).toHaveCount(0)
	})
})
