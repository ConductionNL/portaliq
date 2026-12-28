/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Holidays, school events and conference times share one calendar
 * (portal-contribution-contract, "A calendar block MUST show dated rows as a
 * list and a month"): a school event, a report period whose list of holidays
 * is expanded into items of their own, and a booked conference time read as
 * one list, each with its date and its kind, in date order. A declined
 * conference time stays out (`only`).
 *
 * The scenario names learniq's sources; the same declarations are made here
 * on a portalPage stored in OpenRegister (run through the server's
 * normaliser) over portaliq's own portalCase, `plannedDecisionDate` as the
 * day and `portalWrites` as the period's list of holidays. What is real: the
 * zuiddrecht site, the dev sign-in, the contribution, the reads and the
 * calendar. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test calendar-sources-share-one-list
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-calendar-block-must-show-dated-rows-as-a-list-and-a-month
 */

import type { APIRequestContext } from '@playwright/test'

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
const SUBJECT = `subject-calendar-${STAMP}`
const PAGE_LABEL = `Agenda ${STAMP}`
/** A year ahead, so every item lies from today onward. */
const YEAR = new Date().getFullYear() + 1
const TRIP = `Schoolreis ${STAMP}`
const HOLIDAY = `Voorjaarsvakantie ${STAMP}`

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
 * A cases collection on portalCase narrowed to one kind of case.
 *
 * @param id The collection id.
 * @param caseType The kind of case.
 * @param fields The projected fields.
 * @return The collection.
 */
function collection(
	id: string,
	caseType: string,
	fields: string[],
): Record<string, unknown> {
	return {
		id: `${id}-${STAMP}`,
		kind: 'cases',
		label: id,
		register: 'portaliq',
		schema: 'portalCase',
		scopeField: 'subjectRef',
		fields,
		filter: { caseType },
	}
}

test.describe('one calendar over three sources', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('a school event, the holidays of a period and a booked conference, in date order', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::holidays-school-events-and-conference-times-share-one-calendar
		const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
		await seed(request, 'portalCase', {
			...base,
			reference: TRIP,
			caseType: 'activiteit',
			plannedDecisionDate: `${YEAR}-03-10`,
		})
		await seed(request, 'portalCase', {
			...base,
			reference: `Periode 2 ${STAMP}`,
			caseType: 'periode',
			portalWrites: [
				{ title: HOLIDAY, start: `${YEAR}-02-15`, end: `${YEAR}-02-19` },
			],
		})
		await seed(request, 'portalCase', {
			...base,
			reference: `Gesprek ${STAMP}`,
			caseType: 'gesprek',
			plannedDecisionDate: `${YEAR}-01-20`,
			status: 'booked',
		})
		await seed(request, 'portalCase', {
			...base,
			reference: `Afgezegd ${STAMP}`,
			caseType: 'gesprek',
			plannedDecisionDate: `${YEAR}-01-27`,
			status: 'declined',
		})
		await seed(request, 'portalPage', {
			label: `School ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				collection('activiteiten', 'activiteit', [
					'reference',
					'plannedDecisionDate',
				]),
				collection('perioden', 'periode', ['reference', 'portalWrites']),
				collection('gesprekken', 'gesprek', [
					'reference',
					'plannedDecisionDate',
					'status',
				]),
			],
			pages: [
				{
					id: `agenda-${STAMP}`,
					label: PAGE_LABEL,
					blocks: [
						{
							type: 'calendar',
							label: 'Kalender',
							sources: [
								{
									collection: `activiteiten-${STAMP}`,
									startField: 'plannedDecisionDate',
									titleField: 'reference',
									kind: 'Schoolactiviteit',
								},
								{
									collection: `perioden-${STAMP}`,
									kind: 'Vakantie',
									expand: {
										field: 'portalWrites',
										startField: 'start',
										endField: 'end',
										titleField: 'title',
									},
								},
								{
									collection: `gesprekken-${STAMP}`,
									startField: 'plannedDecisionDate',
									title: 'Oudergesprek',
									kind: 'Gesprek',
									only: { field: 'status', in: ['booked'] },
								},
							],
						},
					],
				},
			],
		})

		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())
		const link = page
			.getByTestId('site-resident-menu-link')
			.filter({ hasText: PAGE_LABEL })
			.first()
		await expect(link).toBeVisible({ timeout: 30_000 })
		await link.click()

		// Three items, in date order, each with its date and its kind.
		const items = page.getByTestId('calendar-item')
		await expect(items).toHaveCount(3, { timeout: 30_000 })
		await expect(items.nth(0)).toContainText('20 jan')
		await expect(items.nth(0)).toContainText('Oudergesprek')
		await expect(items.nth(0)).toContainText('Gesprek')
		await expect(items.nth(1)).toContainText(/15 feb t\/m .*19 feb/)
		await expect(items.nth(1)).toContainText(HOLIDAY)
		await expect(items.nth(1)).toContainText('Vakantie')
		await expect(items.nth(2)).toContainText('10 mrt')
		await expect(items.nth(2)).toContainText(TRIP)
		await expect(items.nth(2)).toContainText('Schoolactiviteit')

		// The declined conference time is not one of them.
		await expect(page.getByTestId('calendar-block')).not.toContainText('27 jan')
	})
})
