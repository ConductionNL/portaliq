/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * portal-answer-link: a mailed answer link opens the contributing app's own
 * read and answer actions. The app's answers are given through page.route,
 * because no fixture app on the CI instance declares an answer link yet.
 *
 * Needs: a published portal `e2e-guest` whose site is reachable at
 * /apps/portaliq/site?portal=e2e-guest.
 *
 * @spec openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
 * @e2e openspec/changes/portal-written-decision-answer/specs/portal-answer-link/spec.md
 */

import { expect, test } from '@playwright/test'

const LINK = '/apps/portaliq/site/written-answer/r1/tok1?portal=e2e-guest'

const CONTRIBUTION = {
	appId: 'decidiq',
	actions: [
		{
			id: 'readWrittenRound',
			label: 'Read the written round',
			fields: ['roundId', 'token'],
		},
		{
			id: 'answerWrittenRound',
			label: 'Answer the written round',
			fields: ['roundId', 'token', 'value'],
			fieldConfigs: {
				value: {
					options: ['for', 'against'],
					optionLabels: { for: 'Confirm', against: 'Refuse' },
				},
			},
			answerLink: {
				path: 'written-answer',
				params: ['roundId', 'token'],
				read: 'readWrittenRound',
				show: [
					{ field: 'decisionTitle', label: 'Decision' },
					{ field: 'answered', label: 'Answered' },
				],
			},
		},
	],
}

test.describe('portal-answer-link', () => {
	// @e2e portal-answer-link::the-member-answers
	test('The member answers', async ({ page }) => {
		let answered = false
		await page.route('**/api/content/contributions**', (route) =>
			route.fulfill({ status: 200, json: { contributions: [CONTRIBUTION] } }),
		)
		await page.route('**/portal/api/actions/decidiq/readWrittenRound', (route) =>
			route.fulfill({
				status: 200,
				json: {
					decisionTitle: 'Sign the office lease',
					answered: answered ? 2 : 1,
					open: true,
					myAnswer: answered ? 'for' : null,
				},
			}),
		)
		await page.route(
			'**/portal/api/actions/decidiq/answerWrittenRound',
			(route) => {
				expect(route.request().postDataJSON()).toEqual({
					roundId: 'r1',
					token: 'tok1',
					value: 'for',
				})
				answered = true
				return route.fulfill({ status: 200, json: { ok: true } })
			},
		)

		await page.goto(LINK)
		await expect(page.getByTestId('answer-rows')).toContainText(
			'Sign the office lease',
		)
		await page.getByTestId('answer-option-for').click()
		await expect(page.getByTestId('answer-given')).toBeVisible()
		await expect(page.getByTestId('answer-options')).toHaveCount(0)
	})
})
