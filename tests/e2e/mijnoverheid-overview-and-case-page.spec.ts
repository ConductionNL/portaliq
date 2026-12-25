/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Esther van Dam's overview and case page in MijnOverheid (voorbeeld), as
 * boards rijkshuisstijl/PtOverview and rijkshuisstijl/PtCase draw them
 * (portal-contribution-contract): the counted greeting, the to-do card
 * without a heading, the Berichtenbox and Lopende zaken with the portal's
 * lines, the side-column notes (Uw gegevens, Machtigingen), the case head
 * with its badge, meta line, intro and buttons, the crumbs, the steps as
 * bars, the term and who sees the case.
 *
 * What is real: the mijnoverheid-voorbeeld example site (blockLayout,
 * blockNotes, recordHeads, greetingCounts, all normalised by the server) and
 * dossiq's own portal contribution (its pages overzicht and mijnZaken, its
 * collections and its replyToMessage action), read from the instance.
 *
 * What is routed: the rows (cases, steps, requests, messages, the citizen
 * case, the timeline), the mandates held, the registered details and the
 * person's name in the session, in the shapes the portal's own routes
 * answer, so each scenario sets exactly the record it names.
 *
 * The clock is fixed on Wednesday 2 December 2026, the day the scenarios name.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijnoverheid-overview-and-case-page
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-note-in-the-side-column-may-be-filled-from-the-open-record
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-name-whom-the-person-acts-for
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-the-head-of-an-open-record
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-drop-a-button-it-words-elsewhere-on-a-record-page
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-a-block-without-its-heading-and-a-highlight-with-the-secondary-button
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-record-head-may-carry-buttons-that-open-a-call-to-action-of-the-page
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-add-a-counted-sentence-to-the-greeting-line
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	timezoneId: 'Europe/Amsterdam',
})

const PORTAL = 'mijnoverheid-voorbeeld'
const ADMIN = Buffer.from('admin:admin').toString('base64')

/** Where a Berichtenbox row comes from, as the unified inbox tags it. */
const SOURCE = {
	appId: 'dossiq',
	register: 'dossiq',
	schema: 'portaalBericht',
	collection: 'berichten',
	label: 'Berichten',
}

/** MVZ-2026-1187, Esther's Woo request, at step 2 of 4. */
const WOO = {
	id: 'c-1187',
	identifier: 'MVZ-2026-1187',
	title: 'Woo-verzoek over vergunningen voor windparken',
	statusPublicLabel: 'In behandeling',
	startDate: '2026-11-04',
	deadline: '2026-12-30',
	portalTurn: 'us',
	isFinalStatus: false,
	organisationPublicName: 'Ministerie van Voorbeeldzaken',
	assignedGroupPublicName: 'Team Woo',
}

/** MVZ-2026-1201, the subsidy, which waits on Esther and has no start date. */
const SUBSIDY = {
	id: 'c-1201',
	identifier: 'MVZ-2026-1201',
	title: 'Subsidie energiebesparing',
	statusPublicLabel: 'Aanvullen',
	portalTurn: 'applicant',
	isFinalStatus: false,
}

const EXTENSION = {
	id: 'm-1',
	subject: 'De beslistermijn van uw Woo-verzoek is verlengd',
	receivedAt: '2026-12-02T08:10:00+01:00',
	read: false,
	senderRole: 'Ministerie van Voorbeeldzaken',
	_source: SOURCE,
}

const RECEIPT = {
	id: 'm-2',
	subject: 'Ontvangstbevestiging van uw Woo-verzoek',
	receivedAt: '2026-11-04T09:00:00+01:00',
	read: true,
	senderRole: 'Ministerie van Voorbeeldzaken',
	_source: SOURCE,
}

const DOCUMENT_TO_SEND = {
	id: 'r-1',
	summary: 'Stuur een kopie van de vergunningaanvraag mee',
	state: 'open',
	case: 'c-1201',
	caseTitle: 'Subsidie energiebesparing',
	caseIdentifier: 'MVZ-2026-1201',
	hersteltermijn: '2026-12-16',
	actionLabel: 'Document toevoegen',
}

const STEPS = [
	{ label: 'Ontvangen', state: 'done' },
	{ label: 'Beoordeling', state: 'current' },
	{ label: 'Besluit', state: 'todo' },
	{ label: 'Verzonden', state: 'todo' },
]

const BRP = {
	available: true,
	kind: 'person',
	person: {
		name: 'Esther van Dam',
		bsnMasked: '****3021',
		address: {
			street: 'Populierenlaan',
			number: '22',
			postcode: '2595 AB',
			city: 'Den Haag',
		},
	},
}

interface Setup {
	cases?: Array<Record<string, unknown>>
	messages?: Array<Record<string, unknown>>
	requests?: Array<Record<string, unknown>>
	/** The labels of the mandates Esther holds. */
	mandates?: string[]
	/** The registered-details answer. */
	details?: Record<string, unknown>
	/** The unread count the contributions answer carries. */
	unread?: number
	/** The citizen case's withdrawal offer. */
	withdrawal?: Record<string, unknown>
	/** A change to the site answer, as another portal would declare it. */
	portalPatch?: (portal: Record<string, unknown>) => Record<string, unknown>
	/** Give dossiq's greeting block today's date (it leaves the date out). */
	greetingDate?: boolean
	/** What the session answer carries besides the name (salutation, previous sign-in). */
	session?: Record<string, unknown>
	lang?: 'en'
}

interface Opened {
	/** The registered-details reads the page made. */
	detailsReads: () => number
	/** The bodies of the writes the page made to an action. */
	writes: Array<{ url: string; body: string }>
}

