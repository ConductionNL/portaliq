/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The task to do first, drawn as one highlight card (portal-contribution-
 * contract, "The overview blocks may take the school displays"): a tasks
 * block with `display: highlight`, an eyebrow and a button label draws each
 * task as a card with the small uppercase label and one button that opens it.
 *
 * What is real: the Zuiddrecht example site, the signed-in shell and the
 * contributed page's blocks as the site draws them. What is routed: the
 * contributions answer (a tasks collection, a page with the block and the
 * page that shows one task) and the task rows.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test tasks-highlight-card
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-the-overview-blocks-may-take-the-school-displays
 */

import type { Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'

/** learniq's parent evenings to book, as a tasks collection. */
const TO_BOOK = {
	id: 'gesprekken',
	register: 'learniq',
	schema: 'conference-invite',
	kind: 'tasks',
	label: 'Gesprekken',
	fields: ['summary', 'learnerName', 'deadline'],
}

const INVITE = {
	id: 'inv-1',
	summary: 'Oudergesprek groep 6 van Vera',
	learnerName: 'Vera',
	deadline: '2026-12-18',
}

test('the task to do first is a card with its label and the button that opens it', async ({
	page,
	request,
}) => {
	// @e2e portal-contribution-contract::the-task-to-do-first
	const token = await devLogin(
		request,
		`subject-highlight-${Date.now()}`,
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
						collections: [TO_BOOK],
						actions: [],
						pages: [
							{
								id: 'school',
								label: 'School',
								blocks: [
									{
										type: 'tasks',
										collection: 'gesprekken',
										label: 'Wat u nog moet doen',
										display: 'highlight',
										eyebrow: 'Eerst dit',
										buttonLabel: 'Tijd kiezen',
										titleFields: ['summary'],
									},
								],
							},
							{
								id: 'gesprek',
								label: 'Gesprek',
								record: {
									collection: 'gesprekken',
									heading: 'record',
								},
								blocks: [],
							},
						],
					},
				],
			},
		}),
	)
	await page.route(
		'**/portal/api/collections/learniq/conference-invite?*',
		(route: Route) => route.fulfill({ json: { objects: [INVITE] } }),
	)
	await page.route(
		'**/portal/api/collections/learniq/conference-invite/inv-1*',
		(route: Route) => route.fulfill({ json: INVITE }),
	)

	const params = new URLSearchParams({
		portal: PORTAL,
		route: '/mijn/learniq/school',
	})
	await page.goto(`${SITE_PATH}?${params.toString()}`)

	const card = page.getByTestId('mijn-task-highlight')
	await expect(card).toHaveCount(1)
	const eyebrow = card.locator('.pq-tasks-block__eyebrow')
	await expect(eyebrow).toHaveText('Eerst dit')
	await expect(eyebrow).toHaveCSS('text-transform', 'uppercase')
	await expect(card).toContainText('Oudergesprek groep 6 van Vera')
	// A card on the accent-light ground, never a coloured edge alone.
	const ground = await card.evaluate(
		(node) => getComputedStyle(node).backgroundColor,
	)
	expect(ground).not.toBe('rgba(0, 0, 0, 0)')
	expect(
		await card.evaluate((node) => getComputedStyle(node).borderLeftWidth),
	).toBe(await card.evaluate((node) => getComputedStyle(node).borderRightWidth))

	const button = card.getByRole('link', { name: 'Tijd kiezen' })
	await expect(button).toHaveCount(1)
	await expect(button).toHaveClass(/utrecht-button--primary-action/)
	await button.click()
	await expect(page).toHaveURL(/route=%2Fmijn%2Flearniq%2Fgesprek(%2F|$)/)
	await expect(page.getByTestId('mijn-task-highlight')).toHaveCount(0)
})
