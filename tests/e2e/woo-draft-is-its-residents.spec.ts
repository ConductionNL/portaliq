/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A draft of a create action is the record itself, in status draft, and only
 * its resident's (portal-contribution-contract, REQ-SMF-021), against the real
 * draft routes: Sanne saves her Woo request with "Opslaan en later
 * verdergaan", it reads "Voorlopig" without a case number or received moment,
 * the file she picked goes into the draft, and another signed-in resident
 * finds no draft of the same action.
 *
 * What is real: the Zuiddrecht example site, the dev login, dossiq's
 * contribution and its `startWooVerzoekAlgemeen` (dossiq installed on the
 * test instance), and the draft routes, which save the case in dossiq's
 * register in status draft owned by the resident.
 *
 * What is routed, in the second test only: dossiq's Woo request declares no
 * file field, so the contribution answer gets one (`bijlage`, type file) on
 * the first step, and the upload into the draft is answered and recorded
 * (the server would refuse a field the action does not declare). The draft
 * itself is still the real one.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test woo-draft-is-its-residents
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-draft-of-a-create-action-must-be-the-record-itself-in-status-draft-and-only-its-residents-req-smf-021
 */

import type { APIRequestContext, Browser, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, PORTAL_API, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1100 },
	timezoneId: 'Europe/Amsterdam',
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'citizen'

const APP = 'dossiq'
const ACTION = 'startWooVerzoekAlgemeen'
const LABEL = 'Informatie opvragen (Woo-verzoek)'

/**
 * Sign a resident in on a page of its own.
 *
 * @param page The page, not yet navigated.
 * @param request The request fixture.
 * @param who A word for the resident, made unique per run.
 * @return The bearer.
 */
async function signIn(
	page: Page,
	request: APIRequestContext,
	who: string,
): Promise<string> {
	const token = await devLogin(
		request,
		`subject-draft-${who}-${Date.now()}`,
		AUDIENCE,
		ORGANISATION,
	)
	await seedSiteSession(page, token)
	return token
}

/**
 * Open a route of the signed-in area.
 *
 * @param page The page.
 * @param route The in-site route.
 */
async function openRoute(page: Page, route: string): Promise<void> {
	const params = new URLSearchParams({ portal: PORTAL, route })
	await page.goto(`${SITE_PATH}?${params.toString()}`)
}

/**
 * Fill the subject and save the form as a draft. The real answer is read on
 * its way through, because the site leaves the form as soon as it is kept.
 *
 * @param page The page, on the Woo request.
 * @param subject The subject to write.
 * @return The real draft route's answer.
 */
async function saveAsDraft(
	page: Page,
	subject: string,
): Promise<Record<string, unknown>> {
	const answers: Array<{ status: number; body: Record<string, unknown> }> = []
	await page.route(
		`**/portal/api/drafts/${APP}/${ACTION}*`,
		async (route: Route) => {
			if (route.request().method() !== 'PUT') {
				return route.fallback()
			}
			const response = await route.fetch()
			const body = (await response.json()) as Record<string, unknown>
			answers.push({ status: response.status(), body })
			return route.fulfill({ response, json: body })
		},
	)
	const form = page.getByTestId('schema-form')
	await form.getByLabel('Waar gaat uw verzoek over?').fill(subject)
	await form.getByTestId('schema-form-save-draft').click()
	await page.getByTestId('form-save-draft-save').click()
	await expect.poll(() => answers.length).toBe(1)
	expect(answers[0].status, 'the real draft route keeps the answers').toBe(200)
	expect(answers[0].body.status).toBe('draft')
	expect(String(answers[0].body.id || '')).not.toBe('')
	return answers[0].body
}

