/*
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * A sign-in card may list the portal's own ways in (portaliq-cms, board
 * zuidwaard/PtStart): on the Mijn Zuidwaard start page the `nlSignIn` card
 * names `listWays: ["email-link", "example-resident"]`. A visitor without a
 * session reads the e-mail link's form, an "of" line and the one-click demo
 * card "Inloggen als Wilma Brands" with its DEMO mark, in that order, and no
 * "Inloggen met je account". Signed in, the same card shows its one button to
 * the resident's own area.
 *
 * EVERYTHING HERE IS REAL: the mijn-zuidwaard example site (ci-seed.sh
 * installs it), the zuidwaard example set's residents (installed with
 * `occ openregister:example-set:install zuidwaard`, which needs pipelinq and
 * shillinq on the instance), the e-mail link switch (set here through the
 * admin settings API and put back afterwards) and the site's own drawing. Nothing is routed. The signed-in case holds a
 * dev-login session (portal-nav.ts), as the other site specs do.
 *
 * The demo cards need the instance switch `example_resident_demo_login` =
 * `yes` and the installed set; an instance without them skips with that
 * reason rather than reading a card that cannot list a demo.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test sign-in-card-lists-the-ways-in
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-a-sign-in-card-may-list-the-portals-own-ways-in
 */

import type { APIRequestContext, Locator, Page } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { devLogin, seedSiteSession, SITE_PATH } from './portal-nav.ts'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1200 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

const PORTAL = 'mijn-zuidwaard'
const ADMIN = {
	Authorization: `Basic ${Buffer.from('admin:admin').toString('base64')}`,
	'OCS-APIRequest': 'true',
}
const SETTINGS = '/index.php/apps/portaliq/api/settings'

/** The e-mail link switch as it was before this file, put back afterwards. */
let emailLinkWas: boolean | null = null

/**
 * The runtime config the site shell hands the page, read from its HTML.
 *
 * @param request The request fixture.
 * @return Whether the start page offers Wilma's demo card.
 */
async function offersWilma(request: APIRequestContext): Promise<boolean> {
	const res = await request.get(`${SITE_PATH}?portal=${PORTAL}`)
	return res.ok() && (await res.text()).includes('Wilma Brands')
}

/**
 * The start page's sign-in card.
 *
 * @param page The page.
 * @return The card.
 */
async function openStartCard(page: Page): Promise<Locator> {
	await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
	const card = page
		.getByTestId('nl-sign-in')
		.filter({
			has: page.getByRole('heading', { name: 'Inloggen', exact: true }),
		})
	await expect(card).toBeVisible({ timeout: 30_000 })
	return card
}

test.describe("the sign-in card lists the portal's ways in", () => {
	test.beforeAll(async ({ request }) => {
		const site = await request.get(
			`/apps/portaliq/api/content/site?portal=${PORTAL}`,
		)
		test.skip(
			!site.ok() || (await site.json()).slug !== PORTAL,
			`example site ${PORTAL} is not installed (tests/e2e/ci-seed.sh installs it)`,
		)
		const read = await request.get(SETTINGS, { headers: ADMIN })
		expect(read.ok(), 'the admin settings must answer').toBeTruthy()
		emailLinkWas = (await read.json()).email_link_signin_enabled === true
		const write = await request.put(SETTINGS, {
			headers: ADMIN,
			data: { email_link_signin_enabled: true },
		})
		expect(write.ok(), 'the e-mail link switch must turn on').toBeTruthy()
		expect((await write.json()).config.email_link_signin_enabled).toBe(true)
		test.skip(
			!(await offersWilma(request)),
			'no example resident offered: install the zuidwaard example set (pipelinq + shillinq) and set portaliq example_resident_demo_login=yes',
		)
	})

	test.afterAll(async ({ request }) => {
		if (emailLinkWas === null) {
			return
		}
		await request.put(SETTINGS, {
			headers: ADMIN,
			data: { email_link_signin_enabled: emailLinkWas },
		})
	})

	test('without a session: the e-mail form, "of", then the demo card', async ({
		page,
	}) => {
		// @e2e portaliq-cms::the-e-mail-link-and-the-demo-client
		const card = await openStartCard(page)
		const ways = card.getByTestId('nl-sign-in-ways')
		await expect(ways).toBeVisible()

		const form = ways.getByTestId('site-email-link-form')
		await expect(form).toBeVisible()
		await expect(form.getByLabel('E-mailadres')).toBeVisible()
		await expect(form.getByTestId('site-email-link-send')).toHaveText(
			'Stuur mij een inloglink',
		)

		const or = ways.getByTestId('nl-sign-in-or').first()
		await expect(or).toHaveText('of')

		const wilma = ways.getByTestId('nl-sign-in-example-resident:wilma')
		await expect(wilma).toContainText('Inloggen als Wilma Brands')
		await expect(wilma.locator('.nl-signin-card__mark')).toHaveText('DEMO')

		// In the order the placement lists them: form, "of", demo card.
		const y = async (l: Locator) => (await l.boundingBox())?.y ?? -1
		expect(await y(form)).toBeLessThan(await y(or))
		expect(await y(or)).toBeLessThan(await y(wilma))

		await expect(card).not.toContainText('Inloggen met je account')
		await expect(card.locator('.nl-signin-card__button')).toHaveCount(0)
	})

	test('signed in: the card shows one button to her own area', async ({
		page,
		request,
	}) => {
		// @e2e portaliq-cms::signed-in
		// A session as the site keeps it. Not the demo card: on an instance
		// where another portal owns the host name (ci-seed gives open-tilburg
		// `localhost`), a session minted for mijn-zuidwaard is refused there.
		const token = await devLogin(
			request,
			`subject-zuidwaard-card-${Date.now()}`,
			'customer',
			'dev-org',
		)
		await seedSiteSession(page, token)

		const again = await openStartCard(page)
		await expect(again.getByTestId('nl-sign-in-ways')).toHaveCount(0)
		await expect(again.getByTestId('site-email-link-form')).toHaveCount(0)
		const buttons = again.locator('.nl-signin-card__button')
		await expect(buttons).toHaveCount(1)
		const href = (await buttons.getAttribute('href')) ?? ''
		expect(
			new URL(href, 'http://x').searchParams.get('route'),
			'the one button opens her own area',
		).toBe('/mijn')
	})
})
