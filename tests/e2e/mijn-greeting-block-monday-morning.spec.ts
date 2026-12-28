/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The overview's greeting block (portal-contribution-contract, "A greeting
 * block opens the overview"): Fatima signs in at 8.30 on Monday 5 October
 * 2026 and /mijn opens with the school's home page, whose greeting names the
 * absence action. The screen reads the date, "Goedemorgen, Fatima" as its one
 * heading, and offers "Afwezig melden", which opens the absence form.
 *
 * What is real: the zuiddrecht site, the dev sign-in and the site's own
 * normalising of the page. What is routed: learniq's contribution (a home page
 * with a greeting block and the create action it names) and the session's
 * name, in the shapes the portal's routes answer. The page's clock is fixed on
 * the scenario's morning, and the session's expiry is moved onto that clock so
 * the idle timer does not sign out at once.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-greeting-block-monday-morning
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-greeting-block-opens-the-overview
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	timezoneId: 'Europe/Amsterdam',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

const ABSENCE = {
	id: 'createExcuseRequest',
	type: 'create',
	label: 'Afwezig melden',
	register: 'learniq',
	schema: 'excuse-request',
	fields: ['reason'],
	requiredFields: ['reason'],
	fieldConfigs: { reason: { label: 'Reden' } },
}

const ABSENCES = {
	id: 'absences',
	register: 'learniq',
	schema: 'excuse-request',
	kind: 'list',
	label: 'Afmeldingen',
	fields: ['reason', 'date'],
}

/**
 * Sign Fatima in on the given moment and open /mijn with the school's home page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param now The page's clock.
 * @param greeting The greeting block.
 * @return What the site sent as a create.
 */
async function openHome(
	page: Page,
	request: APIRequestContext,
	now: Date,
	greeting: Record<string, unknown>,
): Promise<{ sent: Array<Record<string, unknown>> }> {
	await page.clock.install({ time: now })
	const seconds = Math.floor(now.getTime() / 1000)
	await page.route('**/portal/api/session', async (route: Route) => {
		if (route.request().method() !== 'GET') {
			return route.fallback()
		}
		const response = await route.fetch()
		const body = response.ok() ? await response.json() : {}
		return route.fulfill({
			response,
			json: {
				...body,
				displayName: 'Fatima El Amrani',
				expiresAt: seconds + 3600,
				hardExpiresAt: seconds + 8 * 3600,
			},
		})
	})
	const token = await devLogin(
		request,
		`subject-fatima-${Date.now()}`,
		'citizen',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'learniq',
						collections: [ABSENCES],
						actions: [ABSENCE],
						pages: [
							{
								id: 'thuis',
								label: 'Overzicht',
								home: true,
								blocks: [
									greeting,
									{
										type: 'collection',
										collection: 'absences',
										label: 'Afmeldingen',
									},
								],
							},
						],
					},
				],
			},
		}),
	)
	// A create is answered here, whichever path the site sends it on; reads
	// of the absences answer an empty list.
	const sent: Array<Record<string, unknown>> = []
	const answer = async (route: Route) => {
		const method = route.request().method()
		if (method === 'GET') {
			return route.fulfill({ json: { objects: [] } })
		}
		const body = (route.request().postDataJSON() ?? {}) as Record<
			string,
			unknown
		>
		sent.push(body)
		return route.fulfill({ status: 201, json: { id: 'ex-new', ...body } })
	}
	await page.route('**/portal/api/collections/learniq/**', answer)
	await page.route('**/portal/api/actions/**', answer)
	const params = new URLSearchParams({ portal: PORTAL, route: '/mijn' })
	await page.goto(`${SITE_PATH}?${params.toString()}`)
	await expect(page.getByTestId('mijn-greeting')).toBeVisible()
	return { sent }
}

test.describe('the greeting block opens the overview', () => {
	test('Monday morning on /mijn: the date, Goedemorgen Fatima as the one heading, and Afwezig melden', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::monday-morning-on-mijn
		const { sent } = await openHome(
			page,
			request,
			new Date('2026-10-05T08:30:00+02:00'),
			{
				type: 'greeting',
				label: 'Afwezig melden',
				action: 'createExcuseRequest',
			},
		)
		const greeting = page.getByTestId('mijn-greeting')
		await expect(greeting.getByTestId('mijn-greeting-date')).toHaveText(
			'Maandag 5 oktober 2026',
		)
		const heading = greeting.getByRole('heading', { level: 1 })
		await expect(heading).toHaveText('Goedemorgen, Fatima')
		await expect(heading).toHaveAttribute('id', 'site-account-title')
		// One heading at the top: the greeting is the screen's heading, the
		// shell's own greeting does not also show.
		await expect(page.locator('main h1, .pq-site h1')).toHaveCount(1)
		await expect(page.getByTestId('site-account-title')).toHaveCount(1)

		const button = greeting.getByRole('button', { name: 'Afwezig melden' })
		await expect(button).toBeVisible()
		await button.click()
		const form = page.getByTestId('schema-form')
		await expect(form).toBeVisible()
		await form.getByLabel(/Reden/).fill('Ziek')
		await form
			.getByRole('button', {
				name: /versturen|verzenden|Opslaan|Indienen|melden/i,
			})
			.last()
			.click()
		await expect.poll(() => sent.length).toBeGreaterThan(0)
		expect(sent[0].reason).toBe('Ziek')
	})

	test('the hour picks the words: Goedemiddag after noon', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::monday-morning-on-mijn
		await openHome(page, request, new Date('2026-10-05T14:10:00+02:00'), {
			type: 'greeting',
		})
		await expect(
			page.getByTestId('mijn-greeting').getByRole('heading', { level: 1 }),
		).toHaveText('Goedemiddag, Fatima')
	})

	test('the hour picks the words: Goedenavond after six', async ({
		page,
		request,
	}) => {
		await openHome(page, request, new Date('2026-10-05T19:30:00+02:00'), {
			type: 'greeting',
		})
		await expect(
			page.getByTestId('mijn-greeting').getByRole('heading', { level: 1 }),
		).toHaveText('Goedenavond, Fatima')
	})

	test('a call to action that does not resolve is dropped and the greeting stays', async ({
		page,
		request,
	}) => {
		await openHome(page, request, new Date('2026-10-05T08:30:00+02:00'), {
			type: 'greeting',
			label: 'Afwezig melden',
			action: 'noSuchAction',
		})
		const greeting = page.getByTestId('mijn-greeting')
		await expect(greeting.getByRole('heading', { level: 1 })).toHaveText(
			'Goedemorgen, Fatima',
		)
		await expect(
			greeting.getByRole('button', { name: 'Afwezig melden' }),
		).toHaveCount(0)
		await expect(greeting.getByTestId('mijn-greeting-action')).toHaveCount(0)
	})
})
