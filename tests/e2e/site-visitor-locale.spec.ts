/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * supplier-portal, "the site speaks the visitor's language": the public site
 * renders its own words (skip link, sign-in breadcrumb, loading state, footer
 * accessibility link) in the language the visitor's browser asks for, among
 * the languages the portal declares.
 *
 * WHAT IS REAL: the seeded portal `open-tilburg` served by the real router; the
 * browser context carries the locale, so the `Accept-Language` header and
 * `navigator.language` are the browser's own. Nothing is stubbed.
 *
 * NOT COVERED HERE: "An unknown locale falls back to English, not to a blank
 * string". The site resolves an unsupported locale to the portal's first
 * declared language (PortalLocales::forChoice), not to English; the English
 * fallback is the translator's bundle lookup, which a browser cannot reach.
 * That scenario stays uncovered rather than being faked.
 *
 * @spec openspec/specs/supplier-portal/spec.md
 */

import { expect, test } from '@playwright/test'
import { siteAddress } from './portal-nav.ts'

test.use({ storageState: { cookies: [], origins: [] } })

test.describe('site-visitor-locale', () => {
	// Scenario: A Dutch-speaking visitor sees Dutch
	// @e2e supplier-portal::a-dutch-speaking-visitor-sees-dutch
	test.describe('a Dutch-speaking visitor', () => {
		test.use({ locale: 'nl-NL' })

		test('sees the site words in Dutch, none of them empty', async ({
			page,
		}) => {
			await page.goto(siteAddress())
			const body = page.locator('body')
			await expect(body).toContainText('Direct naar de inhoud')
			await expect(body).toContainText('Inloggen')
			await expect(body).toContainText('Toegankelijkheid')
			await expect(body).not.toContainText('Skip to the content')
			await expect(body).not.toContainText('Accessibility')
			await expect(
				page.getByRole('link', { name: 'Direct naar de inhoud' }),
			).toBeAttached()
		})
	})

	// Scenario: An English-speaking visitor sees English
	// @e2e supplier-portal::an-english-speaking-visitor-sees-english
	test.describe('an English-speaking visitor', () => {
		test.use({ locale: 'en-GB' })

		test('sees the same words in English, none of them empty', async ({
			page,
		}) => {
			await page.goto(siteAddress())
			const body = page.locator('body')
			await expect(body).toContainText('Skip to the content')
			await expect(body).toContainText('Log in')
			await expect(body).toContainText('Accessibility')
			await expect(body).not.toContainText('Direct naar de inhoud')
			await expect(body).not.toContainText('Toegankelijkheid')
			await expect(
				page.getByRole('link', { name: 'Skip to the content' }),
			).toBeAttached()
		})
	})
})
