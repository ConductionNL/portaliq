/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Fenna's case page in Mijn KVK as board kvk/PtStatus draws it
 * (portal-contribution-contract): the record head and the blocks as cards,
 * the je wording, the trail and the way back, the reached steps with their
 * count, the checklist, the term bar, the person note, the tint note, the
 * appointment, and Zuiddrecht's case page that none of it changes.
 *
 * What is real: the mijn-kvk and zuiddrecht example sites (installed by
 * tests/e2e/ci-seed.sh, or `occ portaliq:example-site:install mijn-kvk`),
 * so `recordHeads`, `blockLayout`, `blockNotes` and
 * `texts` come normalised from the server, and the site renders them.
 *
 * What is routed, because dossiq is not on the test instance: the dossiq
 * contribution (`/portal/api/contributions`), the case and its requests
 * (`/portal/api/collections/dossiq/...`), the case's steps, appointments and
 * case screen (documents), in the shapes the portal's own routes answer.
 *
 * The kvk house style lives in the theme app (thematiq). ci-seed.sh enables
 * it when the instance has it, and its kvk set declares the same opt-ins
 * itself (record-cards on, the -24px trail offset, its own muted colour).
 * So the scenario's tokens are written on a doubled :root (`SET_ROOT`),
 * which outranks the set's plain :root: the kvk opt-ins this page needs
 * (`--nldesign-website-record-cards: on`, the trail offset, the account
 * button height, the aside tint), the offset at 0 for the run that measures
 * the page without it, and a set without record-cards as an explicit `off`.
 * The values in force are the scenario's with or without the theme app
 * (live 11 Dec 2026: 3 red with thematiq's kvk set before, 22/22 both ways
 * after); every other measure is the token default in css/site-theme.css,
 * which is the board's value.
 *
 * The clock is fixed on 9 December 2026, the day the Termijn scenario names.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-kvk-case-page-as-cards
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-set-may-draw-a-record-pages-head-and-blocks-as-cards
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-only-the-steps-a-case-reached-with-a-count
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-draw-a-tasks-block-as-a-checklist
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-show-a-person
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	timezoneId: 'Europe/Amsterdam',
})

const AUDIENCE = 'client'
const ORGANISATION = 'dev-org'
const ADMIN = Buffer.from('admin:admin').toString('base64')

/**
 * The kvk set's muted text colour, as thematiq's css/tokens/kvk.css declares
 * it (#757575, both --nldesign-color-text-muted and the website muted the
 * steps count reads first). The stand-in was rgb(89, 89, 89), a value the
 * set never had, so on an instance with the theme app the set's real colour
 * showed and the scenario read red.
 */
const KVK_MUTED = 'rgb(117, 117, 117)'

/** The kvk set's opt-ins this page needs, as the theme app's set declares them. */
const KVK_SET = [
	'--nldesign-website-record-cards: on',
	'--nldesign-website-record-trail-offset: -24px',
	'--nldesign-website-account-button-min-height: 48px',
	'--nldesign-website-account-aside-tint: rgb(232, 241, 250)',
	`--nldesign-color-text-muted: ${KVK_MUTED}`,
	'--denhaag-step-marker-size: 32px',
	'--denhaag-step-marker-connector-checked-outline-color: rgb(0, 128, 0)',
]

/**
 * The selector the scenario's tokens are written on: a doubled :root outranks
 * the theme app's own set (thematiq's css/tokens/kvk.css declares its tokens
 * on :root and loads after this spec's style), so the scenario holds with or
 * without the theme app on the instance.
 */
const SET_ROOT = ':root:root'

/** The run that measures the page without the trail offset, over the kvk set's -24px. */
const NO_OFFSET = '--nldesign-website-record-trail-offset: 0px'

/** A set without record-cards, over the theme app's kvk set when it is on the page. */
const NO_RECORD_CARDS = ['--nldesign-website-record-cards: off', NO_OFFSET]

/** dossiq's case collection, as its contribution declares it. */
const ZAKEN = {
	id: 'mijnZaken',
	register: 'dossiq',
	schema: 'case',
	kind: 'cases',
	label: 'Mijn zaken',
	scopeField: 'subjectRef',
	closedField: 'isFinalStatus',
	dueField: 'deadline',
	documents: { label: 'Documenten', provider: 'caseDocuments' },
	steps: { provider: 'caseSteps' },
	appointments: { label: 'Afspraak', provider: 'caseAppointments' },
	detail: {
		fields: ['identifier', 'title', 'assignedGroupPublicName', 'receivedAt'],
	},
	fieldConfigs: {
		identifier: { label: 'Zaaknummer' },
		title: { label: 'Onderwerp' },
		assignedGroupPublicName: { label: 'Behandeld door' },
		receivedAt: { label: 'Ontvangen op' },
	},
	fields: [
		'identifier',
		'title',
		'statusPublicLabel',
		'statusPublicDescription',
		'receivedAt',
		'deadline',
		'startDate',
		'assigneePublicName',
		'assignedGroupPublicName',
		'isFinalStatus',
	],
	columns: [
		{ field: 'identifier', label: 'Zaaknummer' },
		{ field: 'title', label: 'Onderwerp' },
	],
}

