/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Fenna's overview in Mijn KVK as board kvk/PtHome draws it
 * (portal-contribution-contract): the counted sentence after the greeting
 * line, the requests as dated rows (a due day, no due day, a kind that shows
 * none), the cases as tiles, and the greeting on a phone.
 *
 * What is real: the mijn-kvk example site (tests/e2e/ci-seed.sh), so the
 * greeting line, `greetingCounts` and the organisation come normalised from
 * the server; and the overview's blocks, read from mijn-kvk.json's restated
 * `dossiq:overzicht` page (portal.navigation.business), the way the portal
 * restates dossiq's own overview.
 *
 * What is routed, because dossiq is not on the test instance: the dossiq
 * contribution, its cases, their steps and its requests, and the session's
 * company claims, in the shapes the portal's own routes answer.
 *
 * The clock is fixed on Sunday 6 December 2026, the day the scenarios name.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-kvk-overview-tasks-and-cases
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-add-a-counted-sentence-to-the-greeting-line
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-tasks-block-may-show-its-tasks-as-dated-rows
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-cases-block-may-draw-its-cases-as-tiles
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { readFileSync } from 'node:fs'
import { join } from 'node:path'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	timezoneId: 'Europe/Amsterdam',
})

/** mijn-kvk's restatement of dossiq's overview, as the site file declares it. */
const OVERVIEW_BLOCKS = JSON.parse(
	readFileSync(join(__dirname, '../../lib/Settings/sites/mijn-kvk.json'), 'utf8'),
).portal.navigation.business[0].blocks as Array<Record<string, unknown>>

const ZAKEN = {
	id: 'mijnZaken',
	register: 'dossiq',
	schema: 'case',
	kind: 'cases',
	label: 'Mijn zaken',
	closedField: 'isFinalStatus',
	dueField: 'deadline',
	turnField: 'portalTurn',
	endField: 'endDate',
	steps: { provider: 'caseSteps' },
	// The words of whose turn it is, which the contributing app declares.
	fieldConfigs: {
		portalTurn: {
			valueLabels: { applicant: 'Wacht op jou', us: 'KVK is aan zet' },
		},
	},
	fields: [
		'identifier',
		'title',
		'caseTypeTitle',
		'statusPublicLabel',
		'deadline',
		'portalTurn',
		'isFinalStatus',
		'endDate',
	],
	columns: [{ field: 'identifier', label: 'Zaaknummer' }],
}

const VRAGEN = {
	id: 'vragenAanU',
	register: 'dossiq',
	schema: 'request',
	kind: 'tasks',
	label: 'Vragen aan u',
	fields: [
		'summary',
		'state',
		'missingItems',
		'caseIdentifier',
		'caseTitle',
		'hersteltermijn',
		'kind',
		'actionLabel',
	],
}

/** HR-2026-0431, the branch office, at step 2 of 4 and waiting for Fenna. */
const BRANCH = {
	id: 'c-431',
	identifier: 'HR-2026-0431',
	title: 'Nevenvestiging Marktplein 4, Amersfoort',
	caseTypeTitle: 'Nevenvestiging',
	statusPublicLabel: 'Aanvullen',
	portalTurn: 'applicant',
	isFinalStatus: false,
	deadline: '2026-12-20',
}

/** HR-2026-0412, the registration, closed today. */
const REGISTRATION = {
	id: 'c-412',
	identifier: 'HR-2026-0412',
	title: 'Inschrijving eenmanszaak',
	caseTypeTitle: 'Inschrijving',
	statusPublicLabel: 'Afgerond',
	portalTurn: 'us',
	isFinalStatus: true,
	endDate: '2026-12-06',
}

const LEASE = {
	id: 'r-1',
	summary: 'Stuur het huurcontract van Marktplein 4 mee',
	state: 'open',
	kind: 'aanvulling',
	missingItems: [
		{
			item: 'Voor je nevenvestiging hebben we een bewijs van het adres nodig.',
			received: false,
		},
	],
	caseIdentifier: 'HR-2026-0431',
	caseTitle: 'Nevenvestiging',
	hersteltermijn: '2026-12-10',
}

const POST = {
	id: 'r-2',
	summary: 'Kies hoe je post van KVK wilt ontvangen',
	state: 'open',
	kind: 'verduidelijking',
	caseIdentifier: 'HR-2026-0412',
	caseTitle: 'Inschrijving',
	hersteltermijn: '2027-01-05',
}

