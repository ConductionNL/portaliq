/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Board conduction/PtContractSign: a contract that waits for the signature of
 * the signed-in organisation opens with an "Ondertekenen" card that names the
 * organisation the customer signs for, in Dutch and in English, at 1440 and
 * 390 px.
 *
 * What is real: pipelinq's contribution (its `detailAction` words), the
 * mijn-conduction example site and its drawing of the card. What is routed:
 * the one contract row, because the test instance carries no client data.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test mijn-conduction-contract-sign
 *
 * @spec openspec/changes/portal-contract-signing/specs/portal-contribution-contract/spec.md
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	serviceWorkers: 'block',
})

const PORTAL = 'mijn-conduction'
const ADMIN = Buffer.from(
	`admin:${process.env.PORTALIQ_E2E_ADMIN_PASS || 'admin'}`,
).toString('base64')

const CONTRACT = {
	id: 'ct-1',
	uuid: 'ct-1',
	contractNumber: 'CT-2026-0042',
	title: 'Hostingovereenkomst Zuidwaard',
	status: 'active',
	signatureStatus: 'awaiting',
	clientName: 'Zuidwaard Installatietechniek B.V.',
	value: 4800,
	currency: 'EUR',
	signers: [
		{ name: 'Jan de Vries', state: 'signed' },
		{ name: 'Wilma Brands', state: 'waiting' },
	],
}

/**
 * The example site must be installed: `occ portaliq:example-site:install mijn-conduction`.
 *
 * @param request The request fixture.
 */
async function ensureSite(request: APIRequestContext): Promise<void> {
	const site = await request.get(
		`/apps/portaliq/api/content/site?portal=${PORTAL}`,
		{ headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' } },
	)
	expect(
		site.ok() && (await site.json()).slug === PORTAL,
		`example site ${PORTAL} must be installed (occ portaliq:example-site:install ${PORTAL})`,
	).toBeTruthy()
}

/**
 * Sign the customer in with the one contract routed, then open its page.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param lang The page language.
 */
async function openContract(
	page: Page,
	request: APIRequestContext,
	lang: 'nl' | 'en',
): Promise<void> {
	await ensureSite(request)
	const token = await devLogin(
		request,
		`subject-conduction-sign-${Date.now()}`,
		'client',
		'conduction',
	)
	await seedSiteSession(page, token)
	await page.route(
		'**/portal/api/collections/pipelinq/salesContract?*',
		(route: Route) =>
			route.fulfill({
				json: {
					register: 'pipelinq',
					schema: 'salesContract',
					objects: [CONTRACT],
				},
			}),
	)
	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&lang=${lang}&route=${encodeURIComponent(`/mijn/pipelinq/contracts/${CONTRACT.id}`)}`,
	)
}

for (const [name, size] of [
	['1440', { width: 1440, height: 1200 }],
	['390', { width: 390, height: 900 }],
] as const) {
	for (const lang of ['nl', 'en'] as const) {
		test(`the Ondertekenen card names the organisation (${lang}, ${name})`, async ({
			page,
			request,
		}) => {
			await page.setViewportSize(size)
			await openContract(page, request, lang)
			const card = lang === 'nl' ? 'Ondertekenen' : 'Sign'
			await expect(page.getByText(card, { exact: true }).first()).toBeVisible()
			await expect(
				page.getByText(CONTRACT.clientName, { exact: false }).first(),
			).toBeVisible()
			await page.screenshot({
				path: process.env.SHOT_DIR
					? `${process.env.SHOT_DIR}/contract-sign-${lang}-${name}.png`
					: undefined,
				fullPage: true,
			})
		})
	}
}
