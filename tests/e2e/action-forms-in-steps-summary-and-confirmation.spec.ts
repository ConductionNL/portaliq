/*!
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
	{
		id: 'gegevens',
		title: 'Uw gegevens',
		fields: ['verzoekerNaam', 'verzoekerEmail'],
	},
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
		phrases: {
			when: { today: 'vandaag de hele dag' },
			reason: { sick: 'ziek' },
		},
	},
	confirmation: { title: 'Uw ziekmelding is verstuurd' },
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
	const token = await devLogin(
		request,
		`subject-steps-${Date.now()}`,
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
	return { sent }
}

test.describe('the Woo request in steps', () => {
	test('the form shows step 1 of 4 and a progress list of four steps', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-woo-request-in-four-steps
		await openForm(page, request, WOO_CREATE)
		const form = page.getByTestId('schema-form')
		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 1 van 4: uw vraag',
		)
		const steps = form.getByTestId('form-progress-list').locator('li')
		await expect(steps).toHaveCount(4)
		await expect(steps.nth(0)).toContainText('Uw vraag')
		await expect(steps.nth(1)).toContainText('Periode en documenten')
		await expect(steps.nth(2)).toContainText('Uw gegevens')
		await expect(steps.nth(3)).toContainText('Controleren en versturen')
		await expect(form.getByLabel('Waar gaat uw verzoek over?')).toBeVisible()
		await expect(
			form.getByLabel('Vanaf welke datum zoekt u informatie?'),
		).toHaveCount(0)
	})

	test('the review step carries no fields and reads the answers back', async ({
		page,
		request,
	}) => {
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
		await expect(form.getByTestId('review-answer-onderwerp')).toContainText(
			'Windparken',
		)
		await expect(form.getByTestId('review-answer-verzoekerNaam')).toContainText(
			'Sanne de Vries',
		)
		await expect(form.getByTestId('schema-form-submit')).toHaveText(
			'Verzoek versturen',
		)
	})
})

test.describe('a field the app requires', () => {
	test("the site marks it and refuses it empty in the app's own words", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-site-marks-a-required-field
		const { sent } = await openForm(page, request, BOOK_SLOT)
		const form = page.getByTestId('schema-form')
		const slot = form.getByLabel('Tijd', { exact: true })
		await expect(slot).toHaveAttribute('aria-required', 'true')
		await expect(form.locator('label', { hasText: 'Tijd' })).not.toContainText(
			'niet verplicht',
		)
		await expect(
			form.locator('label', { hasText: 'Wilt u nog iets kwijt?' }),
		).toContainText('(niet verplicht)')

		await form.getByLabel('Kind', { exact: true }).selectOption('sami')
		await form.getByTestId('schema-form-submit').click()

		const summary = page.getByTestId('error-summary')
		await expect(summary).toBeVisible()
		const link = summary.getByTestId('error-summary-link-slotId')
		await expect(link).toHaveText(/Kies een tijd/)
		await link.click()
		await expect(slot).toBeFocused()
		expect(sent).toHaveLength(0)
	})

	test('a refusal without its own message is worded by the site, in the summary and under the field', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::without-its-own-message-the-entry-is-empty
		const { sent } = await openForm(page, request, OLDER_QUESTION, {
			status: 400,
			body: { error: 'required_missing', errors: { onderwerp: '' } },
		})
		const form = page.getByTestId('schema-form')
		await form
			.getByLabel('Uw vraag')
			.fill('Wanneer wordt het grofvuil opgehaald?')
		await form.getByTestId('schema-form-submit').click()

		expect(sent).toHaveLength(1)
		const summary = page.getByTestId('error-summary')
		await expect(summary.getByTestId('error-summary-link-onderwerp')).toHaveText(
			/Onderwerp is verplicht\./,
		)
		await expect(
			form.locator('.utrecht-form-field', {
				has: page.getByLabel('Onderwerp'),
			}),
		).toContainText('Onderwerp is verplicht.')
		await expect(page.getByTestId('schema-form-confirmation')).toHaveCount(0)
	})
})

test.describe('the answers in one sentence', () => {
	test('reporting a child absent shows the sentence above the send button and in the confirmation', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::reporting-a-child-absent
		await openForm(page, request, REPORT_ABSENT)
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Kind').selectOption('sami')
		await form.getByLabel('Wanneer').selectOption('today')
		await form.getByLabel('Reden').selectOption('sick')

		const summary = form.getByTestId('schema-form-summary')
		await expect(summary).toHaveAttribute('aria-live', 'polite')
		await expect(summary.locator('.pq-schema-form__summary-label')).toHaveText(
			'U meldt',
		)
		await expect(summary.locator('.pq-schema-form__summary-label')).toHaveCSS(
			'text-transform',
			'uppercase',
		)
		await expect(summary).toContainText('Sami is vandaag de hele dag ziek.')
		const above = await summary.evaluate((node) => {
			const button = document.querySelector(
				'[data-testid="schema-form-submit"]',
			)
			return Boolean(
				button
				&& node.compareDocumentPosition(button)
					& Node.DOCUMENT_POSITION_FOLLOWING,
			)
		})
		expect(above).toBe(true)

		await form.getByTestId('schema-form-submit').click()
		await expect(
			page.getByTestId('schema-form-confirmation-summary'),
		).toContainText('Sami is vandaag de hele dag ziek.')
	})

	test('with an answer still missing no sentence shows', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::an-answer-is-still-missing
		await openForm(page, request, REPORT_ABSENT)
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Kind').selectOption('sami')
		await form.getByLabel('Wanneer').selectOption('today')
		await expect(form.getByTestId('schema-form-summary')).toHaveCount(0)
		await form.getByLabel('Reden').selectOption('doctor')
		await expect(form.getByTestId('schema-form-summary')).toContainText(
			'Sami is vandaag de hele dag Naar de dokter.',
		)
	})

	test('a date answer reads as the weekday and day, and today as "vandaag"', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-date-answer
		await openForm(page, request, REPORT_ON_A_DAY)
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Kind').selectOption('sami')
		await form.getByLabel('Reden').selectOption('sick')

		const today = new Date()
		const nextWeek = new Date(
			today.getFullYear(),
			today.getMonth(),
			today.getDate() + 7,
		)
		const words = new Intl.DateTimeFormat('nl', {
			weekday: 'long',
			day: 'numeric',
			month: 'long',
			...(nextWeek.getFullYear() !== today.getFullYear()
				? { year: 'numeric' }
				: {}),
		}).format(nextWeek)

		const pickDay = async (day: Date) => {
			await form.getByLabel('Dag', { exact: true }).fill(String(day.getDate()))
			await form
				.getByLabel('Maand', { exact: true })
				.fill(String(day.getMonth() + 1))
			await form
				.getByLabel('Jaar', { exact: true })
				.fill(String(day.getFullYear()))
		}
		await pickDay(nextWeek)
		await expect(form.getByTestId('schema-form-summary')).toContainText(
			`Sami is ${words} ziek.`,
		)
		await pickDay(today)
		await expect(form.getByTestId('schema-form-summary')).toContainText(
			'Sami is vandaag ziek.',
		)
	})
})

test.describe('the confirmation', () => {
	test('without a deadline the sentence about it is left out', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::no-deadline-yet
		const { sent } = await openForm(page, request, WOO_CREATE, {
			status: 201,
			body: { object: { id: 'c-3', identifier: '2026-0003' } },
		})
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Waar gaat uw verzoek over?').fill('Windparken')
		for (let step = 0; step < 3; step++) {
			await form.getByTestId('schema-form-next').click()
		}
		await form.getByTestId('schema-form-submit').click()

		const done = page.getByTestId('schema-form-confirmation')
		await expect(
			done.getByTestId('schema-form-confirmation-heading'),
		).toHaveText('Wij hebben uw Woo-verzoek ontvangen')
		await expect(done.getByTestId('schema-form-confirmation-body')).toHaveText(
			'Uw zaaknummer is 2026-0003.',
		)
		await expect(done).not.toContainText('uiterlijk')
		await expect(done.getByTestId('schema-form-confirmation-next')).toHaveText(
			'U vindt uw verzoek onder Mijn zaken.',
		)
		expect(sent).toHaveLength(1)
		expect(sent[0]).toMatchObject({ onderwerp: 'Windparken' })
	})
})

test.describe('save and continue later', () => {
	test('a signed-in resident on a create action with a draft is offered it', async ({
		page,
		request,
	}) => {
		await openForm(page, request, WOO_CREATE)
		await expect(page.getByTestId('schema-form-save-draft')).toHaveText(
			'Opslaan en later verdergaan',
		)
	})

	test('an endpoint action with the same steps and draft offers no draft', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::no-draft-for-a-signed-out-visitor-or-an-endpoint-action
		await openForm(page, request, WOO_ENDPOINT)
		const form = page.getByTestId('schema-form')
		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 1 van 4: uw vraag',
		)
		await expect(form.getByTestId('schema-form-next')).toBeVisible()
		await expect(page.getByTestId('schema-form-save-draft')).toHaveCount(0)
		await expect(page.getByText('Opslaan en later verdergaan')).toHaveCount(0)
	})
})

/**
 * The Woo request as dossiq names its required fields: the subject and the
 * start of the period, so a draft without a start date still misses an answer.
 */