const NO_DAY = {
	id: 'r-3',
	summary: 'Controleer je handelsnaam',
	state: 'open',
	kind: 'aanvulling',
	caseIdentifier: 'HR-2026-0431',
	caseTitle: 'Nevenvestiging',
}

const LINE = 'Je bent ingelogd voor Bakkerij De Gouden Korst, KVK-nummer 90412736.'

interface Setup {
	cases?: Array<Record<string, unknown>>
	/** The overview's blocks, when not mijn-kvk's own. */
	blocks?: Array<Record<string, unknown>>
	/** The steps every case answers. */
	steps?: Array<Record<string, unknown>>
	requests?: Array<Record<string, unknown>>
	/** More company facts in the session. */
	facts?: Record<string, unknown>
	/** CSS for :root, as a set declares its tokens. */
	css?: string
	/** Another portal than mijn-kvk, opened as a resident. */
	portal?: string
	/** Give a request a page of its own, so each task row carries a button. */
	taskPage?: boolean
}

/**
 * Sign Fenna in for her bakery and open /mijn.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param setup The cases and requests.
 * @return Nothing.
 */
async function openOverview(
	page: Page,
	request: APIRequestContext,
	setup: Setup = {},
): Promise<void> {
	const portal = setup.portal || 'mijn-kvk'
	const token = await devLogin(
		request,
		`subject-kvk-home-${Date.now()}`,
		portal === 'mijn-kvk' ? 'business' : 'resident',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.clock.install({ time: new Date(2026, 11, 6, 10, 0, 0) })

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
				displayName: 'Fenna Jansen',
				organisationName: 'Bakkerij De Gouden Korst',
				organisationFacts: { kvkNumber: '90412736', ...(setup.facts || {}) },
			},
		})
	})
	await page.route('**/portal/api/contributions', async (route) => {
		await route.fulfill({
			json: {
				contributions: [
					{
						app: 'dossiq',
						collections: [ZAKEN, VRAGEN],
						actions: [],
						pages: [
							{
								id: 'overzicht',
								label: 'Overzicht',
								home: true,
								blocks: setup.blocks || OVERVIEW_BLOCKS,
							},
							// The case page a tile's title opens.
							{
								id: 'mijnZaken',
								label: 'Je zaak',
								record: {
									collection: 'mijnZaken',
									heading: 'record',
									under: 'cases',
								},
								blocks: [],
							},
							...(setup.taskPage
								? [
										{
											id: 'vraag',
											label: 'Je vraag',
											record: {
												collection: 'vragenAanU',
												heading: 'record',
												under: 'overzicht',
											},
											blocks: [],
										},
									]
								: []),
						],
					},
				],
			},
		})
	})
	await page.route('**/portal/api/collections/dossiq/case?*', (route) =>
		route.fulfill({ json: { objects: setup.cases || [BRANCH, REGISTRATION] } }),
	)
	await page.route('**/portal/api/collections/dossiq/case/*/steps?*', (route) =>
		route.fulfill({
			json: {
				steps: setup.steps || [
					{ label: 'Ontvangen', state: 'done' },
					{ label: 'Aanvullen', state: 'current' },
					{ label: 'Beoordeling', state: 'todo' },
					{ label: 'Besluit', state: 'todo' },
				],
			},
		}),
	)
	await page.route('**/portal/api/collections/dossiq/request?*', (route) =>
		route.fulfill({
			json: { objects: setup.requests || [LEASE, POST, NO_DAY] },
		}),
	)

	if (setup.css) {
		await page.addInitScript((css: string) => {
			document.addEventListener('DOMContentLoaded', () => {
				const style = document.createElement('style')
				style.textContent = css
				document.head.appendChild(style)
			})
		}, setup.css)
	}

	await page.goto(
		`${SITE_PATH}?portal=${portal}&route=${encodeURIComponent('/mijn')}`,
	)
	await expect(
		page.getByTestId(
			portal === 'mijn-kvk' ? 'mijn-greeting-line' : 'mijn-tasks-block',
		),
	).toBeVisible()
}