/**
 * Make sure the example site is on the instance (ci-seed.sh does not install
 * this one).
 *
 * @param request The request fixture.
 * @return Nothing.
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
 * Sign Esther in and open one in-site route with what the scenario varies.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param route The in-site route.
 * @param setup What the scenario varies.
 * @return What the page asked and wrote.
 */
async function open(
	page: Page,
	request: APIRequestContext,
	route: string,
	setup: Setup = {},
): Promise<Opened> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-mvz-${Date.now()}`,
		'citizen',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.clock.install({ time: new Date(2026, 11, 2, 10, 0, 0) })

	let detailsReads = 0
	const writes: Array<{ url: string; body: string }> = []

	if (setup.portalPatch) {
		const patch = setup.portalPatch
		await page.route('**/api/content/site?*', async (route) => {
			const response = await route.fetch()
			await route.fulfill({ response, json: patch(await response.json()) })
		})
	}
	await page.route('**/portal/api/session', async (route) => {
		if (route.request().method() !== 'GET') {
			await route.fallback()
			return
		}
		const response = await route.fetch()
		const json = response.ok() ? await response.json() : {}
		await route.fulfill({
			response,
			json: {
				...json,
				displayName: 'Esther van Dam',
				...(setup.session || {}),
			},
		})
	})
	// dossiq's own contribution, with the unread count the inbox reader gives.
	await page.route('**/portal/api/contributions', async (route) => {
		const response = await route.fetch()
		const json = await response.json()
		expect(
			(json.contributions || []).some(
				(c: { app: string }) => c.app === 'dossiq',
			),
			'dossiq must be enabled on the instance (ci-seed.sh enables it)',
		).toBeTruthy()
		if (setup.greetingDate) {
			for (const c of json.contributions || []) {
				for (const p of c.pages || []) {
					for (const b of p.blocks || []) {
						if (b && b.type === 'greeting') {
							b.showDate = true
						}
					}
				}
			}
		}
		await route.fulfill({
			response,
			json: { ...json, unreadCount: setup.unread ?? 0 },
		})
	})
	await page.route('**/portal/api/inbox', (route) =>
		route.fulfill({
			json: { messages: setup.messages || [EXTENSION, RECEIPT] },
		}),
	)
	const cases = setup.cases || [WOO, SUBSIDY]
	await page.route('**/portal/api/collections/dossiq/case?*', (route) =>
		route.fulfill({ json: { objects: cases } }),
	)
	await page.route('**/portal/api/collections/dossiq/case/*/steps?*', (route) =>
		route.fulfill({ json: { steps: STEPS } }),
	)
	await page.route('**/portal/api/collections/dossiq/case/*/timeline?*', (route) =>
		route.fulfill({ json: { entries: [] } }),
	)
	await page.route('**/portal/api/citizen/cases/dossiq/case/*', (route) => {
		const id = decodeURIComponent(
			new URL(route.request().url()).pathname.split('/').pop() || '',
		)
		const row = cases.find((c) => c.id === id) || cases[0]
		return route.fulfill({
			json: {
				case: row,
				writableSet: { fields: [], documents: { open: false } },
				withdrawal: setup.withdrawal || {
					declared: true,
					open: true,
					confirmText: 'Weet u het zeker?',
				},
				documents: [
					{
						id: 'd-1',
						title: 'Woo-verzoek.pdf',
						mimeType: 'application/pdf',
						size: 84000,
						createdAt: '2026-11-04',
					},
				],
			},
		})
	})
	await page.route(
		'**/portal/api/collections/dossiq/aanvullingsverzoek?*',
		(route) =>
			route.fulfill({
				json: { objects: setup.requests || [DOCUMENT_TO_SEND] },
			}),
	)
	await page.route('**/portal/api/my-cases*', (route) =>
		route.fulfill({
			json: {
				cases: [],
				mandates: (setup.mandates ?? ['J. van Dam']).map((label, i) => ({
					id: `md-${i}`,
					label,
				})),
			},
		}),
	)
	await page.route('**/portal/api/identity/registered-details', (route) => {
		detailsReads += 1
		return route.fulfill({ json: setup.details || BRP })
	})
	// Any write to an app's action is answered here and kept, so a test can
	// read what the form sent without writing to dossiq.
	await page.route('**/portal/api/**', async (route) => {
		const req = route.request()
		if (req.method() === 'POST' && !/\/session/.test(req.url())) {
			writes.push({ url: req.url(), body: req.postData() || '' })
			await route.fulfill({ status: 201, json: { ok: true, id: 'new-1' } })
			return
		}
		await route.fallback()
	})

	const lang = setup.lang ? `&lang=${setup.lang}` : ''
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent(route)}${lang}`,
	)
	return { detailsReads: () => detailsReads, writes }
}

/**
 * Open the overview and wait for its blocks.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param setup What the scenario varies.
 * @return What the page asked and wrote.
 */
async function openOverview(
	page: Page,
	request: APIRequestContext,
	setup: Setup = {},
): Promise<Opened> {
	const opened = await open(page, request, '/mijn', setup)
	await expect(page.getByTestId('mijn-greeting')).toBeVisible()
	await expect(page.getByTestId('mijn-cases-block')).toBeVisible()
	return opened
}

/**
 * Open MVZ-2026-1187 (or another case) and wait for its head and steps.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param setup What the scenario varies.
 * @param id The case id.
 * @return What the page asked and wrote.
 */
async function openCase(
	page: Page,
	request: APIRequestContext,
	setup: Setup = {},
	id = 'c-1187',
): Promise<Opened> {
	const opened = await open(page, request, `/mijn/dossiq/mijnZaken/${id}`, setup)
	await expect(page.getByTestId('record-head')).toBeVisible()
	await expect(page.getByTestId('mijn-steps-block')).toBeVisible()
	return opened
}

/**
 * The part of the page a locator stands in: top, main or aside.
 *
 * @param locator The element.
 * @return The part's place.
 */
