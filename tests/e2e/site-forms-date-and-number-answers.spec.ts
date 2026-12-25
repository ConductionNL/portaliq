/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-forms: a date asked as Dag, Maand and Jaar, and a number field, as a
 * resident types them into an app's form on a site page. The Woo request's
 * second step carries the date group "Vanaf welke datum zoekt u informatie?";
 * a one-page action carries the number field "Uren die je goedkeurt".
 *
 * What is real: the Zuiddrecht example site (ci-seed.sh), the signed-in shell,
 * the dev login, the site's form, its date group, its steps and its error
 * summary. What is routed: the contributions answer, so each test carries the
 * action it names in the shape the server's normaliser hands the site, and
 * any create or forward the form sends, so nothing is written on the instance
 * and a send that should not happen is counted.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-forms-date-and-number-answers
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

const START = 'Vanaf welke datum zoekt u informatie?'

/** dossiq's Woo request in four steps; step 2 asks the period as date groups. */
const WOO = {
	id: 'startWooVerzoekAlgemeen',
	type: 'create',
	label: 'Informatie opvragen (Woo-verzoek)',
	register: 'dossiq',
	schema: 'case',
	fields: ['onderwerp', 'periodeVan', 'periodeTot', 'verzoekerNaam'],
	requiredFields: ['onderwerp'],
	fieldConfigs: {
		onderwerp: { label: 'Waar gaat uw verzoek over?', required: true },
		periodeVan: { label: START, input: 'date' },
		periodeTot: { label: 'Tot en met welke datum?', input: 'date' },
		verzoekerNaam: { label: 'Uw naam' },
	},
	steps: [
		{ id: 'vraag', title: 'Uw vraag', fields: ['onderwerp'] },
		{ id: 'periode', title: 'Periode', fields: ['periodeVan', 'periodeTot'] },
		{ id: 'gegevens', title: 'Uw gegevens', fields: ['verzoekerNaam'] },
		{ id: 'controleren', title: 'Controleren en versturen', review: true },
	],
	submitLabel: 'Verzoek versturen',
}

/** A one-page action whose schema declares a number: the server hands the site `valueType: number`. */
const HOURS = {
	id: 'approveHourWeek',
	type: 'create',
	label: 'Uren goedkeuren',
	register: 'learniq',
	schema: 'hour-week',
	fields: ['hoursApproved'],
	requiredFields: [],
	fieldConfigs: {
		hoursApproved: { label: 'Uren die je goedkeurt', valueType: 'number' },
	},
	submitLabel: 'Goedkeuren',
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
		`subject-dates-${Date.now()}`,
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

/**
 * Open the Woo request on its period step.
 *
 * @param page The page.
 * @param request The request fixture.
 * @return The bodies the form sent.
 */
async function onPeriodStep(page: Page, request: APIRequestContext) {
	const sent = await openForm(page, request, WOO)
	const form = page.getByTestId('schema-form')
	await form.getByLabel('Waar gaat uw verzoek over?').fill('Windparken')
	await form.getByTestId('schema-form-next').click()
	await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
		'Stap 2 van 4: periode',
	)
	return sent
}

/** The Dag, Maand and Jaar boxes of the first date group on the page. */
function startGroup(page: Page) {
	const group = page.getByTestId('date-group').first()
	return {
		day: group.getByLabel('Dag', { exact: true }),
		month: group.getByLabel('Maand', { exact: true }),
		year: group.getByLabel('Jaar', { exact: true }),
	}
}

test.describe('site forms: a date as Dag, Maand and Jaar', () => {
	test('31 February does not advance the step and the summary names the date field', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::31-february-is-refused
		const sent = await onPeriodStep(page, request)
		const form = page.getByTestId('schema-form')
		const { day, month, year } = startGroup(page)
		await day.fill('31')
		await month.fill('2')
		await year.fill('2026')
		await form.getByTestId('schema-form-next').click()

		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 2 van 4: periode',
		)
		const summary = page.getByRole('link', {
			name: `${START}: vul een geldige datum in, bijvoorbeeld 1 3 2026.`,
		})
		await expect(summary).toBeVisible()
		expect(sent).toHaveLength(0)
	})

	test('the summary link of a date group lands on Dag, and the message stays under the group', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::a-link-to-a-field-group-focuses-its-first-input
		await onPeriodStep(page, request)
		const form = page.getByTestId('schema-form')
		const { day, month, year } = startGroup(page)
		await day.fill('31')
		await month.fill('2')
		await year.fill('2026')
		await form.getByTestId('schema-form-next').click()

		const message = `${START}: vul een geldige datum in, bijvoorbeeld 1 3 2026.`
		await page.getByRole('link', { name: message }).click()
		await expect(day).toBeFocused()

		// The question's fieldset carries the description; its message stays inside it.
		const question = page.getByRole('group', {
			name: new RegExp(`^${START.replace('?', '\\?')}`),
		})
		await expect(question.getByText(message, { exact: true })).toBeVisible()
		const describedBy = (await question.getAttribute('aria-describedby')) ?? ''
		const ids = describedBy.split(/\s+/).filter(Boolean)
		expect(ids.length).toBeGreaterThan(0)
		const texts = await Promise.all(
			ids.map((id) => page.locator(`[id="${id}"]`).textContent()),
		)
		expect(texts.some((text) => (text ?? '').includes(message))).toBe(true)
	})

	test('a whole date pasted into Dag is split over the three boxes, focus on Jaar', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::pasting-a-date-into-dag
		await onPeriodStep(page, request)
		const { day, month, year } = startGroup(page)
		await day.focus()
		await day.evaluate((box: HTMLInputElement) => {
			const data = new DataTransfer()
			data.setData('text/plain', '01-01-2026')
			box.dispatchEvent(
				new ClipboardEvent('paste', {
					clipboardData: data,
					bubbles: true,
					cancelable: true,
				}),
			)
		})
		await expect(day).toHaveValue('01')
		await expect(month).toHaveValue('01')
		await expect(year).toHaveValue('2026')
		await expect(year).toBeFocused()

		// The value is the ISO date: the review reads it back as 1 januari 2026.
		const form = page.getByTestId('schema-form')
		await form.getByTestId('schema-form-next').click()
		await form.getByTestId('schema-form-next').click()
		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 4 van 4: controleren en versturen',
		)
		await expect(form).toContainText('1 januari 2026')
	})

	test('two digits in Dag move on to Maand; one digit in Maand stays there', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::typing-moves-on-after-two-digits
		await onPeriodStep(page, request)
		const { day, month } = startGroup(page)
		await day.focus()
		await page.keyboard.type('15')
		await expect(day).toHaveValue('15')
		await expect(month).toBeFocused()
		await page.keyboard.type('7')
		await expect(month).toHaveValue('7')
		await expect(month).toBeFocused()
	})
})

test.describe('site forms: a number field', () => {
	test('a word in a number field is refused before anything is sent', async ({
		page,
		request,
	}) => {
		// @e2e site-forms::a-word-in-a-number-field
		const sent = await openForm(page, request, HOURS)
		const form = page.getByTestId('schema-form')
		const hours = form.getByLabel('Uren die je goedkeurt')
		await hours.fill('acht')
		await form.getByRole('button', { name: 'Goedkeuren' }).click()

		const message =
			'Uren die je goedkeurt: vul een getal in, bijvoorbeeld 8 of 7,5.'
		await expect(form.getByText(message).first()).toBeVisible()
		expect(sent).toHaveLength(0)
	})
})