test.describe('the counted greeting line', () => {
	test("Mijn KVK counts Fenna's cases", async ({ page, request }) => {
		// @e2e portal-contribution-contract::mijn-kvk-counts-fennas-cases
		await openOverview(page, request)
		await expect(page.getByTestId('mijn-greeting-line')).toHaveText(
			`${LINE} Je inschrijving is vandaag afgerond en één zaak wacht op jou.`,
		)
	})

	test('nothing to count adds nothing', async ({ page, request }) => {
		// @e2e portal-contribution-contract::nothing-to-count-adds-nothing
		await openOverview(page, request, {
			cases: [
				{ ...BRANCH, portalTurn: 'us' },
				{ ...REGISTRATION, endDate: '2026-11-20' },
			],
		})
		await expect(page.getByTestId('mijn-greeting-line')).toHaveText(LINE)
	})
})

test.describe('the requests as dated rows', () => {
	test("Fenna's request for the lease: tile, badge, text and meta line", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fennas-request-for-the-lease
		// @e2e portal-contribution-contract::fennas-lease-request
		await openOverview(page, request)
		const block = page.getByTestId('mijn-tasks-block')
		await expect(
			block.getByRole('heading', { name: 'Wat moet je regelen' }),
		).toBeVisible()
		const row = block
			.getByTestId('mijn-task-row')
			.filter({ hasText: 'Stuur het huurcontract van Marktplein 4 mee' })
		await expect(row.locator('.pq-tasks-block__date-day')).toHaveText('10')
		await expect(row.locator('.pq-tasks-block__date-month')).toHaveText('dec')
		await expect(row.locator('.pq-tasks-block__badge')).toHaveText(
			'Wacht op jou',
		)
		await expect(row.locator('.pq-tasks-block__row-body')).toHaveText(
			'Voor je nevenvestiging hebben we een bewijs van het adres nodig.',
		)
		await expect(row.locator('.pq-tasks-block__row-meta')).toHaveText(
			'Zaak HR-2026-0431 · Nevenvestiging · uiterlijk 10 december',
		)
		// The first row's button, when the row opens somewhere, is the primary one.
		const button = block
			.getByTestId('mijn-task-row')
			.first()
			.locator('.pq-tasks-block__row-button')
		if (await button.count()) {
			await expect(button).toHaveClass(/utrecht-button--primary-action/)
		}
	})

	test("Fenna's post preference has no date; the aanvulling keeps its date", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fennas-post-preference-has-no-date
		await openOverview(page, request)
		const rows = page.getByTestId('mijn-task-row')
		const post = rows.filter({
			hasText: 'Kies hoe je post van KVK wilt ontvangen',
		})
		await expect(post.locator('.pq-tasks-block__date')).toHaveClass(
			/pq-tasks-block__date--none/,
		)
		await expect(post.locator('.pq-tasks-block__date-day')).toHaveText('–')
		await expect(post.locator('.pq-tasks-block__date-month')).toHaveText(
			'Geen datum',
		)
		await expect(post.locator('.pq-tasks-block__badge')).toHaveText('Geen haast')
		await expect(post.locator('.pq-tasks-block__row-meta')).toHaveText(
			'Zaak HR-2026-0412 · Inschrijving',
		)
		const lease = rows.filter({
			hasText: 'Stuur het huurcontract van Marktplein 4 mee',
		})
		await expect(lease.locator('.pq-tasks-block__date')).not.toHaveClass(
			/pq-tasks-block__date--none/,
		)
		await expect(lease.locator('.pq-tasks-block__date-day')).toHaveText('10')
	})

	test('a task without a due day: a dashed "Geen datum" tile and "Geen haast"', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-task-without-a-due-day
		await openOverview(page, request)
		const row = page
			.getByTestId('mijn-task-row')
			.filter({ hasText: 'Controleer je handelsnaam' })
		const tile = row.locator('.pq-tasks-block__date')
		await expect(tile.locator('.pq-tasks-block__date-day')).toHaveText('–')
		await expect(tile.locator('.pq-tasks-block__date-month')).toHaveText(
			'Geen datum',
		)
		expect(
			await tile.evaluate((node) => getComputedStyle(node).borderTopStyle),
		).toBe('dashed')
		await expect(row.locator('.pq-tasks-block__badge')).toHaveText('Geen haast')
		await expect(row.locator('.pq-tasks-block__row-meta')).not.toContainText(
			'uiterlijk',
		)
	})
})

