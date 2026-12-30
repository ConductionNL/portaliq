// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The skip link the server writes reads in the page's language, and a
// language it does not carry reads English, never Dutch (site-chrome
// REQ-SFG-001, "the form layer and the skip link on a French page").
//
// Usage:
//   node --test tests/skip-link-language.spec.mjs
//
// @spec openspec/specs/site-chrome/spec.md#requirement-a-language-a-site-module-does-not-carry-reads-english-req-sfg-001

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { test } from 'node:test'

const template = readFileSync(new URL('../templates/site.php', import.meta.url), 'utf8')

/**
 * The skip link words as the template declares them.
 *
 * @return {Record<string, string>} Words per language.
 */
function skipLinkWords() {
	const block = template.match(/\$skipLinkWords = \[([\s\S]*?)\];/)
	assert.ok(block, 'the template declares $skipLinkWords')
	return Object.fromEntries(
		[...block[1].matchAll(/'([a-z]{2})' => '([^']+)'/g)].map((m) => [m[1], m[2]]),
	)
}

/**
 * The skip link text for a locale, as the template picks it.
 *
 * @param {string} locale The page locale.
 * @return {string} The text.
 */
function skipLinkText(locale) {
	const words = skipLinkWords()
	return words[locale.slice(0, 2).toLowerCase()] ?? words.en
}

test('the skip link carries the four site languages', () => {
	assert.deepEqual(skipLinkWords(), {
		nl: 'Direct naar de inhoud',
		en: 'Skip to the content',
		fr: 'Aller au contenu',
		de: 'Direkt zum Inhalt',
	})
})

test('the template picks by the first two letters and falls back to English', () => {
	assert.match(
		template,
		/\$skipLinkText = \(\$skipLinkWords\[strtolower\(substr\(\$locale, 0, 2\)\)\] \?\? \$skipLinkWords\['en'\]\);/,
	)
	assert.match(template, /href="#pq-main"><\?php p\(\$skipLinkText\); \?><\/a>/)
})

test('a French page reads French; a language it does not carry reads English, never Dutch', () => {
	assert.equal(skipLinkText('fr'), 'Aller au contenu')
	assert.equal(skipLinkText('fr-BE'), 'Aller au contenu')
	assert.equal(skipLinkText('DE'), 'Direkt zum Inhalt')
	for (const locale of ['es', 'pl', 'tr']) {
		assert.equal(skipLinkText(locale), 'Skip to the content', locale)
	}
})
