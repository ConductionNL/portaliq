/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The named reader opens a confidential paper (portal-contribution-contract,
 * REQ-SCR-002, "A documents provider MUST work on any listable collection"):
 * decidiq's `confidentialAgendaItems` at `minTrust: substantial`; Pieter Bos,
 * named on "Grondaankoop Lindelaan", opens the item and chooses
 * "Taxatierapport Lindelaan" under its papers, and receives the file.
 *
 * What is real: the zuiddrecht site, the dev sign-in, the collection page (a
 * table, the detail card of the picked item and its documents block), the
 * site's documents read and its download of the chosen paper with the
 * session's bearer.
 *
 * What is routed, because decidiq is not on the test instance and the dev
 * sign-in cannot reach DigiD's level: decidiq's contribution, Pieter's agenda
 * items, the item's documents list and the paper itself. The server's trust
 * and scope checks before streaming are pinned by CollectionDocumentsTest.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test confidential-paper-download
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-documents-provider-must-work-on-any-listable-collection-scoped-and-at-the-collections-trust-req-scr-002
 */

import type { APIRequestContext, Page, Route } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
	acceptDownloads: true,
})

const PORTAL = process.env.PORTALIQ_E2E_CONTACT_PORTAL || 'zuiddrecht'
const ITEM = 'agenda-grondaankoop'
const PAPER = 'doc-taxatie'
const CONTENT = 'Taxatierapport Lindelaan, vertrouwelijk'

const ITEMS = {
	id: 'confidentialAgendaItems',
	register: 'decidiq',
	schema: 'agendaItem',
	scopeField: 'namedReaders',
	label: 'Vertrouwelijke stukken',
	listable: true,
	minTrust: 'substantial',
	fields: ['title', 'meetingDate'],
	columns: [
		{ field: 'title', label: 'Onderwerp' },
		{ field: 'meetingDate', label: 'Vergadering' },
	],
	documents: { provider: 'confidentialPapers' },
}

/**
 * Sign Pieter in with decidiq's papers routed; returns the paper reads seen.
 *
 * @param page The page.
 * @param request The request fixture.
 * @param paperStatus What the paper's address answers.
 * @return The Authorization headers the paper reads carried.
 */
async function signInAsPieter(
	page: Page,
	request: APIRequestContext,
	paperStatus = 200,
): Promise<string[]> {
	const token = await devLogin(
		request,
		`subject-pieter-bos-${Date.now()}`,
		'client',
		'dev-org',
	)
	await seedSiteSession(page, token)
	const reads: string[] = []

	await page.route('**/portal/api/contributions', (route: Route) =>
		route.fulfill({
			json: {
				contributions: [
					{
						app: 'decidiq',
						collections: [ITEMS],
						actions: [],
						pages: [
							{
								id: 'vertrouwelijk',
								label: 'Vertrouwelijke stukken',
								blocks: [
									{
										type: 'collection',
										collection: 'confidentialAgendaItems',
									},
									{
										type: 'detail',
										collection: 'confidentialAgendaItems',
									},
									{
										type: 'documents',
										collection: 'confidentialAgendaItems',
										label: 'Stukken',
									},
								],
							},
						],
					},
				],
			},
		}),
	)
	await page.route(
		/\/portal\/api\/collections\/decidiq\/agendaItem(\/.*)?(\?.*)?$/,
		async (route: Route) => {
			const req = route.request()
			const path = new URL(req.url()).pathname
			if (path.endsWith(`/agendaItem/${ITEM}/documents/${PAPER}`)) {
				reads.push(req.headers().authorization || '')
				if (paperStatus !== 200) {
					return route.fulfill({
						status: paperStatus,
						json: { error: 'not_found' },
					})
				}
				return route.fulfill({
					status: 200,
					contentType: 'application/pdf',
					headers: {
						'Content-Disposition':
							'attachment; filename="Taxatierapport Lindelaan.pdf"',
					},
					body: CONTENT,
				})
			}
			if (path.endsWith(`/agendaItem/${ITEM}/documents`)) {
				return route.fulfill({
					json: {
						label: 'Stukken',
						documents: [
							{ id: PAPER, title: 'Taxatierapport Lindelaan' },
						],
					},
				})
			}
			if (path.endsWith('/agendaItem')) {
				return route.fulfill({
					json: {
						objects: [
							{
								id: ITEM,
								title: 'Grondaankoop Lindelaan',
								meetingDate: '2026-12-17',
							},
						],
					},
				})
			}
			if (path.endsWith(`/agendaItem/${ITEM}`)) {
				return route.fulfill({
					json: {
						id: ITEM,
						title: 'Grondaankoop Lindelaan',
						meetingDate: '2026-12-17',
					},
				})
			}
			return route.fallback()
		},
	)

	await page.goto(
		`${SITE_PATH}?portal=${PORTAL}&route=${encodeURIComponent('/mijn/decidiq/vertrouwelijk')}`,
	)
	await page
		.getByRole('row')
		.filter({ hasText: 'Grondaankoop Lindelaan' })
		.getByTestId('collection-table-select')
		.first()
		.click()
	return reads
}

test.describe('the named reader opens a confidential paper', () => {
	test('Pieter chooses Taxatierapport Lindelaan and receives the file', async ({
		page,
		request,
	}) => {
		// @e2e portal-contribution-contract::the-named-reader-opens-a-confidential-paper
		const reads = await signInAsPieter(page, request)
		const papers = page.getByTestId('mijn-documents-block')
		const paper = papers
			.getByTestId('mijn-file-item')
			.filter({ hasText: 'Taxatierapport Lindelaan' })
		await expect(paper).toHaveCount(1)

		const download = page.waitForEvent('download')
		await paper.getByRole('button').click()
		const file = await download
		expect(file.suggestedFilename()).toContain('Taxatierapport Lindelaan')
		const stream = await file.createReadStream()
		const chunks: Buffer[] = []
		for await (const chunk of stream) {
			chunks.push(chunk as Buffer)
		}
		expect(Buffer.concat(chunks).toString('utf8')).toBe(CONTENT)
		// The paper is read with the session's bearer, so the server can check
		// his trust and that he is named on the item.
		expect(reads).toHaveLength(1)
		expect(reads[0]).toMatch(/^Bearer .+/)
	})

	test('a paper the server refuses is not saved', async ({ page, request }) => {
		const reads = await signInAsPieter(page, request, 404)
		const paper = page
			.getByTestId('mijn-file-item')
			.filter({ hasText: 'Taxatierapport Lindelaan' })
		await expect(paper).toHaveCount(1)
		let downloaded = false
		page.on('download', () => {
			downloaded = true
		})
		await paper.getByRole('button').click()
		await expect.poll(() => reads.length).toBe(1)
		await page.waitForTimeout(500)
		expect(downloaded).toBe(false)
	})
})