test.describe('the cases as tiles', () => {
	test("Fenna's branch office case as a tile", async ({ page, request }) => {
		// @e2e portal-contribution-contract::fennas-branch-office-case
		await openOverview(page, request)
		const block = page.getByTestId('mijn-cases-block')
		await expect(
			block.getByRole('heading', { name: 'Waar staan je zaken' }),
		).toBeVisible()
		const tile = block
			.locator('[data-display="tile"]')
			.filter({ hasText: 'HR-2026-0431' })
		await expect(tile).toHaveCount(1)
		const head = tile.locator('.pq-case-card__tile-head')
		const tag = head.getByTestId('mijn-data-badge')
		const number = head.locator('.pq-case-card__tile-number')
		await expect(tag).toHaveText('Wacht op jou')
		await expect(number).toHaveText('HR-2026-0431')
		const [t, n] = [await tag.boundingBox(), await number.boundingBox()]
		expect(t && n && t.x < n.x).toBeTruthy()
		const title = tile.locator('.pq-case-card__title--tile')
		await expect(title).toHaveText('Nevenvestiging Marktplein 4, Amersfoort')
		await expect(title.getByRole('link')).toHaveCount(1)
		const n2 = await number.boundingBox()
		const ti = await title.boundingBox()
		expect(n2 && ti && n2.y < ti.y).toBeTruthy()
		await expect(tile.locator('.pq-case-card__tile-step-label')).toHaveText(
			'Stap 2 van 4',
		)
		const segments = tile.locator('.pq-case-card__segment')
		await expect(segments).toHaveCount(4)
		const states = await segments.evaluateAll((nodes) =>
			nodes.map((node) =>
				node.className.replace(/.*pq-case-card__segment--/, ''),
			),
		)
		expect(states[0]).toBe('done')
		expect(states[1]).not.toBe('done')
		expect(states[1]).not.toBe(states[2])
		expect(states[2]).toBe(states[3])
	})
})

test.describe('a closed case as a tile', () => {
	test('all five segments are done and the note says how it ended', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-closed-case
		const ENDED = {
			id: 'c-398',
			identifier: 'HR-2026-0398',
			title: 'Wijziging handelsnaam',
			caseTypeTitle: 'Wijziging',
			statusPublicLabel: 'Afgerond',
			resultPublicLabel: 'Verwerkt',
			portalTurn: 'us',
			isFinalStatus: true,
			endDate: '2026-11-21',
		}
		await openOverview(page, request, {
			cases: [ENDED],
			// mijn-kvk's tiles with the closed cases too: its own block shows open ones only.
			blocks: OVERVIEW_BLOCKS.map((block) =>
				block.type === 'cases' ? { ...block, open: false } : block,
			),
			// The steps as the case left them: a closed case draws every step done.
			steps: [
				{ label: 'Ontvangen', state: 'done' },
				{ label: 'Beoordeling', state: 'done' },
				{ label: 'Aanvullen', state: 'done' },
				{ label: 'Besluit', state: 'current' },
				{ label: 'Verzonden', state: 'todo' },
			],
		})
		const tile = page
			.getByTestId('mijn-cases-block')
			.locator('[data-display="tile"]')
			.filter({ hasText: 'HR-2026-0398' })
		await expect(tile).toHaveCount(1)
		const segments = tile.locator('.pq-case-card__segment')
		await expect(segments).toHaveCount(5)
		const states = await segments.evaluateAll((nodes) =>
			nodes.map((node) =>
				node.className.replace(/.*pq-case-card__segment--/, ''),
			),
		)
		expect(states).toEqual(['done', 'done', 'done', 'done', 'done'])
		await expect(tile.locator('.pq-case-card__tile-note')).toHaveText(
			'Verwerkt op 21 november',
		)
	})
})

