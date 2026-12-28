/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-forms: drafts of the Woo request. Reopening a form with a live draft
 * and choosing "Opnieuw beginnen" discards the draft and empties the fields;
 * dossiq's endpoint action, which declares a draft it cannot keep, asks the
 * drafts endpoint nothing and offers no "Opslaan en later verdergaan".
 *
 * What is real: the Zuiddrecht example site (ci-seed.sh), the signed-in shell,
 * the dev login, the site's form, its date group, its steps and its error
 * summary. What is routed: the contributions answer, so each test carries the
 * action it names in the shape the server's normaliser hands the site, and the
 * drafts endpoint, so each draft call is counted and nothing is written.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-forms-drafts-start-again-and-endpoint
 *
 * @spec openspec/specs/site-forms/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1100 },
	timezoneId: 'Europe/Amsterdam',
	locale: 'nl-NL',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'citizen'

const APP = 'dossiq'
const PAGE_ID = 'regelen'

/** dossiq's Woo request as a stepped create that keeps drafts for 30 days. */
const WOO_CREATE = {
	id: 'startWooVerzoekAlgemeen',
	type: 'create',
	label: 'Informatie opvragen (Woo-verzoek)',
	register: 'dossiq',
	schema: 'case',
	fields: ['onderwerp', 'omschrijving'],
	requiredFields: ['onderwerp'],
	fieldConfigs: {
		onderwerp: { label: 'Waar gaat uw verzoek over?', required: true },
		omschrijving: { label: 'Welke informatie wilt u hebben?', size: 'large' },
	},
	steps: [
		{ id: 'vraag', title: 'Uw vraag', fields: ['onderwerp', 'omschrijving'] },
		{ id: 'controleren', title: 'Controleren en versturen', review: true },
	],
	draft: { retentionDays: 30 },
	submitLabel: 'Verzoek versturen',
}

/** dossiq's `startWooVerzoek`: forwarded to its endpoint, so no draft can be kept. */
const WOO_ENDPOINT = {
	...WOO_CREATE,
	id: 'startWooVerzoek',
	type: undefined,
	register: undefined,
	schema: undefined,
	endpoint: '/index.php/apps/dossiq/api/portal/woo-verzoek',
	method: 'POST',
}

/** Sanne's saved Woo request. */
const SANNES_DRAFT = {
	id: 'c-draft-1',
	app: APP,
	action: WOO_CREATE.id,
	label: WOO_CREATE.label,
	answers: {
		onderwerp: 'Windparken',
		omschrijving: 'Alle vergunningen sinds 2024',
	},
	updatedAt: '2026-12-10T14:30:00+01:00',
	expiresAt: '2027-01-09T14:30:00+01:00',
}

/**
 * Sign a resident in, route one action and the drafts endpoint, open the form.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param action The action.
 * @param draft The resident's live draft, or null.
 * @return Every drafts request the page made, as `METHOD url`.
 */
async function openWithDrafts(
	page: Page,
	request: APIRequestContext,
	action: Record<string, unknown>,
	draft: Record<string, unknown> | null,
): Promise<string[]> {
	const token = await devLogin(
		request,
		`subject-drafts-${Date.now()}`,
		AUDIENCE,
		ORGANISATION,
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: APP,
						collections: [],
						actions: [action],
						pages: [
							{
								id: PAGE_ID,
								label: 'Regelen',
								blocks: [{ type: 'action', action: action.id }],
							},
						],
					},
				],
			},
		}),
	)
	const calls: string[] = []
	await page.route('**/portal/api/drafts**', async (route: Route) => {
		const method = route.request().method()
		calls.push(`${method} ${route.request().url()}`)
		if (method === 'DELETE') {
			await route.fulfill({ json: { deleted: true } })
			return
		}
		if (route.request().url().endsWith('/portal/api/drafts')) {
			await route.fulfill({ json: { drafts: draft ? [draft] : [] } })
			return
		}
		await route.fulfill({ json: draft ?? { found: false } })
	})
	const params = new URLSearchParams({
		portal: PORTAL,
		route: `/mijn/${APP}/${PAGE_ID}`,
	})
	await page.goto(`${SITE_PATH}?${params.toString()}`)
	await expect(page.getByTestId('schema-form')).toBeVisible()
	return calls
}

test.describe('site forms: drafts', () => {
	test('"Opnieuw beginnen" discards the live draft and leaves the fields empty', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::start-again
		const calls = await openWithDrafts(page, request, WOO_CREATE, SANNES_DRAFT)
		const dialog = page.getByTestId('form-resume-draft-dialog')
		await expect(dialog).toContainText('U was al bezig met dit formulier')
		await dialog.getByRole('button', { name: 'Opnieuw beginnen' }).click()

		await expect
			.poll(() => calls.filter((call) => call.startsWith('DELETE ')).length)
			.toBe(1)
		const form = page.getByTestId('schema-form')
		await expect(form.getByLabel('Waar gaat uw verzoek over?')).toHaveValue('')
		await expect(form.getByLabel('Welke informatie wilt u hebben?')).toHaveValue(
			'',
		)
	})

	test('an endpoint action asks the drafts endpoint nothing and offers no save for later', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::the-woo-request-form-opens-without-a-404
		const calls = await openWithDrafts(page, request, WOO_ENDPOINT, null)
		const form = page.getByTestId('schema-form')
		await expect(form.getByLabel('Waar gaat uw verzoek over?')).toBeVisible()
		// A draft lookup starts as the form mounts; give it time to show up.
		await page.waitForTimeout(1500)
		expect(calls.filter((call) => /\/portal\/api\/drafts\//.test(call))).toEqual(
			[],
		)
		await expect(page.getByText('Opslaan en later verdergaan')).toHaveCount(0)
		await expect(page.getByTestId('intake-draft-save-button')).toHaveCount(0)
	})
})
