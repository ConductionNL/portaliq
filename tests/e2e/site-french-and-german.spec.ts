/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V.
 * SPDX-License-Identifier: EUPL-1.2
 *
 * site-french-and-german T05: the start page of Mijn Lindenmark in nl, en,
 * fr and de, at 1440 and 390. The page's language is the one asked for, the
 * header switch reads NL EN FR DE as board frankendesk/PtHeader draws it (on
 * a phone the header carries no switch, board zuiddrecht/MobileHome, and the
 * footer lists the languages by name), a French or German page carries no
 * Dutch, and nothing throws.
 *
 * Needs the example site: `occ portaliq:example-site:install mijn-lindenmark`
 * (remove it first on an instance that has an older copy). Without it the
 * spec skips. Nothing is stubbed.
 *
 * @spec openspec/changes/archive/2026-12-05-site-french-and-german/tasks.md#t05
 */

import { expect, test } from '@playwright/test'
import { resolveBaseURL } from './base-url.ts'

const SITE = `${resolveBaseURL()}/index.php/apps/portaliq/site?portal=mijn-lindenmark`

/** Words that only a Dutch line carries; none may show on a fr or de page. */
const DUTCH =
	/\b(het|een|uw|voor|naar|niet|wordt|zijn|ook|inhoud|Zoeken|Inloggen|aanvragen|doorgeven|Veel gezocht|werkdagen?)\b/i

/** What the start page asks, per language. */
const QUESTIONS = {
	nl: 'Wat heeft u nodig?',
	en: 'What do you need?',
	fr: 'De quoi avez-vous besoin ?',
	de: 'Was brauchen Sie?',
}

for (const width of [1440, 390]) {
	for (const [lang, question] of Object.entries(QUESTIONS)) {
		test(`Mijn Lindenmark reads ${lang} at ${width}`, async ({ page }) => {
			const errors: string[] = []
			page.on('pageerror', (error) => errors.push(error.message))
			await page.setViewportSize({ width, height: 900 })

			const response = await page.goto(`${SITE}&lang=${lang}`)
			test.skip(response?.status() !== 200, 'mijn-lindenmark is not installed')

			await expect(page.locator('h1').first()).toHaveText(question, {
				timeout: 60000,
			})
			await expect(page.locator('html')).toHaveAttribute('lang', lang)

			const header = page.locator('header [data-testid="nl-language-nav"] a')
			await expect(header).toHaveText(['NL', 'EN', 'FR', 'DE'])
			if (width === 1440) {
				await expect(header.first()).toBeVisible()
			}
			await expect(page.locator('footer')).toContainText('Français')
			await expect(page.locator('footer')).toContainText('Deutsch')

			if (lang === 'fr' || lang === 'de') {
				const lines = (await page.locator('body').innerText()).split('\n')
				const dutch = lines.filter(
					(line) =>
						DUTCH.test(line)
						&& !/^(Nederlands|Mijn Lindenmark)$/i.test(line.trim()),
				)
				expect(dutch, 'Dutch on a French or German page').toEqual([])
			}

			expect(errors).toEqual([])
		})
	}
}
