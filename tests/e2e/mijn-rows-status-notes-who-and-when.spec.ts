/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The line under a dated row's status: who set it and when
 * (portal-contribution-contract, "A dated row may say when its status was
 * set" and "A dated row may say a different note per status"):
 *
 * - an approved report reads "Meester Daan, 1 november 8:20 uur", and one
 *   decided today reads "Juf Esra, vandaag <time> uur";
 * - a submitted report reads the submitted entry of `statusNotes`: "Gezien
 *   door Juf Esra om 8.12 uur";
 * - a submitted report nobody has seen yet has no line under "Ingediend", not
 *   even the `statusNoteField` value.
 *
 * The scenarios name learniq's absence reports; the same declarations are made
 * here on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase: `termNote` is who decided,
 * `closedAt` when, `resultPublicLabel` who saw a submitted report and
 * `withdrawnAt` when. What is real: the zuiddrecht site, the dev sign-in, the
 * contribution, the read and the rows. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-rows-status-notes-who-and-when
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-when-its-status-was-set
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-say-a-different-note-per-status
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	timezoneId: 'Europe/Amsterdam',
	serviceWorkers: 'block',
})

const OR_OBJECTS = '/apps/openregister/api/objects/portaliq'
const ADMIN = {
	Authorization: `Basic ${Buffer.from('admin:admin').toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

const STAMP = Date.now()
const SUBJECT = `subject-status-notes-${STAMP}`
const PAGE_LABEL = `Afwezigheid ${STAMP}`
const TITLES = {
	approved: `Ziekmelding 1 ${STAMP}`,
	today: `Ziekmelding 2 ${STAMP}`,
	seen: `Ziekmelding 3 ${STAMP}`,
	unseen: `Ziekmelding 4 ${STAMP}`,
}

/** Decided "today": this minute, so the row reads "vandaag" and its time. */
const DECIDED_TODAY = new Date(Math.floor(Date.now() / 60_000) * 60_000)
const TODAY_TIME = new Intl.DateTimeFormat('nl-NL', {
	hour: 'numeric',
	minute: '2-digit',
	timeZone: 'Europe/Amsterdam',
}).format(DECIDED_TODAY)

/** What this spec wrote, as `<schema>/<id>`, removed again afterwards. */
const created: string[] = []

/**
 * Create one object through OpenRegister's object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
 * @param data The object.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<void> {
	const res = await request.post(`${OR_OBJECTS}/${schema}`, {
		headers: ADMIN,
		data,
	})
	expect(
		res.ok(),
		`OpenRegister must store the ${schema}: ${await res.text()}`,
	).toBeTruthy()
	const body = await res.json()
	created.push(`${schema}/${(body.id ?? body['@self']?.id) as string}`)
}

/**
 * Store the contribution and the four reports.
 *
 * @param request The request fixture.
 */
async function seedReports(request: APIRequestContext): Promise<void> {
	await seed(request, 'portalPage', {
		label: `Meldingen ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		collections: [
			{
				id: `afwezig-${STAMP}`,
				kind: 'cases',
				label: 'Afwezigheid',
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: [
					'reference',
					'status',
					'termNote',
					'closedAt',
					'resultPublicLabel',
					'withdrawnAt',
				],
				fieldConfigs: {
					status: {
						valueLabels: {
							approved: 'Goedgekeurd',
							submitted: 'Ingediend',
						},
					},
				},
			},
		],
		pages: [
			{
				id: `afwezig-${STAMP}`,
				label: PAGE_LABEL,
				blocks: [
					{
						type: 'collection',
						collection: `afwezig-${STAMP}`,
						display: 'rows',
						titleFields: ['reference'],
						statusField: 'status',
						statusNoteField: 'termNote',
						statusNoteAtField: 'closedAt',
						statusNotes: {
							submitted: {
								field: 'resultPublicLabel',
								atField: 'withdrawnAt',
								template: 'Gezien door {name} om {time} uur',
							},
						},
					},
				],
			},
		],
	})
	const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
	await seed(request, 'portalCase', {
		...base,
		reference: TITLES.approved,
		status: 'approved',
		termNote: 'Meester Daan',
		closedAt: '2026-11-01T07:20:00Z',
	})
	await seed(request, 'portalCase', {
		...base,
		reference: TITLES.today,
		status: 'approved',
		termNote: 'Juf Esra',
		closedAt: DECIDED_TODAY.toISOString(),
	})
	await seed(request, 'portalCase', {
		...base,
		reference: TITLES.seen,
		status: 'submitted',
		termNote: 'Meester Daan',
		resultPublicLabel: 'Juf Esra',
		withdrawnAt: '2026-10-05T06:12:00Z',
	})
	await seed(request, 'portalCase', {
		...base,
		reference: TITLES.unseen,
		status: 'submitted',
		termNote: 'Meester Daan',
		resultPublicLabel: '',
		withdrawnAt: '2026-10-05T06:12:00Z',
	})
}

/**
 * The text lines of one row, trimmed and without blanks.
 *
 * @param row The row.
 * @return The lines.
 */
async function linesOf(row: Locator): Promise<string[]> {
	return (await row.innerText())
		.split('\n')
		.map((line) => line.trim())
		.filter((line) => line !== '')
}

/**
 * The row titled with a text.
 *
 * @param page The page.
 * @param title The title.
 * @return The row.
 */
function rowTitled(page: Page, title: string): Locator {
	return page.getByTestId('mijn-date-row').filter({ hasText: title })
}

test.describe("the line under a row's status", () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('who set the status and when, per status, and nothing when nobody has seen it', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::goedgekeurd-by-the-teacher-with-the-time
		// @e2e portal-contribution-contract::a-submitted-report-says-who-saw-it
		// @e2e portal-contribution-contract::nobody-has-seen-the-report-yet
		await seedReports(request)
		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())
		const link = page
			.getByTestId('site-resident-menu-link')
			.filter({ hasText: PAGE_LABEL })
			.first()
		await expect(link).toBeVisible({ timeout: 30_000 })
		await link.click()
		await expect(page.getByTestId('mijn-date-row')).toHaveCount(4, {
			timeout: 30_000,
		})

		// Approved: the name, the day and month, and the time.
		expect(await linesOf(rowTitled(page, TITLES.approved))).toEqual([
			TITLES.approved,
			'Goedgekeurd',
			'Meester Daan, 1 november 8:20 uur',
		])
		// Decided today: "vandaag" and the time.
		expect(await linesOf(rowTitled(page, TITLES.today))).toEqual([
			TITLES.today,
			'Goedgekeurd',
			`Juf Esra, vandaag ${TODAY_TIME} uur`,
		])
		// Submitted and seen: the submitted entry's own sentence, the time in Dutch.
		expect(await linesOf(rowTitled(page, TITLES.seen))).toEqual([
			TITLES.seen,
			'Ingediend',
			'Gezien door Juf Esra om 8.12 uur',
		])
		// Submitted, nobody has seen it: no line, not even who decides.
		expect(await linesOf(rowTitled(page, TITLES.unseen))).toEqual([
			TITLES.unseen,
			'Ingediend',
		])
	})
})
