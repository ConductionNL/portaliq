/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Dated rows on the resident's overview, as the server's normaliser leaves
 * them (portal-contribution-contract):
 *
 * - "A tasks block may show its tasks as dated rows": a `soonDays` of 400 and
 *   a `subtitleFormats` entry without `{value}` are dropped, and the block
 *   still draws dated rows: a task 100 days out reads "Geen haast", and its
 *   meta line reads the plain value;
 * - "A dated row may carry a line above its title": a row due today reads
 *   "Vandaag · Nederlands" above its title;
 * - "A collection block may leave the page while it is empty": an empty
 *   "Wacht op de school" with `hideWhenEmpty` leaves no heading and no empty
 *   text, while an empty block without the key still shows.
 *
 * The scenarios name mijn-kvk's and learniq's blocks; the same declarations
 * are made here on a `home` portalPage stored in OpenRegister (run through
 * the server's normaliser) over portaliq's own portalCase. What is real: the
 * zuiddrecht site, the dev sign-in, the contribution, the reads and the
 * overview. Nothing is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test mijn-overview-dated-rows-overline-and-empty-blocks
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-tasks-block-may-show-its-tasks-as-dated-rows
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-dated-row-may-carry-a-line-above-its-title
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-block-may-leave-the-page-while-it-is-empty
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
const SUBJECT = `subject-dated-${STAMP}`
const LABELS = {
	tasks: `Te doen ${STAMP}`,
	homework: `Huiswerk ${STAMP}`,
	waiting: `Wacht op de school ${STAMP}`,
	empty: `Nog niets ${STAMP}`,
}
const TASK = `Stuur het huurcontract mee ${STAMP}`
const HOMEWORK = `Lees hoofdstuk 3 ${STAMP}`

/**
 * A day as YYYY-MM-DD in Amsterdam, some days from today.
 *
 * @param days Days from today.
 * @return The date.
 */
function dayFromToday(days: number): string {
	const day = new Date(Date.now() + days * 86_400_000)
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
 * A cases collection on portalCase.
 *
 * @param id The collection id.
 * @param scopeField The field the resident's reference must be in.
 * @param fields The projected fields.
 * @return The collection.
 */
function collection(
	id: string,
	scopeField: string,
	fields: string[],
): Record<string, unknown> {
	return {
		id: `${id}-${STAMP}`,
		kind: 'cases',
		label: id,
		register: 'portaliq',
		schema: 'portalCase',
		scopeField,
		fields,
	}
}

test.describe('dated rows, a line above the title and blocks that leave while empty', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
		}
	})

	test('on the overview, as the normaliser leaves the blocks', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::keys-that-do-not-fit-are-dropped
		// @e2e portal-contribution-contract::homework-due-today
		// @e2e portal-contribution-contract::nothing-waits-for-the-school
		const fields = ['reference', 'caseType', 'legalDecisionDate']
		await seed(request, 'portalPage', {
			label: `Overzicht ${STAMP}`,
			audience: AUDIENCE,
			status: 'active',
			collections: [
				collection('taken', 'subjectRef', fields),
				collection('huiswerk', 'subjectRef', fields),
				// Nobody's reference is in againstCaseId: these read empty.
				collection('wachten', 'againstCaseId', fields),
				collection('leeg', 'againstCaseId', fields),
			],
			pages: [
				{
					id: `overzicht-${STAMP}`,
					label: `Overzicht ${STAMP}`,
					home: true,
					menu: false,
					blocks: [
						{
							type: 'tasks',
							collection: `taken-${STAMP}`,
							label: LABELS.tasks,
							display: 'rows',
							titleFields: ['reference'],
							dueField: 'legalDecisionDate',
							badgeSoon: 'Wacht op jou',
							badgeLater: 'Geen haast',
							subtitleFields: ['caseType'],
							// None of these fit: a year and more, and a format without {value}.
							soonDays: 400,
							subtitleFormats: { caseType: 'Vestiging' },
						},
						{
							type: 'collection',
							collection: `huiswerk-${STAMP}`,
							label: LABELS.homework,
							display: 'rows',
							titleFields: ['reference'],
							overlineDateField: 'legalDecisionDate',
							overlineFields: ['caseType'],
						},
						{
							type: 'collection',
							collection: `wachten-${STAMP}`,
							label: LABELS.waiting,
							hideWhenEmpty: true,
						},
						{
							type: 'collection',
							collection: `leeg-${STAMP}`,
							label: LABELS.empty,
						},
					],
				},
			],
		})
		const base = { subjectRef: SUBJECT, organisation: ORGANISATION }
		await seed(request, 'portalCase', {
			...base,
			reference: TASK,
			caseType: 'Nevenvestiging',
			legalDecisionDate: dayFromToday(100),
		})
		await seed(request, 'portalCase', {
			...base,
			reference: HOMEWORK,
			caseType: 'Nederlands',
			legalDecisionDate: dayFromToday(0),
		})

		const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
		await seedSiteSession(page, token)
		await page.goto(siteAddress())

		// The tasks still draw as dated rows; 100 days out is not soon, and the
		// meta line reads the plain value.
		const tasks = page.getByRole('region', { name: LABELS.tasks })
		const task = tasks.getByRole('listitem').filter({ hasText: TASK })
		await expect(task).toBeVisible({ timeout: 30_000 })
		await expect(task).toContainText('Geen haast')
		await expect(task).not.toContainText('Wacht op jou')
		await expect(task).toContainText('Nevenvestiging')
		await expect(task).not.toContainText('Vestiging ')
		await expect(task).not.toContainText(/^Vestiging$/m)

		// Homework due today: the line above its title.
		const homework = page
			.getByRole('region', { name: LABELS.homework })
			.getByRole('listitem')
			.filter({ hasText: HOMEWORK })
		await expect(homework).toBeVisible({ timeout: 30_000 })
		const lines = (await homework.innerText())
			.split('\n')
			.map((line) => line.trim())
			.filter(Boolean)
		expect(lines.indexOf('Vandaag · Nederlands')).toBeGreaterThanOrEqual(0)
		expect(lines.indexOf('Vandaag · Nederlands')).toBeLessThan(
			lines.indexOf(HOMEWORK),
		)

		// The empty block without the key still shows; "Wacht op de school" left.
		await expect(page.getByRole('heading', { name: LABELS.empty })).toBeVisible({
			timeout: 30_000,
		})
		await expect(
			page.getByRole('heading', { name: LABELS.waiting }),
		).toHaveCount(0)
		await expect(page.locator('main')).not.toContainText(LABELS.waiting)
	})
})
