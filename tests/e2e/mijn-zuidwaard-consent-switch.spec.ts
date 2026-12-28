/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A two-state status drawn as a switch (portal-contribution-contract, "A rows
 * block may draw a two-state status as a switch"): on Mijn Zuidwaard, Wilma
 * Brands opens Mijn gegevens. Under it, shillinq's consents read the signed
 * ISDE mandate as a pill "Ondertekend", "Meekijken" as a checked switch with
 * "Aan" and "Foto van je installatie" as an unchecked switch with "Uit", as
 * board zuidwaard/PtAccount. Turning the photo's switch on runs `consentOn`
 * on that row, after which the switch reads checked with "Aan".
 *
 * What is real: the mijn-zuidwaard example site (installed through the admin
 * API when the instance lacks it), the dev sign-in, the details page and the
 * site's own resolving of row actions (`rowWhen`) and switches.
 *
 * What is routed, because shillinq is not on the test instance: shillinq's
 * contribution (`/portal/api/contributions`), a details section with the
 * consents as a rows block, Wilma's three consents
 * (`/portal/api/collections/shillinq/consent`) and the PATCH the switch
 * sends, which the route answers as the server would and remembers, so the
 * next read returns the photo switched on.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-zuidwaard-consent-switch
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-rows-block-may-draw-a-two-state-status-as-a-switch
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = 'mijn-zuidwaard'
const ADMIN = Buffer.from('admin:admin').toString('base64')

/** shillinq's consents, as its contribution declares the collection. */
const CONSENTS = {
	id: 'consents',
	register: 'shillinq',
	schema: 'consent',
	scopeField: 'client',
	label: 'Toestemmingen',
	listable: true,
	fields: ['title', 'summary', 'state'],
	fieldConfigs: {
		state: {
			valueLabels: { signed: 'Ondertekend', on: 'Aan', off: 'Uit' },
		},
	},
	rowActions: ['consentOn', 'consentOff'],
}

const CONSENT_ON = {
	id: 'consentOn',
	type: 'update',
	label: 'Aanzetten',
	register: 'shillinq',
	schema: 'consent',
	fields: [],
	set: { state: 'on' },
	rowWhen: { field: 'state', in: ['off'] },
}

const CONSENT_OFF = {
	id: 'consentOff',
	type: 'update',
	label: 'Uitzetten',
	register: 'shillinq',
	schema: 'consent',
	fields: [],
	set: { state: 'off' },
	rowWhen: { field: 'state', in: ['on'] },
}

/** Wilma's consents: a signed mandate, looking along on, the photo off. */
function wilmasConsents(): Array<Record<string, string>> {
	return [
		{
			id: 'consent-isde',
			title: 'Machtiging ISDE-subsidie',
			summary: 'Wij vragen de subsidie voor je aan.',
			state: 'signed',
		},
		{
			id: 'consent-look',
			title: 'Meekijken',
			summary: 'Een monteur kijkt op afstand mee met je warmtepomp.',
			state: 'on',
		},
		{
			id: 'consent-photo',
			title: 'Foto van je installatie',
			summary: 'Wij gebruiken de foto op onze website.',
			state: 'off',
		},
	]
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
 * Sign Wilma in with shillinq's consents routed; returns the writes the
 * switch sent, as `<id>?action=<action>` with the body.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param withActions Whether the collection offers its row actions.
 * @return The PATCH requests seen.
 */
async function signInAsWilma(
	page: Page,
	request: APIRequestContext,
	withActions = true,
): Promise<Array<{ id: string; action: string; body: unknown }>> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-zuidwaard-wilma-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)

	const rows = wilmasConsents()
	const writes: Array<{ id: string; action: string; body: unknown }> = []

	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'shillinq',
						collections: [
							withActions ? CONSENTS : { ...CONSENTS, rowActions: [] },
						],
						actions: withActions ? [CONSENT_ON, CONSENT_OFF] : [],
						pages: [
							{
								id: 'consentsOnDetails',
								label: 'Toestemmingen',
								menu: false,
								detailsSection: true,
								blocks: [
									{
										type: 'collection',
										collection: 'consents',
										label: 'Toestemmingen',
										display: 'rows',
										titleFields: ['title'],
										subtitleTemplate: '{summary}',
										statusField: 'state',
										switchValues: { on: 'on', off: 'off' },
									},
								],
							},
						],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/shillinq\/consent(\/[^?]+)?(\?.*)?$/,
		async (route: Route) => {
			const request = route.request()
			const url = new URL(request.url())
			const match = url.pathname.match(/\/consent\/([^/]+)$/)
			if (request.method() === 'PATCH' && match) {
				const id = decodeURIComponent(match[1])
				const action = url.searchParams.get('action') || ''
				writes.push({ id, action, body: request.postDataJSON() })
				const row = rows.find((r) => r.id === id)
				const set =
					action === 'consentOn'
						? CONSENT_ON.set
						: action === 'consentOff'
							? CONSENT_OFF.set
							: {}
				if (row) {
					Object.assign(row, set)
				}
				return route.fulfill({ json: { ...row } })
			}
			if (request.method() === 'GET' && !match) {
				return route.fulfill({
					json: { objects: rows.map((r) => ({ ...r })) },
				})
			}
			return route.fallback()
		},
	)
	return writes
}