const WOO_DRAFTABLE = {
	...WOO_CREATE,
	requiredFields: ['onderwerp', 'periodeVan'],
	fieldConfigs: {
		...WOO_FIELD_CONFIGS,
		periodeVan: { ...WOO_FIELD_CONFIGS.periodeVan, required: true },
	},
}

/** Sanne's saved Woo request: a subject and a description, no period yet. */
const SANNES_DRAFT = {
	id: 'c-draft-1',
	app: APP,
	action: WOO_CREATE.id,
	label: WOO_CREATE.label,
	answers: {
		onderwerp: 'Windparken',
		omschrijving: 'Alle vergunningen voor windparken sinds 2024',
	},
	step: 'vraag',
	updatedAt: '2026-10-02T14:30:00+02:00',
	expiresAt: '2026-11-01T14:30:00+01:00',
}

interface Drafts {
	/** The bodies the form saved. */
	saved: Array<Record<string, unknown>>
}

/**
 * Sign Sanne in with the Woo request on offer, its draft routes answered.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param draft The draft the action keeps, or null for none.
 * @param saveAnswer What saving a draft answers.
 * @return What the form saved.
 */
async function signInWithDrafts(
	page: Page,
	request: APIRequestContext,
	draft: Record<string, unknown> | null,
	saveAnswer: Answer = {
		status: 200,
		body: {
			saved: true,
			id: 'c-draft-2',
			expiresAt: '2026-11-10T10:00:00+01:00',
		},
	},
): Promise<Drafts> {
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
				cases: { enabled: true },
				contributions: [
					{
						app: APP,
						collections: [],
						actions: [WOO_DRAFTABLE],
						pages: [
							{
								id: PAGE_ID,
								label: 'Regelen',
								blocks: [{ type: 'action', action: WOO_CREATE.id }],
							},
						],
					},
				],
			},
		}),
	)
	await page.route('**/portal/api/drafts', (route: Route) =>
		route.fulfill({ json: { drafts: draft ? [draft] : [] } }),
	)
	const saved: Array<Record<string, unknown>> = []
	await page.route(
		`**/portal/api/drafts/${APP}/${WOO_CREATE.id}`,
		async (route: Route) => {
			const method = route.request().method()
			if (method === 'PUT') {
				saved.push(
					(route.request().postDataJSON() ?? {}) as Record<
						string,
						unknown
					>,
				)
				await route.fulfill({
					status: saveAnswer.status,
					json: saveAnswer.body,
				})
				return
			}
			if (method === 'DELETE') {
				await route.fulfill({ json: { deleted: true } })
				return
			}
			await route.fulfill({ json: draft ?? { found: false } })
		},
	)
	return { saved }
}

