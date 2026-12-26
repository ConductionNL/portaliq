/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The school displays of a contributed page (portal-contribution-contract):
 * an absence list as dated rows, marks as chips with the pass mark, hours as
 * one segmented figure, the three newest grades with a way to all of them,
 * a calendar narrowed to this week or today, the week of a timetable as day
 * tiles with a change pill only where the collection has a word for it, and
 * a text block that writes a record's values as text and numbers in the
 * page's language.
 *
 * What is real: the Zuiddrecht example site, the signed-in shell, the
 * contributed page's blocks as the site draws them and the browser clock.
 * What is routed: the contributions answer and the rows of each collection.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test school-displays
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-draw-its-rows-as-dated-rows-bars-chips-or-richer-cards
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-overview-blocks-may-take-the-school-displays
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-may-write-a-field-as-a-mark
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

type Collection = {
	id: string
	schema: string
	[key: string]: unknown
}

type Setup = {
	collections: Array<Collection>
	pages: Array<object>
	/** Rows per schema. */
	rows: Record<string, Array<Record<string, unknown>>>
	route: string
	now?: Date
	lang?: 'en'
}

/**
 * Sign in, route the contributions and the rows, fix the clock and open the
 * route on the site.
 *
 * @param page The page.
 * @param request The API request context, for the dev login.
 * @param setup What the site is given.
 */
async function open(
	page: Page,
	request: APIRequestContext,
	setup: Setup,
): Promise<void> {
	if (setup.now) {
		const now = setup.now
		await page.clock.install({ time: now })
		// The session's expiry is real time; the page's clock is the
		// scenario's day. Months apart, the idle timer's delay would pass
		// setTimeout's 24.8-day limit and sign out at once, so the session
		// answer is moved onto the page's clock (an hour left, as on a fresh
		// sign-in). The bearer itself stays the server's.
		await page.route('**/portal/api/session', async (route: Route) => {
			if (route.request().method() !== 'GET') {
				return route.continue()
			}
			const response = await route.fetch()
			const body = await response.json()
			const seconds = Math.floor(now.getTime() / 1000)
			return route.fulfill({
				response,
				json: {
					...body,
					expiresAt: seconds + 3600,
					hardExpiresAt: seconds + 8 * 3600,
				},
			})
		})
	}
	const token = await devLogin(
		request,
		`subject-school-${Date.now()}`,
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
						collections: setup.collections.map((c) => ({
							register: 'learniq',
							...c,
						})),
						actions: [],
						pages: setup.pages,
					},
				],
			},
		}),
	)
	for (const [schema, objects] of Object.entries(setup.rows)) {
		await page.route(
			`**/portal/api/collections/learniq/${schema}?*`,
			(route: Route) => route.fulfill({ json: { objects } }),
		)
		await page.route(
			`**/portal/api/collections/learniq/${schema}`,
			(route: Route) => route.fulfill({ json: { objects } }),
		)
		for (const row of objects) {
			await page.route(
				`**/portal/api/collections/learniq/${schema}/${row.id}*`,
				(route: Route) => route.fulfill({ json: row }),
			)
		}
	}
	const params = new URLSearchParams({ portal: PORTAL, route: setup.route })
	if (setup.lang) {
		params.set('lang', setup.lang)
	}
	await page.goto(`${SITE_PATH}?${params.toString()}`)
}

