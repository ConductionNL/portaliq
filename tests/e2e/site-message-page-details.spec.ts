/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * What a message's own page draws and leaves out (portal-message-detail,
 * REQ-ROM-001, -004, -005, -006): the header with the moment it came in and
 * who sent it, the back link above and below, a cold load of the page's
 * address, the "About this message" rows (all six with the formal fields,
 * three without), no case card without a record link, no attachments for a
 * collection that does not declare `filesDownload`, and no reply or action
 * where the collection declares none.
 *
 * Like site-message-page.spec.ts it seeds its own contribution, case and
 * messages through OpenRegister's object API and deletes them afterwards. It
 * needs dev-login on the target instance (see portal-nav.ts devLogin()).
 *
 * @spec openspec/changes/archive/2026-12-02-a-resident-opens-one-message/specs/portal-message-detail/spec.md
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import {
	accountLink,
	devLogin,
	menuBadgeCount,
	oneOf,
	seedSiteSession,
	siteAddress,
} from './portal-nav.ts'

const OR_OBJECTS_BASE = '/apps/openregister/api/objects'
const ADMIN = Buffer.from(process.env.PORTALIQ_E2E_ADMIN || 'admin:admin').toString(
	'base64',
)
const ADMIN_HEADERS = { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' }
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE_BASE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

const TITLE = 'Het besluit op uw Woo-verzoek is gepubliceerd'
const CASE_TITLE = 'Verlichting fietspad Lindelaan'
const CASE_NUMBER = '2026-0082'
const SENDER = 'Gemeente Zuiddrecht'

/** What this run created, as `schema/id`, to delete afterwards. */
const created: string[] = []

/**
 * Create one object through OpenRegister's own object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
 * @param data The object.
 * @return The id.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<string> {
	const res = await request.post(`${OR_OBJECTS_BASE}/portaliq/${schema}`, {
		headers: ADMIN_HEADERS,
		data,
	})
	expect(
		res.ok(),
		`OpenRegister objects#create must be reachable for ${schema}`,
	).toBeTruthy()
	const body = await res.json()
	const id = (body.id ?? body['@self']?.id) as string
	expect(id).toBeTruthy()
	created.push(`${schema}/${id}`)
	return id
}

interface Options {
	/** Whether the inbox collection declares `filesDownload`. */
	filesDownload?: boolean
	/** Whether the message links to the case it is about. */
	withRecord?: boolean
	/** How many other unread messages the resident has. */
	moreUnread?: number
	/** Extra fields on the message (the formal fields, for one). */
	message?: Record<string, unknown>
}

/**
 * The contribution, the case, one message of the resident, and the resident
 * signed in.
 *
 * @param request The request fixture.
 * @param page The page.
 * @param options What this scene differs in.
 * @return The ids the tests look for.
 */
async function signIn(
	request: APIRequestContext,
	page: Page,
	options: Options = {},
): Promise<{ inbox: string; message: string }> {
	const {
		filesDownload = false,
		message: extra = {},
		moreUnread = 0,
		withRecord = true,
	} = options
	const stamp = Date.now() + Math.floor(Math.random() * 1000)
	const audience = `${AUDIENCE_BASE}-msgdetail-${stamp}`
	const inbox = `berichten-${stamp}`
	const cases = `zaken-${stamp}`
	await seed(request, 'portalPage', {
		label: `Berichten ${stamp}`,
		audience,
		status: 'active',
		collections: [
			{
				id: inbox,
				kind: 'inbox',
				label: 'Berichten',
				register: 'portaliq',
				schema: 'portalMessage',
				scopeField: 'subjectRef',
				...(filesDownload ? { filesDownload: true } : {}),
			},
			{
				id: cases,
				kind: 'cases',
				label: 'Zaken',
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
			},
		],
		pages: [
			{
				id: cases,
				label: `Zaken ${stamp}`,
				blocks: [
					{ type: 'collection', collection: cases },
					{ type: 'detail', collection: cases },
				],
			},
		],
	})
	const subjectRef = `subject-msgdetail-${stamp}`
	const mine = { subjectRef, organisation: ORGANISATION }
	const caseId = await seed(request, 'portalCase', {
		...mine,
		reference: CASE_TITLE,
		status: 'Besluit genomen',
	})
	const message = await seed(request, 'portalMessage', {
		...mine,
		subject: TITLE,
		body: 'Het besluit op uw Woo-verzoek staat online.',
		senderRole: SENDER,
		read: false,
		receivedAt: '2026-10-07T09:12:00',
		...(withRecord
			? {
					about: CASE_NUMBER,
					recordLink: {
						app: 'portaliq',
						collection: cases,
						id: caseId,
						label: CASE_TITLE,
					},
				}
			: {}),
		...extra,
	})
	for (let i = 0; i < moreUnread; i++) {
		await seed(request, 'portalMessage', {
			...mine,
			subject: `Een ander ongelezen bericht ${i + 1}`,
			read: false,
			receivedAt: `2026-10-0${i + 1}T08:00:00`,
		})
	}
	const token = await devLogin(request, subjectRef, audience, ORGANISATION)
	await seedSiteSession(page, token)
	return { inbox, message }
}

