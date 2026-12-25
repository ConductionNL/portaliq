#!/usr/bin/env node
// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// build-l10n-js.js — regenerate l10n/<locale>.js from l10n/<locale>.json.
//
// WHY THIS EXISTS
//
//   Nextcloud loads a locale catalogue in TWO formats and neither substitutes
//   for the other:
//
//     l10n/<locale>.json — read server-side by PHP `$l->t()`.
//     l10n/<locale>.js   — an `OC.L10N.register(<appId>, {…}, <pluralForm>)`
//                          call, the ONLY thing the browser ever sees. Raw
//                          JSON is not served from an app directory at all:
//                          `/custom_apps/humaniq/l10n/nl.json` is a 404.
//
//   The pair was hand-maintained, which is exactly the shape of drift the
//   parity guard exists to catch: a key added to the .json and forgotten in
//   the .js renders in English for every browser while every server-rendered
//   string is Dutch, and nothing throws. Deriving the .js removes the chance
//   to forget.
//
//   `npm run check:l10n` still asserts the two carry identical pairs — this
//   script makes that assertion cheap to satisfy rather than replacing it.
//
// EVERY locale in l10n/ is generated, not just en/nl. larpinq ships 37 locale
// catalogues and had .js for none of them, so 35 languages' translations were
// unreachable on top of the two this script was first written for.
//
// pluralForm: taken from the catalogue when it declares one. When it does not,
// the fallback is the two-form rule `nplurals=2; plural=(n != 1);` — which is
// what every generated catalogue in this fleet already carries, including for
// languages that genuinely have more forms (cs, pl, ru). That is a known
// simplification, not a verified per-language rule: a catalogue that starts
// using plural strings in such a language needs its real rule declared in the
// JSON, which this script will then honour.
//
// Usage:
//   node scripts/build-l10n-js.js            (npm run l10n:build)
//   node scripts/build-l10n-js.js --check    exit 1 if any .js is stale
//
// Exit codes:
//   0 — every .js written (or already current, under --check)
//   1 — a catalogue is malformed, or --check found a stale .js

'use strict'

const {
	libraryEntries,
} = require('@conduction/nextcloud-vue/scripts/library-l10n-entries.js')
const fs = require('fs')
const path = require('path')

const REPO_ROOT = path.resolve(__dirname, '..')

/** Fallback when a catalogue declares no pluralForm — see the header note. */
const DEFAULT_PLURAL_FORM = 'nplurals=2; plural=(n != 1);'
const L10N_DIR = path.join(REPO_ROOT, 'l10n')
const SOURCE_DIR = path.join(L10N_DIR, 'source')

/**
 * The locale whose keys ARE its source strings. Its browser catalogue carries
 * only the entries that differ from their key (a capitalisation fix, a
 * trailing space, a plural pair): `t()` already falls back to the key, so an
 * identity entry costs bytes on every English page and changes nothing.
 * l10n/en.json keeps every key, because PHP `$l->t()` and the completeness
 * checks read it.
 */
const SOURCE_LOCALE = 'en'

/**
 * The app id the browser catalogue must register under. Read from
 * appinfo/info.xml rather than hard-coded: this app has already been renamed
 * once (hrmq -> humaniq), and a catalogue registered under the old id is
 * silently ignored by `t()` — every string falls back to its English key with
 * no error anywhere.
 *
 * @return {string} the <id> declared in appinfo/info.xml
 */
function appId() {
	const xml = fs.readFileSync(path.join(REPO_ROOT, 'appinfo', 'info.xml'), 'utf8')
	const match = xml.match(/<id>([^<]+)<\/id>/)
	if (match === null) {
		console.error('appinfo/info.xml declares no <id>')
		process.exit(1)
	}
	return match[1].trim()
}

/**
 * The entries the browser needs from one catalogue: all of them, except for
 * the source locale, where an entry equal to its own key is dropped.
 *
 * @spec PERF-HANDOFF.md (all apps: drop identity entries from the English catalogue at build time)
 * @param {string} locale - the catalogue's locale code
 * @param {object} translations - key -> translation
 * @return {object} key -> translation, as served to the browser
 */
function browserEntries(locale, translations) {
	if (locale !== SOURCE_LOCALE) {
		return translations
	}
	const kept = {}
	for (const key of Object.keys(translations)) {
		if (translations[key] !== key) {
			kept[key] = translations[key]
		}
	}
	return kept
}

