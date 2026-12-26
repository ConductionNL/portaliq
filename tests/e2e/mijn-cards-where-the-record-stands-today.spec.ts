/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A card says where its record stands today (portal-contribution-contract,
 * "A card may say where its record stands today"):
 *
 * - a submitted report that covers today puts "Ziek gemeld" on the child's
 *   card, also one without an end day that started two days ago;
 * - a child with only a rejected report today, or none, reads "Op school";
 * - a block whose `status` names a `fromField` the reports do not project
 *   keeps no status: its cards show no chip at all;
 * - with `schoolDaysOnly`, no card shows a chip on a Saturday.
 *
 * The scenarios name learniq's children and absence reports; the same
 * declarations are made here on a `home` portalPage stored in OpenRegister
 * (run through the server's normaliser) over portaliq's own portalCase: the
 * children are cases of the resident, and a report is a case whose
 * `againstCaseId` names the child, from `plannedDecisionDate` to
 * `legalDecisionDate`. What is real: the zuiddrecht site, the dev sign-in, the
 * contribution, the reads and the overview. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-cards-where-the-record-stands-today
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-card-may-say-where-its-record-stands-today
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
const SUBJECT = `subject-card-status-${STAMP}`
const BLOCKS = {
	every: `Mijn kinderen ${STAMP}`,
	half: `Halve verklaring ${STAMP}`,
	school: `Alleen lesdagen ${STAMP}`,
}
const CHILDREN = {
	sam: `Sam ${STAMP}`,
	noor: `Noor ${STAMP}`,
	vera: `Vera ${STAMP}`,
	lisa: `Lisa ${STAMP}`,
}

/** The most recent Saturday before today, at noon in Amsterdam. */
const SATURDAY = (() => {
	const day = new Date()
	day.setUTCHours(11, 0, 0, 0)
	do {
		day.setUTCDate(day.getUTCDate() - 1)
	} while (day.getUTCDay() !== 6)
	return day
})()

/**
 * A day as YYYY-MM-DD in Amsterdam, some days from a moment.
 *
 * @param days Days from the moment.
 * @param from The moment, now by default.
 * @return The date.
 */
function dayFrom(days: number, from: Date = new Date()): string {
	const day = new Date(from.getTime() + days * 86_400_000)
	return new Intl.DateTimeFormat('en-CA', { timeZone: 'Europe/Amsterdam' }).format(
		day,
	)
}

/** What this spec wrote, as `<schema>/<id>`, removed again afterwards. */
const created: string[] = []

/**
 * Create one object through OpenRegister's object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
 * @param data The object.
 * @return The new object's id.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<string> {
	const res = await request.post(`${OR_OBJECTS}/${schema}`, {
		headers: ADMIN,
		data,
	})
	expect(
		res.ok(),
		`OpenRegister must store the ${schema}: ${await res.text()}`,
	).toBeTruthy()
	const body = await res.json()
	const id = (body.id ?? body['@self']?.id) as string
	created.push(`${schema}/${id}`)
	return id
}

/**
 * A card status over the reports.
 *
 * @param extra Keys to add or override.
 * @return The status.
 */
function status(extra: Record<string, unknown> = {}): Record<string, unknown> {
	return {
		collection: `meldingen-${STAMP}`,
		matchField: 'againstCaseId',
		fromField: 'plannedDecisionDate',
		toField: 'legalDecisionDate',
		label: 'Ziek gemeld',
		tone: 'warning',
		otherLabel: 'Op school',
		only: { field: 'status', in: ['submitted'] },
		...extra,
	}
}

/**
 * Store the children, their reports and the overview, once for the file.
 *
 * @param request The request fixture.
 */
async function seedOnce(request: APIRequestContext): Promise<void> {
	if (created.length > 0) {
		return
	}
	const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
	const child = (name: string) =>
		seed(request, 'portalCase', { ...base, reference: name, caseType: 'kind' })
	const sam = await child(CHILDREN.sam)
	const noor = await child(CHILDREN.noor)
	const vera = await child(CHILDREN.vera)
	await child(CHILDREN.lisa)
	const report = (forChild: string, data: Record<string, unknown>) =>
		seed(request, 'portalCase', {
			...base,
			reference: `Melding ${STAMP}`,
			caseType: 'melding',
			againstCaseId: forChild,
			...data,
		})
	// Sam: today only. Noor: since two days ago, no end day. Vera: rejected.
	await report(sam, {
		status: 'submitted',
		plannedDecisionDate: dayFrom(0),
		legalDecisionDate: dayFrom(0),
	})
	await report(noor, { status: 'submitted', plannedDecisionDate: dayFrom(-2) })
	await report(vera, {
		status: 'rejected',
		plannedDecisionDate: dayFrom(0),
		legalDecisionDate: dayFrom(0),
	})

	const cards = (label: string, extra: Record<string, unknown>) => ({
		type: 'collection',
		collection: `kinderen-${STAMP}`,
		display: 'cards',
		label,
		titleFields: ['reference'],
		status: status(extra),
	})
	await seed(request, 'portalPage', {
		label: `Gezin ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		collections: [
			{
				id: `kinderen-${STAMP}`,
				kind: 'cases',
				label: 'Kinderen',
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: ['reference', 'caseType'],
				filter: { caseType: 'kind' },
			},
			{
				id: `meldingen-${STAMP}`,
				kind: 'cases',
				label: 'Meldingen',
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: [
					'reference',
					'againstCaseId',
					'status',
					'plannedDecisionDate',
					'legalDecisionDate',
				],
			},
		],
		pages: [
			{
				id: `gezin-${STAMP}`,
				label: `Gezin ${STAMP}`,
				home: true,
				menu: false,
				blocks: [
					cards(BLOCKS.every, {}),
					// `withdrawnAt` is not a field the reports project: half a declaration.
					cards(BLOCKS.half, { fromField: 'withdrawnAt' }),
					cards(BLOCKS.school, { schoolDaysOnly: true }),
				],
			},
		],
	})
}

/**
 * Sign the guardian in and open the overview.
 *
 * @param page The page.
 * @param request The request fixture.
 */
async function openOverview(page: Page, request: APIRequestContext): Promise<void> {
	await seedOnce(request)
	const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	await expect(cardOf(page, BLOCKS.every, CHILDREN.lisa)).toBeVisible({
		timeout: 30_000,
	})
}

/**
 * One child's card in one block.
 *
 * @param page The page.
 * @param block The block's label.
 * @param child The child's name.
 * @return The card.
 */
function cardOf(page: Page, block: string, child: string): Locator {
	return page
		.getByRole('region', { name: block })
		.getByRole('listitem')
		.filter({ hasText: child })
}

test.describe("where a child's card stands today", () => {
	test.describe.configure({ mode: 'serial' })

	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('reported sick today, an open report, another day, and half a declaration', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::reported-sick-today
		// @e2e portal-contribution-contract::a-report-without-an-end-day-stays-open
		// @e2e portal-contribution-contract::another-school-day
		// @e2e portal-contribution-contract::a-half-declaration
		await openOverview(page, request)

		await expect(cardOf(page, BLOCKS.every, CHILDREN.sam)).toContainText(
			'Ziek gemeld',
			{ timeout: 30_000 },
		)
		await expect(cardOf(page, BLOCKS.every, CHILDREN.noor)).toContainText(
			'Ziek gemeld',
		)
		await expect(cardOf(page, BLOCKS.every, CHILDREN.vera)).toContainText(
			'Op school',
		)
		await expect(cardOf(page, BLOCKS.every, CHILDREN.vera)).not.toContainText(
			'Ziek gemeld',
		)
		await expect(cardOf(page, BLOCKS.every, CHILDREN.lisa)).toContainText(
			'Op school',
		)

		// Half a declaration: the block keeps no status, so no card has a chip.
		const half = page.getByRole('region', { name: BLOCKS.half })
		await expect(half.getByRole('listitem')).toHaveCount(4)
		await expect(half.getByRole('list')).not.toContainText('Ziek gemeld')
		await expect(half.getByRole('list')).not.toContainText('Op school')
	})

	test('with schoolDaysOnly no card shows a chip on a Saturday', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::weekend
		await page.clock.setFixedTime(SATURDAY)
		await openOverview(page, request)

		// Noor's open report covers Saturday: the block without the key says so.
		await expect(cardOf(page, BLOCKS.every, CHILDREN.noor)).toContainText(
			'Ziek gemeld',
			{ timeout: 30_000 },
		)
		await expect(cardOf(page, BLOCKS.every, CHILDREN.lisa)).toContainText(
			'Op school',
		)

		// The school-days block says nothing on any card.
		const school = page.getByRole('region', { name: BLOCKS.school })
		await expect(school.getByRole('listitem')).toHaveCount(4)
		await expect(school.getByRole('list')).not.toContainText('Ziek gemeld')
		await expect(school.getByRole('list')).not.toContainText('Op school')
	})
})
