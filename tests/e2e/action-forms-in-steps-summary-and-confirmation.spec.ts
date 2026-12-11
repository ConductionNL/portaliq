/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * An app's form on a site page, as a resident fills it in
 * (portal-contribution-contract, REQ-SMF-020 to REQ-SMF-024 and the answer
 * sentence): the Woo request in four steps with its progress list and its
 * review, a field the app requires marked and refused with the app's own
 * words, the server's refusal of an empty required field worded by the site,
 * the answers summed up in one sentence (a missing answer, a date answer),
 * the confirmation that leaves out a sentence without a value, and no
 * "Opslaan en later verdergaan" where no draft can be kept.
 *
 * What is real: the Zuiddrecht example site (`occ portaliq:example-site:install
 * zuiddrecht`, done by ci-seed.sh), the signed-in shell, the dev login, the
 * site's form, its steps, review, error summary and confirmation.
 *
 * What is routed: the contributions answer, so each scenario carries exactly
 * the action it names, in the shape the server's normaliser hands the site
 * (the normalising itself is PHPUnit's: RequiredFieldsNormaliserTest and the
 * steps normaliser's tests), and the create or forward the form sends, so
 * nothing is written on the instance.
 *
 * The clock is fixed on Monday 5 October 2026, the day the scenarios name.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test action-forms-in-steps-summary-and-confirmation
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-run-in-steps-with-a-review-a-draft-and-a-confirmation-req-smf-020
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-name-its-required-fields-req-smf-023
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-server-must-refuse-a-submit-that-leaves-a-required-field-empty-req-smf-024
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-draft-of-a-create-action-must-be-the-record-itself-in-status-draft-and-only-its-residents-req-smf-021
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-create-or-endpoint-action-may-word-its-own-confirmation-req-smf-022
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-action-may-sum-up-the-answers-in-one-sentence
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

/** The app whose page carries the form. */
const APP = 'dossiq'
/** The contributed page, at /mijn/dossiq/regelen. */
const PAGE_ID = 'regelen'

/** The four steps of the Woo request, the last one the review. */
const WOO_STEPS = [
	{ id: 'vraag', title: 'Uw vraag', fields: ['onderwerp', 'omschrijving'] },
	{
		id: 'periode',
		title: 'Periode en documenten',
		fields: ['periodeVan', 'periodeTot', 'documentSoorten'],
	},
	{ id: 'gegevens', title: 'Uw gegevens', fields: ['verzoekerNaam', 'verzoekerEmail'] },
	{ id: 'controleren', title: 'Controleren en versturen', review: true },
]

const WOO_FIELD_CONFIGS = {
	onderwerp: { label: 'Waar gaat uw verzoek over?', required: true },
	omschrijving: { label: 'Welke informatie wilt u hebben?', size: 'large' },
	periodeVan: { label: 'Vanaf welke datum zoekt u informatie?', input: 'date' },
	periodeTot: { label: 'Tot en met welke datum?', input: 'date' },
	documentSoorten: { label: 'Welke documenten zoekt u?', input: 'select' },
	verzoekerNaam: { label: 'Uw naam' },
	verzoekerEmail: { label: 'Uw e-mailadres' },
}

const WOO_OPTIONS = {
	documentSoorten: {
		type: 'static',
		options: [
			{ value: 'besluiten', label: 'Besluiten en vergunningen' },
			{ value: 'rapporten', label: 'Rapporten en adviezen' },
		],
	},
}

/** dossiq's `startWooVerzoekAlgemeen`: a create in four steps with a draft. */
const WOO_CREATE = {
	id: 'startWooVerzoekAlgemeen',
	type: 'create',
	label: 'Informatie opvragen (Woo-verzoek)',
	register: 'dossiq',
	schema: 'case',
	fields: [
		'onderwerp',
		'omschrijving',
		'periodeVan',
		'periodeTot',
		'documentSoorten',
		'verzoekerNaam',
		'verzoekerEmail',
	],
	requiredFields: ['onderwerp'],
	fieldConfigs: WOO_FIELD_CONFIGS,
	optionsProviders: WOO_OPTIONS,
	steps: WOO_STEPS,
	draft: { retentionDays: 30 },
	confirmation: {
		title: 'Wij hebben uw Woo-verzoek ontvangen',
		body: 'Uw zaaknummer is {identifier}. U krijgt uiterlijk {deadline} antwoord.',
		next: 'U vindt uw verzoek onder Mijn zaken.',
	},
	submitLabel: 'Verzoek versturen',
}

/** dossiq's `startWooVerzoek`: the same steps, forwarded to dossiq's endpoint. */
const WOO_ENDPOINT = {
	...WOO_CREATE,
	id: 'startWooVerzoek',
	type: undefined,
	register: undefined,
	schema: undefined,
	endpoint: '/index.php/apps/dossiq/api/portal/woo-verzoek',
	method: 'POST',
}

/** learniq's `bookConferenceSlot`: one page, the time required in learniq's words. */
const BOOK_SLOT = {
	id: 'bookConferenceSlot',
	type: 'create',
	label: 'Een gesprekstijd kiezen',
	register: 'learniq',
	schema: 'conference-signup',
	fields: ['learnerRef', 'slotId', 'notes'],
	requiredFields: ['learnerRef', 'slotId'],
	fieldConfigs: {
		learnerRef: { label: 'Kind', input: 'select', required: true },
		slotId: {
			label: 'Tijd',
			input: 'select',
			required: true,
			requiredMessage: 'Kies een tijd',
		},
		notes: { label: 'Wilt u nog iets kwijt?' },
	},
	optionsProviders: {
		learnerRef: { type: 'static', options: [{ value: 'sami', label: 'Sami' }] },
		slotId: {
			type: 'static',
			options: [
				{ value: 's-1', label: 'dinsdag 13 oktober 19:00' },
				{ value: 's-2', label: 'dinsdag 13 oktober 19:15' },
			],
		},
	},
	submitLabel: 'Tijd boeken',
}

/** An absence report that sums up its answers (the answer sentence). */
const REPORT_ABSENT = {
	id: 'reportAbsence',
	type: 'create',
	label: 'Ziek melden',
	register: 'learniq',
	schema: 'absence',
	fields: ['learner', 'when', 'reason'],
	fieldConfigs: {
		learner: { label: 'Kind', input: 'select' },
		when: { label: 'Wanneer', input: 'select' },
		reason: { label: 'Reden', input: 'select' },
	},
	optionsProviders: {
		learner: { type: 'static', options: [{ value: 'sami', label: 'Sami' }] },
		when: {
			type: 'static',
			options: [
				{ value: 'today', label: 'Vandaag' },
				{ value: 'tomorrow', label: 'Morgen' },
			],
		},
		reason: {
			type: 'static',
			options: [
				{ value: 'sick', label: 'Ziek' },
				{ value: 'doctor', label: 'Naar de dokter' },
			],
		},
	},
	answerSummary: {
		label: 'U meldt',
		template: '{learner} is {when} {reason}.',
		phrases: { when: { today: 'vandaag de hele dag' }, reason: { sick: 'ziek' } },
	},
	submitLabel: 'Ziekmelding versturen',
}

/** The same sentence over a date answer without a phrase. */
const REPORT_ON_A_DAY = {
	...REPORT_ABSENT,
	id: 'reportAbsenceOnADay',
	fieldConfigs: {
		...REPORT_ABSENT.fieldConfigs,
		when: { label: 'Op welke dag', input: 'date' },
	},
	optionsProviders: {
		learner: REPORT_ABSENT.optionsProviders.learner,
		reason: REPORT_ABSENT.optionsProviders.reason,
	},
	answerSummary: {
		label: 'U meldt',
		template: '{learner} is {when} {reason}.',
		phrases: { reason: { sick: 'ziek' } },
	},
}

/** A question form whose manifest does not yet mark `onderwerp` required. */
const OLDER_QUESTION = {
	id: 'askQuestion',
	type: 'create',
	label: 'Stel een vraag',
	register: 'dossiq',
	schema: 'question',
	fields: ['onderwerp', 'vraag'],
	fieldConfigs: {
		onderwerp: { label: 'Onderwerp' },
		vraag: { label: 'Uw vraag', size: 'large' },
	},
	submitLabel: 'Vraag versturen',
}

interface Opened {
	/** The bodies the form sent. */
	sent: Array<Record<string, unknown>>
}

interface Answer {
	status: number
	body: Record<string, unknown>
}

/**
 * Sign a resident in and open the page carrying one action's form.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param action The action, in the shape the server's normaliser hands the site.
 * @param answer What the create or forward answers.
 * @return What the form sent.
 */
async function openForm(
	page: Page,
	request: APIRequestContext,
	action: Record<string, unknown>,
	answer: Answer = { status: 201, body: { object: { id: 'o-1' } } },
): Promise<Opened> {
	const token = await devLogin(request, `subject-steps-${Date.now()}`, AUDIENCE, ORGANISATION)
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

	const params = new URLSearchParams({ portal: PORTAL, route: `/mijn/${APP}/${PAGE_ID}` })
	await page.goto(`${SITE_PATH}?${params.toString()}`)
	await expect(page.getByTestId('schema-form')).toBeVisible()
	return { sent }
}

test.describe('the Woo request in steps', () => {
	test('the form shows step 1 of 4 and a progress list of four steps', async ({ page, request }) => {
		// @e2e portal-contribution-contract::the-woo-request-in-four-steps
		await openForm(page, request, WOO_CREATE)
		const form = page.getByTestId('schema-form')
		await expect(form.getByTestId('schema-form-step-heading')).toHaveText('Stap 1 van 4: uw vraag')
		const steps = form.getByTestId('form-progress-list').locator('li')
		await expect(steps).toHaveCount(4)
		await expect(steps.nth(0)).toContainText('Uw vraag')
		await expect(steps.nth(1)).toContainText('Periode en documenten')
		await expect(steps.nth(2)).toContainText('Uw gegevens')
		await expect(steps.nth(3)).toContainText('Controleren en versturen')
		await expect(form.getByLabel('Waar gaat uw verzoek over?')).toBeVisible()
		await expect(form.getByLabel('Vanaf welke datum zoekt u informatie?')).toHaveCount(0)
	})

	test('the review step carries no fields and reads the answers back', async ({ page, request }) => {
		// @e2e portal-contribution-contract::a-review-step-carries-no-fields
		await openForm(page, request, WOO_CREATE)
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Waar gaat uw verzoek over?').fill('Windparken')
		await form.getByTestId('schema-form-next').click()
		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 2 van 4: periode en documenten',
		)
		await form.getByTestId('schema-form-next').click()
		await form.getByLabel('Uw naam').fill('Sanne de Vries')
		await form.getByTestId('schema-form-next').click()

		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 4 van 4: controleren en versturen',
		)
		await expect(form.getByTestId('review-list')).toBeVisible()
		await expect(form.locator('input, textarea, select')).toHaveCount(0)
		await expect(form.getByTestId('review-answer-onderwerp')).toContainText('Windparken')
		await expect(form.getByTestId('review-answer-verzoekerNaam')).toContainText('Sanne de Vries')
		await expect(form.getByTestId('schema-form-submit')).toHaveText('Verzoek versturen')
	})
})
