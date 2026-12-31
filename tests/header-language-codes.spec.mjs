// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// A portal with `languageSwitch: codes` shows its header switch as NL EN FR DE
// (board frankendesk/PtHeader), and each link keeps the language's own name
// for a screen reader. Without it the header keeps the names.
//
// Usage:
//   node --test tests/header-language-codes.spec.mjs
//
// @spec openspec/specs/site-chrome/spec.md#requirement-mijn-lindenmark-offers-french-and-german-req-sfg-004

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { dirname, join } from 'node:path'
import { test } from 'node:test'
import { fileURLToPath } from 'node:url'
import { languageEntries } from '../src/site/lib/languageNav.js'
import { renderSfc } from './support/render-sfc.mjs'

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..')
const PAGE = 'https://loket.example.nl/?portal=mijn-lindenmark&route=%2F'
const header = readFileSync(join(ROOT, 'src/site/components/BrandHeader.vue'), 'utf8')

/**
 * The BrandHeader computed `headerLanguageEntries`, callable on a stand-in component.
 *
 * @return {Function} The computed's body.
 */
function headerLanguageEntries() {
	const start = header.indexOf('\t\theaderLanguageEntries() {\n')
	assert.ok(start > 0, 'headerLanguageEntries is a computed in BrandHeader.vue')
	const open = header.indexOf('{', start)
	return new Function(header.slice(open + 1, header.indexOf('\n\t\t},\n', open)))
}

const entries = languageEntries(['nl', 'en', 'fr', 'de'], PAGE)

test('with codes the header switch reads NL EN FR DE and keeps each name', () => {
	const shown = headerLanguageEntries().call({
		languages: { codes: true },
		languageEntries: entries,
	})

	assert.deepEqual(shown.map((entry) => entry.label), ['NL', 'EN', 'FR', 'DE'])
	assert.deepEqual(
		shown.map((entry) => entry.name),
		['Nederlands', 'English', 'Français', 'Deutsch'],
	)
	assert.deepEqual(
		shown.map((entry) => entry.href),
		entries.map((entry) => entry.href),
	)
})

test('without codes the header switch keeps the names', () => {
	for (const languages of [{ codes: false }, {}, undefined]) {
		const shown = headerLanguageEntries().call({ languages, languageEntries: entries })
		assert.deepEqual(
			shown.map((entry) => entry.label),
			['Nederlands', 'English', 'Français', 'Deutsch'],
			JSON.stringify(languages),
		)
		assert.ok(shown.every((entry) => entry.name === undefined))
	}
})

test('a code link names its language in full for a screen reader', async () => {
	const locales = headerLanguageEntries().call({
		languages: { codes: true },
		languageEntries: entries,
	})
	const html = await renderSfc('src/site/widgets/nlLanguageNav/NlLanguageNav.vue', {
		locales,
		current: 'nl',
	})

	assert.match(html, /aria-label="NL, Nederlands"[^>]*>(?:<!---->)?\s*NL\s*</)
	assert.match(html, /aria-label="DE, Deutsch"[^>]*>(?:<!---->)?\s*DE\s*</)
	assert.match(html, /aria-label="FR, Français"/)
})

test('the shell asks for codes only when the portal writes "codes"', () => {
	const app = readFileSync(join(ROOT, 'src/site/App.vue'), 'utf8')
	assert.match(app, /codes: this\.site\.languageSwitch === 'codes',/)
	assert.match(header, /:locales="headerLanguageEntries"/)
})