test.describe('rows, chips and a segmented figure', () => {
	test('an absence list draws each request as a dated row with its status in words', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::an-absence-list-as-dated-rows
		await open(page, request, {
			collections: [
				{
					id: 'absences',
					schema: 'excuse-request',
					kind: 'list',
					label: 'Afmeldingen',
					fields: ['child', 'reason', 'date', 'status'],
					fieldConfigs: {
						status: {
							valueLabels: {
								seen: 'Gezien door de leerkracht',
								new: 'Verstuurd',
							},
						},
					},
				},
			],
			pages: [
				{
					id: 'school',
					label: 'School',
					blocks: [
						{
							type: 'collection',
							collection: 'absences',
							label: 'Afmeldingen',
							display: 'rows',
							dateField: 'date',
							titleFields: ['child', 'reason'],
							statusField: 'status',
						},
					],
				},
			],
			rows: {
				'excuse-request': [
					{
						id: 'ex-1',
						child: 'Sami',
						reason: 'Ziek',
						date: '2026-10-05',
						status: 'seen',
					},
					{
						id: 'ex-2',
						child: 'Vera',
						reason: 'Tandarts',
						date: '2026-10-07',
						status: 'new',
					},
				],
			},
			route: '/mijn/learniq/school',
		})

		const rows = page.getByTestId('mijn-date-row')
		await expect(rows).toHaveCount(2)
		const sami = rows.filter({ hasText: 'Sami · Ziek' })
		await expect(sami).toHaveCount(1)
		await expect(sami.getByTestId('date-tile')).toHaveCount(1)
		await expect(sami.locator('.pq-date-tile__day')).toHaveText('5')
		// The status in words, the collection's word for `seen`, not the code.
		await expect(sami).toContainText('Gezien door de leerkracht')
		await expect(sami).not.toContainText('seen')
		await expect(rows.filter({ hasText: 'Vera · Tandarts' })).toContainText(
			'Verstuurd',
		)
	})

	test('a mark below the pass mark has the warning tint and says onvoldoende', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-mark-below-the-pass-mark
		await open(page, request, {
			collections: [
				{
					id: 'marks',
					schema: 'subject-marks',
					kind: 'list',
					label: 'Cijfers',
					fields: ['subject', 'marks', 'average'],
				},
			],
			pages: [
				{
					id: 'school',
					label: 'School',
					blocks: [
						{
							type: 'collection',
							collection: 'marks',
							label: 'Cijfers per vak',
							display: 'chips',
							labelField: 'subject',
							valuesField: 'marks',
							averageField: 'average',
							lowBelow: 5.5,
						},
					],
				},
			],
			rows: {
				'subject-marks': [
					{
						id: 'sm-1',
						subject: 'Rekenen',
						marks: [6.8, 4.7],
						average: 5.8,
					},
				],
			},
			route: '/mijn/learniq/school',
		})

		const row = page.getByTestId('mijn-chip-row')
		await expect(row).toHaveCount(1)
		await expect(row.locator('.pq-chips__label')).toHaveText('Rekenen')
		const marks = row.locator('.pq-chips__mark')
		await expect(marks).toHaveCount(2)
		const low = marks.filter({ hasText: '4,7' })
		await expect(low).toHaveClass(/pq-chips__mark--low/)
		await expect(low).toContainText('onvoldoende')
		const fine = marks.filter({ hasText: '6,8' })
		await expect(fine).not.toHaveClass(/pq-chips__mark--low/)
		await expect(fine).not.toContainText('onvoldoende')
		// The tint is a different ground, never the only signal.
		const lowGround = await low.evaluate(
			(node) => getComputedStyle(node).backgroundColor,
		)
		const fineGround = await fine.evaluate(
			(node) => getComputedStyle(node).backgroundColor,
		)
		expect(lowGround).not.toBe(fineGround)
		// The word is there for a screen reader, not drawn on screen.
		await expect(low.locator('.pq-chips__hidden')).toHaveCSS(
			'position',
			'absolute',
		)
	})

	test('hours as one segmented bar read "96 van 480 uur" and name each part with its number', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::hours-as-one-segmented-bar
		await open(page, request, {
			collections: [
				{
					id: 'hours',
					schema: 'internship-hours',
					kind: 'list',
					label: 'Uren',
					fields: ['approved', 'waiting', 'returned'],
				},
			],
			pages: [
				{
					id: 'stage',
					label: 'Stage',
					blocks: [
						{
							type: 'kpi',
							collection: 'hours',
							label: 'Je stage-uren',
							display: 'segmented',
							target: 480,
							unit: 'uur',
							segments: [
								{
									field: 'approved',
									label: 'Goedgekeurd',
									tone: 'positive',
								},
								{
									field: 'waiting',
									label: 'Wacht op akkoord',
									tone: 'waiting',
								},
								{
									field: 'returned',
									label: 'Teruggestuurd',
									tone: 'warning',
								},
							],
						},
					],
				},
			],
			rows: {
				'internship-hours': [
					{ id: 'h-1', approved: 96, waiting: 16, returned: 8 },
				],
			},
			route: '/mijn/learniq/stage',
		})

		const figure = page.getByTestId('mijn-segments')
		await expect(figure.locator('.pq-segments__total')).toHaveText(
			/^\s*96\s+van 480 uur\s*$/,
		)
		const parts = figure.getByTestId('mijn-segment')
		await expect(parts).toHaveCount(3)
		await expect(parts.nth(0)).toHaveText(/Goedgekeurd:\s*96/)
		await expect(parts.nth(1)).toHaveText(/Wacht op akkoord:\s*16/)
		await expect(parts.nth(2)).toHaveText(/Teruggestuurd:\s*8/)
		// The bar is decorative: hidden from assistive technology, the legend says it.
		const bar = figure.locator('.pq-segments__bar')
		await expect(bar).toHaveAttribute('aria-hidden', 'true')
		await expect(bar.locator('.pq-segments__part')).toHaveCount(3)
		await expect(bar.locator('.pq-segments__part--positive')).toHaveAttribute(
			'style',
			/20(\.00)?%/,
		)
	})
})