/**
 * Render one catalogue as the `OC.L10N.register` call the browser expects.
 *
 * @param {string} id - the app id to register under
 * @param {{translations: object, pluralForm: (string|undefined)}} doc - the
 *   catalogue: key -> translation, and its gettext plural rule when it declares one
 * @return {string} the .js file body
 */
function renderJs(id, doc) {
	const { translations } = doc
	const body = Object.keys(translations)
		.map(
			(key) =>
				`        ${JSON.stringify(key)}: ${JSON.stringify(translations[key])}`,
		)
		.join(',\n')
	return [
		'OC.L10N.register(',
		`    ${JSON.stringify(id)},`,
		'    {',
		body,
		'    },',
		`    ${JSON.stringify(doc.pluralForm || DEFAULT_PLURAL_FORM)}`,
		')',
		'',
	].join('\n')
}

/**
 * The locale names that have a catalogue in l10n/; exits 1 when there are none.
 *
 * @return {string[]} the sorted locale names
 */
function localeNames() {
	const locales = (fs.existsSync(SOURCE_DIR) ? fs.readdirSync(SOURCE_DIR) : [])
		// Dotfiles are never locale catalogues. `l10n/.schema-l10n-baseline.json`
		// sits here so prettier ignores it, and without this guard it was read as
		// a locale named `.schema-l10n-baseline` and failed for having no
		// `translations` key.
		.filter((f) => f.endsWith('.json') && !f.startsWith('.'))
		.map((f) => f.slice(0, -5))
		.sort()
	if (locales.length === 0) {
		console.error(
			'l10n/source/ holds no <locale>.json catalogue to generate from',
		)
		process.exit(1)
	}
	return locales
}

/**
 * One locale's catalogue; exits 1 when it does not parse or has no translations.
 *
 * @param {string} locale - the locale name
 * @return {object} the parsed catalogue
 */
function readCatalogue(locale) {
	const jsonFile = path.join(SOURCE_DIR, `${locale}.json`)
	let doc
	try {
		doc = JSON.parse(fs.readFileSync(jsonFile, 'utf8'))
	} catch (error) {
		console.error(`l10n/source/${locale}.json does not parse: ${error.message}`)
		process.exit(1)
	}
	if (doc.translations === undefined) {
		console.error(`l10n/source/${locale}.json is missing "translations"`)
		process.exit(1)
	}
	return doc
}

/**
 * Whether an entry renders the same as having no entry: a string equal to its
 * key, or a plural `_<singular>_::_<plural>_` whose forms are exactly that
 * singular and plural (PHP's n() falls back to them).
 *
 * @param {string} key - the catalogue key
 * @param {string|string[]} value - its translation
 * @return {boolean} true when dropping the entry changes nothing PHP renders
 */
function isIdentity(key, value) {
	if (typeof value === 'string') {
		return value === key
	}
	const plural = /^_(.*)_::_(.*)_$/s.exec(key)
	return (
		plural !== null
		&& Array.isArray(value)
		&& value.length === 2
		&& value[0] === plural[1]
		&& value[1] === plural[2]
	)
}

/**
 * The entries the server needs from one catalogue: the backend keys only,
 * without the entries that equal their key.
 *
 * @spec PERF-HANDOFF.md (portaliq: the PHP catalogue holds only what PHP translates)
 * @param {object} translations - key -> translation (the source catalogue)
 * @param {Set<string>} backendKeys - the keys the server code can translate
 * @return {object} key -> translation, as PHP reads it
 */
function backendEntries(translations, backendKeys) {
	const kept = {}
	for (const key of Object.keys(translations)) {
		if (backendKeys.has(key) && !isIdentity(key, translations[key])) {
			kept[key] = translations[key]
		}
	}
	return kept
}

/**
 * Bring one locale's server catalogue l10n/<locale>.json in line with its
 * source: the keys scripts/backend-l10n-keys.js finds, without identity
 * entries. Nextcloud's PHP side decodes that file whole the first time a
 * request translates one portaliq string (FINISH-ORDER.md DECISIONS, 29 Nov
 * 2026, "fleet backend l10n catalogue size", option (a)). Nextcloud lists an
 * app's languages from the *.json files directly in l10n/, so l10n/source/ is
 * never read as one.
 *
 * THE KEYS ARE THAT LOCALE'S OWN. A catalogue can carry a key the English
 * one lacks (nl had 159 on 4 Dec 2026, 6 of them server literals such as
 * 'Example data'), and PHP translates it all the same, so the slice is taken
 * from the locale's own keys, not from the English key list.
 *
 * @param {{check: boolean, id: string, stale: string[], literals: Set<string>, backendKeys: (keys: string[], literals: Set<string>) => string[]}} run - the mode and what was found so far
 * @param {string} locale - the locale name
 */
