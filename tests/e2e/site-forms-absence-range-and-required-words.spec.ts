/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-forms: the guardian's absence form as learniq contributes it. "Wanneer?"
 * is a dateChoices question that fills a range (`rangeEnd: dateTo`, left open
 * for an illness), the kind of absence is required without its own words, and
 * the explanation is optional. "Vandaag" is
 * the real day in Europe/Amsterdam; the range dates are typed.
 *
 * What is real: the Zuiddrecht example site (ci-seed.sh), the signed-in shell,
 * the dev login, the site's form, its date group, its steps and its error
 * summary. What is routed: the contributions answer, so each test carries the
 * action it names in the shape the server's normaliser hands the site, and
 * any create or forward the form sends, so nothing is written on the instance
 * and a send that should not happen is counted.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-forms-absence-range-and-required-words
 *
 * @spec openspec/specs/site-forms/spec.md
 */

import type { APIRequestContext, Locator, Page, Route } from '@playwright/test'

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

/** Today in Europe/Amsterdam as yyyy-mm-dd, the day the card "Vandaag" sends. */
const TODAY = new Intl.DateTimeFormat('en-CA', {
	timeZone: 'Europe/Amsterdam',
}).format(new Date())

const APP = 'learniq'
const PAGE_ID = 'afwezig'

/** learniq's absence action: a range question, a required kind, an optional note. */
const ABSENCE = {
	id: 'reportAbsence',
	type: 'create',
	label: 'Afwezigheid melden',
	register: 'learniq',
	schema: 'absence',
	fields: ['reasonKind', 'dateFrom', 'dateTo', 'reason'],
	requiredFields: ['reasonKind', 'dateFrom'],
	fieldConfigs: {
		reasonKind: { label: 'Soort afwezigheid', input: 'select', required: true },
		dateFrom: {
			label: 'Wanneer?',
			input: 'date',
			widget: 'dateChoices',
			required: true,
			rangeEnd: 'dateTo',
			openEndWhen: { field: 'reasonKind', values: ['illness'] },
		},
		dateTo: { label: 'Tot en met welke dag?', input: 'date' },
		reason: { label: 'Wilt u iets toelichten?', size: 'large' },
	},
	optionsProviders: {
		reasonKind: {
			type: 'static',
			options: [
				{ value: 'illness', label: 'Ziek' },
				{ value: 'doctor', label: 'Dokter of tandarts' },
			],
		},
	},
	steps: [
		{
			id: 'melding',
			title: 'Uw melding',
			fields: ['reasonKind', 'dateFrom', 'dateTo', 'reason'],
		},
		{ id: 'controleren', title: 'Controleren en versturen', review: true },
	],
	submitLabel: 'Melding versturen',
}

/**
 * Sign a resident in and open the page carrying one action's form.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param action The action.
 * @return The bodies the form sent.
 */
