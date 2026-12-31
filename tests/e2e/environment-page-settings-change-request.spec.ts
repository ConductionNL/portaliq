/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * client-environment-status, the change request for the domain and sign-in
 * settings (REQ-CES-010): Sanne asks for a change and the ticket carries the
 * settings as they are now.
 *
 * WHAT IS REAL. A CMS page on the seeded portal (ci-seed.sh) that places the
 * same `contactForm` block as `/instellingen-wijzigen` of Mijn Commonground
 * (same props), created through OpenRegister's object API as the admin and
 * deleted afterwards; the dev sign-in, the site, the form, the prefill and
 * the Dutch wording.
 *
 * WHAT IS ROUTED, AND WHY. stackiq and pipelinq are not on the test instance,
 * so the portal's contributions, Sanne's environment row and the create of the
 * ticket are answered by the stub. The test asserts what the page sends.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test environment-page-settings-change-request
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */

import type { APIRequestContext, Route } from '@playwright/test'

import { expect, request, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'
import { devLogin, seedSiteSession, SITE_PORTAL } from './portal-nav.ts'

const BASE = resolveBaseURL()
const SITE = `${BASE}/index.php/apps/portaliq/site`
const OBJECTS = `${BASE}/index.php/apps/openregister/api/objects/portaliq`

const ADMIN_USER = process.env.ADMIN_USER ?? process.env.NC_ADMIN_USER ?? 'admin'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'

const STAMP = Date.now()
const ROUTE = `/e2e-instellingen-wijzigen-${STAMP}`

/** The change request action pipelinq contributes for this visitor. */
const CREATE_REQUEST = {
	id: 'createRequest',
	type: 'create',
	label: 'Aanvraag doen',
	register: 'pipelinq',
	schema: 'clientRequests',
	fields: ['title', 'description', 'category'],
	required: ['title', 'description'],
	fieldConfigs: {
		title: { label: 'Onderwerp' },
		description: { label: 'Wat wil je wijzigen?', input: 'textarea' },
		category: { label: 'Categorie' },
	},
}

/** stackiq's environment collection, as its contribution declares it. */
const ENVIRONMENTS = {
	id: 'clientEnvironments',
	register: 'stackiq',
	schema: 'clientEnvironment',
	scopeField: 'organisation',
	label: 'Omgevingen',
	listable: true,
	fields: [
		'name',
		'host',
		'otherHosts',
		'identityProvider',
		'groupSync',
		'secondFactorForAdmins',
	],
}

/** Sanne's workplace, answering on `werkplek.noorderwaard.nl`. */
const ENVIRONMENT = {
	id: 'env-1',
	name: 'Productie',
	host: 'werkplek.noorderwaard.nl',
	otherHosts: ['werk.noorderwaard.nl'],
	identityProvider: 'Keycloak',
	groupSync: 'Elk uur',
	secondFactorForAdmins: 'Verplicht',
}

/** What this run created, as `schema/id`, deleted afterwards. */
const created: string[] = []

/**
 * An admin API context; seeding and cleanup only.
 *
 * @return the context; the caller disposes it
 */
async function adminApi(): Promise<APIRequestContext> {
	const basic = Buffer.from(`${ADMIN_USER}:${ADMIN_PASS}`).toString('base64')
	return await request.newContext({
		baseURL: BASE,
		extraHTTPHeaders: {
			'OCS-APIRequest': 'true',
			Authorization: `Basic ${basic}`,
			'Content-Type': 'application/json',
		},
	})
}

test.beforeAll(async () => {
	const api = await adminApi()
	const res = await api.post(`${OBJECTS}/page`, {
		data: {
			title: `Instellingen wijzigen ${STAMP}`,
			route: ROUTE,
			portal: SITE_PORTAL,
			status: 'published',
			locale: 'nl',
			body: {
				type: 'grid',
				widgets: [
					{
						id: 'instellingen-formulier',
						widgetKey: 'contactForm',
						slot: 'body',
						gridX: 0,
						gridY: 0,
						gridWidth: 8,
						gridHeight: 6,
						props: {
							app: 'pipelinq',
							action: 'createRequest',
							intro: 'Wat wil je wijzigen?',
							questionsRoute: '/mijn/pipelinq/organisationRequests',
							preset: { category: 'Technisch' },
							initial: { title: 'Instellingen wijzigen: ' },
							attach: {
								app: 'stackiq',
								collection: 'clientEnvironments',
								heading: 'Huidige instellingen',
								fields: [
									{
										field: 'host',
										label: 'Adres van de werkplek',
									},
									{
										field: 'otherHosts',
										label: 'Ook bereikbaar op',
									},
									{
										field: 'identityProvider',
										label: 'Inlogdienst',
									},
									{
										field: 'groupSync',
										label: 'Groepen synchroniseren',
									},
									{
										field: 'secondFactorForAdmins',
										label: 'Tweede stap voor beheerders',
									},
								],
							},
							wording: {
								signIn: 'Log in om een wijziging aan te vragen.',
								missing:
									'Je kunt nu geen wijziging aanvragen vanuit het portaal.',
								sent: 'Je aanvraag staat als ticket klaar.',
								questions: 'Naar je tickets',
							},
						},
					},
				],
			},
		},
	})
	expect(
		res.ok(),
		`creating the page failed: ${res.status()} ${await res.text()}`,
	).toBe(true)
	const row = await res.json()
	created.push(`page/${row['@self']?.id ?? row.id}`)
	await api.dispose()
})

test.afterAll(async () => {
	const api = await adminApi()
	for (const ref of created.splice(0).reverse()) {
		await api.delete(`${OBJECTS}/${ref}`)
	}
	await api.dispose()
})

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

test.describe('the change request for the domain and sign-in settings', () => {
	// @e2e client-environment-status::the-client-asks-for-a-settings-change
	test('The client asks for a settings change', async ({ page, request: api }) => {
		const token = await devLogin(
			api,
			`subject-sanne-${Date.now()}`,
			'client',
			'dev-org',
		)
		await seedSiteSession(page, token)
		await page.route('**/portal/api/contributions', (route: Route) =>
			route.fulfill({
				json: {
					contributions: [
						{
							app: 'stackiq',
							collections: [ENVIRONMENTS],
							actions: [],
							pages: [],
						},
						{ app: 'pipelinq', actions: [CREATE_REQUEST] },
					],
				},
			}),
		)
		await page.route(
			/\/portal\/api\/collections\/stackiq\/clientEnvironment(\?.*)?$/,
			(route: Route) => route.fulfill({ json: { objects: [ENVIRONMENT] } }),
		)
		const sent: Array<Record<string, unknown>> = []
		await page.route(
			'**/collections/pipelinq/clientRequests**',
			async (route) => {
				if (route.request().method() !== 'POST') {
					await route.fallback()
					return
				}
				sent.push(route.request().postDataJSON() as Record<string, unknown>)
				await route.fulfill({
					status: 201,
					contentType: 'application/json',
					body: JSON.stringify({ object: { id: 'req-1' } }),
				})
			},
		)

		await page.goto(
			`${SITE}?portal=${SITE_PORTAL}&route=${encodeURIComponent(ROUTE)}`,
		)
		const form = page.getByTestId('schema-form')
		await expect(form).toBeVisible()
		const description = form.getByLabel('Wat wil je wijzigen?')
		await expect(description).toHaveValue(
			/Adres van de werkplek: werkplek\.noorderwaard\.nl/,
		)
		await description.fill(
			`${await description.inputValue()}\n\nGraag een extra adres per 1 februari.`,
		)
		await form.getByTestId('schema-form-submit').click()

		await expect(page.getByTestId('contact-form-sent')).toBeVisible()
		expect(sent).toHaveLength(1)
		expect(sent[0]).toMatchObject({ category: 'Technisch' })
		expect(String(sent[0].title)).toContain('Instellingen wijzigen')
		const text = String(sent[0].description)
		expect(text).toContain('Huidige instellingen')
		expect(text).toContain('Adres van de werkplek: werkplek.noorderwaard.nl')
		expect(text).toContain('Ook bereikbaar op: werk.noorderwaard.nl')
		expect(text).toContain('Inlogdienst: Keycloak')
		expect(text).toContain('Groepen synchroniseren: Elk uur')
	})
})