/** dossiq's requests to the applicant ("Dit kun je nu doen"). */
const VRAGEN = {
	id: 'vragenAanU',
	register: 'dossiq',
	schema: 'request',
	kind: 'tasks',
	label: 'Vragen aan u',
	fields: ['title', 'state', 'description'],
}

/** HR-2026-0412, Fenna's registration, in status Beoordeling. */
const CASE = {
	id: 'c-412',
	identifier: 'HR-2026-0412',
	title: 'Inschrijving eenmanszaak',
	statusPublicLabel: 'Beoordeling',
	statusPublicDescription: 'Je opgave is gecontroleerd. We nemen nu een besluit.',
	receivedAt: '2026-12-01',
	startDate: '2026-12-01',
	deadline: '2026-12-15',
	assigneePublicName: 'Sanne Verhoeven',
	assignedGroupPublicName: 'Team Inschrijvingen',
	isFinalStatus: false,
}

/** Three steps done, one current, five not reached. */
const STEPS = [
	'Ontvangen',
	'Controle',
	'Aanvullen',
	'Beoordeling',
	'Besluit',
	'Inschrijven',
	'Doorgeven',
	'Bevestigen',
	'Afgerond',
].map((label, i) => ({
	label,
	state: i < 3 ? 'done' : i === 3 ? 'current' : 'todo',
	...(i < 3 ? { date: `2026-12-0${i + 1}` } : {}),
}))

/** The open requests: one still to do, one answered. */
const REQUESTS = [
	{ id: 'r-1', title: 'Stuur je identiteitsbewijs', state: 'open' },
	{ id: 'r-2', title: 'Bevestig je adres', state: 'answered' },
]

/** The appointment at the KVK office, on 30 November. */
const APPOINTMENT = {
	title: 'Identiteit laten controleren',
	location: 'KVK-kantoor Utrecht, balie 2',
	start: '2026-11-30T11:00:00+01:00',
	end: '2026-11-30T11:30:00+01:00',
}

interface Setup {
	/** The portal: mijn-kvk (default) or zuiddrecht. */
	portal?: string
	/** Whether the kvk set's tokens are on (default: on for mijn-kvk). */
	kvkSet?: boolean
	/** Only the record-cards opt-in, without the trail offset. */
	noOffset?: boolean
	/** Keys over the case. */
	record?: Record<string, unknown>
	/** The requests to the applicant. */
	requests?: Array<Record<string, unknown>>
	/** The case's appointments. */
	appointments?: Array<Record<string, unknown>>
	/** Keys over the served portal record. */
	portalPatch?: (site: Record<string, unknown>) => Record<string, unknown>
}

/**
 * Install an example site through the admin API when it is not there yet.
 *
 * @param request The request fixture.
 * @param slug The example site.
 * @return Nothing.
 */
async function ensureSite(request: APIRequestContext, slug: string): Promise<void> {
	const site = await request.get(`/apps/portaliq/api/content/site?portal=${slug}`)
	if (site.ok() && (await site.json()).slug === slug) {
		return
	}
	const res = await request.post(
		`/apps/portaliq/api/example-sites/${slug}/install`,
		{
			headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		},
	)
	expect(
		res.ok(),
		`example site ${slug} must install (ci-seed.sh installs it too)`,
	).toBeTruthy()
}

/**
 * Sign Fenna in and open HR-2026-0412 with what the scenario varies.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param setup What the scenario varies.
 * @return Nothing.
 */