test.describe('the organisation under the greeting and in its card', () => {
	test("Fenna's registration date closes the organisation card", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::fennas-registration-date
		await openOverview(page, request, { facts: { registeredOn: '2026-12-03' } })
		const card = page.getByTestId('mijn-home-organisation')
		await expect(card.getByTestId('mijn-home-organisation-note')).toHaveText(
			'Ingeschreven op 3 december 2026',
		)
	})

	test('without the fact the card shows no note', async ({ page, request }) => {
		// @e2e portal-contribution-contract::no-such-fact
		await openOverview(page, request)
		const card = page.getByTestId('mijn-home-organisation')
		await expect(card).toContainText('90412736')
		await expect(card.getByTestId('mijn-home-organisation-note')).toHaveCount(0)
		await expect(card).not.toContainText('Ingeschreven op')
	})

	test("the organisation button's label takes the kvk set's colour", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-kvk-set
		await openOverview(page, request, {
			css: ':root { --nldesign-website-account-greeting-organisation-color: #343434; color: rgb(0, 0, 128); }',
		})
		const button = page.getByTestId('mijn-greeting-organisation')
		await expect(button).toContainText('Bakkerij De Gouden Korst')
		expect(await button.evaluate((node) => getComputedStyle(node).color)).toBe(
			'rgb(52, 52, 52)',
		)
	})

	test('a set without the token keeps the inherited colour', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-set-without-the-token
		// mijn-kvk's own theme now names the token (#343434); `initial` makes
		// it unset again, as in a set that does not name it.
		await openOverview(page, request, {
			css: ':root { --nldesign-website-account-greeting-organisation-color: initial; }',
		})
		const button = page.getByTestId('mijn-greeting-organisation')
		await expect(button).toBeVisible()
		const colours = await button.evaluate((node) => ({
			own: getComputedStyle(node).color,
			parent: getComputedStyle(node.parentElement as Element).color,
		}))
		expect(colours.own).toBe(colours.parent)
	})
})

test.describe('the greeting on a phone', () => {
	test.use({ viewport: { width: 390, height: 844 } })

	test('a phone does not scroll sideways', async ({ page, request }) => {
		// @e2e portal-contribution-contract::a-phone-does-not-scroll-sideways
		await openOverview(page, request)
		const buttons = page.getByTestId('mijn-greeting-portal-action')
		await expect(buttons).toHaveCount(2)
		const line = await page.getByTestId('mijn-greeting-line').boundingBox()
		const first = await buttons.nth(0).boundingBox()
		const second = await buttons.nth(1).boundingBox()
		expect(line && first && second).toBeTruthy()
		if (line && first && second) {
			// Under the text, and wrapped among themselves inside the screen:
			// side by side while they fit, one under the other once they do not.
			expect(first.y).toBeGreaterThan(line.y + line.height - 1)
			expect(second.y).toBeGreaterThan(line.y + line.height - 1)
			for (const button of [first, second]) {
				expect(button.x).toBeGreaterThanOrEqual(0)
				expect(button.x + button.width).toBeLessThanOrEqual(390)
			}
			const apart =
				second.y >= first.y + first.height - 1
				|| second.x >= first.x + first.width - 1
			expect(apart, 'the two buttons do not overlap').toBe(true)
		}
		const widths = await page.evaluate(() => ({
			page: document.documentElement.scrollWidth,
			screen: window.innerWidth,
		}))
		expect(widths.page).toBeLessThanOrEqual(widths.screen)
	})
})

test.describe('the greeting buttons beside a capped text', () => {
	test('Mijn KVK keeps its two buttons beside the counted line, bottom-aligned with the organisation button', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::mijn-kvk-keeps-its-two-buttons-beside-the-counted-line
		// The kvk set caps the text column at 800 and makes the buttons 48 high.
		await openOverview(page, request, {
			css: ':root { --nldesign-website-account-greeting-text-max-width: 800px; --nldesign-website-account-button-min-height: 48px; }',
		})
		const line = page.getByTestId('mijn-greeting-line')
		// The counted sentence is there, and the line wraps to two lines.
		await expect(line).toContainText('wacht op jou')
		const lineBox = await line.boundingBox()
		const lineHeight = parseFloat(
			await line.evaluate((node) => getComputedStyle(node).lineHeight),
		)
		expect(lineBox!.height).toBeGreaterThan(lineHeight * 1.5)
		expect(lineBox!.width).toBeLessThanOrEqual(800)

		const buttons = page.getByTestId('mijn-greeting-portal-action')
		await expect(buttons).toHaveCount(2)
		const first = await buttons.nth(0).boundingBox()
		const second = await buttons.nth(1).boundingBox()
		const organisation = await page
			.getByTestId('mijn-greeting-organisation')
			.boundingBox()
		// Beside the text, on one row, 48 high.
		for (const button of [first!, second!]) {
			expect(button.x).toBeGreaterThan(lineBox!.x + lineBox!.width - 1)
			expect(Math.round(button.height)).toBe(48)
			expect(button.x + button.width).toBeLessThanOrEqual(1440)
		}
		expect(Math.abs(first!.y - second!.y)).toBeLessThan(2)
		// Bottom-aligned with the organisation button under the line.
		expect(
			Math.abs(
				first!.y + first!.height - (organisation!.y + organisation!.height),
			),
		).toBeLessThan(2)
		const widths = await page.evaluate(() => ({
			page: document.documentElement.scrollWidth,
			screen: window.innerWidth,
		}))
		expect(widths.page).toBeLessThanOrEqual(widths.screen)
	})
})

