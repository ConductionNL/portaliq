/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * An attached action carries its rowWhen to the site (portal-contribution-
 * contract, REQ-ATO-002): pipelinq's `replyToQuestion` is attached to the
 * resident's questions with `rowWhen: { field: status, in:
 * [awaiting_customer] }`. The resident opens a question that waits for them
 * and sees "Reageren op het antwoord"; opening a converted question, the
 * button is gone, while an attached action without a rowWhen stays on both.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the collection page (a
 * table and the detail card of the picked row) and the attached actions the
 * site draws under it, decided per row by the site's own rowWhen check.
 *
 * What is routed, because pipelinq is not on the test instance: pipelinq's
 * contribution (`/portal/api/contributions`) with the questions and the
 * attached actions, and the resident's two questions.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-question-reply-rowwhen
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-an-attached-action-must-carry-its-rowwhen-to-the-renderer-req-ato-002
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

const REPLY = {
	app: 'pipelinq',
	id: 'replyToQuestion',
	label: 'Reageren op het antwoord',
	fields: ['message'],
	fieldConfigs: { message: { label: 'Uw reactie' } },
	rowWhen: { field: 'status', in: ['awaiting_customer'] },
}

const ASK = {
	app: 'pipelinq',
	id: 'askAboutQuestion',
	label: 'Nog een vraag stellen',
	fields: ['question'],
	fieldConfigs: { question: { label: 'Uw vraag' } },
}

const QUESTIONS = {
	id: 'myQuestions',
	register: 'pipelinq',
	schema: 'request',
	scopeField: 'contact',
	label: 'Mijn vragen',
	listable: true,
	fields: ['title', 'status'],
	columns: [
		{ field: 'title', label: 'Vraag' },
		{ field: 'status', label: 'Status' },
	],
	fieldConfigs: {
		status: {
			valueLabels: {
				awaiting_customer: 'Wacht op u',
				converted: 'Omgezet in een zaak',
			},
		},
	},
	attachedActions: [ASK, REPLY],
}

/**
 * Sign a resident in with pipelinq's questions routed.
 *
 * @param page The page.
 * @param request The request fixture.
 */
async function signIn(page: Page, request: APIRequestContext): Promise<void> {
	const token = await devLogin(
		request,
		`subject-questions-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'pipelinq',
						collections: [QUESTIONS],
						actions: [],
						pages: [
							{
								id: 'vragen',
								label: 'Mijn vragen',
								blocks: [
									{
										type: 'collection',
										collection: 'myQuestions',
									},
									{ type: 'detail', collection: 'myQuestions' },
								],
							},
						],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/pipelinq\/request(\?.*)?$/,
		(route: Route) =>
			route.fulfill({
				json: {
					objects: [
						{
							id: 'q-waiting',
							title: 'Wanneer wordt mijn container geleegd?',
							status: 'awaiting_customer',
						},
						{
							id: 'q-converted',
							title: 'Overlast bouwplaats Lindelaan',
							status: 'converted',
						},
					],
				},
			}),
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/pipelinq/vragen')}`,
	)
}

/**
 * Pick a question in the table.
 *
 * @param page The page.
 * @param title The question's title.
 */
async function pick(page: Page, title: string): Promise<void> {
	await page
		.getByRole('row')
		.filter({ hasText: title })
		.getByTestId('collection-table-select')
		.first()
		.click()
	await expect(page.getByTestId('detail-card')).toContainText(title)
}

test.describe('an attached action shows only on the rows its rowWhen names', () => {
	test('the reply shows on the question that waits, not on the converted one', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-reply-shows-while-the-question-waits-for-the-resident
		await signIn(page, request)

		await pick(page, 'Wanneer wordt mijn container geleegd?')
		const reply = page.getByTestId('attached-action-replyToQuestion')
		const ask = page.getByTestId('attached-action-askAboutQuestion')
		await expect(reply).toBeVisible()
		await expect(reply).toHaveText('Reageren op het antwoord')
		await expect(ask).toBeVisible()

		await pick(page, 'Overlast bouwplaats Lindelaan')
		await expect(ask).toBeVisible()
		await expect(reply).toHaveCount(0)
		await expect(
			page.getByRole('button', { name: 'Reageren op het antwoord' }),
		).toHaveCount(0)

		// Back on the waiting question, the reply is offered again.
		await pick(page, 'Wanneer wordt mijn container geleegd?')
		await expect(reply).toBeVisible()
	})
})
