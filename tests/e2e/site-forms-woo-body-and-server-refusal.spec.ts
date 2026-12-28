/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-forms: what the Woo request sends, and a server refusal. An unanswered
 * list, date or choice field stays out of the body, a chosen kind of document
 * goes as a list, and a field the server refuses lands in the error summary
 * and under the field.
 *
 * What is real: the Zuiddrecht example site (ci-seed.sh), the signed-in shell,
 * the dev login, the site's form, its date group, its steps and its error
 * summary. What is routed: the contributions answer, so each test carries the
 * action it names in the shape the server's normaliser hands the site, and
 * any create or forward the form sends, so nothing is written on the instance
 * and a send that should not happen is counted.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-forms-woo-body-and-server-refusal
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

/** dossiq's Woo request: `documentSoorten` maps to an array, the period to dates. */
const WOO = {
	id: 'startWooVerzoekAlgemeen',
	type: 'create',
	label: 'Informatie opvragen (Woo-verzoek)',
	register: 'dossiq',
	schema: 'case',
	fields: [
		'onderwerp',
		'periodeVan',
		'periodeTot',
		'documentSoorten',
		'verzoekerType',
	],
	requiredFields: ['onderwerp'],
	fieldMap: { documentSoorten: 'wooRequest.documentSoorten' },
	fieldConfigs: {
		onderwerp: { label: 'Waar gaat uw verzoek over?', required: true },
		periodeVan: {
			label: 'Vanaf welke datum zoekt u informatie?',
			input: 'date',
		},
		periodeTot: { label: 'Tot en met welke datum?', input: 'date' },
		documentSoorten: {
			label: 'Welke documenten zoekt u?',
			input: 'select',
			valueType: 'array',
		},
		verzoekerType: { label: 'U vraagt als', input: 'select' },
	},
	optionsProviders: {
		documentSoorten: {
			type: 'static',
			options: [
				{ value: 'besluiten', label: 'Besluiten en vergunningen' },
				{ value: 'rapporten', label: 'Rapporten en adviezen' },
			],
		},
		verzoekerType: {
			type: 'static',
			options: [
				{ value: 'burger', label: 'Inwoner' },
				{ value: 'bedrijf', label: 'Bedrijf' },
			],
		},
	},
	submitLabel: 'Verzoek versturen',
}

/** A question form with an e-mail address the server checks. */
const QUESTION = {
	id: 'askQuestion',
	type: 'create',
	label: 'Stel een vraag',
	register: 'dossiq',
	schema: 'question',
	fields: ['vraag', 'email'],
	requiredFields: ['vraag'],
	fieldConfigs: {
		vraag: { label: 'Uw vraag', required: true },
		email: { label: 'Uw e-mailadres', input: 'email' },
	},
	submitLabel: 'Vraag versturen',
}

/**
 * Sign a resident in and open the page carrying one action's form.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param action The action.
 * @param answer What the create answers.
 * @return The bodies the form sent.
 */
async function openForm(
	page: Page,
	request: APIRequestContext,
	action: Record<string, unknown>,
	answer: { status: number; body: Record<string, unknown> } = {
		status: 201,
		body: { object: { id: 'o-1' } },
	},
): Promise<Array<Record<string, unknown>>> {
	const token = await devLogin(
		request,
		`subject-woo-${Date.now()}`,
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
	const sent: Array<Record<string, unknown>> = []
	const answerIt = async (route: Route) => {
		const method = route.request().method()
		if (method !== 'POST' && method !== 'PUT') {
			await route.fallback()
			return
		}
		sent.push((route.request().postDataJSON() ?? {}) as Record<string, unknown>)
		await route.fulfill({ status: answer.status, json: answer.body })
	}
	await page.route('**/portal/api/collections/**', answerIt)
	await page.route('**/portal/api/forward/**', answerIt)
	await page.route('**/portal/api/actions/**', answerIt)

	const params = new URLSearchParams({
		portal: PORTAL,
		route: `/mijn/${APP}/${PAGE_ID}`,
	})
	await page.goto(`${SITE_PATH}?${params.toString()}`)
	await expect(page.getByTestId('schema-form')).toBeVisible()
	return sent
}

test.describe('site forms: what the Woo request sends', () => {
	test('only the subject filled: no list, date or choice field in the body', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::sanne-asks-for-information-without-choosing-a-kind-of-document
		const sent = await openForm(page, request, WOO)
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Waar gaat uw verzoek over?').fill('Windparken')
		await form.getByRole('button', { name: 'Verzoek versturen' }).click()
		await expect.poll(() => sent.length).toBe(1)
		expect(JSON.stringify(sent[0])).toContain('Windparken')
		for (const key of [
			'documentSoorten',
			'periodeVan',
			'periodeTot',
			'verzoekerType',
		]) {
			expect(JSON.stringify(sent[0])).not.toContain(`"${key}"`)
		}
	})

	test('one kind of document chosen goes as a list', async ({ page, request }) => {
		// @e2e site-forms::sanne-chooses-one-kind-of-document
		const sent = await openForm(page, request, WOO)
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Waar gaat uw verzoek over?').fill('Windparken')
		await form.getByLabel('Welke documenten zoekt u?').selectOption({
			label: 'Besluiten en vergunningen',
		})
		await form.getByRole('button', { name: 'Verzoek versturen' }).click()
		await expect.poll(() => sent.length).toBe(1)
		expect(JSON.stringify(sent[0])).toContain('"documentSoorten":["besluiten"]')
	})
})

test.describe('site forms: a server refusal', () => {
	test("the server's message for a field is a summary link and shows under the field", async ({
		page,
		request,
	}) => {
		// @e2e site-forms::a-server-refusal-lands-in-the-same-summary
		const refusal = 'Dit e-mailadres kunnen wij niet gebruiken.'
		const sent = await openForm(page, request, QUESTION, {
			status: 422,
			body: { errors: { email: refusal } },
		})
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Uw vraag').fill('Wanneer is het gemeentehuis open?')
		await form.getByLabel('Uw e-mailadres').fill('sanne@example.org')
		await form.getByRole('button', { name: 'Vraag versturen' }).click()
		await expect.poll(() => sent.length).toBe(1)

		const link = page.getByRole('link', { name: refusal })
		await expect(link).toBeVisible()
		await link.click()
		await expect(form.getByLabel('Uw e-mailadres')).toBeFocused()
		// Under the field: the field's own error element, `<id>-error`.
		const email = form.getByLabel('Uw e-mailadres')
		const id = await email.getAttribute('id')
		await expect(page.locator(`[id="${id}-error"]`)).toHaveText(refusal)
	})
})
