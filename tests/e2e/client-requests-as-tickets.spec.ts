/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Maintenance and requests as tickets (client-environment-status REQ-CES-007,
 * REQ-CES-008, REQ-CES-010): on Mijn commonground.nu, Sanne, who acts for
 * Gemeente Noorderwaard, asks to move a planned update, agrees to one, asks
 * for a restore and asks for a settings change. Each request leaves the page
 * as one pipelinq ticket for her organisation, filed under Technisch.
 *
 * What is real: the mijn-commonground example site (installed through the
 * admin API when the instance lacks it, or `occ portaliq:example-site:install
 * mijn-commonground`), its four pages and the contact form that renders them.
 *
 * What is routed, because pipelinq and stackiq are not on the test instance:
 * the contributions list (pipelinq's `createRequest` action and stackiq's
 * `clientMaintenance` and `clientEnvironments` collections), the two
 * collection reads, and the create the form posts. The test asserts what the
 * page sends; the portal never changes the plan itself.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test client-requests-as-tickets
 *
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CLIENT_PORTAL || 'mijn-commonground'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const ADMIN_PASS = process.env.ADMIN_PASSWORD ?? process.env.NC_ADMIN_PASS ?? 'admin'
const ADMIN = Buffer.from(`admin:${ADMIN_PASS}`).toString('base64')

/**
 * pipelinq's request action, in the shape its PortalContributionProvider
 * declares `createRequest` (the intake fields; the request types are left out).
 */
const CREATE_REQUEST = {
	id: 'createRequest',
	type: 'create',
	label: 'Een verzoek indienen namens je organisatie',
	register: 'pipelinq',
	schema: 'ticket',
	scopeField: 'client',
	scopeClaim: 'clientId',
	fields: ['title', 'description', 'category'],
	fieldConfigs: {
		title: { label: 'Onderwerp', required: true, size: 'large' },
		description: { label: 'Omschrijving', required: true, size: 'full' },
		category: { label: 'Categorie' },
	},
	optionsProviders: {
		category: {
			type: 'static',
			options: [
				{ value: 'Support', label: 'Support' },
				{ value: 'Technisch', label: 'Technisch' },
				{ value: 'Sales', label: 'Sales' },
			],
		},
	},
	submitLabel: 'Verzoek indienen',
}

/** stackiq's planned maintenance, scoped to the visitor's client. */
const MAINTENANCE = {
	id: 'clientMaintenance',
	register: 'stackiq',
	schema: 'maintenance',
	scopeField: 'client',
	listable: true,
	fields: ['title', 'startsAt', 'downtimeMinutes', 'release', 'status'],
}

/** stackiq's environments, scoped to the visitor's client. */
const ENVIRONMENTS = {
	id: 'clientEnvironments',
	register: 'stackiq',
	schema: 'environment',
	scopeField: 'client',
	listable: true,
	fields: [
		'host',
		'otherHosts',
		'identityProvider',
		'groupSync',
		'secondFactorForAdmins',
	],
}

/**
 * The update to Nextcloud 33.0.2, planned 30 days after the test's clock, at
 * 02.00, so it is always still to come.
 */
const UPDATE_AT = new Date(Date.now() + 30 * 24 * 60 * 60 * 1000)
UPDATE_AT.setUTCHours(1, 0, 0, 0)
const UPDATE = {
	id: 'mnt-1',
	title: 'Update naar Nextcloud 33.0.2',
	startsAt: UPDATE_AT.toISOString(),
	downtimeMinutes: 30,
	release: '33.0.2',
	status: 'planned',
}

/** An update that already ran: the form must name the next one, not this. */
const PAST_UPDATE = {
	id: 'mnt-0',
	title: 'Update naar Nextcloud 33.0.1',
	startsAt: '2026-01-10T02:00:00+01:00',
	downtimeMinutes: 20,
	release: '33.0.1',
	status: 'done',
}