async function openCase(
	page: Page,
	request: APIRequestContext,
	setup: Setup = {},
): Promise<void> {
	const portal = setup.portal || 'mijn-kvk'
	await ensureSite(request, portal)
	const token = await devLogin(
		request,
		`subject-kvk-case-${Date.now()}`,
		AUDIENCE,
		ORGANISATION,
	)
	await seedSiteSession(page, token)
	await page.clock.install({ time: new Date(2026, 11, 9, 10, 0, 0) })

	const kvkSet = setup.kvkSet ?? portal === 'mijn-kvk'
	let tokens: string[] = []
	if (kvkSet) {
		tokens = setup.noOffset
			? [...KVK_SET.filter((t) => !t.includes('trail-offset')), NO_OFFSET]
			: KVK_SET
	} else if (portal === 'mijn-kvk') {
		tokens = NO_RECORD_CARDS
	}
	if (tokens.length > 0) {
		await page.addInitScript(
			(css: string) => {
				document.addEventListener('DOMContentLoaded', () => {
					const style = document.createElement('style')
					style.dataset.set = 'kvk'
					style.textContent = css
					document.head.appendChild(style)
				})
			},
			`${SET_ROOT} { ${tokens.join('; ')}; }`,
		)
	}

	if (setup.portalPatch) {
		const patch = setup.portalPatch
		await page.route('**/api/content/site?*', async (route) => {
			const response = await route.fetch()
			await route.fulfill({ response, json: patch(await response.json()) })
		})
	}
	await page.route('**/portal/api/contributions', async (route) => {
		await route.fulfill({
			json: {
				contributions: [
					{
						app: 'dossiq',
						collections: [ZAKEN, VRAGEN],
						actions: [
							{
								id: 'replyToMessage',
								type: 'form',
								label: 'Vraag stellen',
								fields: ['subject', 'body'],
								endpoint: '/apps/dossiq/api/portal/messages',
							},
						],
						pages: [
							{
								id: 'mijnZaken',
								label: 'Uw zaak',
								record: {
									collection: 'mijnZaken',
									heading: 'record',
									under: 'cases',
									titleFields: ['title'],
								},
								blocks: [
									{
										type: 'citizenCase',
										collection: 'mijnZaken',
										display: 'outcome',
									},
									{ type: 'steps', collection: 'mijnZaken' },
									{ type: 'tasks', collection: 'vragenAanU' },
									{ type: 'detail', collection: 'mijnZaken' },
									{ type: 'documents', collection: 'mijnZaken' },
									{
										type: 'appointments',
										collection: 'mijnZaken',
									},
									{ type: 'timeline', collection: 'mijnZaken' },
									{
										type: 'cta',
										action: 'replyToMessage',
										label: 'Vraag stellen',
									},
									{
										type: 'citizenCase',
										collection: 'mijnZaken',
										display: 'actions',
									},
								],
							},
						],
					},
					{
						// An overview page, so /mijn draws its greeting and its buttons.
						app: 'portaliq',
						collections: [],
						actions: [],
						pages: [
							{
								id: 'overzicht',
								label: 'Overzicht',
								home: true,
								blocks: [{ type: 'greeting', showDate: true }],
							},
						],
					},
				],
			},
		})
	})
	const record = { ...CASE, ...(setup.record || {}) }
	await page.route('**/portal/api/collections/dossiq/case?*', (route) =>
		route.fulfill({ json: { objects: [record] } }),
	)
	await page.route(
		'**/portal/api/collections/dossiq/case/c-412/steps?*',
		(route) =>
			route.fulfill({
				json: { label: 'Waar staat uw aanvraag?', steps: STEPS },
			}),
	)
	await page.route(
		'**/portal/api/collections/dossiq/case/c-412/appointments?*',
		(route) =>
			route.fulfill({
				json: { label: 'Afspraak', appointments: setup.appointments || [] },
			}),
	)
	await page.route('**/portal/api/citizen/cases/dossiq/case/c-412*', (route) =>
		route.fulfill({
			json: {
				documents: [
					{
						id: 'd-1',
						title: 'Opgave inschrijving.pdf',
						mimeType: 'application/pdf',
						size: 120000,
						createdAt: '2026-12-01',
					},
				],
			},
		}),
	)
	await page.route('**/portal/api/collections/dossiq/request?*', (route) =>
		route.fulfill({ json: { objects: setup.requests || REQUESTS } }),
	)

	const route = encodeURIComponent('/mijn/dossiq/mijnZaken/c-412')
	await page.goto(`${SITE_PATH}?portal=${portal}&route=${route}`)
	await expect(page.getByTestId('record-head')).toBeVisible()
	await expect(page.getByTestId('mijn-steps-block')).toBeVisible()
}

/**
 * The box an element draws.
 *
 * @param locator The element.
 * @return Its bounding box.
 */
async function box(
	locator: Locator,
): Promise<{ x: number; y: number; width: number; height: number }> {
	const found = await locator.boundingBox()
	expect(found).not.toBeNull()
	return found as { x: number; y: number; width: number; height: number }
}

/**
 * One computed style of an element.
 *
 * @param locator The element.
 * @param property The CSS property.
 * @return The computed value.
 */
function style(locator: Locator, property: string): Promise<string> {
	return locator.evaluate(
		(node, name) => getComputedStyle(node).getPropertyValue(name),
		property,
	)
}

/**
 * Whether an element is drawn as a card: a border all round, or its own
 * ground (the tint).
 *
 * @param locator The element.
 * @return Whether it is a card.
 */
function isCard(locator: Locator): Promise<boolean> {
	return locator.evaluate((node) => {
		const css = getComputedStyle(node)
		return (
			parseFloat(css.borderTopWidth) > 0
			&& parseFloat(css.borderBottomWidth) > 0
		)
	})
}

/** The card a block heading stands in (the part's child). */
function cardOf(page: Page, heading: string): Locator {
	return page
		.locator('.pq-contribution-page__part > *')
		.filter({ has: page.getByRole('heading', { name: heading, exact: true }) })
}