/**
 * Open Mijn gegevens.
 *
 * @param page The page.
 */
async function openDetails(page: Page): Promise<void> {
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/details')}`,
	)
	await expect(page.getByText('Machtiging ISDE-subsidie')).toBeVisible()
}

test.describe('a two-state status drawn as a switch', () => {
	test('the mandate keeps its pill, the consents are switches, and the photo switch turns on', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::wilma-turns-on-the-photo-of-her-installation-with-a-switch
		const writes = await signInAsWilma(page, request)
		await openDetails(page)

		const section = page
			.getByTestId('details-section')
			.filter({ hasText: 'Machtiging ISDE-subsidie' })
		await expect(section).toHaveCount(1)

		// Only the two consents draw a switch; the signed mandate does not.
		const switches = section.getByRole('switch')
		await expect(switches).toHaveCount(2)

		const mandate = section
			.locator('li')
			.filter({ hasText: 'Machtiging ISDE-subsidie' })
		await expect(mandate.getByRole('switch')).toHaveCount(0)
		await expect(mandate).toContainText('Ondertekend')
		await expect(mandate.getByRole('button')).toHaveCount(0)

		const look = section.getByRole('switch', { name: 'Meekijken' })
		await expect(look).toHaveAttribute('aria-checked', 'true')
		await expect(
			section.locator('li').filter({ hasText: 'Meekijken' }),
		).toContainText('Aan')

		const photo = section.getByRole('switch', {
			name: 'Foto van je installatie',
		})
		const photoRow = section
			.locator('li')
			.filter({ hasText: 'Foto van je installatie' })
		await expect(photo).toHaveAttribute('aria-checked', 'false')
		await expect(photoRow).toContainText('Uit')
		await expect(photoRow).not.toContainText('Aan')
		// A switch row draws no row action buttons beside it.
		await expect(
			section.getByRole('button', { name: /Aanzetten|Uitzetten/ }),
		).toHaveCount(0)

		await photo.click()

		await expect.poll(() => writes.length).toBe(1)
		expect(writes[0].id).toBe('consent-photo')
		expect(writes[0].action).toBe('consentOn')
		await expect(photo).toHaveAttribute('aria-checked', 'true')
		await expect(photoRow).toContainText('Aan')
		await expect(look).toHaveAttribute('aria-checked', 'true')
	})

	test('a row that offers no action draws its switch disabled', async ({
		page,
		request,
	}) => {
		const writes = await signInAsWilma(page, request, false)
		await openDetails(page)
		const section = page
			.getByTestId('details-section')
			.filter({ hasText: 'Machtiging ISDE-subsidie' })
		const photo = section.getByRole('switch', {
			name: 'Foto van je installatie',
		})
		await expect(photo).toBeDisabled()
		await expect(photo).toHaveAttribute('aria-checked', 'false')
		expect(writes).toHaveLength(0)
	})
})
