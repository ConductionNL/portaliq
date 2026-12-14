/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-forms REQ-FSR-001 and REQ-FSR-002: saving a form first asks in a
 * dialog what saving does, and reopening a form with a live draft asks
 * before it fills anything in.
 *
 * What is real: the Zuiddrecht example site (`occ portaliq:example-site:install
 * zuiddrecht`, done by ci-seed.sh), the signed-in shell, the dev login, the
 * site's form, its save dialog and its resume dialog.
 * What is routed: the contributions answer (dossiq's Woo request, a create
 * that keeps drafts for 30 days) and the drafts endpoint, so each test
 * reads what the form sent and nothing is written on the instance.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-forms-save-and-resume-dialogs
 *
 * @spec openspec/specs/site-forms/spec.md#requirement-saving-a-form-first-says-what-saving-does-req-fsr-001
 * @spec openspec/specs/site-forms/spec.md#requirement-reopening-a-form-asks-before-it-continues-req-fsr-002
 */
import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1100 },
	timezoneId: 'Europe/Amsterdam',
	locale: 'nl-NL',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'citizen'

const APP = 'dossiq'
const PAGE_ID = 'regelen'

/** dossiq's general Woo request: a create in two steps that keeps a draft 30 days. */
const WOO_CREATE = {
	id: 'startWooVerzoekAlgemeen',
	type: 'create',
	label: 'Woo-verzoek',
	register: 'dossiq',
	schema: 'case',
	fields: ['onderwerp', 'omschrijving'],
	requiredFields: ['onderwerp'],
	fieldConfigs: {
		onderwerp: { label: 'Waar gaat uw verzoek over?', required: true },
		omschrijving: { label: 'Welke informatie wilt u hebben?', size: 'large' },
	},
	steps: [
		{ id: 'vraag', title: 'Uw vraag', fields: ['onderwerp', 'omschrijving'] },
		{ id: 'controleren', title: 'Controleren en versturen', review: true },
	],
	draft: { retentionDays: 30 },
	submitLabel: 'Verzoek versturen',
}

interface Drafts {
	/** Every call on the drafts endpoint, as `METHOD body`. */
	calls: Array<{ method: string, body: Record<string, unknown> | null }>
}

/**
 * Sign a resident in, open a start page, then the page carrying the Woo form.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param live The draft the drafts endpoint answers, or null for none.
 * @return The calls the form made on the drafts endpoint.
 */
async function openForm(
	page: Page,
	request: APIRequestContext,
	live: Record<string, unknown> | null,
): Promise<Drafts> {
	const token = await devLogin(request, `subject-drafts-${Date.now()}`, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)

	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: APP,
						collections: [],
						actions: [WOO_CREATE],
						pages: [
							{
								id: PAGE_ID,
								label: 'Regelen',
								blocks: [{ type: 'action', action: WOO_CREATE.id }],
							},
						],
					},
				],
			},
		}),
	)
	const calls: Drafts['calls'] = []
	await page.route('**/portal/api/drafts/**', async (route: Route) => {
		const method = route.request().method()
		const body = method === 'PUT' ? ((route.request().postDataJSON() ?? {}) as Record<string, unknown>) : null
		calls.push({ method, body })
		if (method === 'GET') {
			await route.fulfill({ json: live ?? { found: false } })
			return
		}
		if (method === 'PUT') {
			await route.fulfill({
				json: { id: 'draft-1', step: '', expiresAt: '2026-12-31T00:00:00+00:00', answers: body?.answers ?? {} },
			})
			return
		}
		await route.fulfill({ status: 200, json: {} })
	})
	// Nothing is created on the instance.
	await page.route('**/portal/api/collections/**', (route: Route) =>
		route.request().method() === 'GET' ? route.fallback() : route.fulfill({ status: 201, json: { object: { id: 'o-1' } } }),
	)

	const start = new URLSearchParams({ portal: PORTAL, route: '/mijn' })
	await page.goto(`${SITE_PATH}?${start.toString()}`)
	const params = new URLSearchParams({ portal: PORTAL, route: `/mijn/${APP}/${PAGE_ID}` })
	await page.goto(`${SITE_PATH}?${params.toString()}`)
	await expect(page.getByTestId('schema-form')).toBeVisible()
	return { calls }
}

test.describe('site forms: the save and resume dialogs', () => {
	// @e2e site-forms::save-and-stop
	test('"Opslaan en stoppen" saves the draft and leaves the form as cancelling does', async ({ page, request }) => {
		const drafts = await openForm(page, request, null)
		const form = page.getByTestId('schema-form')
		await form.getByLabel('Waar gaat uw verzoek over?').fill('Bomenkap in het park')

		await form.getByTestId('schema-form-save-draft').click()
		const dialog = page.getByTestId('form-save-draft-dialog')
		await expect(dialog).toBeVisible()
		// The dialog comes before anything is saved.
		expect(drafts.calls.filter((c) => c.method === 'PUT')).toHaveLength(0)

		await dialog.getByTestId('form-save-draft-save').click()

		await expect.poll(() => drafts.calls.filter((c) => c.method === 'PUT').length).toBe(1)
		const saved = drafts.calls.find((c) => c.method === 'PUT')
		expect((saved?.body?.answers as Record<string, unknown>)?.onderwerp).toBe('Bomenkap in het park')
		// Left the way cancelling leaves: back to the page the resident came from.
		await expect(page.getByTestId('schema-form')).toHaveCount(0)
		await expect(page).toHaveURL(/route=%2Fmijn(&|$)/)
	})

	// @e2e site-forms::start-again
	test('"Opnieuw beginnen" discards the live draft and leaves the fields empty', async ({ page, request }) => {
		const drafts = await openForm(page, request, {
			id: 'draft-1',
			step: 'vraag',
			updatedAt: '2026-12-10T06:57:00+00:00',
			expiresAt: '2027-01-09T06:57:00+00:00',
			answers: { onderwerp: 'Bomenkap in het park', omschrijving: 'Alle adviezen' },
		})

		const dialog = page.getByTestId('form-resume-draft-dialog')
		await expect(dialog).toBeVisible()
		const form = page.getByTestId('schema-form')
		// Nothing is filled in before the resident answers.
		await expect(form.getByLabel('Waar gaat uw verzoek over?')).toHaveValue('')

		await dialog.getByTestId('form-resume-draft-restart').click()

		await expect(dialog).toHaveCount(0)
		await expect.poll(() => drafts.calls.filter((c) => c.method === 'DELETE').length).toBe(1)
		await expect(form.getByLabel('Waar gaat uw verzoek over?')).toHaveValue('')
		await expect(form.getByLabel('Welke informatie wilt u hebben?')).toHaveValue('')
	})
})