test.describe('the case page as cards', () => {
	test("Fenna's case page is cards: the head, then main and aside cards", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fennas-case-page-is-cards
		// @e2e portal-contribution-contract::mijn-kvks-case-head-and-documents
		await openCase(page, request)

		const head = page.getByTestId('record-head')
		expect(await isCard(head)).toBe(true)
		await expect(head.getByTestId('record-head-badge')).toHaveText('Beoordeling')
		await expect(head.getByTestId('record-head-meta')).toContainText(
			'Zaaknummer HR-2026-0412',
		)
		await expect(head.getByTestId('site-account-title')).toHaveText(
			'Inschrijving eenmanszaak',
		)
		await expect(head.getByTestId('record-head-intro')).toBeVisible()
		const ask = head.getByTestId('record-head-button-replyToMessage')
		await expect(ask).toHaveText('Vraag stellen')
		// The titles stand above the buttons.
		expect((await box(ask)).y).toBeGreaterThan(
			(await box(head.getByTestId('record-head-intro'))).y,
		)
		// "Vraag stellen" is outlined although it is the head's first button.
		await expect(ask).toHaveClass(/utrecht-button--secondary-action/)
		await expect(ask).not.toHaveClass(/utrecht-button--primary-action/)

		const main = [
			'Zo is het gegaan',
			'Dit kun je nu doen',
			'Wat KVK heeft vastgelegd',
			'Documenten',
		]
		const aside = ['Termijn', 'Behandeld door']
		const mainX = new Set<number>()
		for (const heading of main) {
			const card = cardOf(page, heading)
			await expect(card).toHaveCount(1)
			expect(await isCard(card), `${heading} is a card`).toBe(true)
			mainX.add(Math.round((await box(card)).x))
		}
		expect(mainX.size, 'the main cards share one column').toBe(1)
		const [mainLeft] = [...mainX]
		for (const heading of aside) {
			const card = cardOf(page, heading)
			expect(await isCard(card), `${heading} is a card`).toBe(true)
			expect(
				(await box(card)).x,
				`${heading} stands in the aside`,
			).toBeGreaterThan(mainLeft + 200)
		}

		// "Documenten" lists the paper without "Document toevoegen".
		const documents = page.getByTestId('mijn-documents-block')
		await expect(documents.getByTestId('mijn-file-item')).toContainText(
			'Opgave inschrijving.pdf',
		)
		await expect(documents.getByTestId('mijn-documents-upload')).toHaveCount(0)
		await expect(documents).not.toContainText('Document toevoegen')
	})

	test("Zuiddrecht's case page draws as before: no cards, every step, action rows, every field", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::zuiddrechts-case-page-is-unchanged
		// @e2e portal-contribution-contract::zuiddrechts-record-head-is-unchanged
		// @e2e portal-contribution-contract::zuiddrechts-steps-are-unchanged
		// @e2e portal-contribution-contract::another-portal-is-unchanged
		await openCase(page, request, { portal: 'zuiddrecht' })

		const head = page.getByTestId('record-head')
		expect(await isCard(head)).toBe(false)
		await expect(page.getByTestId('record-trail')).toHaveCount(0)
		await expect(page.getByTestId('record-foot')).toHaveCount(0)
		await expect(head.getByTestId('site-account-title')).toHaveText(
			'Inschrijving eenmanszaak',
		)
		// Every step of the case type, without a count.
		const steps = page.getByTestId('mijn-steps-block')
		await expect(steps.locator('.denhaag-process-steps__step')).toHaveCount(9)
		await expect(steps.getByTestId('mijn-steps-count')).toHaveCount(0)
		expect(await isCard(steps)).toBe(false)
		// The requests draw as action rows, not as a checklist.
		const tasks = page.getByTestId('mijn-tasks-block')
		await expect(tasks.getByTestId('mijn-task-checklist')).toHaveCount(0)
		await expect(tasks.getByTestId('mijn-action-row').first()).toBeVisible()
		// The detail block shows every field, the team included.
		await expect(page.getByTestId('detail-card')).toContainText(
			'Team Inschrijvingen',
		)
		// No notes from mijn-kvk.
		await expect(page.getByTestId('mijn-block-note')).toHaveCount(0)
	})

	test('the je form reaches the case page', async ({ page, request }) => {
		// @e2e portal-contribution-contract::the-je-form-reaches-the-case-page
		await openCase(page, request)
		const content = page.locator('.pq-contribution-page')
		const words = await content
			.locator(
				'h1, h2, h3, h4, [role="status"], [role="alert"], .pq-record__intro',
			)
			.allInnerTexts()
		expect(words.length).toBeGreaterThan(3)
		for (const text of words) {
			expect(text, `"${text}" uses je, not u`).not.toMatch(/\b(u|uw)\b/i)
		}
		// The hidden outcome panel, history and case screen are not drawn.
		await expect(page.getByTestId('citizen-case')).toHaveCount(0)
		await expect(page.getByTestId('case-outcome')).toHaveCount(0)
		await expect(page.getByTestId('mijn-timeline-block')).toHaveCount(0)
	})

	test("Fenna's case has a trail and a way back", async ({ page, request }) => {
		// @e2e portal-contribution-contract::fennas-case-has-a-trail-and-a-way-back
		await openCase(page, request)
		const trail = page.getByTestId('record-trail')
		await expect(trail).toHaveText(
			/Mijn KVK\s*›?\s*Mijn zaken\s*›?\s*HR-2026-0412/,
		)
		const links = trail.getByRole('link')
		await expect(links).toHaveText(['Mijn KVK', 'Mijn zaken'])
		await expect(trail.getByRole('link', { name: 'HR-2026-0412' })).toHaveCount(
			0,
		)
		await expect(trail.getByText('HR-2026-0412')).toHaveAttribute(
			'aria-current',
			'page',
		)
		// The trail stands above the head.
		expect((await box(trail)).y).toBeLessThan(
			(await box(page.getByTestId('record-head'))).y,
		)

		// The foot is the way back; the head has none of its own.
		await expect(page.getByTestId('record-back')).toHaveCount(0)
		const foot = page.getByTestId('record-foot')
		const back = foot.getByRole('link', { name: 'Terug naar het overzicht' })
		await expect(back).toBeVisible()
		expect((await box(foot)).y).toBeGreaterThan(
			(await box(page.getByTestId('mijn-documents-block'))).y,
		)
		await back.click()
		await expect(page).toHaveURL(/route=%2Fmijn(&|$)|\/mijn$/)
		await expect(page.getByTestId('record-head')).toHaveCount(0)
	})

	test('a trail link out of the site is not drawn', async ({ page, request }) => {
		// @e2e portal-contribution-contract::a-link-out-of-the-site-is-not-drawn
		await openCase(page, request, {
			portalPatch: (site) => ({
				...site,
				recordHeads: (
					site.recordHeads as Array<Record<string, unknown>>
				).map((head) => ({
					...head,
					trail: [
						...(head.trail as Array<Record<string, unknown>>),
						{ label: 'Elders', route: 'https://example.com' },
						{ label: 'Ook elders', route: '//example.com' },
					],
				})),
			}),
		})
		const trail = page.getByTestId('record-trail')
		await expect(trail.getByRole('link')).toHaveText(['Mijn KVK', 'Mijn zaken'])
		await expect(trail).not.toContainText('Elders')
	})
})

