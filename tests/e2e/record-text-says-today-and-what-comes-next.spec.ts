/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A text block on a record page says where the record stands today and what
 * comes next (portal-contribution-contract, "A text block on a record page
 * may say where the record stands today and what comes next"), with the
 * browser's clock on Friday 11 December 2026 at 10:00:
 *
 * - board wilgenboom/Detail: Vera has no report today and gym at 13:15: "Vera
 *   is vandaag op school. Om 13:15 uur heeft Vera gym.", in the success tone;
 * - Reported sick: Sam has a report covering today, so the first sentence
 *   reads the status's label, "Sam is ziek gemeld.", in the warning tone;
 * - Half a declaration: a second text whose `next` names a field its
 *   collection does not project keeps only its first sentence.
 *
 * The scenarios name learniq's children, absence reports and timetable; the
 * same declarations are made here on a portalPage stored in OpenRegister (run
 * through the server's normaliser) over portaliq's own portalCase: a report
 * is a case whose `againstCaseId` names the child, a lesson a case whose
 * `closedAt` is its start. What is real: the zuiddrecht site, the dev sign-in,
 * the contribution, the reads and the record page. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test record-text-says-today-and-what-comes-next
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-text-block-on-a-record-page-may-say-where-the-record-stands-today-and-what-comes-next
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

/** A school day; the browser's clock stands on it at 10:00. */
const DAY = '2026-12-11'
const NOW = new Date(`${DAY}T10:00:00+01:00`)

const STAMP = Date.now()
const SUBJECT = `subject-today-${STAMP}`
const PAGE_LABEL = `Mijn kinderen ${STAMP}`
const HALF = 'Daarna heeft'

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

/**
 * Store the children, the report, the lessons and the page, once.
 *
 * @param request The request fixture.
 */
async function seedOnce(request: APIRequestContext): Promise<void> {
	if (created.length > 0) {
		return
	}
	const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
	const vera = await seed(request, 'portalCase', {
		...base,
		reference: 'Vera',
		caseType: 'kind',
	})
	const sam = await seed(request, 'portalCase', {
		...base,
		reference: 'Sam',
		caseType: 'kind',
	})
	await seed(request, 'portalCase', {
		...base,
		reference: `Ziekmelding ${STAMP}`,
		caseType: 'melding',
		againstCaseId: sam,
		status: 'submitted',
		plannedDecisionDate: DAY,
		legalDecisionDate: DAY,
	})
	for (const child of [vera, sam]) {
		await seed(request, 'portalCase', {
			...base,
			reference: 'gym',
			caseType: 'les',
			againstCaseId: child,
			closedAt: `${DAY}T12:15:00Z`,
		})
	}
	const status = {
		collection: `meldingen-${STAMP}`,
		matchField: 'againstCaseId',
		fromField: 'plannedDecisionDate',
		toField: 'legalDecisionDate',
		label: 'is ziek gemeld',
		tone: 'warning',
		otherLabel: 'is vandaag op school',
		otherTone: 'success',
		only: { field: 'status', in: ['submitted'] },
	}
	await seed(request, 'portalPage', {
		label: `Gezin ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		collections: [
			collection('kinderen', 'kind', ['reference', 'caseType']),
			collection('meldingen', 'melding', [
				'reference',
				'againstCaseId',
				'status',
				'plannedDecisionDate',
				'legalDecisionDate',
			]),
			collection('lessen', 'les', ['reference', 'againstCaseId', 'closedAt']),
		],
		pages: [
			{
				id: `kinderen-${STAMP}`,
				label: PAGE_LABEL,
				record: {
					collection: `kinderen-${STAMP}`,
					titleFields: ['reference'],
				},
				blocks: [
					{
						type: 'collection',
						collection: `kinderen-${STAMP}`,
						label: 'Kinderen',
					},
					{
						type: 'richText',
						template:
							'{reference} {today}. Om {nextTime} uur heeft {reference} {nextTitle}.',
						status,
						next: {
							collection: `lessen-${STAMP}`,
							startField: 'closedAt',
							titleField: 'reference',
							recordField: 'againstCaseId',
						},
					},
					{
						// Half a declaration: the lessons do not project `termNote`.
						type: 'richText',
						template: `{reference} {today}. ${HALF} {reference} {nextTitle}.`,
						status,
						next: {
							collection: `lessen-${STAMP}`,
							startField: 'closedAt',
							titleField: 'termNote',
							recordField: 'againstCaseId',
						},
					},
				],
			},
		],
	})
}

/**
 * Sign the guardian in at 10:00 on the school day and open one child.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param child The child's name.
 * @return The record's text blocks.
 */
async function openChild(
	page: Page,
	request: APIRequestContext,
	child: string,
): Promise<Locator> {
	await seedOnce(request)
	await page.clock.setFixedTime(NOW)
	const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	const link = page
		.getByTestId('site-resident-menu-link')
		.filter({ hasText: PAGE_LABEL })
		.first()
	await expect(link).toBeVisible({ timeout: 30_000 })
	await link.click()
	await page.locator('main table').getByText(child, { exact: true }).click()
	await expect(page.getByTestId('record-head')).toContainText(child, {
		timeout: 30_000,
	})
	const texts = page.getByTestId('contribution-page-template')
	await expect(texts).toHaveCount(2, { timeout: 30_000 })
	return texts
}

/**
 * A text block's sentences.
 *
 * @param text The block.
 * @return The sentences.
 */
async function sentencesOf(text: Locator): Promise<string[]> {
	return (await text.locator('p').allInnerTexts())
		.map((line) => line.trim())
		.filter(Boolean)
}

test.describe('a record page says where the child stands today', () => {
	test.describe.configure({ mode: 'serial' })

	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('Vera is at school and has gym next; a half next leaves its sentence out', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::board-wilgenboomdetail
		// @e2e portal-contribution-contract::half-a-declaration
		const texts = await openChild(page, request, 'Vera')
		await expect
			.poll(() => sentencesOf(texts.nth(0)))
			.toEqual(['Vera is vandaag op school.', 'Om 13:15 uur heeft Vera gym.'])
		await expect(texts.nth(0)).toHaveClass(
			/pq-contribution-page__template--success/,
		)

		// The second text's `next` names a field the lessons do not project: dropped.
		await expect
			.poll(() => sentencesOf(texts.nth(1)))
			.toEqual(['Vera is vandaag op school.'])
		await expect(texts.nth(1)).not.toContainText(HALF)
	})

	test('Sam is reported sick: the first sentence reads the status, in its tone', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::reported-sick
		const texts = await openChild(page, request, 'Sam')
		await expect
			.poll(async () => (await sentencesOf(texts.nth(0)))[0])
			.toBe('Sam is ziek gemeld.')
		await expect(texts.nth(0)).toHaveClass(
			/pq-contribution-page__template--warning/,
		)
	})
})