async function placeOf(locator: Locator): Promise<string | null> {
	return locator.evaluate(
		(node) => node.closest('[data-place]')?.getAttribute('data-place') ?? null,
	)
}

/**
 * The side-column note with a title.
 *
 * @param page The page.
 * @param title The note's title.
 * @return The note.
 */
function note(page: Page, title: string): Locator {
	return page.getByTestId('mijn-block-note').filter({
		has: page.locator('.pq-block-note__title', { hasText: title }),
	})
}

/**
 * The record head's meta line without the badge that stands in its row.
 *
 * @param head The record head.
 * @return The meta line's words.
 */
async function metaWithoutBadge(head: Locator): Promise<string> {
	return head.getByTestId('record-head-meta').evaluate((node) => {
		const copy = node.cloneNode(true) as HTMLElement
		copy.querySelectorAll('[data-testid="record-head-badge"]').forEach((badge) =>
			badge.remove(),
		)
		return (copy.textContent || '').replace(/\s+/g, ' ').trim()
	})
}

/**
 * An rgb() colour as its three channels.
 *
 * @param value The computed colour.
 * @return [r, g, b].
 */
function rgb(value: string): number[] {
	return (value.match(/\d+(\.\d+)?/g) || []).slice(0, 3).map(Number)
}

test.describe('the overview as board rijkshuisstijl/PtOverview', () => {
	test('greeting and to-do across the width, Berichtenbox and Lopende zaken beside three notes, no tiles, no Recent', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-ministrys-overview-as-board-rijkshuisstijlptoverview
		// @e2e portal-contribution-contract::the-overview-does-not-draw-the-case-pages-notes
		await openOverview(page, request)
		const greeting = page.getByTestId('mijn-greeting')
		const tasks = page.getByTestId('mijn-tasks-block')
		const inbox = page.getByTestId('mijn-inbox-block')
		const cases = page.getByTestId('mijn-cases-block')
		expect(await placeOf(greeting)).toBe('top')
		expect(await placeOf(tasks)).toBe('top')
		expect(await placeOf(inbox)).toBe('main')
		expect(await placeOf(cases)).toBe('main')
		await expect(
			inbox.getByRole('heading', { name: 'Berichtenbox' }),
		).toBeVisible()
		await expect(
			cases.getByRole('heading', { name: 'Lopende zaken' }),
		).toBeVisible()
		// Messages first, then the cases.
		const inboxBox = await inbox.boundingBox()
		const casesBox = await cases.boundingBox()
		expect(inboxBox!.y).toBeLessThan(casesBox!.y)
		// One line per case.
		await expect(cases.getByTestId('mijn-case-card')).toHaveCount(2)

		// The three notes in the side column, beside the main column, each with its link.
		for (const [title, link] of [
			['Uw gegevens', 'Alle gegevens'],
			['Machtigingen', 'Machtigingen beheren'],
			['Instellingen', 'Instellingen wijzigen'],
		]) {
			const n = note(page, title)
			await expect(n).toBeVisible()
			expect(await placeOf(n)).toBe('aside')
			await expect(n.getByTestId('mijn-block-note-link')).toHaveText(link)
			expect((await n.boundingBox())!.x).toBeGreaterThan(
				casesBox!.x + casesBox!.width - 1,
			)
		}
		// The case page's notes stay on the case page.
		for (const title of ['Uw rechten', 'Termijn', 'Wie ziet deze zaak']) {
			await expect(note(page, title)).toHaveCount(0)
		}
		// The top runs across the width: the greeting is wider than the main column.
		expect((await greeting.boundingBox())!.width).toBeGreaterThan(
			casesBox!.width,
		)

		// No start tiles and no "Recent" list.
		await expect(
			page.getByText('Informatie opvragen (Woo-verzoek)'),
		).toHaveCount(0)
		await expect(page.getByRole('heading', { name: 'Recent' })).toHaveCount(0)
		await expect(page.getByTestId('mijn-inbox-recent-row')).toHaveCount(0)
	})

	test('a case row carries its number and the day it came in; without a start date its number alone', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-case-row-carries-its-number-and-the-day-it-came-in
		// The scenario's line names no organisation; a case without one leaves that part out.
		const { organisationPublicName: _org, ...woo } = WOO
		await openOverview(page, request, { cases: [woo, SUBSIDY] })
		const woorow = page
			.getByTestId('mijn-case-card')
			.filter({ hasText: WOO.title })
		await expect(woorow.getByTestId('mijn-case-card-line')).toHaveText(
			'MVZ-2026-1187 · ingediend 4 november 2026',
		)
		await expect(woorow.getByTestId('mijn-data-badge')).toHaveText(
			'In behandeling',
		)
		await expect(woorow.getByTestId('mijn-case-card-step-line')).toHaveText(
			'Stap 2 van 4 · klaar uiterlijk 30 december',
		)
		// The tag and the step line stand to the right of the title.
		const title = await woorow.getByText(WOO.title).boundingBox()
		const badge = await woorow.getByTestId('mijn-data-badge').boundingBox()
		expect(badge!.x).toBeGreaterThan(title!.x + title!.width)

		const subsidy = page
			.getByTestId('mijn-case-card')
			.filter({ hasText: SUBSIDY.title })
		await expect(subsidy.getByTestId('mijn-case-card-line')).toHaveText(
			'MVZ-2026-1201',
		)
	})

	test('a message carries its sender and its day, with a square while unread', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-message-carries-its-sender-and-its-day
		await openOverview(page, request)
		const rows = page.getByTestId('mijn-inbox-plain-row')
		const extension = rows.filter({ hasText: EXTENSION.subject })
		await expect(extension.getByTestId('mijn-inbox-line')).toHaveText(
			'Ministerie van Voorbeeldzaken · vandaag',
		)
		await expect(extension.locator('.pq-inbox-block__dot')).toHaveClass(
			/pq-inbox-block__dot--unread/,
		)
		await expect(extension.locator('.sr-only')).toHaveText('Nieuw:')
		const receipt = rows.filter({ hasText: RECEIPT.subject })
		await expect(receipt.getByTestId('mijn-inbox-line')).toHaveText(
			'Ministerie van Voorbeeldzaken · 4 november',
		)
		await expect(receipt.locator('.pq-inbox-block__dot')).not.toHaveClass(
			/pq-inbox-block__dot--unread/,
		)
	})

	test('the to-do card stands under the greeting without a heading, with the secondary button', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-ministrys-to-do-card-as-board-rijkshuisstijlptoverview
		await openOverview(page, request)
		const tasks = page.getByTestId('mijn-tasks-block')
		await expect(tasks.getByText(DOCUMENT_TO_SEND.summary)).toBeVisible()
		await expect(
			page.getByRole('heading', { name: 'Wat u nog moet doen' }),
		).toHaveCount(0)
		const greetingBox = await page.getByTestId('mijn-greeting').boundingBox()
		expect((await tasks.boundingBox())!.y).toBeGreaterThanOrEqual(
			greetingBox!.y + greetingBox!.height - 1,
		)
		const button = tasks
			.getByRole('link', { name: 'Document toevoegen' })
			.or(tasks.getByRole('button', { name: 'Document toevoegen' }))
		await expect(button.first()).toHaveClass(/utrecht-button--secondary-action/)
		await expect(button.first()).not.toHaveClass(
			/utrecht-button--primary-action/,
		)
	})

	test('a portal that says neither keeps the heading and the primary button', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-portal-that-says-neither
		await openOverview(page, request, {
			portalPatch: (portal) => ({
				...portal,
				blockLayout: (
					portal.blockLayout as Array<Record<string, unknown>>
				).map((entry) => {
					if (entry.type !== 'tasks' || entry.page !== 'overzicht') {
						return entry
					}
					const { heading: _h, button: _b, ...rest } = entry
					return rest
				}),
			}),
		})
		const tasks = page.getByTestId('mijn-tasks-block')
		await expect(
			tasks.getByRole('heading', { name: 'Wat u nog moet doen' }),
		).toBeVisible()
		const button = tasks
			.getByRole('link', { name: 'Document toevoegen' })
			.or(tasks.getByRole('button', { name: 'Document toevoegen' }))
		await expect(button.first()).toHaveClass(/utrecht-button--primary-action/)
	})

	test('a portal without a layout draws the overview as before, in one part', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-portal-without-a-layout
		await openOverview(page, request, {
			portalPatch: (portal) => {
				const { blockLayout: _l, blockNotes: _n, ...rest } = portal
				return rest
			},
		})
		// dossiq's own overview: its heading on the to-do card, its start tiles, its Recent list.
		await expect(
			page.getByRole('heading', { name: 'Wat u nog moet doen' }),
		).toBeVisible()
		await expect(
			page.getByText('Informatie opvragen (Woo-verzoek)'),
		).toBeVisible()
		await expect(
			page
				.getByTestId('contribution-page-part')
				.and(page.locator('[data-place="aside"]')),
		).toHaveCount(0)
		await expect(page.getByTestId('mijn-block-note')).toHaveCount(0)
	})
})