const GRADES = [
	['g1', 'Rekenen', 7.1, '2026-09-01'],
	['g2', 'Taal', 6.4, '2026-09-08'],
	['g3', 'Spelling', 8.0, '2026-09-15'],
	['g4', 'Rekenen', 5.9, '2026-09-22'],
	['g5', 'Begrijpend lezen', 7.5, '2026-09-29'],
	['g6', 'Taal', 6.9, '2026-10-06'],
	['g7', 'Wereldoriëntatie', 8.2, '2026-10-13'],
	['g8', 'Spelling', 7.7, '2026-10-20'],
].map(([id, subject, value, gradedAt]) => ({ id, subject, value, gradedAt }))

test('the three newest grades show first, with a way to all eight', async ({
	page,
	request,
}) => {
	// @e2e portal-contribution-contract::the-three-newest-grades
	await open(page, request, {
		collections: [
			{
				id: 'parentGrades',
				schema: 'grade',
				kind: 'list',
				label: 'Cijfers',
				fields: ['subject', 'value', 'gradedAt'],
			},
		],
		pages: [
			{
				id: 'school',
				label: 'School',
				blocks: [
					{
						type: 'collection',
						collection: 'parentGrades',
						label: 'Laatste cijfers',
						limit: 3,
						sort: { field: 'gradedAt', direction: 'desc' },
					},
				],
			},
		],
		rows: { grade: GRADES },
		route: '/mijn/learniq/school',
	})

	const section = page
		.locator('section, div')
		.filter({ has: page.getByTestId('contribution-page-more') })
		.last()
	const table = section.locator('tbody tr')
	await expect(table).toHaveCount(3)
	await expect(table.nth(0)).toContainText('Spelling')
	await expect(table.nth(0)).toContainText('7,7')
	await expect(table.nth(1)).toContainText('Wereldoriëntatie')
	await expect(table.nth(2)).toContainText('Taal')
	await expect(section).not.toContainText('Begrijpend lezen')

	const more = page.getByTestId('contribution-page-more')
	const all = more
		.getByRole('link', { name: 'Bekijk alle cijfers' })
		.or(more.getByRole('button', { name: 'Bekijk alle cijfers' }))
	await expect(all).toHaveCount(1)
	await all.click()
	await expect(page.locator('tbody tr')).toHaveCount(8)
	await expect(page.locator('tbody tr').last()).toContainText('7,1')
})

/** One item per day, Monday 28 September to Monday 5 October 2026. */
const AGENDA = [
	['a0', 'Studiedag', '2026-09-27'],
	['a1', 'Gym in de sporthal', '2026-09-28'],
	['a2', 'Bibliotheekbezoek', '2026-09-30'],
	['a3', 'Rapportgesprek', '2026-10-02'],
	['a4', 'Kinderboekenweek opening', '2026-10-04'],
	['a5', 'Schoolreisje', '2026-10-05'],
].map(([id, title, date]) => ({ id, title, date }))

