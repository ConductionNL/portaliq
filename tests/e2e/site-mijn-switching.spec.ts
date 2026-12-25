/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-mijn-switching: a guardian switches child on a `records` page, and
 * Linda's acting-for bar on a phone width (site-mijn-omgeving REQ-SMO-008,
 * board huisstijl/NamensBalk). Seeds its own contribution, records and mandate, and
 * deletes them afterwards, so it runs on CI and on a demo instance alike.
 * The children are portalCase rows standing in for a learner collection.
 *
 * Environment (all optional): PORTALIQ_E2E_PORTAL, PORTALIQ_E2E_ORG,
 * PORTALIQ_E2E_AUDIENCE, PORTALIQ_E2E_ADMIN, as in
 * site-mijn-omgeving-live.spec.ts.
 */

import type { APIRequestContext, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { pageFixture } from './mijn-fixtures.ts'
import { devLogin, PORTAL_API, seedSiteSession, siteAddress } from './portal-nav.ts'

const OR_OBJECTS_BASE = '/apps/openregister/api/objects'
const ADMIN = Buffer.from(process.env.PORTALIQ_E2E_ADMIN || 'admin:admin').toString(
	'base64',
)
const ORGANISATION = process.env.PORTALIQ_E2E_ORG || 'dev-org'
const AUDIENCE_BASE = process.env.PORTALIQ_E2E_AUDIENCE || 'client'

/**
 * This run's own audience: the built-in provider serves one portalPage row
 * per audience and picks the lowest row id when there are several, so a
 * leftover row or a sibling spec would otherwise replace this run's pages
 * (lib/Portal/PortalContributionProvider.php).
 *
 * @param stamp this run's stamp
 * @return the audience to seed and sign in with
 */
function audienceFor(stamp: number): string {
	return `${AUDIENCE_BASE}-switch-${stamp}`
}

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
		headers: { Authorization: `Basic ${ADMIN}`, 'OCS-APIRequest': 'true' },
		data,
	})
	expect(
		res.ok(),
		`OpenRegister objects#create must be reachable for ${schema}`,
	).toBeTruthy()
	const body = await res.json()
	const id = (body.id ?? body['@self']?.id) as string
	created.push(`${schema}/${id}`)
	return id
}

/**
 * A contribution with a cases collection and a `records` page over it, two
 * "children" and the resident signed in.
 *
 * @param request The request fixture.
 * @param page The page.
 * @return What the tests look for.
 */
async function signIn(
	request: APIRequestContext,
	page: Page,
): Promise<{
	stamp: number
	token: string
	subjectRef: string
	pageId: string
	sami: string
}> {
	const stamp = Date.now()
	const pageId = `kinderen-${stamp}`
	const audience = audienceFor(stamp)
	await seed(request, 'portalPage', pageFixture('switching', stamp, audience))
	const subjectRef = `subject-switch-${stamp}`
	const mine = { subjectRef, organisation: ORGANISATION }
	await seed(request, 'portalCase', { ...mine, reference: 'Vera' })
	const sami = await seed(request, 'portalCase', { ...mine, reference: 'Sami' })
	const token = await devLogin(request, subjectRef, audience, ORGANISATION)
	await seedSiteSession(page, token)
	return { stamp, token, subjectRef, pageId, sami }
}

/**
 * The route of a seeded page, read from what the auth edge serves.
 *
 * @param request The request fixture.
 * @param token The resident's bearer.
 * @param pageId The page id.
 * @return The route.
 */
async function routeOf(
	request: APIRequestContext,
	token: string,
	pageId: string,
): Promise<string> {
	const answer = await request.get(`${PORTAL_API}/contributions`, {
		headers: { Authorization: `Bearer ${token}` },
	})
	const contributions = (await answer.json()).contributions as Array<{
		app: string
		pages?: Array<{ id: string }>
	}>
	const owner = contributions.find((c) =>
		(c.pages || []).some((p) => p.id === pageId),
	)
	expect(owner, 'the seeded contribution is served').toBeTruthy()
	return `/mijn/${owner!.app}/${pageId}`
}