function buildBackend(run, locale) {
	const backendFile = path.join(L10N_DIR, `${locale}.json`)
	const doc = readCatalogue(locale)
	const keys = new Set(
		run.backendKeys(Object.keys(doc.translations), run.literals),
	)
	const entries = backendEntries(doc.translations, keys)
	const rendered =
		JSON.stringify({ ...doc, translations: entries }, null, 4) + '\n'
	const current = fs.existsSync(backendFile)
		? fs.readFileSync(backendFile, 'utf8')
		: null
	if (current === rendered) {
		console.log(
			`  ✓ l10n/${locale}.json up to date (${Object.keys(entries).length} keys)`,
		)
		return
	}
	if (run.check) {
		run.stale.push(`l10n/${locale}.json`)
		return
	}
	fs.writeFileSync(backendFile, rendered)
	console.log(
		`  ✎ l10n/${locale}.json written (${Object.keys(entries).length} keys)`,
	)
}

/**
 * The browser entries of a locale: the library's strings plus the app's own.
 * The library's strings ride in the app's own catalogue, so Nextcloud serves
 * only the reader's language and nothing is bundled. The app wins on a shared
 * key, also where its entry is an identity one that browserEntries drops: in
 * English the app's key is its own text.
 *
 * @param {string} locale - the locale name
 * @param {Object<string, string|string[]>} translations - the app's translations
 * @return {Object<string, string|string[]>} the entries to render
 */
function catalogueEntries(locale, translations) {
	const library = libraryEntries(locale)
	for (const key of Object.keys(translations)) {
		delete library[key]
	}
	return { ...library, ...browserEntries(locale, translations) }
}

/**
 * Bring one locale's .js in line with its .json: report it current, record it
 * stale under --check, or write it. The source locale's .js carries only its
 * non-identity entries (see browserEntries).
 *
 * @spec PERF-HANDOFF.md (all apps: drop identity entries from the English catalogue at build time)
 * @param {{check: boolean, id: string, stale: string[]}} run - the mode, the
 *   app id, and the stale files found so far
 * @param {string} locale - the locale name
 */
function buildLocale(run, locale) {
	const jsFile = path.join(L10N_DIR, `${locale}.js`)
	const doc = readCatalogue(locale)
	const entries = catalogueEntries(locale, doc.translations)
	const rendered = renderJs(run.id, { ...doc, translations: entries })
	const current = fs.existsSync(jsFile) ? fs.readFileSync(jsFile, 'utf8') : null

	if (current === rendered) {
		console.log(
			`  ✓ l10n/${locale}.js up to date (${Object.keys(entries).length} keys)`,
		)
		return
	}
	if (run.check) {
		run.stale.push(`l10n/${locale}.js`)
		return
	}
	fs.writeFileSync(jsFile, rendered)
	console.log(
		`  ✎ l10n/${locale}.js written (${Object.keys(entries).length} keys)`,
	)
}

/**
 * Regenerate (or, with --check, verify) every locale's browser catalogue.
 */
function main() {
	const { backendKeys, scan } = require('./backend-l10n-keys.js')
	const run = {
		check: process.argv.includes('--check'),
		id: appId(),
		stale: [],
		literals: scan(REPO_ROOT).literals,
		backendKeys,
	}

	for (const locale of localeNames()) {
		buildBackend(run, locale)
		buildLocale(run, locale)
	}

	if (run.stale.length > 0) {
		console.error('')
		console.error(`Stale generated catalogue: ${run.stale.join(', ')}`)
		console.error(
			'Edit l10n/source/<locale>.json only, then run `npm run l10n:build` and commit the result.',
		)
		process.exit(1)
	}
}

if (require.main === module) {
	main()
}

module.exports = {
	backendEntries,
	browserEntries,
	isIdentity,
	renderJs,
	SOURCE_LOCALE,
}