test.describe('the blocks of the case page', () => {
	test('Fenna sees only the steps her registration went through, with a count', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fenna-sees-only-the-steps-her-registration-went-through
		await openCase(page, request)
		const block = page.getByTestId('mijn-steps-block')
		await expect(
			block.getByRole('heading', { name: 'Zo is het gegaan' }),
		).toBeVisible()
		const steps = block.locator('.denhaag-process-steps__step')
		await expect(steps).toHaveCount(4)
		await expect(block.getByTestId('mijn-process-steps')).toContainText(
			'Beoordeling',
		)
		await expect(block.getByTestId('mijn-process-steps')).not.toContainText(
			'Besluit',
		)
		const count = block.getByTestId('mijn-steps-count')
		await expect(count).toHaveText('3 van 4 stappen klaar')
		expect(await style(count, 'font-size')).toBe('14px')
		expect(await style(count, 'font-weight')).toBe('300')
		// At the right of the heading row, in a colour lighter than the heading.
		const heading = block.getByRole('heading', { name: 'Zo is het gegaan' })
		const [c, h] = [await box(count), await box(heading)]
		expect(c.x).toBeGreaterThan(h.x + h.width)
		expect(Math.abs(c.y + c.height / 2 - (h.y + h.height / 2))).toBeLessThan(
			h.height,
		)
		// The muted text colour of the set, not the heading's.
		expect(await style(count, 'color')).toBe(KVK_MUTED)
		expect(await style(heading, 'color')).not.toBe(KVK_MUTED)
	})

	test("Fenna's case steps take the set's step type", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fennas-case-steps
		await openCase(page, request)
		const block = page.getByTestId('mijn-steps-block')
		const titles = block.locator('.denhaag-process-steps__step-heading')
		await expect(titles).toHaveCount(4)
		for (const title of await titles.all()) {
			expect(await style(title, 'font-size')).toBe('16px')
			expect(await style(title, 'font-weight')).toBe('500')
		}
		const step = block.locator('.denhaag-process-steps__step').first()
		const marker = step.locator('.denhaag-step-marker')
		const date = step.locator('.denhaag-process-steps__step-meta--date')
		await expect(date).toHaveText('1 december 2026')
		const [m, d, t] = [
			await box(marker),
			await box(date),
			await box(titles.first()),
		]
		expect(Math.round(d.x)).toBe(Math.round(t.x))
		expect(Math.round(t.x - (m.x + m.width))).toBe(16)
		expect(Math.round(d.y - m.y)).toBe(32)
		expect(await style(date, 'font-size')).toBe('15px')
		expect(await style(date, 'font-weight')).toBe('300')
		// The line under a done step: 2px, in the set's done (green) connector colour.
		const line = await step.evaluate((node) => {
			const css = getComputedStyle(node, '::before')
			return { width: css.width, color: css.backgroundColor }
		})
		expect(line).toEqual({ width: '2px', color: 'rgb(0, 128, 0)' })
	})

	test('Fenna sees what she can do now as a checklist; a done row is ticked', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fenna-sees-what-she-can-do-now-as-a-checklist
		// @e2e portal-contribution-contract::a-done-row-is-ticked
		await openCase(page, request)
		const block = page.getByTestId('mijn-tasks-block')
		await expect(
			block.getByRole('heading', { name: 'Dit kun je nu doen' }),
		).toBeVisible()
		const checks = block.getByTestId('mijn-task-check')
		await expect(checks).toHaveCount(2)

		const open = checks.nth(0)
		await expect(open).toContainText('Stuur je identiteitsbewijs')
		const openBox = open.locator('.pq-tasks-block__box')
		const square = await box(openBox)
		expect(Math.round(square.width)).toBe(Math.round(square.height))
		await expect(openBox.locator('svg')).toHaveCount(0)
		expect(
			await style(
				open.locator('.pq-tasks-block__check-title'),
				'text-decoration-line',
			),
		).toBe('none')

		const done = checks.nth(1)
		await expect(done.locator('.pq-tasks-block__box svg')).toHaveCount(1)
		await expect(done.locator('.sr-only')).toHaveText('Klaar:')
		expect(
			await style(
				done.locator('.pq-tasks-block__check-title'),
				'text-decoration-line',
			),
		).toBe('line-through')
	})

	test('Fenna sees how far her term has run', async ({ page, request }) => {
		// @e2e portal-contribution-contract::fenna-sees-how-far-her-term-has-run
		// @e2e portal-contribution-contract::the-term-over-the-appointment
		await openCase(page, request, { appointments: [APPOINTMENT] })
		const note = page
			.getByTestId('mijn-block-note')
			.filter({ hasText: 'Termijn' })
		const figure = note.getByTestId('mijn-block-note-figure')
		await expect(figure.locator('strong')).toHaveText('Dag 9 van 14')
		await expect(figure.locator('span')).toHaveText('uiterlijk 15 december')
		// The note's words on one line, the note at its end.
		const [w, n] = [
			await box(figure.locator('strong')),
			await box(figure.locator('span')),
		]
		expect(Math.abs(w.y - n.y)).toBeLessThan(4)
		expect(n.x).toBeGreaterThan(w.x + w.width)
		// The bar is filled for 9 of 14 parts, and decorative.
		const bar = note.getByTestId('mijn-block-note-bar')
		await expect(bar).toHaveAttribute('aria-hidden', 'true')
		const fill = (await box(bar.locator('span'))).width / (await box(bar)).width
		expect(fill).toBeCloseTo(9 / 14, 1)
		// The term (at: top) stands above the appointment block.
		const appointment = page.getByTestId('mijn-appointments-block')
		await expect(appointment).toBeVisible()
		expect((await box(note)).y).toBeLessThan((await box(appointment)).y)
	})

	test('an appointment that has been reads Geweest; a case without one draws no card', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::an-appointment-that-has-been
		await openCase(page, request, { appointments: [APPOINTMENT] })
		const block = page.getByTestId('mijn-appointments-block')
		await expect(block).toContainText('nov')
		await expect(block).toContainText('30')
		await expect(block).toContainText('Identiteit laten controleren')
		await expect(block).toContainText(
			'30 november, 11.00 uur · KVK-kantoor Utrecht, balie 2',
		)
		await expect(block).toContainText('Geweest')
		await expect(block).not.toContainText('Gepland')
	})

	test('a case without appointments draws no appointments card', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-case-without-appointments
		await openCase(page, request, { appointments: [] })
		await expect(page.getByTestId('mijn-block-note').first()).toBeVisible()
		await expect(page.getByTestId('mijn-appointments-block')).toHaveCount(0)
		await expect(page.getByRole('heading', { name: 'Afspraak' })).toHaveCount(0)
	})

	test('Fenna sees who handles her registration, and the team reads once', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fenna-sees-who-handles-her-registration
		// @e2e portal-contribution-contract::the-team-reads-once-on-fennas-case-page
		await openCase(page, request)
		const note = page
			.getByTestId('mijn-block-note')
			.filter({ hasText: 'Behandeld door' })
		const person = note.getByTestId('mijn-block-note-person')
		const tile = person.locator('.pq-block-note__initials')
		await expect(tile).toHaveText('SV')
		const square = await box(tile)
		expect(Math.round(square.width)).toBe(Math.round(square.height))
		await expect(person).toContainText('Sanne Verhoeven')
		await expect(person).toContainText('Team Inschrijvingen')
		await expect(note).toContainText(
			'Stel je vraag bij deze zaak, dan komt hij bij Sanne Verhoeven terecht.',
		)
		const action = note.getByTestId('mijn-block-note-action')
		await expect(action).toHaveText('Vraag stellen')

		// The team stands once: in the note, not as a pair in the detail block.
		const detail = page.getByTestId('detail-card')
		await expect(detail).toContainText('HR-2026-0412')
		await expect(detail).not.toContainText('Behandeld door')
		await expect(detail).not.toContainText('Team Inschrijvingen')

		// The note's button opens the form the head's "Vraag stellen" opens.
		await action.click()
		const opened = page
			.locator(
				'[role="dialog"], .pq-action-block, [data-testid^="action-block"]',
			)
			.filter({ has: page.locator('input, textarea') })
			.first()
		await expect(opened).toBeVisible()
		const fromNote = await opened
			.locator('input, textarea')
			.evaluateAll((els) => els.map((e) => e.getAttribute('name') || e.id))
		await page.keyboard.press('Escape')
		await page.reload()
		await expect(page.getByTestId('record-head')).toBeVisible()
		await page.getByTestId('record-head-button-replyToMessage').click()
		const fromHead = page
			.locator(
				'[role="dialog"], .pq-action-block, [data-testid^="action-block"]',
			)
			.filter({ has: page.locator('input, textarea') })
			.first()
		await expect(fromHead).toBeVisible()
		expect(
			await fromHead
				.locator('input, textarea')
				.evaluateAll((els) =>
					els.map((e) => e.getAttribute('name') || e.id),
				),
		).toEqual(fromNote)
	})

	test('a case whose team does not publish the handler draws no person note', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-case-whose-team-does-not-publish-the-handler
		await openCase(page, request, { record: { assigneePublicName: '' } })
		await expect(
			page.getByTestId('mijn-block-note').filter({ hasText: 'Termijn' }),
		).toBeVisible()
		await expect(page.getByTestId('mijn-block-note-person')).toHaveCount(0)
		await expect(
			page
				.getByTestId('mijn-block-note')
				.filter({ hasText: 'Behandeld door' }),
		).toHaveCount(0)
	})

	test('Fenna reads what other organisations do now, on the tint', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fenna-reads-what-other-organisations-do-now
		await openCase(page, request)
		const aside = page.locator('.pq-contribution-page__part--aside')
		const last = aside.locator(':scope > *').last()
		await expect(last).toContainText('Wat andere organisaties nu doen')
		await expect(last).toContainText(
			'KVK geeft je inschrijving door aan de Belastingdienst.',
		)
		await expect(
			last.getByRole('link', { name: 'Wat je verder regelt als starter' }),
		).toBeVisible()
		const ground = await style(last, 'background-color')
		expect(ground).toBe('rgb(232, 241, 250)')
		expect(await style(last, 'border-top-color')).toBe(ground)
		// The plain notes keep their own ground.
		const plain = page
			.getByTestId('mijn-block-note')
			.filter({ hasText: 'Termijn' })
		expect(await style(plain, 'background-color')).not.toBe(ground)
	})
})