const AGENDA_COLLECTION: Collection = {
	id: 'agenda',
	schema: 'school-event',
	kind: 'list',
	label: 'Agenda',
	fields: ['title', 'date'],
}

test('a calendar with range week lists only Monday 28 September to Sunday 4 October', async ({
	page,
	request,
}) => {
	// @e2e portal-contribution-contract::this-week-only
	await open(page, request, {
		now: new Date(2026, 9, 2, 10, 0, 0),
		collections: [AGENDA_COLLECTION],
		pages: [
			{
				id: 'school',
				label: 'School',
				blocks: [
					{
						type: 'calendar',
						label: 'Deze week',
						range: 'week',
						sources: [
							{
								collection: 'agenda',
								startField: 'date',
								titleField: 'title',
							},
						],
					},
				],
			},
		],
		rows: { 'school-event': AGENDA },
		route: '/mijn/learniq/school',
	})

	const block = page.getByTestId('calendar-block')
	// The list reads from today: Friday's talk and Sunday's opening, and not
	// next Monday's school trip, which lies outside this week.
	const items = block.getByTestId('calendar-item')
	await expect(items).toHaveCount(2)
	await expect(items.nth(0)).toContainText('Rapportgesprek')
	await expect(items.nth(1)).toContainText('Kinderboekenweek opening')
	await expect(block).not.toContainText('Schoolreisje')

	// The month shows the rest of the week, from Monday 28 September, and
	// not the Sunday before it.
	await block.getByTestId('calendar-view-month').click()
	await block.getByTestId('calendar-previous').click()
	const september = block.getByTestId('calendar-month')
	await expect(september).toContainText('Gym in de sporthal')
	await expect(september).toContainText('Bibliotheekbezoek')
	await expect(september).not.toContainText('Studiedag')
	await block.getByTestId('calendar-next').click()
	await expect(block.getByTestId('calendar-month')).toContainText('Rapportgesprek')
	await expect(block.getByTestId('calendar-month')).not.toContainText(
		'Schoolreisje',
	)
	await expect(block.getByTestId('calendar-month')).not.toContainText('Studiedag')
})

test('a pupil calendar with range day lists only that day', async ({
	page,
	request,
}) => {
	// @e2e portal-contribution-contract::today-only
	await open(page, request, {
		now: new Date(2026, 9, 2, 8, 0, 0),
		collections: [
			{
				id: 'lessons',
				schema: 'lesson',
				kind: 'list',
				label: 'Lessen',
				fields: ['subject', 'start'],
			},
		],
		pages: [
			{
				id: 'rooster',
				label: 'Rooster',
				blocks: [
					{
						type: 'calendar',
						label: 'Vandaag',
						range: 'day',
						sources: [
							{
								collection: 'lessons',
								startField: 'start',
								titleField: 'subject',
							},
						],
					},
				],
			},
		],
		rows: {
			lesson: [
				{
					id: 'l1',
					subject: 'Wiskunde',
					start: '2026-10-01T09:00:00+02:00',
				},
				{ id: 'l2', subject: 'Engels', start: '2026-10-02T08:30:00+02:00' },
				{
					id: 'l3',
					subject: 'Biologie',
					start: '2026-10-02T10:15:00+02:00',
				},
				{
					id: 'l4',
					subject: 'Geschiedenis',
					start: '2026-10-05T09:00:00+02:00',
				},
			],
		},
		route: '/mijn/learniq/rooster',
	})

	const block = page.getByTestId('calendar-block')
	await expect(block.getByTestId('calendar-item')).toHaveCount(2)
	await expect(block).toContainText('Engels')
	await expect(block).toContainText('Biologie')
	await expect(block).not.toContainText('Wiskunde')
	await expect(block).not.toContainText('Geschiedenis')
})