test.describe("a draft is the record itself, and only its resident's", () => {
	test('another signed-in resident finds no draft of the same action', async ({
		page,
		request,
		browser,
	}) => {
		// @e2e portal-contribution-contract::another-resident-cannot-read-the-draft
		await signIn(page, request, 'sanne')
		await openRoute(page, `/mijn/${APP}/${ACTION}`)
		await saveAsDraft(page, 'Windparken')

		// Sanne herself finds it on Mijn zaken.
		await openRoute(page, '/mijn/zaken')
		await expect(
			page.getByTestId('unfinished-form').filter({ hasText: LABEL }),
		).toBeVisible()

		// Another resident, in a browser of their own.
		const other = await (browser as Browser).newContext({
			serviceWorkers: 'block',
			locale: 'nl-NL',
		})
		const theirs = await other.newPage()
		const token = await signIn(theirs, request, 'other')
		const listed = theirs.waitForResponse((r) =>
			new URL(r.url()).pathname.endsWith('/portal/api/drafts'),
		)
		await openRoute(theirs, '/mijn/zaken')
		expect((await (await listed).json()).drafts).toEqual([])
		await expect(theirs.getByRole('heading', { level: 1 })).toBeVisible()
		await expect(theirs.getByTestId('unfinished-form')).toHaveCount(0)

		// Asking for the action's draft directly gives nothing either.
		const asked = await request.get(
			`${PORTAL_API}/drafts/${APP}/${ACTION}?portal=${PORTAL}`,
			{
				headers: { Authorization: `Bearer ${token}` },
			},
		)
		expect(asked.status()).toBe(200)
		expect(await asked.json()).toEqual({ found: false })

		// And the form opens empty, with no offer to continue someone's draft.
		await openRoute(theirs, `/mijn/${APP}/${ACTION}`)
		const form = theirs.getByTestId('schema-form')
		await expect(form.getByLabel('Waar gaat uw verzoek over?')).toHaveValue('')
		await expect(theirs.getByTestId('form-resume-draft-dialog')).toHaveCount(0)
		await other.close()
	})

	test('a saved draft reads Voorlopig, and the picked file is uploaded into it', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::a-saved-draft-reads-voorlopig-and-its-files-go-with-it
		await signIn(page, request, 'sanne-file')
		await page.route('**/portal/api/contributions*', async (route: Route) => {
			const response = await route.fetch()
			const json = await response.json()
			for (const contribution of json.contributions || []) {
				for (const action of contribution.actions || []) {
					if (contribution.app === APP && action.id === ACTION) {
						action.fields = [...action.fields, 'bijlage']
						action.fieldConfigs = {
							...action.fieldConfigs,
							bijlage: {
								label: 'Een bijlage',
								type: 'file',
								maxSizeMb: 5,
							},
						}
						action.steps = action.steps.map(
							(step: { id: string; fields?: string[] }) =>
								step.id === 'vraag'
									? {
											...step,
											fields: [
												...(step.fields || []),
												'bijlage',
											],
										}
									: step,
						)
					}
				}
			}
			await route.fulfill({ response, json })
		})
		const uploads: Array<{ url: string; body: string }> = []
		await page.route(/\/fields\/bijlage\?/, async (route: Route) => {
			uploads.push({
				url: route.request().url(),
				body: route.request().postDataBuffer()?.toString('latin1') || '',
			})
			await route.fulfill({
				json: {
					file: { id: 'f-1', name: 'kaart-windparken.pdf' },
					value: ['f-1'],
				},
			})
		})

		await openRoute(page, `/mijn/${APP}/${ACTION}`)
		const form = page.getByTestId('schema-form')
		await form.locator('input[type="file"]').setInputFiles({
			name: 'kaart-windparken.pdf',
			mimeType: 'application/pdf',
			buffer: Buffer.from('%PDF-1.4 kaart'),
		})
		const draft = await saveAsDraft(page, 'Windparken bij de dijk')
		const draftId = String(draft.id)

		// The one file went into the draft: the record the draft is.
		await expect.poll(() => uploads.length).toBe(1)
		expect(uploads[0].url).toContain(
			`/case/${encodeURIComponent(draftId)}/fields/bijlage`,
		)
		expect(uploads[0].url).toContain(`action=${ACTION}`)
		expect(uploads[0].body).toContain('kaart-windparken.pdf')

		// The draft on the site: on Mijn zaken an unfinished form without a
		// case number, and in the form "Voorlopig" without a received moment.
		await openRoute(page, '/mijn/zaken')
		const card = page.getByTestId('unfinished-form').filter({ hasText: LABEL })
		await expect(card).toContainText('Nog niet ingediend.')
		await expect(card).not.toContainText(/zaaknummer|ontvangen/i)
		await card.getByTestId('unfinished-form-open').click()
		await page.getByTestId('form-resume-draft-resume').click()
		const status = page.getByTestId('schema-form-draft-status')
		await expect(status).toContainText('Voorlopig')
		await expect(status).not.toContainText(/zaaknummer|ontvangen/i)
		// It opens on the first step with an answer still missing; the
		// subject she wrote stands one step back.
		const resumed = page.getByTestId('schema-form')
		while (
			(await resumed.getByLabel('Waar gaat uw verzoek over?').count()) === 0
		) {
			await resumed.getByTestId('schema-form-previous').click()
		}
		await expect(resumed.getByLabel('Waar gaat uw verzoek over?')).toHaveValue(
			'Windparken bij de dijk',
		)
	})
})
