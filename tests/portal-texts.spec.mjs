// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// A portal's own words for the site's strings (site-chrome: a portal may word
// the site's own strings). A je-portal words the add-an-e-mail prompt with
// "je"; a portal without `texts` keeps the site's "u".
//
// @spec openspec/specs/site-chrome/spec.md#requirement-a-portal-may-word-the-sites-own-strings

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { portalTextsFor, withPortalTexts } from '../src/site/lib/portalTexts.js'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const site = (slug) => JSON.parse(readFileSync(join(ROOT, 'lib', 'Settings', 'sites', `${slug}.json`), 'utf8'))
const bundle = (locale) => JSON.parse(readFileSync(join(ROOT, 'src', 'shared', 'i18n', `${locale}.json`), 'utf8'))
// The shared translator's lookup, as the site's bundles hold it.
function createTranslator(locale) {
	const words = bundle(locale)
	return (key) => words[key] || key
}
const PROMPT = 'Add an e-mail address so we can tell you when something changes.'

test('a je-portal words the e-mail prompt with je, a u-portal keeps u', () => {
	const nl = createTranslator('nl')
	for (const slug of ['mijn-zuidwaard', 'mijn-kvk']) {
		const t = withPortalTexts(nl, site(slug).portal.texts, 'nl')
		assert.equal(t(PROMPT), 'Voeg een e-mailadres toe. Dan laten we je weten als er iets verandert.', slug)
		// Every other string keeps the site's words.
		assert.equal(t('Not now'), nl('Not now'))
	}
	const zuiddrecht = withPortalTexts(nl, site('zuiddrecht').portal.texts, 'nl')
	assert.equal(zuiddrecht(PROMPT), 'Voeg een e-mailadres toe. Dan laten we u weten als er iets verandert.')
	// An English page of a je-portal keeps the English.
	const en = withPortalTexts(createTranslator('en'), site('mijn-zuidwaard').portal.texts, 'en')
	assert.equal(en(PROMPT), PROMPT)
})

test('the full language code wins over its base, and placeholders are filled', () => {
	const texts = { nl: { 'Hello {name}': 'Hoi {name}, {name}!' }, 'nl-be': { Bye: 'Salut' } }
	assert.deepEqual(portalTextsFor(texts, 'nl-BE'), { 'Hello {name}': 'Hoi {name}, {name}!', Bye: 'Salut' })
	const t = withPortalTexts((key) => `site:${key}`, texts, 'nl-be')
	assert.equal(t('Hello {name}', { name: 'Wilma' }), 'Hoi Wilma, Wilma!')
	assert.equal(t('Bye'), 'Salut')
	assert.equal(t('Other'), 'site:Other')
})

test('without texts the site translator is handed back as it is', () => {
	const t = (key) => key
	assert.equal(withPortalTexts(t, null, 'nl'), t)
	assert.equal(withPortalTexts(t, { en: { a: 'b' } }, 'nl'), t)
	assert.deepEqual(portalTextsFor('x', 'nl'), {})
})

test('the own area\'s strings follow the portal\'s words too, and a je-portal writes no u', async () => {
	const { mijnTranslator } = await import('../src/site/components/mijn/rows.js')
	const texts = site('mijn-zuidwaard').portal.texts
	const t = mijnTranslator(withPortalTexts(createTranslator('nl'), texts, 'nl'), 'nl')
	assert.equal(t('What you still have to do'), 'Wat je nog moet doen')
	assert.equal(t('Your tasks could not be loaded.'), 'Je taken konden niet worden geladen.')
	// Without the portal's words the own area keeps the u of the site.
	assert.equal(mijnTranslator(createTranslator('nl'), 'nl')('What you still have to do'), 'Wat u nog moet doen')
	for (const slug of ['mijn-zuidwaard', 'mijn-kvk']) {
		for (const value of Object.values(site(slug).portal.texts.nl)) {
			assert.doesNotMatch(value, /\b(u|uw|U|Uw)\b/, `${slug}: ${value}`)
		}
	}
})
