// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The footer may speak each language of the site: `footer.translations[locale]`.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { footerContentOf, footerIn } from '../src/site/lib/shellData.js'

const footer = {
	description: 'Heeft u een vraag?',
	colophon: 'Een voorbeeldgemeente.',
	translations: {
		en: {
			description: 'Do you have a question?',
			colophon: 'An example municipality.',
		},
	},
}

test('an English page reads the English footer', () => {
	const en = footerContentOf({ footer: footerIn(footer, 'en') })
	assert.equal(en.description, 'Do you have a question?')
	assert.equal(en.colophon, 'An example municipality.')
	assert.equal(footerIn(footer, 'en-GB').description, 'Do you have a question?')
})

test('another language, or none, keeps the site footer', () => {
	assert.equal(footerIn(footer, 'nl').description, 'Heeft u een vraag?')
	assert.equal(footerIn(footer, '').colophon, 'Een voorbeeldgemeente.')
	assert.deepEqual(footerIn(null, 'en'), {})
})

test('the shell hands the footer block the footer of the page language', () => {
	const app = readFileSync(new URL('../src/site/App.vue', import.meta.url), 'utf8')
	assert.match(app, /:footer="footerInLocale"/)
	assert.match(app, /footerIn\(this\.site\?\.footer, this\.locale\)/)
})

test('every bilingual example site writes its footer in English', () => {
	for (const name of [
		'mijnoverheid-voorbeeld',
		'mijn-kvk',
		'mijn-zuidwaard',
		'zuiddrecht',
	]) {
		const url = new URL(`../lib/Settings/sites/${name}.json`, import.meta.url)
		const { portal } = JSON.parse(readFileSync(url, 'utf8'))
		assert.ok(portal.locales.includes('en'), name)
		assert.ok(portal.footer.translations.en.colophon, name)
	}
})
