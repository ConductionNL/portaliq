/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Handed-in work is not a task (portal-contribution-contract, REQ-SMO-025,
 * "Tasks and inbox blocks MAY ... leave rows out by a lookup"): a pupil's
 * `tasks` block on assignments looks up each assignment's submission
 * (`as: submission`) and declares `excludeWhen: { lookup: submission, in:
 * [submitted, graded] }`. Of two assignments, one has a submission in state
 * `submitted`; the block lists only the other.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the contribution page
 * with its tasks block, the loading of the lookup collection and the site's
 * own lookup and exclude.
 *
 * What is routed, because learniq is not on the test instance: learniq's
 * contribution (`/portal/api/contributions`) and the pupil's assignments and
 * submissions.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-tasks-handed-in-work
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-tasks-and-inbox-blocks-may-narrow-to-the-open-record-and-leave-rows-out-by-a-lookup-req-smo-025
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

const ASSIGNMENTS = {
	id: 'pupilAssignments',
	register: 'learniq',
	schema: 'assignment',
	scopeField: 'learner',
	label: 'Opdrachten',
	listable: true,
	fields: ['title', 'dueDate'],
}

const SUBMISSIONS = {
	id: 'pupilSubmissions',
	register: 'learniq',
	schema: 'submission',
	scopeField: 'learner',
	label: 'Ingeleverd werk',
	listable: true,
	fields: ['assignment', 'state'],
}

/**
 * The tasks block, with or without the exclude.
 *
 * @param exclude Whether the block leaves handed-in work out.
 * @return The block.
 */
function tasksBlock(exclude: boolean): Record<string, unknown> {
	return {
		type: 'tasks',
		collection: 'pupilAssignments',
		label: 'Nog te doen',
		titleFields: ['title'],
		dueField: 'dueDate',
		lookups: [
			{
				collection: 'pupilSubmissions',
				matchField: 'assignment',
				valueField: 'state',
				as: 'submission',
			},
		],
		...(exclude
			? { excludeWhen: { lookup: 'submission', in: ['submitted', 'graded'] } }
			: {}),
	}
}

/**
 * Sign a pupil in with learniq routed and open the tasks page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param exclude Whether the block leaves handed-in work out.
 */
async function openTasks(
	page: Page,
	request: APIRequestContext,
	exclude: boolean,
): Promise<void> {
	const token = await devLogin(
		request,
		`subject-pupil-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'learniq',
						collections: [ASSIGNMENTS, SUBMISSIONS],
						actions: [],
						pages: [
							{
								id: 'opdrachten',
								label: 'Opdrachten',
								blocks: [tasksBlock(exclude)],
							},
						],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/learniq\/assignment(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [
						{
							id: 'as-essay',
							title: 'Betoog over de Waddenzee',
							dueDate: '2026-12-18',
						},
						{
							id: 'as-maths',
							title: 'Breuken oefenen, paragraaf 4',
							dueDate: '2026-12-21',
						},
					],
				},
			}),
	)
	await page.route(
		/\/portal\/api\/collections\/learniq\/submission(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [
						{ id: 'sub-1', assignment: 'as-essay', state: 'submitted' },
					],
				},
			}),
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/learniq/opdrachten')}`,
	)
}

test.describe('handed-in work is not a task', () => {
	test('the block lists only the assignment without a handed-in submission', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::handed-in-work-is-not-a-task
		await openTasks(page, request, true)
		const block = page.getByTestId('mijn-tasks-block')
		await expect(block).toBeVisible()
		await expect(block).toContainText('Breuken oefenen, paragraaf 4')
		await expect(block).not.toContainText('Betoog over de Waddenzee')
	})

	test('without excludeWhen both assignments are tasks', async ({
		page,
		request,
	}) => {
		await openTasks(page, request, false)
		const block = page.getByTestId('mijn-tasks-block')
		await expect(block).toContainText('Breuken oefenen, paragraaf 4')
		await expect(block).toContainText('Betoog over de Waddenzee')
	})
})