test.describe('the counted greeting', () => {
	test("MijnOverheid (voorbeeld) counts Esther's new messages and the case that waits on her", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::mijnoverheid-voorbeeld-counts-esthers-new-messages-and-the-case-that-waits-on-her
		await openOverview(page, request, { unread: 2 })
		await expect(page.getByTestId('mijn-greeting-line')).toContainText(
			'U heeft 2 nieuwe berichten en 1 zaak die op u wacht.',
		)
	})

	test('in English', async ({ page, request }) => {
		await openOverview(page, request, { unread: 2, lang: 'en' })
		await expect(page.getByTestId('mijn-greeting-line')).toContainText(
			'You have 2 new messages and 1 case waiting for you.',
		)
	})

	test('with no unread message that clause is left out', async ({
		page,
		request,
	}) => {
		await openOverview(page, request, { unread: 0 })
		const line = page.getByTestId('mijn-greeting-line')
		await expect(line).toContainText('1 zaak die op u wacht.')
		await expect(line).not.toContainText('nieuw')
	})
})

test.describe('the side-column notes on the overview', () => {
	test('Uw gegevens names Esther and her registered address', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::uw-gegevens-on-the-overview
		// @e2e portal-contribution-contract::uw-gegevens-names-the-registered-address-as-board-rijkshuisstijlptoverview
		const opened = await openOverview(page, request)
		const details = note(page, 'Uw gegevens')
		const terms = details.getByTestId('mijn-block-note-terms')
		await expect(terms.locator('dt')).toContainText(['Naam', 'BSN', 'Adres'])
		await expect(
			terms
				.locator('dt', { hasText: 'Naam' })
				.locator('xpath=following-sibling::dd[1]'),
		).toHaveText('Esther van Dam')
		await expect(
			terms
				.locator('dt', { hasText: 'Adres' })
				.locator('xpath=following-sibling::dd[1]'),
		).toHaveText('Populierenlaan 22, 2595 AB Den Haag')
		// The BSN reaches the page masked only.
		await expect(
			terms
				.locator('dt', { hasText: 'BSN' })
				.locator('xpath=following-sibling::dd[1]'),
		).toHaveText('****3021')
		// Then the sentence, then the link.
		await expect(details.locator('.pq-block-note__text')).toHaveText(
			'Uit de Basisregistratie Personen. Klopt er iets niet? Meld het bij uw gemeente.',
		)
		await expect(details.getByTestId('mijn-block-note-link')).toHaveText(
			'Alle gegevens',
		)
		expect(opened.detailsReads()).toBeGreaterThan(0)
	})

	test('when the registration answers nothing, Adres is left out and Naam stays', async ({
		page,
		request,
	}) => {
		await openOverview(page, request, {
			details: { available: false, reason: 'source_unavailable' },
		})
		const terms = note(page, 'Uw gegevens').getByTestId('mijn-block-note-terms')
		await expect(terms.locator('dt', { hasText: 'Naam' })).toBeVisible()
		await expect(terms.locator('dt', { hasText: 'Adres' })).toHaveCount(0)
	})

	test('the site asks the registered details only while a note names the address', async ({
		page,
		request,
	}) => {
		const opened = await openOverview(page, request, {
			portalPatch: (portal) => ({
				...portal,
				blockNotes: (
					portal.blockNotes as Array<Record<string, unknown>>
				).map((entry) =>
					entry.title === 'Uw gegevens'
						? { ...entry, text: 'Naam | {viewer}', translations: {} }
						: entry,
				),
			}),
		})
		await expect(
			note(page, 'Uw gegevens').getByTestId('mijn-block-note-terms'),
		).toContainText('Esther van Dam')
		expect(opened.detailsReads()).toBe(0)
	})

	test('Machtigingen names J. van Dam in bold', async ({ page, request }) => {
		// @e2e portal-contribution-contract::machtigingen-on-the-overview-as-board-rijkshuisstijlptoverview
		await openOverview(page, request, { mandates: ['J. van Dam'] })
		const mandates = note(page, 'Machtigingen')
		await expect(mandates.locator('.pq-block-note__text')).toHaveText(
			'U handelt ook namens J. van Dam. Kies boven in het menu voor wie u kijkt.',
		)
		await expect(mandates.getByTestId('mijn-block-note-strong')).toHaveText(
			'J. van Dam',
		)
		await expect(mandates.getByTestId('mijn-block-note-link')).toHaveText(
			'Machtigingen beheren',
		)
	})

	test('nobody to act for: the empty text and the link', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::nobody-to-act-for
		await openOverview(page, request, { mandates: [] })
		const mandates = note(page, 'Machtigingen')
		await expect(mandates.locator('.pq-block-note__text')).toHaveText(
			'Bepaal wie uw zaken mag inzien of namens u mag regelen.',
		)
		await expect(mandates.getByTestId('mijn-block-note-strong')).toHaveCount(0)
		await expect(mandates.getByTestId('mijn-block-note-link')).toHaveText(
			'Machtigingen beheren',
		)
	})
})