test.describe('the lead and the measures of the record card', () => {
	test('a registration under assessment ends its lead with the status description', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-registration-under-assessment
		await openCase(page, request)
		await expect(page.getByTestId('record-head-intro')).toHaveText(
			'Ontvangen op 1 december 2026. Je hoort uiterlijk 15 december 2026 van ons. Je opgave is gecontroleerd. We nemen nu een besluit.',
		)
	})

	test('a status without a public description reads as before', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-status-without-a-public-description
		await openCase(page, request, { record: { statusPublicDescription: '' } })
		await expect(page.getByTestId('record-head-intro')).toHaveText(
			'Ontvangen op 1 december 2026. Je hoort uiterlijk 15 december 2026 van ons.',
		)
	})

	test("Fenna's case head takes the set's head type", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fennas-case-head
		await openCase(page, request)
		const head = page.getByTestId('record-head')
		const meta = head.getByTestId('record-head-meta')
		expect(Math.round((await box(meta)).height)).toBe(24)
		const title = head.getByTestId('site-account-title')
		expect(Math.round((await box(title)).y - (await box(head)).y)).toBe(63)
		const intro = head.getByTestId('record-head-intro')
		expect(await style(intro, 'font-size')).toBe('17px')
		expect(await style(intro, 'font-weight')).toBe('300')
		const badge = head.getByTestId('record-head-badge')
		expect(await style(badge, 'font-size')).toBe('13px')
		expect(await style(badge, 'font-weight')).toBe('500')
	})

	test("Fenna's case head button is 44px, the note's 40px, the overview's 48px", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fennas-case-head-button
		// @e2e portal-contribution-contract::fennas-behandeld-door-card
		await openCase(page, request)
		const head = page.getByTestId('record-head-button-replyToMessage')
		expect(Math.round((await box(head)).height)).toBe(44)
		const note = page
			.getByTestId('mijn-block-note')
			.filter({ hasText: 'Behandeld door' })
			.getByTestId('mijn-block-note-action')
		const noteButton = (await note.evaluate((n) =>
			n.classList.contains('utrecht-button'),
		))
			? note
			: note.locator('.utrecht-button')
		expect(Math.round((await box(noteButton)).height)).toBe(40)

		// The overview's buttons keep the account height.
		await page.goto(
			`${SITE_PATH}?portal=mijn-kvk&route=${encodeURIComponent('/mijn')}`,
		)
		const overview = page.getByTestId('mijn-greeting-portal-action').first()
		await expect(overview).toBeVisible()
		expect(Math.round((await box(overview)).height)).toBe(48)
	})

	test("Fenna's case columns keep the card gap", async ({ page, request }) => {
		// @e2e portal-contribution-contract::fennas-case-columns
		await openCase(page, request)
		const main = await box(page.locator('.pq-contribution-page__part--main'))
		const aside = await box(page.locator('.pq-contribution-page__part--aside'))
		expect(Math.round(aside.x - (main.x + main.width))).toBe(20)
		// Two thirds and one third of the row (762.7 and 381.3 at the board's width).
		expect(main.width / aside.width).toBeCloseTo(2, 1)
	})

	test('the Mijn KVK case page: the trail offset moves the page, the head one row gap under the trail', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-mijn-kvk-case-page
		await openCase(page, request, { noOffset: true })
		const before = await box(page.getByTestId('record-trail'))
		await openCase(page, request)
		const trail = await box(page.getByTestId('record-trail'))
		expect(Math.round(trail.height)).toBe(20)
		expect(Math.round(before.y - trail.y)).toBe(24)
		const head = await box(page.getByTestId('record-head'))
		expect(Math.round(head.y - (trail.y + trail.height))).toBe(24)
	})

	test('a set without record-cards keeps its trail and head where they stood', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-set-without-record-cards
		await openCase(page, request, { kvkSet: false })
		const head = page.getByTestId('record-head')
		expect(await isCard(head)).toBe(false)
		const trail = await box(page.getByTestId('record-trail'))
		const gap = (await box(head)).y - (trail.y + trail.height)
		// The offset does what it did before record-cards: a negative margin on
		// the trail that pulls it up into the page's top padding, the head
		// keeping its distance to the trail.
		await page.addStyleTag({
			content: `${SET_ROOT} { --nldesign-website-record-trail-offset: -24px; }`,
		})
		await expect
			.poll(async () =>
				Math.round((await box(page.getByTestId('record-trail'))).y),
			)
			.toBe(Math.round(trail.y - 24))
		const moved = await box(page.getByTestId('record-trail'))
		expect(Math.round((await box(head)).y - (moved.y + moved.height))).toBe(
			Math.round(gap),
		)
	})
})

