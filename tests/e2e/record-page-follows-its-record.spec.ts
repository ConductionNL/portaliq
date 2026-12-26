/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * An open record page follows its record when the portal asks for it
 * (site-portal-parity, `caseRefreshSeconds`):
 *
 *  - with the setting, a status the handler sets shows on the open record
 *    page without a reload;
 *  - without it, the record collection is read once;
 *  - a re-read that fails keeps the record on screen as it was.
 *
 * What is real: the open-tilburg portal (its `caseRefreshSeconds` set and
 * reset through OpenRegister), a portalPage stored in OpenRegister whose page
 * opens one record of the resident's cases, the case itself, the dev sign-in
 * and portaliq's collection endpoint. Only the failing re-read is routed.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test record-page-follows-its-record
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-an-open-record-page-follows-its-record-when-the-portal-asks-for-it
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PORTAL, siteAddress } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1280, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

test.describe.configure({ mode: 'serial' })

const OR_OBJECTS = '/apps/openregister/api/objects/portaliq'
const ADMIN = {
	Authorization: `Basic ${Buffer.from('admin:admin').toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

const STAMP = Date.now()
const SUBJECT = `subject-follow-${STAMP}`
const PAGE_LABEL = `Uw aanvraag ${STAMP}`
const COLLECTION = `volgzaken-${STAMP}`
const READS = `/portal/api/collections/portaliq/portalCase`

/** What this spec wrote, as `<schema>/<id>`, removed again afterwards. */
const created: string[] = []
let caseId = ''
let portalId = ''

/**
 * Create one object through OpenRegister's object API, as the admin.
 *
 * @param request The request fixture.
 * @param schema The portaliq schema.
 * @param data The object.
 * @return The new object's id.
 */
async function seed(
	request: APIRequestContext,
	schema: string,
	data: Record<string, unknown>,
): Promise<string> {
	const res = await request.post(`${OR_OBJECTS}/${schema}`, {
		headers: ADMIN,
		data,
	})
	expect(
		res.ok(),
		`OpenRegister must store the ${schema}: ${await res.text()}`,
	).toBeTruthy()
	const body = await res.json()
	const id = (body.id ?? body['@self']?.id) as string
	created.push(`${schema}/${id}`)
	return id
}

/**
 * Set the portal's `caseRefreshSeconds`.
 *
 * @param request The request fixture.
 * @param seconds The seconds, 0 for none.
 */
async function refreshEvery(
	request: APIRequestContext,
	seconds: number,
): Promise<void> {
	const res = await request.patch(`${OR_OBJECTS}/portal/${portalId}`, {
		headers: ADMIN,
		data: { caseRefreshSeconds: seconds },
	})
	expect(
		res.ok(),
		`the portal takes caseRefreshSeconds: ${await res.text()}`,
	).toBeTruthy()
}

/**
 * Set the case's status, as the handler would.
 *
 * @param request The request fixture.
 * @param status The status words.
 */
async function moveCase(request: APIRequestContext, status: string): Promise<void> {
	const res = await request.patch(`${OR_OBJECTS}/portalCase/${caseId}`, {
		headers: ADMIN,
		data: { status },
	})
	expect(res.ok(), `the case takes the status: ${await res.text()}`).toBeTruthy()
}

/**
 * Sign the resident in and open the record page from the resident menu.
 *
 * @param page The page.
 * @param request The request fixture.
 * @return The number of record-collection reads so far, as a live counter.
 */
async function openRecordPage(
	page: Page,
	request: APIRequestContext,
): Promise<{ count: () => number }> {
	let reads = 0
	page.on('request', (r) => {
		if (r.method() === 'GET' && new URL(r.url()).pathname.endsWith(READS)) {
			reads++
		}
	})
	const token = await devLogin(request, SUBJECT, AUDIENCE, ORGANISATION)
	await seedSiteSession(page, token)
	await page.goto(siteAddress())
	const link = page
		.getByTestId('site-resident-menu-link')
		.filter({ hasText: PAGE_LABEL })
		.first()
	await expect(link).toBeVisible({ timeout: 30_000 })
	await link.click()
	await expect(page.locator('main')).toContainText(`Z-${STAMP}`, {
		timeout: 30_000,
	})
	return { count: () => reads }
}

test.beforeAll(async ({ request }) => {
	const portals = await request.get(
		`${OR_OBJECTS}/portal?slug=${SITE_PORTAL}&_limit=1`,
		{ headers: ADMIN },
	)
	const list = await portals.json()
	const portal = (list.results ?? list)[0]
	portalId = (portal.id ?? portal['@self']?.id) as string
	expect(portalId, `the ${SITE_PORTAL} portal exists`).toBeTruthy()

	await seed(request, 'portalPage', {
		label: `Volgen ${STAMP}`,
		audience: AUDIENCE,
		status: 'active',
		collections: [
			{
				id: COLLECTION,
				kind: 'cases',
				label: 'Zaken',
				register: 'portaliq',
				schema: 'portalCase',
				scopeField: 'subjectRef',
				fields: ['reference', 'status'],
				detail: { fields: ['reference', 'status'] },
				fieldConfigs: {
					reference: { label: 'Zaaknummer' },
					status: { label: 'Status' },
				},
			},
		],
		pages: [
			{
				id: `volgen-${STAMP}`,
				label: PAGE_LABEL,
				records: { collection: COLLECTION },
				blocks: [{ type: 'detail', collection: COLLECTION }],
			},
		],
	})
	caseId = await seed(request, 'portalCase', {
		subjectRef: SUBJECT,
		organisation: ORGANISATION,
		reference: `Z-${STAMP}`,
		status: 'Ontvangen',
	})
})

test.afterAll(async ({ request }) => {
	if (portalId) {
		await refreshEvery(request, 0)
	}
	for (const ref of created.splice(0).reverse()) {
		await request.delete(`${OR_OBJECTS}/${ref}`, { headers: ADMIN })
	}
})

test('without the setting the record page reads its record once', async ({
	page,
	request,
}) => {
	// @e2e site-portal-parity::a-portal-without-the-setting-reads-a-record-page-once
	await refreshEvery(request, 0)
	await page.clock.install()
	const reads = await openRecordPage(page, request)
	await expect(page.locator('main')).toContainText('Ontvangen')
	const first = reads.count()
	expect(first).toBeGreaterThan(0)

	await page.clock.runFor(60_000)
	await page.waitForTimeout(1500)
	expect(reads.count(), 'no read after the first').toBe(first)
})

test("with the setting the open record page shows the handler's new status without a reload", async ({
	page,
	request,
}) => {
	// @e2e site-portal-parity::the-handler-moves-the-case-under-an-open-record-page
	await refreshEvery(request, 15)
	await moveCase(request, 'Ontvangen')
	let loads = 0
	page.on('load', () => {
		loads++
	})
	await openRecordPage(page, request)
	const main = page.locator('main')
	await expect(main).toContainText('Ontvangen')
	const loadsBefore = loads

	await moveCase(request, 'In behandeling')
	await expect(main).toContainText('In behandeling', { timeout: 15_000 + 5_000 })
	await expect(main).not.toContainText('Ontvangen')
	expect(loads, 'the page was not reloaded').toBe(loadsBefore)
})

test('a re-read that fails keeps the record as it was', async ({
	page,
	request,
}) => {
	// @e2e site-portal-parity::a-read-fails
	await refreshEvery(request, 5)
	await moveCase(request, 'In behandeling')
	const reads = await openRecordPage(page, request)
	const main = page.locator('main')
	await expect(main).toContainText('In behandeling')

	const before = reads.count()
	await page.route(`**${READS}?*`, (route) =>
		route.fulfill({ status: 500, json: { error: 'unavailable' } }),
	)
	await moveCase(request, 'Besluit genomen')
	await expect
		.poll(() => reads.count(), { timeout: 20_000 })
		.toBeGreaterThan(before + 1)

	await expect(main).toContainText(`Z-${STAMP}`)
	await expect(main).toContainText('In behandeling')
	await expect(main).not.toContainText('Besluit genomen')
	await expect(page.getByTestId('contribution-page-record-not-found')).toHaveCount(
		0,
	)
})