test.describe('the case page as board rijkshuisstijl/PtCase', () => {
	test('the head: badge, meta line and intro over and under the title', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-ministrys-case-head-as-board-rijkshuisstijlptcase
		// @e2e portal-contribution-contract::a-case-without-a-case-type-name
		// WOO names no caseTypeName, so the meta line ends at the case number.
		await openCase(page, request)
		const head = page.getByTestId('record-head')
		await expect(head.getByTestId('record-head-badge')).toHaveText(
			'In behandeling',
		)
		// The badge stands beside the meta line, inside its row.
		expect(await metaWithoutBadge(head)).toBe(
			'Ministerie van Voorbeeldzaken · zaaknummer MVZ-2026-1187',
		)
		await expect(head.getByRole('heading', { level: 1 })).toHaveText(WOO.title)
		await expect(head.getByTestId('record-head-intro')).toHaveText(
			'Ingediend op 4 november 2026. U krijgt uiterlijk 30 december 2026 een besluit.',
		)
		const meta = await head.getByTestId('record-head-meta').boundingBox()
		const title = await head.getByRole('heading', { level: 1 }).boundingBox()
		const intro = await head.getByTestId('record-head-intro').boundingBox()
		expect(meta!.y).toBeLessThan(title!.y)
		expect(intro!.y).toBeGreaterThan(title!.y)
	})

	test('the head in English', async ({ page, request }) => {
		await openCase(page, request, { lang: 'en' })
		const head = page.getByTestId('record-head')
		expect(await metaWithoutBadge(head)).toBe(
			'Ministerie van Voorbeeldzaken · case number MVZ-2026-1187',
		)
		await expect(head.getByTestId('record-head-intro')).toHaveText(
			'Submitted on 4 November 2026. You will get a decision by 30 December 2026.',
		)
	})

	test('the steps as bars across the top, the blocks in the main column, Uw rechten aside', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-ministrys-case-page-as-board-rijkshuisstijlptcase-lays-out-the-steps
		await openCase(page, request)
		const steps = page.getByTestId('mijn-steps-block')
		expect(await placeOf(steps)).toBe('top')
		await expect(steps.getByRole('heading', { name: 'Stappen' })).toBeVisible()
		const bars = steps.locator('.pq-step-bars__step')
		await expect(bars).toHaveCount(4)
		// All four bars on one row, across the width.
		const first = await bars.nth(0).boundingBox()
		const last = await bars.nth(3).boundingBox()
		expect(Math.abs(first!.y - last!.y)).toBeLessThan(2)
		const colour = (i: number) =>
			bars
				.nth(i)
				.locator('.pq-step-bars__bar')
				.evaluate((node) => getComputedStyle(node).backgroundColor)
		const [done, current, todo] = [
			rgb(await colour(0)),
			rgb(await colour(1)),
			rgb(await colour(2)),
		]
		// Done green, current blue, to do grey.
		expect(done[1]).toBeGreaterThan(done[0])
		expect(done[1]).toBeGreaterThan(done[2])
		expect(current[2]).toBeGreaterThan(current[0])
		expect(current[2]).toBeGreaterThan(current[1])
		expect(Math.max(...todo) - Math.min(...todo)).toBeLessThan(40)
		await expect(bars.nth(1)).toHaveAttribute('aria-current', 'step')

		for (const heading of ['Uw verzoek', 'Documenten', 'Verloop']) {
			const h = page.getByRole('heading', { name: heading, exact: true })
			await expect(h).toBeVisible()
			expect(await placeOf(h)).toBe('main')
		}
		const rights = note(page, 'Uw rechten')
		expect(await placeOf(rights)).toBe('aside')
		await expect(rights.locator('.pq-block-note__lines > li')).toHaveCount(3)
	})

	test('the crumbs are the way back; no back button and no withdraw button, while Uw rechten offers withdrawal', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-ministrys-case-page-as-board-rijkshuisstijlptcase-names-the-trail
		await openCase(page, request)
		const trail = page.getByTestId('record-trail')
		await expect(trail).toHaveText(
			/Overzicht\s*>?\s*Lopende zaken\s*>?\s*MVZ-2026-1187/,
		)
		await expect(trail.getByRole('link', { name: 'Overzicht' })).toBeVisible()
		await expect(
			trail.getByRole('link', { name: 'Lopende zaken' }),
		).toBeVisible()
		await expect(page.getByText('Terug naar Mijn zaken')).toHaveCount(0)
		await expect(page.getByTestId('case-withdraw')).toHaveCount(0)
		await expect(
			page.getByRole('button', { name: 'Aanvraag intrekken' }),
		).toHaveCount(0)
		await expect(note(page, 'Uw rechten')).toContainText(
			'U kunt uw verzoek op elk moment intrekken.',
		)
	})

	test('a portal that says neither draws the withdraw button', async ({
		page,
		request,
	}) => {
		await openCase(page, request, {
			portalPatch: (portal) => ({
				...portal,
				blockLayout: (
					portal.blockLayout as Array<Record<string, unknown>>
				).map((entry) => {
					if (entry.type !== 'citizenCase') {
						return entry
					}
					const { withdraw: _w, ...rest } = entry
					return rest
				}),
			}),
		})
		await expect(page.getByTestId('case-withdraw')).toBeVisible()
	})
})

