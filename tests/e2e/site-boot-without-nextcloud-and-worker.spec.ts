/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * How the public site boots (site-portal-parity):
 *
 *  - it renders the portal at a public address with none of Nextcloud's
 *    globals and sends no Nextcloud request token;
 *  - a sign-in callback's `#token=` leaves the address bar and the session
 *    read carries it as the bearer;
 *  - a browser that refuses the service worker still gets the site, without
 *    an error on the page;
 *  - the install offer goes away on "Niet nu".
 *
 * Everything is real: the zuiddrecht example site on the instance.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8080 npx playwright test site-boot-without-nextcloud-and-worker
 *
 * @spec openspec/specs/site-portal-parity/spec.md
 */

import { expect, test } from '@playwright/test'
import { SITE_PATH } from './portal-nav.ts'

const PORTAL = 'zuiddrecht'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1000 },
	locale: 'nl-NL',
})

test.describe('with the service worker blocked', () => {
	test.use({ serviceWorkers: 'block' })

	test('the site renders with no Nextcloud global and sends no request token', async ({
		page,
	}) => {
		// @e2e site-portal-parity::the-site-boots-with-no-nextcloud-global
		const tokenHeaders: string[] = []
		page.on('request', (request) => {
			const header = request.headers().requesttoken
			if (header !== undefined) {
				tokenHeaders.push(`${request.method()} ${request.url()}`)
			}
		})

		await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
		await expect(page.getByTestId('site-header')).toBeVisible()
		await expect(page.getByRole('main')).toBeVisible()
		await expect(page.getByRole('heading', { level: 1 }).first()).toBeVisible()

		expect(
			await page.evaluate(() => [
				typeof (window as any).OC,
				typeof (window as any).OCA,
				typeof (window as any).OC?.requestToken,
				document.head.dataset.requesttoken ?? null,
			]),
		).toEqual(['undefined', 'undefined', 'undefined', null])
		// The site keeps polling (notices, session), so it never goes network-idle:
		// give the first reads after the mount time to go out.
		await page.waitForTimeout(3000)
		expect(tokenHeaders, 'no request carries a Nextcloud request token').toEqual(
			[],
		)
	})

	test('a callback fragment leaves the address and the session read sends it', async ({
		page,
	}) => {
		// @e2e site-portal-parity::a-callback-fragment-signs-the-resident-in
		const bearer = 'e2e-fragment-bearer-abc'
		const sessionRead = page.waitForRequest(
			(request) =>
				new URL(request.url()).pathname.endsWith('/session')
				&& request.method() === 'GET'
				&& (request.headers().authorization ?? '') === `Bearer ${bearer}`,
		)

		await page.goto(`${SITE_PATH}?portal=${PORTAL}#token=${bearer}`)
		await sessionRead

		await expect.poll(() => new URL(page.url()).hash).toBe('')
		expect(new URL(page.url()).searchParams.get('portal')).toBe(PORTAL)
		await expect(page.getByTestId('site-header')).toBeVisible()
	})

	test('the install offer goes away on "Niet nu"', async ({ page }) => {
		// @e2e site-portal-parity::not-now
		await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
		await expect(page.getByTestId('site-header')).toBeVisible()
		await expect(page.getByTestId('install-banner')).toHaveCount(0)

		// The browser's own offer, as Chromium fires it.
		await page.evaluate(() => {
			const offer = new Event('beforeinstallprompt', {
				cancelable: true,
			}) as any
			offer.prompt = () => Promise.resolve()
			offer.userChoice = Promise.resolve({
				outcome: 'dismissed',
				platform: 'web',
			})
			window.dispatchEvent(offer)
		})
		const banner = page.getByTestId('install-banner')
		await expect(
			banner.getByRole('dialog', { name: 'App installeren' }),
		).toBeVisible()

		await banner.getByRole('button', { name: 'Niet nu' }).click()
		await expect(page.getByTestId('install-banner')).toHaveCount(0)
		await expect(page.getByTestId('site-header')).toBeVisible()
	})
})

test('a browser that refuses the service worker still gets the site', async ({
	page,
}) => {
	// @e2e site-portal-parity::registration-fails
	await page.addInitScript(() => {
		const refused = ((window as any).__swAttempts = [] as string[])
		const container = navigator.serviceWorker
		if (container) {
			Object.defineProperty(container, 'register', {
				configurable: true,
				value: (url: string) => {
					refused.push(String(url))
					return Promise.reject(
						new DOMException(
							'Service workers are refused here',
							'SecurityError',
						),
					)
				},
			})
		}
	})
	const errors: string[] = []
	page.on('pageerror', (error) => errors.push(error.message))

	await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
	await expect(page.getByTestId('site-header')).toBeVisible()
	await expect(page.getByRole('heading', { level: 1 }).first()).toBeVisible()

	// The site did ask, and was refused.
	await expect
		.poll(() => page.evaluate(() => (window as any).__swAttempts.length))
		.toBeGreaterThan(0)
	await page.waitForTimeout(2000)
	expect(errors, 'the refusal does not surface as an error on the page').toEqual(
		[],
	)

	// The site keeps working: a menu link still navigates.
	const link = page
		.getByRole('banner')
		.getByRole('navigation', { name: 'Hoofdmenu' })
		.getByRole('link', { name: 'Afval', exact: true })
	const route = new URL(
		(await link.getAttribute('href'))!,
		page.url(),
	).searchParams.get('route')
	await link.click()
	await expect
		.poll(() => new URL(page.url()).searchParams.get('route'))
		.toBe(route)
})