test.describe('what KVK recorded as pairs', () => {
	test('Fenna reads what KVK recorded two to a row, label over value, with Al je gegevens at the heading', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fenna-reads-what-kvk-recorded-as-two-columns
		await openCase(page, request)
		const card = cardOf(page, 'Wat KVK heeft vastgelegd')
		await expect(card).toHaveCount(1)
		const list = card.getByTestId('mijn-description-list')
		await expect(list).toHaveClass(/pq-description-list--pairs/)
		const items = list.locator('.pq-description-list__item')
		// Zaaknummer, Onderwerp, Ontvangen op; the team is omitted here.
		await expect(items).toHaveCount(3)
		await expect(list).not.toContainText('Behandeld door')
		const first = await box(items.nth(0))
		const second = await box(items.nth(1))
		const third = await box(items.nth(2))
		// Two to a row: the first two side by side, the third under the first.
		expect(Math.abs(first.y - second.y)).toBeLessThan(2)
		expect(second.x).toBeGreaterThan(first.x + first.width - 1)
		expect(third.y).toBeGreaterThan(first.y + first.height - 1)
		expect(Math.abs(third.x - first.x)).toBeLessThan(2)
		// Each label over its value.
		const key = await box(items.nth(0).locator('dt'))
		const value = await box(items.nth(0).locator('dd'))
		await expect(items.nth(0).locator('dt')).toHaveText('Zaaknummer')
		await expect(items.nth(0).locator('dd')).toHaveText('HR-2026-0412')
		expect(value.y).toBeGreaterThan(key.y + key.height - 1)
		expect(Math.abs(value.x - key.x)).toBeLessThan(2)
		// No rule over the list, a light 1px rule under each fact.
		expect(await style(list, 'border-top-width')).toBe('0px')
		for (let i = 0; i < 3; i++) {
			expect(await style(items.nth(i), 'border-bottom-width')).toBe('1px')
			expect(await style(items.nth(i), 'border-bottom-style')).toBe('solid')
		}
		expect(await style(items.nth(0).locator('dd'), 'font-weight')).toBe('500')

		// "Al je gegevens" at the right of the heading, opening /mijn/details.
		const heading = card.getByRole('heading', {
			name: 'Wat KVK heeft vastgelegd',
			exact: true,
		})
		const link = card.getByRole('link', { name: 'Al je gegevens' })
		await expect(link).toBeVisible()
		const h = await box(heading)
		const l = await box(link)
		expect(l.x).toBeGreaterThan(h.x + h.width - 1)
		expect(Math.abs(l.y + l.height / 2 - (h.y + h.height / 2))).toBeLessThan(
			h.height,
		)
		await link.click()
		await expect(page).toHaveURL(/route=%2Fmijn%2Fdetails|\/mijn\/details/)
	})
})