test.describe('the week of a timetable', () => {
	const TIMETABLE = {
		collections: [
			{
				id: 'timetable',
				schema: 'lesson',
				kind: 'list',
				label: 'Rooster',
				fields: ['subject', 'start', 'end', 'room', 'change'],
				fieldConfigs: {
					change: { valueLabels: { 'room-change': 'Ander lokaal' } },
				},
			},
		],
		pages: [
			{
				id: 'rooster',
				label: 'Rooster',
				blocks: [
					{
						type: 'calendar',
						label: 'Rooster',
						display: 'timetable',
						range: 'week',
						sources: [
							{
								collection: 'timetable',
								startField: 'start',
								endField: 'end',
								titleField: 'subject',
								metaField: 'room',
								statusField: 'change',
								cancelledWhen: {
									field: 'change',
									in: ['cancelled'],
								},
							},
						],
					},
				],
			},
		],
		rows: {
			lesson: [
				{
					id: 't1',
					subject: 'Wiskunde',
					start: '2026-10-05T08:30:00+02:00',
					end: '2026-10-05T09:20:00+02:00',
					room: 'B12',
				},
				{
					id: 't2',
					subject: 'Engels',
					start: '2026-10-05T09:20:00+02:00',
					end: '2026-10-05T10:10:00+02:00',
					room: 'A3',
					change: 'teacher-absence',
				},
				{
					id: 't3',
					subject: 'Frans',
					start: '2026-10-05T10:30:00+02:00',
					end: '2026-10-05T11:20:00+02:00',
					room: 'C1',
					change: 'cancelled',
				},
				{
					id: 't4',
					subject: 'Scheikunde',
					start: '2026-10-05T11:20:00+02:00',
					end: '2026-10-05T12:10:00+02:00',
					room: 'L2',
					change: 'room-change',
				},
				{
					id: 't5',
					subject: 'Biologie',
					start: '2026-10-06T08:30:00+02:00',
					end: '2026-10-06T09:20:00+02:00',
					room: 'L1',
				},
				{
					id: 't6',
					subject: 'Gym',
					start: '2026-10-06T09:20:00+02:00',
					end: '2026-10-06T10:10:00+02:00',
					room: 'Sporthal',
				},
			],
		},
		route: '/mijn/learniq/rooster',
		now: new Date(2026, 9, 5, 7, 45, 0),
	}

	test('five day tiles with Monday pressed; choosing Tuesday shows Tuesday', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-week-as-day-tiles
		await open(page, request, TIMETABLE)

		const days = page.getByTestId('mijn-timetable-day')
		await expect(days).toHaveCount(5)
		await expect(days.nth(0)).toHaveAttribute('aria-pressed', 'true')
		for (let i = 1; i < 5; i++) {
			await expect(days.nth(i)).toHaveAttribute('aria-pressed', 'false')
		}
		await expect(days.nth(0)).toContainText('5')
		const rows = page.getByTestId('mijn-timetable-row')
		await expect(rows).toHaveCount(4)
		await expect(rows.first()).toContainText('Wiskunde')

		await days.nth(1).click()
		await expect(days.nth(1)).toHaveAttribute('aria-pressed', 'true')
		await expect(days.nth(0)).toHaveAttribute('aria-pressed', 'false')
		await expect(rows).toHaveCount(2)
		await expect(rows.nth(0)).toContainText('Biologie')
		await expect(rows.nth(1)).toContainText('Gym')
		await expect(page.getByTestId('mijn-timetable')).not.toContainText(
			'Wiskunde',
		)
	})

	test('a change code the collection gives no word draws no pill; a cancelled lesson does', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-code-without-a-word-draws-no-pill
		await open(page, request, TIMETABLE)

		const rows = page.getByTestId('mijn-timetable-row')
		await expect(rows).toHaveCount(4)
		const engels = rows.filter({ hasText: 'Engels' })
		await expect(engels.locator('.pq-timetable__head')).not.toContainText(
			'teacher-absence',
		)
		await expect(
			engels.locator(
				'.pq-timetable__head > :not(.pq-timetable__number):not(.pq-timetable__title)',
			),
		).toHaveCount(0)
		const frans = rows.filter({ hasText: 'Frans' })
		await expect(frans).toHaveClass(/pq-timetable__row--cancelled/)
		await expect(frans.locator('.pq-timetable__head')).toContainText('Vervalt')
		const scheikunde = rows.filter({ hasText: 'Scheikunde' })
		await expect(scheikunde.locator('.pq-timetable__head')).toContainText(
			'Ander lokaal',
		)
	})
})