test.describe('the term and who sees the case', () => {
	const RUNNING = { ...WOO, termStartsAt: '2026-11-05', deadline: '2026-12-17' }

	test('Termijn counts day 28 of 42; Wie ziet deze zaak names Esther and the team', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-term-and-who-sees-the-case-as-board-rijkshuisstijlptcase
		await openCase(page, request, { cases: [RUNNING] })
		const term = note(page, 'Termijn')
		expect(await placeOf(term)).toBe('aside')
		await expect(term.getByTestId('mijn-block-note-figure')).toContainText(
			'Dag 28 van 42',
		)
		await expect(term.getByTestId('mijn-block-note-figure')).toContainText(
			'uiterlijk 17 december',
		)
		const who = note(page, 'Wie ziet deze zaak')
		const rows = who.getByTestId('mijn-block-note-rows').locator('li')
		await expect(rows).toHaveCount(2)
		await expect(rows.nth(0)).toContainText('Esther van Dam')
		await expect(rows.nth(0)).toContainText('verzoeker (u)')
		await expect(rows.nth(1)).toContainText('Team Woo')
		await expect(rows.nth(1)).toContainText('behandelaar')
	})

	test("a case without a public team name shows Esther's row only", async ({
		page,
		request,
	}) => {
		const { assignedGroupPublicName: _g, ...noTeam } = RUNNING
		await openCase(page, request, { cases: [noTeam] })
		const rows = note(page, 'Wie ziet deze zaak')
			.getByTestId('mijn-block-note-rows')
			.locator('li')
		await expect(rows).toHaveCount(1)
		await expect(rows.first()).toContainText('Esther van Dam')
	})

	test('a case that has ended shows no day count', async ({ page, request }) => {
		// @e2e portal-contribution-contract::a-case-that-has-ended
		await openCase(page, request, {
			cases: [
				{ ...RUNNING, isFinalStatus: true, statusPublicLabel: 'Afgerond' },
			],
		})
		await expect(note(page, 'Wie ziet deze zaak')).toBeVisible()
		await expect(page.getByText(/Dag \d+ van \d+/)).toHaveCount(0)
	})

	test('the notes in English', async ({ page, request }) => {
		await openCase(page, request, { cases: [RUNNING], lang: 'en' })
		await expect(
			note(page, 'Term').getByTestId('mijn-block-note-figure'),
		).toContainText('Day 28 of 42')
		await expect(
			note(page, 'Term').getByTestId('mijn-block-note-figure'),
		).toContainText('by 17 December')
		await expect(note(page, 'Who sees this case')).toContainText(
			'requester (you)',
		)
	})
})