/** Noorderwaard's workplace as it answers now. */
const WORKPLACE = {
	id: 'env-1',
	host: 'werkplek.noorderwaard.nl',
	otherHosts: 'noorderwaard.commonground.nu',
	identityProvider: 'Microsoft Entra ID',
	groupSync: 'aan',
	secondFactorForAdmins: 'aan',
}

/**
 * The site address of one route of the client portal.
 *
 * @param route The in-site route.
 * @return The address.
 */
function address(route: string): string {
	const params = new URLSearchParams({ portal: PORTAL, route })
	return `${SITE_PATH}?${params.toString()}`
}

/**
 * Install the example site through the admin API when it is not there yet.
 *
 * @param request The request fixture.
 */
async function ensureSite(request: APIRequestContext): Promise<void> {
	const site = await request.get(
		`/apps/portaliq/api/content/site?portal=${PORTAL}`,
	)
	if (site.ok() && (await site.json()).slug === PORTAL) {
		return
	}
	const res = await request.post(
		`/apps/portaliq/api/example-sites/${PORTAL}/install`,
		{
			headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		},
	)
	expect(res.ok(), `example site ${PORTAL} must install`).toBeTruthy()
}

/**
 * Sign Sanne in, with pipelinq's and stackiq's answers routed, and collect
 * every ticket the page creates.
 *
 * @param page The page.
 * @param request The request fixture.
 * @return The tickets sent so far, filled as they arrive.
 */
