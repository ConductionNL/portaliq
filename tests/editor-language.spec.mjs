#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// editor-language.spec.mjs: the portal editor speaks the editor's Nextcloud
// language, brings nextcloud-vue's Dutch catalogue along with its own, and
// translates a widget's settings labels.
//
// Usage:
//   node --test tests/editor-language.spec.mjs

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'
import { baseLanguage, editorLanguage, libraryEntries } from '../src/editor/editorLanguage.js'

const read = (path) => JSON.parse(readFileSync(new URL(path, import.meta.url), 'utf8'))
const source = (path) => readFileSync(new URL(path, import.meta.url), 'utf8')
const nl = read('../l10n/source/nl.json').translations
const libraryNl = read('../node_modules/@conduction/nextcloud-vue/l10n/nl.json')
const libraryEn = read('../node_modules/@conduction/nextcloud-vue/l10n/en.json')

const user = (language) => async () => ({ ocs: { data: { language } } })

test("the editor's Nextcloud language wins over the page's", async () => {
	assert.equal(await editorLanguage({ fetchJson: user('nl'), url: '/u', fallback: 'en' }), 'nl')
	assert.equal(await editorLanguage({ fetchJson: user('nl_NL'), url: '/u', fallback: 'en' }), 'nl')
	assert.equal(await editorLanguage({ fetchJson: user('en_GB'), url: '/u', fallback: 'nl' }), 'en')
})

test("the page's language is the fallback when the user's cannot be read", async () => {
	const failing = async () => {
		throw new Error('offline')
	}
	assert.equal(await editorLanguage({ fetchJson: failing, url: '/u', fallback: 'nl-NL' }), 'nl')
	assert.equal(await editorLanguage({ fetchJson: async () => null, url: '/u', fallback: 'nl' }), 'nl')
	assert.equal(await editorLanguage({ fetchJson: async () => null, url: '/u', fallback: '' }), 'en')
	assert.equal(baseLanguage('NL_be'), 'nl')
})

test("nextcloud-vue's catalogue registers its plurals under translatePlural's identifier", () => {
	const entries = libraryEntries(
		{ translations: { Publish: 'Publiceren' }, plurals: { '{count} member': ['{count} lid', '{count} leden'] } },
		{ plurals: { '{count} member': ['{count} member', '{count} members'] } },
	)
	assert.equal(entries.Publish, 'Publiceren')
	assert.deepEqual(entries['_{count} member_::_{count} members_'], ['{count} lid', '{count} leden'])
})

test("the library's dialogs in the editor read Dutch", () => {
	const entries = libraryEntries(libraryNl, libraryEn)
	assert.equal(entries['Search widgets'], 'Widgets zoeken')
	assert.equal(entries['Publish this page?'], 'Deze pagina publiceren?')
})

test('the edit mode registers both catalogues for a Dutch editor', () => {
	const mode = source('../src/editor/SiteEditMode.vue')
	assert.match(mode, /register\('portaliq',/)
	assert.match(mode, /register\(\s*'nextcloud-vue',\s*libraryEntries\(/)
	assert.match(mode, /await signedInLanguage\(/)
	assert.match(source('../src/editor/signedInLanguage.js'), /instanceUrl\('\/ocs\/v2\.php\/cloud\/user\?format=json'\)/)
})

test('the edit bar and the search block settings read Dutch', () => {
	for (const [key, dutch] of Object.entries({
		'Add widget': 'Widget toevoegen',
		Undo: 'Ongedaan maken',
		Redo: 'Opnieuw',
		'Save draft': 'Concept opslaan',
		Publish: 'Publiceren',
		History: 'Geschiedenis',
		Placeholder: 'Tekst in het lege veld',
		'Submit label': 'Verzendlabel',
		'Label visible': 'Label zichtbaar',
		'Input id': 'Id van het invoerveld',
	})) {
		assert.equal(nl[key], dutch, key)
	}
	assert.match(source('../src/editor/FieldListForm.vue'), /\{\{ labelOf\(field\) \}\}/)
})