async function openForm(
	page: Page,
	request: APIRequestContext,
	action: Record<string, unknown>,
): Promise<Array<Record<string, unknown>>> {
	const token = await devLogin(
		request,
		`subject-absence-${Date.now()}`,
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
		await route.fulfill({ status: 201, json: { object: { id: 'o-1' } } })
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

/** The form, its kind select and its "Wanneer?" question. */
function absenceForm(page: Page) {
	const form = page.getByTestId('schema-form')
	return {
		form,
		kind: form.getByLabel('Soort afwezigheid'),
		when: form.getByTestId('date-choices'),
	}
}

/**
 * Type a date into a Dag, Maand and Jaar group.
 *
 * @param group The date group.
 * @param day Dag.
 * @param month Maand.
 * @param year Jaar.
 */
async function typeDate(group: Locator, day: string, month: string, year: string) {
	await group.getByLabel('Dag', { exact: true }).fill(day)
	await group.getByLabel('Maand', { exact: true }).fill(month)
	await group.getByLabel('Jaar', { exact: true }).fill(year)
}

/**
 * Go to the review and send.
 *
 * @param page The page.
 */
async function reviewAndSend(page: Page) {
	const { form } = absenceForm(page)
	await form.getByTestId('schema-form-next').click()
	await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
		'Stap 2 van 2: controleren en versturen',
	)
	await form.getByRole('button', { name: 'Melding versturen' }).click()
}

test.describe('site forms: "Wanneer?" fills a range', () => {
	test('a dentist visit today sends today as the first and the last day', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::sami-is-at-the-dentist-today
		const sent = await openForm(page, request, ABSENCE)
		const { kind, when } = absenceForm(page)
		await kind.selectOption({ label: 'Dokter of tandarts' })
		await when.getByText('Vandaag', { exact: true }).click()
		await reviewAndSend(page)
		await expect.poll(() => sent.length).toBe(1)
		expect(sent[0]).toMatchObject({
			dateFrom: TODAY,
			dateTo: TODAY,
		})
	})

	test('an illness that started today leaves the last day out', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::sami-is-ill-and-not-better-yet
		const sent = await openForm(page, request, ABSENCE)
		const { kind, when } = absenceForm(page)
		await kind.selectOption({ label: 'Ziek' })
		await when.getByText('Vandaag', { exact: true }).click()
		await reviewAndSend(page)
		await expect.poll(() => sent.length).toBe(1)
		expect(sent[0]).toMatchObject({ dateFrom: TODAY })
		expect(sent[0]).not.toHaveProperty('dateTo')
	})

	test('several days send the last day, and the review reads "tot en met"', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::three-days-away
		const sent = await openForm(page, request, ABSENCE)
		const { form, kind, when } = absenceForm(page)
		await kind.selectOption({ label: 'Dokter of tandarts' })
		await when.getByTestId('date-choices-several').click()
		const range = when.getByTestId('date-choices-range')
		await typeDate(range.getByTestId('date-group').nth(0), '5', '10', '2026')
		await typeDate(range.getByTestId('date-group').nth(1), '7', '10', '2026')
		await form.getByTestId('schema-form-next').click()
		await expect(form).toContainText('5 oktober 2026 tot en met 7 oktober 2026')
		await form.getByRole('button', { name: 'Melding versturen' }).click()
		await expect.poll(() => sent.length).toBe(1)
		expect(sent[0]).toMatchObject({
			dateFrom: '2026-10-05',
			dateTo: '2026-10-07',
		})
	})

	test('a last day before the first is refused on the question, nothing is sent', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::the-last-day-before-the-first
		const sent = await openForm(page, request, ABSENCE)
		const { form, kind, when } = absenceForm(page)
		await kind.selectOption({ label: 'Dokter of tandarts' })
		await when.getByTestId('date-choices-several').click()
		const range = when.getByTestId('date-choices-range')
		await typeDate(range.getByTestId('date-group').nth(0), '7', '10', '2026')
		await typeDate(range.getByTestId('date-group').nth(1), '5', '10', '2026')
		await form.getByTestId('schema-form-next').click()
		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 1 van 2: uw melding',
		)
		const question = page.getByRole('group', { name: /^Wanneer\?/ })
		await expect(question).toContainText(/laatste dag.*eerste dag/i)
		expect(sent).toHaveLength(0)
	})
})

test.describe('site forms: required and optional words', () => {
	test('a required field without its own words keeps the generic message', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::without-its-own-words-the-field-keeps-the-generic-message
		const sent = await openForm(page, request, ABSENCE)
		const { form, when } = absenceForm(page)
		await when.getByText('Vandaag', { exact: true }).click()
		await form.getByTestId('schema-form-next').click()
		await expect(
			page.getByRole('link', { name: 'Soort afwezigheid is verplicht.' }),
		).toBeVisible()
		expect(sent).toHaveLength(0)
	})

	test('the explanation is marked optional, no label has an asterisk, the form explains it', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::the-explanation-is-optional
		await openForm(page, request, ABSENCE)
		const { form } = absenceForm(page)
		await expect(
			form.getByText('Wilt u iets toelichten? (niet verplicht)'),
		).toBeVisible()
		await expect(form.locator('label, legend')).not.toContainText(['*'])
		await expect(form).toContainText(
			'Een veld zonder "niet verplicht" moet u invullen.',
		)
	})
})