async function signInAsSanne(
	page: Page,
	request: APIRequestContext,
): Promise<Array<Record<string, unknown>>> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-noorderwaard-sanne-${Date.now()}`,
		'client',
		ORGANISATION,
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route) =>
		route.fulfill({
			json: {
				contributions: [
					{ app: 'pipelinq', collections: [], actions: [CREATE_REQUEST] },
					{
						app: 'stackiq',
						collections: [MAINTENANCE, ENVIRONMENTS],
						actions: [],
					},
				],
			},
		}),
	)
	await page.route('**/portal/api/collections/stackiq/maintenance*', (route) =>
		route.fulfill({ json: { objects: [PAST_UPDATE, UPDATE] } }),
	)
	await page.route('**/portal/api/collections/stackiq/environment*', (route) =>
		route.fulfill({ json: { objects: [WORKPLACE] } }),
	)
	const sent: Array<Record<string, unknown>> = []
	await page.route(
		'**/portal/api/collections/pipelinq/ticket**',
		async (route) => {
			if (route.request().method() !== 'POST') {
				await route.fallback()
				return
			}
			sent.push(route.request().postDataJSON() as Record<string, unknown>)
			await route.fulfill({
				status: 201,
				json: { object: { id: `t-${sent.length}`, title: 'ticket' } },
			})
		},
	)
	return sent
}

/**
 * Complete the form the page opened with, and send it.
 *
 * @param page The page.
 * @param title What to add after the title the page starts with.
 * @param reason What to add to the description.
 */
async function send(page: Page, title: string, reason: string): Promise<void> {
	const form = page.getByTestId('schema-form')
	await expect(form).toBeVisible()
	const subject = form.getByLabel('Onderwerp')
	await subject.fill(`${await subject.inputValue()}${title}`)
	const description = form.getByLabel('Omschrijving')
	const current = await description.inputValue()
	await description.fill(current === '' ? reason : `${reason}\n\n${current}`)
	await form.getByTestId('schema-form-submit').click()
	await expect(page.getByTestId('contact-form-sent')).toBeVisible()
}

test.describe('maintenance and requests as tickets', () => {
	test('Sanne asks to move the update, and a ticket names it and her reason', async ({
		page,
		request,
	}) => {
		// @e2e client-environment-status::the-client-asks-to-move-an-update
		const sent = await signInAsSanne(page, request)
		await page.goto(address('/onderhoud-verplaatsen'))
		await expect(
			page.getByRole('heading', { level: 1, name: 'Onderhoud verplaatsen' }),
		).toBeVisible()

		await send(
			page,
			'update 20 december',
			'Die nacht draait onze verkiezingsuitslag.',
		)

		await expect(page.getByTestId('contact-form-sent')).toContainText(
			'We spreken in dat ticket een nieuwe datum met je af.',
		)
		expect(sent).toHaveLength(1)
		expect(sent[0]).toMatchObject({
			title: 'Onderhoud verplaatsen: update 20 december',
			category: 'Technisch',
		})
		const description = String(sent[0].description)
		expect(description).toContain('Die nacht draait onze verkiezingsuitslag.')
		expect(description).toContain('Gepland onderhoud')
		expect(description).toContain('Update naar Nextcloud 33.0.2')
		expect(description).not.toContain('33.0.1')
	})

	test('Sanne agrees to the update, and the ticket names it', async ({
		page,
		request,
	}) => {
		// @e2e client-environment-status::the-client-agrees-to-an-update
		const sent = await signInAsSanne(page, request)
		await page.goto(address('/onderhoud-akkoord'))
		await expect(
			page.getByRole('heading', {
				level: 1,
				name: 'Akkoord geven op onderhoud',
			}),
		).toBeVisible()

		await send(page, 'update naar 33.0.2', 'Akkoord, Sanne de Boer.')

		await expect(page.getByTestId('contact-form-sent')).toContainText(
			'Je akkoord staat in een ticket.',
		)
		expect(sent).toHaveLength(1)
		expect(sent[0]).toMatchObject({
			title: 'Akkoord: update naar 33.0.2',
			category: 'Technisch',
		})
		const description = String(sent[0].description)
		expect(description).toContain('Akkoord, Sanne de Boer.')
		expect(description).toContain('Update naar Nextcloud 33.0.2')
	})

	test('Sanne asks to restore a folder, and a ticket names the folder and the back-up', async ({
		page,
		request,
	}) => {
		// @e2e client-environment-status::a-restore-becomes-a-ticket
		const sent = await signInAsSanne(page, request)
		await page.goto(address('/terugzetten'))
		await expect(
			page.getByRole('heading', {
				level: 1,
				name: 'Een bestand of map terugzetten',
			}),
		).toBeVisible()

		await send(
			page,
			'map Raadsstukken',
			'De map Gedeeld/Raadsstukken, uit de back-up van vannacht 02.14.',
		)

		await expect(page.getByTestId('contact-form-sent')).toContainText(
			'We melden in dat ticket wanneer het terug staat.',
		)
		expect(sent).toHaveLength(1)
		expect(sent[0]).toMatchObject({
			title: 'Terugzetten: map Raadsstukken',
			category: 'Technisch',
		})
		expect(String(sent[0].description)).toContain(
			'Gedeeld/Raadsstukken, uit de back-up van vannacht 02.14',
		)
	})

	test('Sanne asks for a settings change, and the ticket starts with the current settings', async ({
		page,
		request,
	}) => {
		// @e2e client-environment-status::the-client-asks-for-a-settings-change
		const sent = await signInAsSanne(page, request)
		await page.goto(address('/instellingen-wijzigen'))
		await expect(
			page.getByRole('heading', { level: 1, name: 'Instellingen wijzigen' }),
		).toBeVisible()

		await send(page, 'inloggen', 'Graag inloggen via onze eigen inlogdienst.')

		expect(sent).toHaveLength(1)
		expect(sent[0]).toMatchObject({
			title: 'Instelling wijzigen: inloggen',
			category: 'Technisch',
		})
		const description = String(sent[0].description)
		// One line per setting, under the heading, so the operator reads them.
		expect(description).toContain(
			'Huidige instellingen\nAdres van de werkplek: werkplek.noorderwaard.nl\n',
		)
		expect(description).toContain('Inlogdienst: Microsoft Entra ID')
	})
})