test.describe('portal-message-detail: what the page draws', () => {
	test.afterAll(async ({ request }) => {
		for (const ref of created.splice(0).reverse()) {
			await request.delete(`${OR_OBJECTS_BASE}/portaliq/${ref}`, {
				headers: ADMIN_HEADERS,
			})
		}
	})

	test('the header names when it came in and who sent it, and the back link leads to the inbox', async ({
		page,
		request,
	}) => {
		const { message } = await signIn(request, page)

		await page.goto(siteAddress('/mijn/inbox'))
		await page.waitForLoadState('domcontentloaded')
		await page
			.locator(`a[data-testid="inbox-row-title"][href*="${message}"]`)
			.first()
			.click()

		// @e2e portal-message-detail::sanne-opens-the-woo-decision
		await expect(page.getByTestId('message-title')).toHaveText(TITLE)
		const header = page.locator('.pq-message-page__header')
		await expect(header).toContainText(
			/(Ontvangen op 7 oktober 2026 om|Received on October 7, 2026 at|Received on 7 October 2026 at) \d{2}[.:]\d{2}/,
		)
		await expect(header).toContainText(
			new RegExp(
				`(Van ${SENDER}, over zaak|From ${SENDER}, about case) ${CASE_NUMBER}`,
			),
		)

		// "Back to messages" stands above and below the message.
		const back = page.getByRole('link', {
			name: oneOf('Terug naar berichten', 'Back to messages'),
		})
		await expect(back).toHaveCount(2)
		await back.last().click()
		await expect(page.getByTestId('message-page')).toHaveCount(0)
		expect(decodeURIComponent(page.url())).toContain('/mijn/inbox')
		expect(decodeURIComponent(page.url())).not.toContain(message)
		await expect(
			page
				.locator(`a[data-testid="inbox-row-title"][href*="${message}"]`)
				.first(),
		).toContainText(TITLE)
	})

	test('a cold load of the address opens the same message page', async ({
		page,
		request,
	}) => {
		const { inbox, message } = await signIn(request, page)

		// @e2e portal-message-detail::a-cold-load-opens-the-same-page
		await page.goto(siteAddress(`/mijn/inbox/${inbox}/${message}`))
		await page.waitForLoadState('domcontentloaded')

		await expect(page.getByTestId('message-page')).toBeVisible()
		await expect(page.getByTestId('message-title')).toHaveText(TITLE)
		await expect(page.getByTestId('message-case-card')).toContainText(CASE_TITLE)
	})

	test('a decision lists all six rows of "About this message" with its formal fields', async ({
		page,
		request,
	}) => {
		const { inbox, message } = await signIn(request, page, {
			message: {
				nature: 'Besluit op uw Woo-verzoek',
				rechtsgevolg:
					'Dit is een besluit van de gemeente. Het geldt vanaf de dag van publicatie.',
				// The schema types `term` as a date-time, so the deadline is a moment.
				term: '2026-11-18T23:59:00',
			},
		})
		await page.goto(siteAddress(`/mijn/inbox/${inbox}/${message}`))
		await page.waitForLoadState('domcontentloaded')

		// @e2e portal-message-detail::a-decision-with-its-formal-fields
		const about = page.getByTestId('message-about')
		await expect(about.locator('dt')).toHaveText([
			oneOf('Van', 'From'),
			oneOf('Over zaak', 'About case'),
			oneOf('Ontvangen', 'Received'),
			oneOf('Aard', 'Nature'),
			oneOf('Rechtsgevolg', 'Legal effect'),
			oneOf('Termijn', 'Deadline'),
		])
		await expect(about).toContainText(SENDER)
		await expect(about).toContainText(CASE_NUMBER)
		await expect(about).toContainText('Besluit op uw Woo-verzoek')
		await expect(about).toContainText(
			'Dit is een besluit van de gemeente. Het geldt vanaf de dag van publicatie.',
		)
		await expect(about).toContainText(/18[/.-]11[/.-]2026/)
	})

	test('a message without formal fields lists Van, Over zaak and Ontvangen only', async ({
		page,
		request,
	}) => {
		const { inbox, message } = await signIn(request, page)
		await page.goto(siteAddress(`/mijn/inbox/${inbox}/${message}`))
		await page.waitForLoadState('domcontentloaded')

		// @e2e portal-message-detail::a-message-without-formal-fields
		await expect(page.getByTestId('message-title')).toHaveText(TITLE)
		await expect(page.getByTestId('message-about').locator('dt')).toHaveText([
			oneOf('Van', 'From'),
			oneOf('Over zaak', 'About case'),
			oneOf('Ontvangen', 'Received'),
		])
	})

	test('a message about no record shows no case card and no "Go to your case"', async ({
		page,
		request,
	}) => {
		const { inbox, message } = await signIn(request, page, { withRecord: false })
		await page.goto(siteAddress(`/mijn/inbox/${inbox}/${message}`))
		await page.waitForLoadState('domcontentloaded')

		// @e2e portal-message-detail::a-message-about-no-record
		await expect(page.getByTestId('message-title')).toHaveText(TITLE)
		await expect(page.getByTestId('message-case-card')).toHaveCount(0)
		await expect(page.getByTestId('message-to-case')).toHaveCount(0)
	})

	test('a collection that does not declare downloads shows no attachments', async ({
		page,
		request,
	}) => {
		const { inbox, message } = await signIn(request, page, {
			filesDownload: false,
		})
		await page.goto(siteAddress(`/mijn/inbox/${inbox}/${message}`))
		await page.waitForLoadState('domcontentloaded')

		// @e2e portal-message-detail::a-collection-without-downloads
		await expect(page.getByTestId('message-title')).toHaveText(TITLE)
		await expect(page.getByTestId('message-files')).toHaveCount(0)
		await expect(
			page.getByRole('heading', { name: oneOf('Bijlagen', 'Attachments') }),
		).toHaveCount(0)
	})

	test('a decision from a collection with no reply and no action shows neither', async ({
		page,
		request,
	}) => {
		const { inbox, message } = await signIn(request, page)
		await page.goto(siteAddress(`/mijn/inbox/${inbox}/${message}`))
		await page.waitForLoadState('domcontentloaded')

		// @e2e portal-message-detail::a-decision-without-a-reply
		await expect(page.getByTestId('message-title')).toHaveText(TITLE)
		// The case card is there, so a missing reply is not a missing page.
		await expect(page.getByTestId('message-case-card')).toBeVisible()
		await expect(page.getByTestId('message-reply-jump')).toHaveCount(0)
		await expect(page.getByTestId('message-action')).toHaveCount(0)
		await expect(page.locator('#pq-message-reply')).toHaveCount(0)
		await expect(page.locator('form')).toHaveCount(0)
	})

	test('opening one of three unread messages marks it read and drops the menu count to two', async ({
		page,
		request,
	}) => {
		const { inbox, message } = await signIn(request, page, { moreUnread: 2 })

		await page.goto(siteAddress('/mijn'))
		await page.waitForLoadState('domcontentloaded')
		await expect(menuBadgeCount(accountLink(page, 'inbox'))).toHaveText('3')

		await page.goto(siteAddress(`/mijn/inbox/${inbox}/${message}`))
		await page.waitForLoadState('domcontentloaded')

		// @e2e portal-message-detail::the-first-open
		await expect(page.getByTestId('message-read-badge')).toContainText(
			oneOf('Gelezen', 'Read'),
		)
		await expect(menuBadgeCount(accountLink(page, 'inbox'))).toHaveText('2')
	})
})