test.describe("the case head's buttons", () => {
	test('Vraag stellen and Verzoek aanvullen beside the title; Verzoek aanvullen opens the message form and sends it about the case', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::board-rijkshuisstijlptcases-head-buttons
		const opened = await openCase(page, request)
		const actions = page.getByTestId('record-head-actions')
		const buttons = actions.getByRole('button')
		await expect(buttons).toHaveText(['Vraag stellen', 'Verzoek aanvullen'])
		await expect(buttons.nth(0)).toHaveClass(/utrecht-button--primary-action/)
		await expect(buttons.nth(1)).toHaveClass(/utrecht-button--secondary-action/)
		// Beside the title.
		const title = await page
			.getByTestId('record-head')
			.getByRole('heading', { level: 1 })
			.boundingBox()
		const first = await buttons.nth(0).boundingBox()
		expect(first!.x).toBeGreaterThan(title!.x)
		expect(first!.y).toBeLessThan(title!.y + title!.height + 80)
		// No separate "Bericht sturen" button of the page's own.
		await expect(
			page.getByRole('button', { name: 'Bericht sturen' }),
		).toHaveCount(0)

		// Closing the form gives the focus back to the head button.
		await buttons.nth(1).click()
		await expect(
			page.getByRole('heading', { name: 'Verzoek aanvullen' }),
		).toBeVisible()
		await page.getByRole('button', { name: 'Annuleren' }).click()
		await expect(
			page.getByRole('heading', { name: 'Verzoek aanvullen' }),
		).toHaveCount(0)
		await expect(buttons.nth(1)).toBeFocused()

		await buttons.nth(1).click()
		await expect(
			page.getByRole('heading', { name: 'Verzoek aanvullen' }),
		).toBeVisible()
		const message = page.getByLabel('Uw bericht')
		await expect(message).toBeVisible()
		await expect(page.getByRole('button', { name: /^Bijlagen/ })).toHaveCount(1)
		// The subject is preset, so the form does not ask it.
		await expect(page.getByLabel('Onderwerp')).toHaveCount(0)
		await message.fill('Hierbij stuur ik de ontbrekende bijlage.')
		await page.getByRole('button', { name: 'Antwoorden' }).click()
		await expect.poll(() => opened.writes.length).toBeGreaterThan(0)
		const sent = opened.writes.map((w) => w.body).join('\n')
		expect(sent).toContain('Aanvulling op mijn verzoek')
		expect(sent).toContain('c-1187')
		expect(sent).toContain('Hierbij stuur ik de ontbrekende bijlage.')
	})

	test('the buttons in English', async ({ page, request }) => {
		await openCase(page, request, { lang: 'en' })
		await expect(
			page.getByTestId('record-head-actions').getByRole('button'),
		).toHaveText(['Ask a question', 'Add to your request'])
	})
})

test.describe('links inside a note line', () => {
	/**
	 * Give Uw rechten one more line, as another portal might word it.
	 *
	 * @param line The extra line.
	 * @return The site patch.
	 */
	const withRightsLine = (line: string) => (portal: Record<string, unknown>) => ({
		...portal,
		blockNotes: (portal.blockNotes as Array<Record<string, unknown>>).map(
			(entry) =>
				entry.title === 'Uw rechten'
					? { ...entry, text: `${entry.text}\n${line}`, translations: {} }
					: entry,
		),
	})

	test("an in-site route is a link, withdraw opens the case screen's confirmation, an outside link reads as its words", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-line-links-inside-its-sentence
		await openCase(page, request, {
			portalPatch: withRightsLine(
				'Lees ook [elders](https://example.com/rechten) over uw rechten.',
			),
		})
		const rights = note(page, 'Uw rechten')

		// The outside link reads as its words alone.
		await expect(rights).toContainText('Lees ook elders over uw rechten.')
		await expect(rights.getByRole('link', { name: 'elders' })).toHaveCount(0)
		await expect(rights.locator('a[href*="example.com"]')).toHaveCount(0)

		// withdraw: a link-styled button, also while the citizenCase block says withdraw: false.
		await expect(page.getByTestId('case-withdraw')).toHaveCount(0)
		const withdraw = rights.getByTestId('mijn-block-note-inline-action')
		await expect(withdraw).toHaveText('intrekken')
		await withdraw.click()
		const confirm = page.getByTestId('case-withdraw-confirm')
		await expect(confirm).toBeVisible()
		await expect(confirm).toContainText('Weet u het zeker?')
		await page.getByTestId('case-withdraw-cancel').click()
		await expect(confirm).toHaveCount(0)

		// The in-site route opens in the site.
		const link = rights.getByTestId('mijn-block-note-inline-link')
		await expect(link).toHaveText('in gebreke stellen')
		await link.click()
		await expect(page).toHaveURL(/veelgestelde-vragen/)
		await expect(page.getByTestId('record-head')).toHaveCount(0)
	})

	test('an action the page cannot open now reads as its words', async ({
		page,
		request,
	}) => {
		await openCase(page, request, {
			withdrawal: {
				declared: true,
				open: false,
				reason: 'Er is al een besluit genomen.',
			},
		})
		const rights = note(page, 'Uw rechten')
		await expect(rights).toContainText(
			'U kunt uw verzoek op elk moment intrekken.',
		)
		await expect(
			rights.getByTestId('mijn-block-note-inline-action'),
		).toHaveCount(0)
		// The in-site link stays a link.
		await expect(rights.getByTestId('mijn-block-note-inline-link')).toHaveText(
			'in gebreke stellen',
		)
	})
})

test.describe('a portal without notes', () => {
	test('every block draws as before: no side column, no note', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-portal-without-notes
		await openCase(page, request, {
			portalPatch: (portal) => {
				const { blockNotes: _n, ...rest } = portal
				return rest
			},
		})
		await expect(page.getByTestId('mijn-block-note')).toHaveCount(0)
		// The blocks the layout places are all still there.
		for (const heading of ['Stappen', 'Uw verzoek', 'Documenten', 'Verloop']) {
			await expect(
				page.getByRole('heading', { name: heading, exact: true }),
			).toBeVisible()
		}
		await expect(
			page.getByTestId('record-head-actions').getByRole('button'),
		).toHaveCount(2)
	})
})

/**
 * A message of the Berichtenbox, numbered.
 *
 * @param i The number.
 * @return The message.
 */
function messageNo(i: number): Record<string, unknown> {
	const day = String(28 - i).padStart(2, '0')
	return {
		id: `m-n${i}`,
		subject: `Bericht nummer ${i}`,
		receivedAt: `2026-11-${day}T09:00:00+01:00`,
		read: true,
		senderRole: 'Ministerie van Voorbeeldzaken',
		_source: SOURCE,
	}
}

/**
 * A case of Lopende zaken, numbered.
 *
 * @param i The number.
 * @return The case.
 */