test.describe('task rows and buttons in a theme without the tokens', () => {
	test('the zuiddrecht set draws the task rows and their buttons as before', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-theme-without-the-tokens
		// Zuiddrecht's set names none of the --nldesign-website-account-task-*
		// tokens and not --nldesign-website-account-button-plain, so every
		// measure is its fallback and the buttons keep their Utrecht face.
		await openOverview(page, request, { portal: 'zuiddrecht', taskPage: true })
		const block = page.getByTestId('mijn-tasks-block')
		const row = block
			.getByTestId('mijn-task-row')
			.filter({ hasText: 'Stuur het huurcontract van Marktplein 4 mee' })
		const measures = await row.evaluate((node) => {
			const style = (selector: string) =>
				getComputedStyle(node.querySelector(selector) as Element)
			const tile = (
				node.querySelector('.pq-tasks-block__date') as Element
			).getBoundingClientRect()
			return {
				badge: [
					style('.pq-tasks-block__badge').fontSize,
					style('.pq-tasks-block__badge').fontWeight,
				],
				tile: [Math.round(tile.width), Math.round(tile.height)],
				title: style('.pq-tasks-block__row-title').fontWeight,
				meta: style('.pq-tasks-block__row-meta').opacity,
			}
		})
		expect(measures).toEqual({
			badge: ['13px', '700'],
			tile: [88, 64],
			title: '700',
			meta: '0.7',
		})

		const buttons = block.locator('.pq-tasks-block__row-button')
		await expect(buttons).toHaveCount(3)
		await expect(buttons.first()).toHaveClass(/utrecht-button--primary-action/)
		await expect(buttons.nth(1)).toHaveClass(/utrecht-button--secondary-action/)
		const faces = await buttons.evaluateAll((nodes) =>
			nodes.map((node) => {
				const style = getComputedStyle(node)
				return {
					underline: style.textDecorationLine,
					weight: style.fontWeight,
					// What the Utrecht button itself asks for in this theme.
					utrechtWeight: style
						.getPropertyValue('--utrecht-button-font-weight')
						.trim(),
				}
			}),
		)
		for (const face of faces) {
			// No plain face: the underline stays and the weight is Utrecht's, not 500.
			expect(face.underline).toBe('underline')
			if (face.utrechtWeight) {
				expect(face.weight).toBe(
					String(Number(face.utrechtWeight) || face.utrechtWeight),
				)
			}
			expect(face.weight).not.toBe('500')
		}
	})

	test('the same page with the plain face switched on loses the underline (the check can fail)', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-theme-without-the-tokens
		await openOverview(page, request, {
			portal: 'zuiddrecht',
			taskPage: true,
			css: ':root { --nldesign-website-account-button-plain: on; --nldesign-website-account-task-badge-font-size: 15px; }',
		})
		const block = page.getByTestId('mijn-tasks-block')
		const button = block.locator('.pq-tasks-block__row-button').first()
		await expect(button).toBeVisible()
		expect(
			await button.evaluate(
				(node) => getComputedStyle(node).textDecorationLine,
			),
		).toBe('none')
		expect(
			await button.evaluate((node) => getComputedStyle(node).fontWeight),
		).toBe('500')
		const badge = block
			.getByTestId('mijn-task-row')
			.first()
			.locator('.pq-tasks-block__badge')
		expect(await badge.evaluate((node) => getComputedStyle(node).fontSize)).toBe(
			'15px',
		)
	})
})

