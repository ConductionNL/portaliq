/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Blocks take their data as props and nothing else (portaliq-cms, REQ-PTB-007,
 * "A block mounts without Nextcloud"): the public site mounts the header block
 * at a public address where none of Nextcloud's globals exist (no `OC`, `OCA`
 * or `t`). The header still renders its words, and a click on one of its
 * links is emitted as `navigate`: the site changes route in place, without
 * the browser loading a new document.
 *
 * Everything is real: the zuiddrecht example site on the instance.
 *
 *     PLAYWRIGHT_BASE_URL=http://localhost:8095 npx playwright test site-header-without-nextcloud
 *
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-blocks-must-take-their-data-as-props-and-nothing-else-req-ptb-007
 */

import { expect, test } from '@playwright/test'
import { SITE_PATH } from './portal-nav.ts'

const PORTAL = 'zuiddrecht'

test.use({
	storageState: { cookies: [], origins: [] },
	viewport: { width: 1440, height: 1000 },
	locale: 'nl-NL',
	serviceWorkers: 'block',
})

test('the header renders without Nextcloud globals and a link click navigates in place', async ({
	page,
}) => {
	// @e2e portaliq-cms::a-block-mounts-without-nextcloud
	await page.goto(`${SITE_PATH}?portal=${PORTAL}`)
	await expect(page.getByTestId('site-header')).toBeVisible()

	// A public origin: none of Nextcloud's globals are on the page.
	expect(
		await page.evaluate(() => [
			typeof (window as any).OC,
			typeof (window as any).OCA,
			typeof (window as any).t,
		]),
	).toEqual(['undefined', 'undefined', 'undefined'])

	// The header's words are there all the same.
	const banner = page.getByRole('banner')
	await expect(
		banner.getByRole('combobox', { name: 'Zoeken op de website' }),
	).toBeVisible()
	await expect(banner.getByRole('button', { name: 'Zoeken' })).toBeVisible()
	await expect(banner.getByRole('link', { name: 'Mijn Zuiddrecht' })).toBeVisible()
	const link = banner
		.getByRole('navigation', { name: 'Hoofdmenu' })
		.getByRole('link', { name: 'Afval', exact: true })
	await expect(link).toBeVisible()
	const label = (await link.innerText()).trim()
	expect(label.length).toBeGreaterThan(0)
	const route = new URL(
		(await link.getAttribute('href'))!,
		page.url(),
	).searchParams.get('route')
	expect(route).toBeTruthy()

	// The click is emitted, not followed: the same document changes route.
	await page.evaluate(() => {
		;(window as any).__sameDocument = true
	})
	let loaded = 0
	page.on('load', () => {
		loaded++
	})
	await link.click()
	await expect
		.poll(() => new URL(page.url()).searchParams.get('route'))
		.toBe(route)
	expect(
		await page.evaluate(() => (window as any).__sameDocument === true),
		'no new document was loaded',
	).toBe(true)
	expect(loaded).toBe(0)
})