test.describe('site-mijn-switching', () => {
	test.afterAll(async ({ request }) => {
		for (const entry of created.splice(0)) {
			await request.delete(`${OR_OBJECTS_BASE}/portaliq/${entry}`, {
				headers: {
					Authorization: `Basic ${ADMIN}`,
					'OCS-APIRequest': 'true',
				},
			})
		}
	})

	// @e2e site-mijn-omgeving::a-guardian-switches-child-maindchtml
	test('the guardian switches child: the route names the child and the page shows it', async ({
		page,
		request,
	}) => {
		const { token, pageId, sami } = await signIn(request, page)
		const route = await routeOf(request, token, pageId)
		await page.goto(siteAddress(route))
		const switcher = page.getByTestId('mijn-record-switcher')
		await expect(switcher.getByRole('radio')).toHaveCount(2)
		await expect(switcher.getByRole('radio', { name: /Vera/ })).toBeChecked()

		await switcher.getByText('Sami', { exact: true }).click()
		await expect(switcher.getByRole('radio', { name: /Sami/ })).toBeChecked()
		await expect(page.getByTestId('record-head')).toContainText('Sami')
		await expect(page.getByTestId('record-head').locator('h2')).toBeFocused()
		await expect(page).toHaveURL(
			new RegExp(`route=${encodeURIComponent(`${route}/${sami}`)}`),
		)
	})

	// @e2e portal-contribution-contract::vera-groep-6
	// @e2e portal-contribution-contract::access-without-an-end-date
	test('a family page: the switcher subtitle from the group, a text from the record, tiles for the open child', async ({
		page,
		request,
	}) => {
		const stamp = Date.now()
		const audience = audienceFor(stamp)
		await seed(request, 'portalPage', pageFixture('wave-6', stamp, audience))
		const subjectRef = `subject-wave6-${stamp}`
		const mine = { subjectRef, organisation: ORGANISATION }
		const vera = await seed(request, 'portalCase', {
			...mine,
			reference: 'Vera',
		})
		await seed(request, 'portalMessage', {
			...mine,
			subject: 'Groep 6',
			referenceId: vera,
			read: true,
		})
		const token = await devLogin(request, subjectRef, audience, ORGANISATION)
		await seedSiteSession(page, token)

		const route = await routeOf(request, token, `gezin-${stamp}`)
		await page.goto(siteAddress(route))
		const switcher = page.getByTestId('mijn-record-switcher')
		await expect(switcher).toContainText('Vera')
		await expect(switcher).toContainText('Groep 6')

		const text = page.getByTestId('contribution-page-template')
		await expect(text).toContainText('Dit is het overzicht van Vera.')
		await expect(text).toContainText('Er is geen einddatum.')

		const tiles = page.getByTestId('mijn-quick-tile')
		await expect(tiles).toHaveCount(2)
		await expect(tiles.first()).toHaveText(/Vera bekijken/)

		// The address the tile offers, before the click, so a tile that is
		// right but does not navigate reads differently from one that points
		// at the wrong page.
		const target = `/mijn/portaliq/kind-detail-${stamp}/${vera}`
		await expect(
			tiles.first(),
			'the tile must offer the record page of the open child',
		).toHaveAttribute('href', new RegExp(encodeURIComponent(target)))

		await tiles.first().click()
		await expect(
			page,
			`clicking the tile must open ${target}; staying on the family page`
				+ ' means the navigation was undone, which a kept open-record'
				+ ' target does (ContributionPage.openTile)',
		).toHaveURL(new RegExp(encodeURIComponent(target)))
		await expect(page.getByTestId('contribution-page')).toHaveAttribute(
			'data-page',
			`kind-detail-${stamp}`,
		)
	})

	// @e2e site-mijn-omgeving::linda-acts-for-her-father-huisstijlnamensbalk
	test('Linda acts for her father: one bar with "Wissel naar" on Mijn zaken and Mijn overzicht, on a phone', async ({
		page,
		request,
	}) => {
		await page.setViewportSize({ width: 375, height: 812 })
		const { subjectRef } = await signIn(request, page)
		await seed(request, 'portalMandate', {
			subjectRef,
			organisation: ORGANISATION,
			onBehalfOf: `subject:vader-${Date.now()}`,
			label: 'uw vader, H. Bakker',
			status: 'active',
		})
		await page.goto(siteAddress('/mijn/cases'))
		await expect(page.getByTestId('my-cases')).toBeVisible()
		const bar = page.getByTestId('mijn-acting-for-bar')
		await expect(bar).toContainText(
			/U ziet nu de zaken van iedereen voor wie u zaken regelt\.|You now see the cases of everyone you act for\./,
		)
		await bar
			.getByTestId('mijn-acting-for-bar-select')
			.selectOption({ label: 'uw vader, H. Bakker' })
		await expect(bar).toContainText(
			/U regelt nu zaken voor uw vader, H\. Bakker\.|You are now acting for uw vader, H\. Bakker\./,
		)
		await expect(
			page.getByRole('region', {
				name: /Namens wie u werkt|On whose behalf you act/,
			}),
		).toBeVisible()
		const box = await bar.boundingBox()
		expect(box && box.width <= 375, 'the bar fits the phone width').toBeTruthy()

		await page.goto(siteAddress('/mijn'))
		await expect(bar).toContainText(/uw vader, H\. Bakker/)
		await bar
			.getByTestId('mijn-acting-for-bar-select')
			.selectOption({ index: 0 })
		await expect(bar).toContainText(
			/U regelt nu uw eigen zaken\.|You are now handling your own affairs\./,
		)
		await page.goto(siteAddress('/mijn/inbox'))
		await expect(page.getByTestId('mijn-acting-for-bar')).toHaveCount(0)
	})
})