test.describe('the sign-in page keeps its own edge', () => {
	test.use({ locale: 'nl-NL' })

	test("Mijn KVK's sign-in title stands on the header column, Fenna's overview 24px further in", async ({
		page,
		request,
	}) => {
		// @e2e portaliq-cms::mijn-kvks-sign-in-page-on-the-header-column
		await page.goto(
			`${SITE_PATH}?portal=mijn-kvk&route=${encodeURIComponent('/mijn')}`,
		)
		const title = page.getByRole('heading', {
			level: 1,
			name: 'Inloggen bij Mijn KVK',
		})
		await expect(title).toBeVisible()
		expect(Math.round((await title.boundingBox())!.x)).toBe(114)
		// The sign-in page takes the set's own room: inset 0, top room 0.
		const signin = page
			.locator('.pq-account__content')
			.filter({ has: page.getByTestId('site-account-signin') })
		expect(
			await signin.evaluate((element) => {
				const style = getComputedStyle(element)
				return [style.paddingLeft, style.paddingTop]
			}),
		).toEqual(['0px', '0px'])

		// Signed in, the overview keeps the signed-in content's inset of 24.
		await openOverview(page, request)
		const greeting = page.getByTestId('mijn-greeting-line')
		expect(Math.round((await greeting.boundingBox())!.x)).toBe(138)
	})
})

test.describe("own-area page titles take the set's own-area title line", () => {
	test.use({ locale: 'nl-NL' })

	/**
	 * Open one own-area route of a portal, the resident signed in first.
	 *
	 * @param page The page.
	 * @param route The own-area route.
	 * @param portal The portal.
	 */
	async function openOwn(
		page: Page,
		route: string,
		portal = 'mijn-kvk',
	): Promise<void> {
		await page.goto(
			`${SITE_PATH}?portal=${portal}&route=${encodeURIComponent(route)}`,
		)
	}

	test("Mijn KVK's Berichten: the title is 36px on a 43.2px line, 216px from the top", async ({
		page,
		request,
	}) => {
		// @e2e portaliq-cms::mijn-kvks-berichten
		await openOverview(page, request)
		await openOwn(page, '/mijn/inbox')
		const title = page.getByRole('heading', {
			level: 1,
			name: 'Berichten',
			exact: true,
		})
		await expect(title).toBeVisible()
		const style = await title.evaluate((element) => {
			const computed = getComputedStyle(element)
			return [computed.fontSize, computed.lineHeight]
		})
		expect(style).toEqual(['36px', '43.2px'])
		await page.evaluate(() => window.scrollTo(0, 0))
		const top = (await title.boundingBox())!.y
		// The board's 216 is the header's 168 plus the own area's two rooms of
		// 24. The header's height follows its text lines, so a machine whose
		// fonts round a line differently may land a pixel off; the rooms below
		// the header are the set's and are exact.
		expect(Math.abs(top - 216)).toBeLessThanOrEqual(1)
		const header = (await page.getByTestId('site-header').boundingBox())!
		expect(Math.round(top - (header.y + header.height))).toBe(48)
	})

	test("a set without the token: Mijn zaken's title stands on the page title's line", async ({
		page,
		request,
	}) => {
		// @e2e portaliq-cms::a-set-without-the-own-area-title-line
		await openOverview(page, request, { portal: 'zuiddrecht' })
		await openOwn(page, '/mijn/cases', 'zuiddrecht')
		const title = page
			.locator('.pq-account__content > h1, .pq-cases > h1, #pq-account-title')
			.first()
		await expect(title).toBeVisible()
		const lines = await title.evaluate((element) => {
			const probe = document.createElement('div')
			// What the page title's line gives in the title's own context.
			probe.style.lineHeight =
				'var(--nldesign-website-page-title-line-height, var(--utrecht-heading-1-line-height, normal))'
			probe.style.fontSize = getComputedStyle(element).fontSize
			element.parentElement!.appendChild(probe)
			const want = getComputedStyle(probe).lineHeight
			probe.remove()
			const token = getComputedStyle(element)
				.getPropertyValue('--nldesign-website-account-title-line-height')
				.trim()
			return { have: getComputedStyle(element).lineHeight, want, token }
		})
		expect(lines.token, 'the set names no own-area title line').toBe('')
		expect(lines.have).toBe(lines.want)
	})
})