function caseNo(i: number): Record<string, unknown> {
	return {
		id: `c-n${i}`,
		identifier: `MVZ-2026-20${String(i).padStart(2, '0')}`,
		title: `Zaak nummer ${i}`,
		statusPublicLabel: 'In behandeling',
		startDate: `2026-11-${String(10 + i).padStart(2, '0')}`,
		portalTurn: 'us',
		isFinalStatus: i === 5,
	}
}

test.describe('the counted links to all messages and all cases', () => {
	test('Esther has 14 messages and 5 cases: Alle berichten (14) and Alle zaken (5)', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-ministrys-overview-counts-its-messages-and-its-cases-as-board-rijkshuisstijlptoverview
		const messages = Array.from({ length: 14 }, (_, i) => messageNo(i + 1))
		const cases = Array.from({ length: 5 }, (_, i) => caseNo(i + 1))
		await openOverview(page, request, { messages, cases })
		const inbox = page.getByTestId('mijn-inbox-block')
		const casesBlock = page.getByTestId('mijn-cases-block')
		await expect(
			inbox.getByRole('link', { name: /^Alle berichten/ }),
		).toHaveText('Alle berichten (14)')
		await expect(
			casesBlock.getByRole('link', { name: /^Alle zaken/ }),
		).toHaveText('Alle zaken (5)')
		// The count is of them all, not of the rows on screen.
		expect(await inbox.getByText(/^Bericht nummer \d+$/).count()).toBeLessThan(
			14,
		)
	})

	test('a portal that does not ask for the count reads the link alone', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-portal-that-does-not-ask-for-the-count
		const messages = Array.from({ length: 14 }, (_, i) => messageNo(i + 1))
		const cases = Array.from({ length: 5 }, (_, i) => caseNo(i + 1))
		await openOverview(page, request, {
			messages,
			cases,
			portalPatch: (portal) => ({
				...portal,
				blockLayout: (
					(portal.blockLayout as Array<Record<string, unknown>>) || []
				).map((entry) => {
					const { allCount: _drop, ...rest } = entry
					return rest
				}),
			}),
		})
		await expect(
			page
				.getByTestId('mijn-inbox-block')
				.getByRole('link', { name: /^Alle berichten/ }),
		).toHaveText('Alle berichten')
		await expect(
			page
				.getByTestId('mijn-cases-block')
				.getByRole('link', { name: /^Alle zaken/ }),
		).toHaveText('Alle zaken')
	})
})

test.describe('the greeting by salutation and the previous sign-in', () => {
	const ESTHER = {
		salutation: 'mevrouw Van Dam',
		salutations: { nl: 'mevrouw Van Dam', en: 'Ms Van Dam' },
		previousLoginAt: '2026-11-28T19:12:00+01:00',
	}

	test('Welkom, mevrouw Van Dam under Laatst ingelogd op 28 november 2026 om 19:12; in English too', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-ministrys-overview-welcomes-esther-as-board-rijkshuisstijlptoverview
		await openOverview(page, request, { session: ESTHER })
		const greeting = page.getByTestId('mijn-greeting')
		await expect(greeting.getByRole('heading', { level: 1 })).toHaveText(
			'Welkom, mevrouw Van Dam',
		)
		await expect(greeting).toContainText(
			'Laatst ingelogd op 28 november 2026 om 19:12',
		)
		// Not today's date.
		await expect(greeting).not.toContainText('2 december 2026')

		await page.goto(
			`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn')}&lang=en`,
		)
		await expect(greeting.getByRole('heading', { level: 1 })).toHaveText(
			'Welcome, Ms Van Dam',
		)
		await expect(greeting).toContainText(
			'Last signed in on 28 November 2026 at 19:12',
		)
	})

	test('no salutation and no earlier sign-in: the hour and the first name under today', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::no-salutation-and-no-earlier-sign-in
		// dossiq's own greeting leaves today's date out, so it draws no line at all.
		await openOverview(page, request, {
			session: { salutation: '', salutations: null, previousLoginAt: null },
		})
		await expect(
			page.getByTestId('mijn-greeting').getByRole('heading', { level: 1 }),
		).toHaveText('Goedemorgen, Esther')
		await expect(page.getByTestId('mijn-greeting-date')).toHaveCount(0)
		// A greeting that carries the date reads today's date over it.
		await openOverview(page, request, {
			greetingDate: true,
			session: { salutation: '', salutations: null, previousLoginAt: null },
		})
		const greeting = page.getByTestId('mijn-greeting')
		// 10:00 on the fixed clock.
		await expect(greeting.getByRole('heading', { level: 1 })).toHaveText(
			'Goedemorgen, Esther',
		)
		await expect(page.getByTestId('mijn-greeting-date')).toHaveText(
			'Woensdag 2 december 2026',
		)
		await expect(greeting).not.toContainText('Laatst ingelogd')
	})
})

test.describe('a case read under a mandate', () => {
	test('the head draws no buttons', async ({ page, request }) => {
		// @e2e portal-contribution-contract::under-a-mandate
		const mandated = { ...WOO, _mandate: { id: 'md-0', label: 'J. van Dam' } }
		await open(page, request, `/mijn/dossiq/mijnZaken/${WOO.id}`, {
			cases: [mandated, SUBSIDY],
		})
		const head = page.getByTestId('record-head')
		await expect(head).toBeVisible()
		await expect(head.getByRole('heading', { level: 1 })).toHaveText(WOO.title)
		await expect(page.getByTestId('record-head-actions')).toHaveCount(0)
		await expect(
			page.getByRole('button', { name: 'Vraag stellen' }),
		).toHaveCount(0)
		await expect(
			page.getByRole('button', { name: 'Verzoek aanvullen' }),
		).toHaveCount(0)
		await expect(
			page.getByRole('button', { name: 'Bericht sturen' }),
		).toHaveCount(0)
	})
})