test.describe('a text block filled from the record', () => {
	const SUBJECT = {
		id: 'subj-1',
		name: 'Rekenen',
		title: '**Jan**',
		value: 5.2,
		markNeeded: 6,
		weightTotal: 5,
	}
	const setup = (template: string, marks?: Array<string>, lang?: 'en'): Setup => ({
		collections: [
			{
				id: 'subjects',
				schema: 'subject',
				kind: 'list',
				label: 'Vakken',
				fields: ['name', 'title', 'value', 'markNeeded', 'weightTotal'],
			},
		],
		pages: [
			{
				id: 'vakken',
				label: 'Vakken',
				blocks: [{ type: 'collection', collection: 'subjects' }],
			},
			{
				id: 'vak',
				label: 'Vak',
				record: { collection: 'subjects', heading: 'record' },
				blocks: [
					{ type: 'richText', template, ...(marks ? { marks } : {}) },
				],
			},
		],
		rows: { subject: [SUBJECT] },
		route: '/mijn/learniq/vak/subj-1',
		lang,
	})

	test('a script tag in a richText block is drawn as text, never run', async ({
		page,
		request,
	}) => {
		// @e2e site-portal-parity::a-script-tag-in-markdown
		const MARKDOWN = [
			'# Over het vak',
			'<script>window.__richTextRan = true</script>',
			'<img src="x" onerror="window.__richTextRan = true">',
		].join('\n')
		await open(page, request, {
			collections: [
				{
					id: 'subjects',
					schema: 'subject',
					kind: 'list',
					label: 'Vakken',
					fields: ['name'],
				},
			],
			pages: [
				{
					id: 'uitleg',
					label: 'Uitleg',
					blocks: [{ type: 'richText', markdown: MARKDOWN }],
				},
			],
			rows: { subject: [SUBJECT] },
			route: '/mijn/learniq/uitleg',
		})
		const block = page.getByTestId('collections-richtext')
		await expect(
			block.getByRole('heading', { name: 'Over het vak' }),
		).toBeVisible()
		// The tags are read as the words they are, and no element is made.
		await expect(block).toContainText(
			'<script>window.__richTextRan = true</script>',
		)
		await expect(block).toContainText('<img src="x"')
		await expect(block.locator('script, img')).toHaveCount(0)
		expect(
			await page.evaluate(
				() =>
					(window as unknown as { __richTextRan?: boolean }).__richTextRan,
			),
		).toBeUndefined()
	})

	test('a value is placed as text: asterisks stay asterisks', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-value-is-not-markup
		await open(page, request, setup('Gemaakt door {title}.'))
		const text = page.getByTestId('contribution-page-template')
		await expect(text).toHaveText('Gemaakt door **Jan**.')
		await expect(text.locator('strong, b, em')).toHaveCount(0)
	})

	test('a plain number not named in marks keeps its own decimals', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-plain-number-keeps-its-own-decimals
		await open(page, request, setup('Weging {weightTotal}.', ['value']))
		const text = page.getByTestId('contribution-page-template')
		await expect(text).toHaveText('Weging 5.')
		await expect(text).not.toContainText('5,0')
	})

	const NEXT_TEST =
		'Je gemiddelde is {value}. Met een {markNeeded} voor de volgende toets sta je weer voldoende.'

	test('marks are written with one decimal in Dutch', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::what-the-next-test-does
		await open(page, request, setup(NEXT_TEST, ['value', 'markNeeded']))
		const text = page.getByTestId('contribution-page-template')
		await expect(text).toContainText('Je gemiddelde is 5,2.')
		await expect(text).toContainText(
			'Met een 6,0 voor de volgende toets sta je weer voldoende.',
		)
	})

	test('and with a decimal point in English', async ({ page, request }) => {
		// @e2e portal-contribution-contract::what-the-next-test-does
		await open(
			page,
			request,
			setup('Your average is {value}.', ['value', 'markNeeded'], 'en'),
		)
		await expect(page.getByTestId('contribution-page-template')).toHaveText(
			'Your average is 5.2.',
		)
	})
})