/**
 * Open a route of the signed-in area.
 *
 * @param page The page.
 * @param route The in-site route.
 * @return Nothing.
 */
async function openRoute(page: Page, route: string): Promise<void> {
	const params = new URLSearchParams({ portal: PORTAL, route })
	await page.goto(`${SITE_PATH}?${params.toString()}`)
}

test.describe('a draft of the Woo request', () => {
	test('Sanne continues from Mijn zaken on the first step with a missing answer', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::sanne-continues-her-woo-request
		await signInWithDrafts(page, request, SANNES_DRAFT)
		await openRoute(page, '/mijn/zaken')
		const card = page.getByTestId('unfinished-form')
		await expect(card).toContainText('Informatie opvragen (Woo-verzoek)')
		await expect(card).toContainText('Nog niet ingediend.')
		await card.getByTestId('unfinished-form-open').click()

		const dialog = page.getByTestId('form-resume-draft-dialog')
		await expect(dialog).toContainText('U was al bezig met dit formulier')
		await dialog.getByTestId('form-resume-draft-resume').click()

		const form = page.getByTestId('schema-form')
		// Step 1 is answered; the first answer still missing is on step 2.
		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 2 van 4: periode en documenten',
		)
		await expect(form.getByTestId('schema-form-draft-status')).toContainText(
			'Voorlopig',
		)
		await form.getByTestId('schema-form-previous').click()
		await expect(form.getByLabel('Waar gaat uw verzoek over?')).toHaveValue(
			'Windparken',
		)
		await expect(form.getByLabel('Welke informatie wilt u hebben?')).toHaveValue(
			'Alle vergunningen voor windparken sinds 2024',
		)
	})

	test('a draft is saved without a start date, and a refused answer shows on its field', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-draft-may-miss-answers-but-not-hold-a-wrong-kind
		const refused = {
			status: 400,
			body: {
				saved: false,
				error: 'invalid_answer',
				errors: { periodeTot: 'Vul een datum in, zoals 1 3 2026.' },
			},
		}
		const { saved } = await signInWithDrafts(page, request, null, refused)
		await openRoute(page, `/mijn/${APP}/${PAGE_ID}`)
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Waar gaat uw verzoek over?').fill('Windparken')
		await form.getByTestId('schema-form-next').click()
		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 2 van 4: periode en documenten',
		)
		await form.getByTestId('schema-form-save-draft').click()
		await page.getByTestId('form-save-draft-save').click()

		await expect.poll(() => saved.length).toBe(1)
		const answers = saved[0].answers as Record<string, unknown>
		expect(answers.onderwerp).toBe('Windparken')
		expect(answers.periodeVan ?? '').toBe('')
		expect(saved[0].step).toBe('periode')

		await expect(page.getByTestId('error-summary-link-periodeTot')).toHaveText(
			/Vul een datum in, zoals 1 3 2026\./,
		)
		await expect(form.getByTestId('schema-form-step-heading')).toHaveText(
			'Stap 2 van 4: periode en documenten',
		)
		await expect(form).toBeVisible()
	})

	test('a draft without the refusal is kept and the form closes', async ({
		page,
		request,
	}) => {
		const { saved } = await signInWithDrafts(page, request, null)
		await openRoute(page, `/mijn/${APP}/${PAGE_ID}`)
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Waar gaat uw verzoek over?').fill('Windparken')
		await form.getByTestId('schema-form-next').click()
		await form.getByTestId('schema-form-save-draft').click()
		await page.getByTestId('form-save-draft-save').click()
		await expect.poll(() => saved.length).toBe(1)
		await expect(page.getByTestId('error-summary')).toHaveCount(0)
		await expect(page.getByTestId('schema-form')).toHaveCount(0)
	})
})