test("Monday's timetable: seven numbered lessons, three breaks, two changes and the day's line", async ({
	page,
	request,
}) => {
	// @e2e portal-contribution-contract::mondays-timetable-with-two-changes
	const lesson = (
		id: string,
		subject: string,
		from: string,
		to: string,
		change?: string,
	) => ({
		id,
		subject,
		start: `2026-10-05T${from}:00+02:00`,
		end: `2026-10-05T${to}:00+02:00`,
		room: 'B12',
		...(change ? { change } : {}),
	})
	await open(page, request, {
		now: new Date(2026, 9, 5, 7, 45, 0),
		collections: [
			{
				id: 'timetable',
				schema: 'lesson',
				kind: 'list',
				label: 'Rooster',
				fields: ['subject', 'start', 'end', 'room', 'change'],
				fieldConfigs: {
					change: { valueLabels: { 'room-change': 'Ander lokaal' } },
				},
			},
		],
		pages: [
			{
				id: 'rooster',
				label: 'Rooster',
				blocks: [
					{
						type: 'calendar',
						label: 'Vandaag',
						display: 'timetable',
						range: 'day',
						sources: [
							{
								collection: 'timetable',
								startField: 'start',
								endField: 'end',
								titleField: 'subject',
								metaField: 'room',
								statusField: 'change',
								cancelledWhen: {
									field: 'change',
									in: ['cancelled'],
								},
							},
						],
					},
				],
			},
		],
		rows: {
			lesson: [
				lesson('m1', 'Nederlands', '08:30', '09:20'),
				lesson('m2', 'Wiskunde', '09:20', '10:10', 'room-change'),
				lesson('m3', 'Engels', '10:30', '11:20'),
				lesson('m4', 'Frans', '11:20', '12:10', 'cancelled'),
				lesson('m5', 'Biologie', '12:40', '13:30'),
				lesson('m6', 'Gym', '13:30', '13:55'),
				lesson('m7', 'Mentoruur', '14:00', '14:20'),
			],
		},
		route: '/mijn/learniq/rooster',
	})

	const timetable = page.getByTestId('mijn-timetable')
	const rows = timetable.getByTestId('mijn-timetable-row')
	await expect(rows).toHaveCount(7)
	await expect(rows.locator('.pq-timetable__number')).toHaveText([
		'1',
		'2',
		'3',
		'4',
		'5',
		'6',
		'7',
	])
	const breaks = timetable.getByTestId('mijn-timetable-break')
	await expect(breaks).toHaveCount(3)
	await expect(breaks.nth(0)).toContainText('Pauze, 20 minuten')
	await expect(breaks.nth(1)).toContainText('Pauze, 30 minuten')
	await expect(breaks.nth(2)).toContainText('Pauze, 5 minuten')
	const changed = rows.filter({ hasText: 'Wiskunde' })
	await expect(changed.locator('.pq-timetable__head')).toContainText(
		'Ander lokaal',
	)
	const cancelled = rows.filter({ hasText: 'Frans' })
	await expect(cancelled.locator('s.pq-timetable__title')).toHaveText('Frans')
	await expect(cancelled.locator('.pq-timetable__head')).toContainText('Vervalt')
	await expect(timetable.getByTestId('mijn-timetable-summary')).toHaveText(
		'7 lesuren · 2 wijzigingen · uit om 14.20 uur',
	)
})

test.describe('cards with a progress figure', () => {
	const cardsSetup = (block: Record<string, unknown>): Setup => ({
		collections: [
			{
				id: 'students',
				schema: 'bpv-placement',
				kind: 'list',
				label: 'Mijn studenten',
				fields: ['trainingCompanyName', 'hoursDone', 'hoursRequired'],
			},
		],
		pages: [
			{
				id: 'studenten',
				label: 'Studenten',
				blocks: [
					{
						type: 'collection',
						collection: 'students',
						display: 'cards',
						progress: {
							valueField: 'hoursDone',
							totalField: 'hoursRequired',
							label: 'uur',
						},
						...block,
					},
				],
			},
		],
		rows: {
			'bpv-placement': [
				{
					id: 'p1',
					trainingCompanyName: 'Bakkerij De Korenaar',
					hoursDone: 120,
					hoursRequired: 400,
				},
				{ id: 'p2', trainingCompanyName: 'Garage Van Dijk', hoursDone: 40 },
			],
		},
		route: '/mijn/learniq/studenten',
	})

	test("the trainer's student reads 120 van 400 uur; a row without a total shows no figure", async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-trainers-students
		await open(
			page,
			request,
			cardsSetup({ titleFields: ['trainingCompanyName'] }),
		)
		const cards = page
			.getByTestId('mijn-progress-cards')
			.locator('.pq-progress-cards__card')
		await expect(cards).toHaveCount(2)
		const korenaar = cards.filter({ hasText: 'Bakkerij De Korenaar' })
		await expect(korenaar.locator('.pq-progress-cards__figure')).toHaveText(
			'120 van 400 uur',
		)
		await expect(korenaar.locator('.pq-progress-cards__bar')).toHaveAttribute(
			'aria-hidden',
			'true',
		)
		const garage = cards.filter({ hasText: 'Garage Van Dijk' })
		await expect(garage.locator('.pq-progress-cards__figure')).toHaveCount(0)
	})

	test('a card over a schema with no name, title or givenName is named by its titleFields', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-card-over-a-schema-with-no-name-title-or-givenname
		await open(
			page,
			request,
			cardsSetup({ titleFields: ['trainingCompanyName'] }),
		)
		const titles = page
			.getByTestId('mijn-progress-cards')
			.locator('.pq-progress-cards__title')
		await expect(titles).toHaveText(['Bakkerij De Korenaar', 'Garage Van Dijk'])
	})

	test('without titleFields such a card shows no empty heading', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-card-over-a-schema-with-no-name-title-or-givenname
		await open(page, request, cardsSetup({}))
		const cards = page
			.getByTestId('mijn-progress-cards')
			.locator('.pq-progress-cards__card')
		await expect(cards).toHaveCount(2)
		await expect(cards.first().locator('.pq-progress-cards__figure')).toHaveText(
			'120 van 400 uur',
		)
		await expect(
			page
				.getByTestId('mijn-progress-cards')
				.locator('.pq-progress-cards__title'),
		).toHaveCount(0)
	})
})

test('a page with a badge on its own collection counts the parent evenings to book in the menu', async ({
	page,
	request,
}) => {
	// @e2e portal-contribution-contract::a-count-of-parent-evenings-to-book
	await open(page, request, {
		collections: [
			{
				id: 'parentConferenceTasks',
				schema: 'conference-invite',
				kind: 'tasks',
				label: 'Gesprekken',
				fields: ['summary', 'deadline'],
			},
		],
		pages: [
			{
				id: 'oudergesprekken',
				label: 'Oudergesprekken',
				badge: {
					collection: 'parentConferenceTasks',
					label: '{count} om te doen',
				},
				blocks: [
					{
						type: 'tasks',
						collection: 'parentConferenceTasks',
						titleFields: ['summary'],
					},
				],
			},
			{ id: 'school', label: 'School', blocks: [] },
		],
		rows: {
			'conference-invite': [
				{
					id: 'inv-1',
					summary: 'Oudergesprek groep 6 van Vera',
					deadline: '2026-12-18',
				},
				{
					id: 'inv-2',
					summary: 'Oudergesprek groep 3 van Sami',
					deadline: '2026-12-19',
				},
			],
		},
		route: '/mijn/learniq/school',
	})

	const menu = page.getByTestId('site-resident-menu')
	const entry = menu.getByRole('link', { name: /Oudergesprekken/ })
	await expect(entry).toHaveCount(1)
	const badge = entry.getByTestId('site-resident-menu-badge')
	await expect(badge).toHaveCount(1)
	await expect(badge.locator('[aria-hidden="true"]')).toHaveText('2')
	await expect(badge.locator('.pq-resident-menu__sr')).toHaveText('2 om te doen')
	// The page without a badge carries none.
	await expect(
		menu
			.getByRole('link', { name: /^School/ })
			.getByTestId('site-resident-menu-badge'),
	).toHaveCount(0)
})
