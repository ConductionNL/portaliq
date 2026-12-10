// SPDX-License-Identifier: EUPL-1.2
//
// Minimal, framework-agnostic i18n for the PUBLIC site
// (portal-spa-i18n-locale-support). `@nextcloud/l10n`'s `loadTranslations()`
// targets Nextcloud's own asset pipeline (bundle discovery via the app's
// `l10n/` directory + `OC.getLanguage()`), which the standalone,
// separately-built site bundle does not go through — so this
// app ships its own tiny JSON-bundle loader instead, using the SAME
// English-source-key convention the rest of the company's frontends follow
// (hydra ADR-004): every literal below is an English string, translations
// live in `nl.json`.
//
// English ships as an empty bundle. `en.json` is the catalogue of source
// strings and maps every key to itself, so a lookup in it returns exactly
// what the key fallback in `t()` returns already. French and German load on
// demand (loadBundle). Bundling it put about
// 28 KB of strings in the site entry that no visitor ever read differently.
// tests/site-i18n-bundles.spec.mjs keeps it an identity catalogue, which is
// what makes leaving it out of the bundle safe.

import nl from './nl.json'

const BUNDLES = { en: {}, nl }

// French and German stay out of the site entry (site-french-and-german
// REQ-SFG-002): each is its own chunk, fetched only for a page in that
// language. Until it arrives, or when it fails, the translator reads English.
const LOADERS = {
	fr: () => import(/* webpackChunkName: "i18n-fr" */ './fr.json'),
	de: () => import(/* webpackChunkName: "i18n-de" */ './de.json'),
}

// Strings a bundle other than the site's adds to the catalogue, by locale:
// the editor's widget names (extendCatalogue). The site entry adds none.
const EXTRA = {}

/**
 * Add strings to the catalogue, by locale. The editor adds its widget names
 * this way, so the visitor's entry never carries them. A key the site's own
 * bundle holds keeps the site's translation.
 *
 * @param {Record<string, Record<string, string>>} byLocale The strings per locale.
 * @return {void}
 *
 * @spec openspec/specs/portal-in-place-editing/spec.md#requirement-the-portal-editor-speaks-the-editors-nextcloud-language
 */
export function extendCatalogue(byLocale) {
	for (const [locale, strings] of Object.entries(byLocale || {})) {
		EXTRA[locale] = { ...(EXTRA[locale] || {}), ...strings }
	}
}

/**
 * Whether a locale's words still have to be fetched before they read.
 *
 * @param {string} locale The resolved locale.
 * @return {boolean} True for a fr or de page whose bundle is not loaded yet.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sites-own-words-may-read-french-and-german-req-sfg-002
 */
export function needsBundle(locale) {
	return !BUNDLES[locale] && typeof LOADERS[locale] === 'function'
}

/**
 * Fetch a locale's bundle when it is one of the lazily loaded ones.
 *
 * @param {string} locale The resolved locale.
 * @return {Promise<boolean>} True when a bundle was loaded by this call.
 *
 * @spec openspec/specs/site-chrome/spec.md#requirement-the-sites-own-words-may-read-french-and-german-req-sfg-002
 */
export async function loadBundle(locale) {
	if (!needsBundle(locale)) {
		return false
	}
	try {
		const module = await LOADERS[locale]()
		BUNDLES[locale] = module.default || module
		return true
	} catch {
		return false
	}
}

/**
 * Resolve the translation bundle for a locale, falling back to English for
 * an unknown/unsupported locale: never a runtime error, never a blank UI.
 *
 * @param {string} locale The resolved locale (e.g. 'nl', 'en').
 * @return {Record<string, string>}
 */
function bundleFor(locale) {
	return BUNDLES[locale] || BUNDLES.en
}

/**
 * Build a `t(key, vars?)` translator bound to one locale. `key` is the
 * English source string (also the bundle lookup key), read from the site's
 * bundle, then from the strings `extendCatalogue` added; an unknown key falls
 * back to itself (never a blank/undefined string in the UI). `vars` does
 * simple `{placeholder}` interpolation for the two strings that need it
 * (`Logged in as {subjectRef}`, `{field}?`).
 *
 * @param {string} locale The resolved locale.
 * @return {(key: string, vars?: Record<string, string|number>) => string}
 */
export function createTranslator(locale) {
	const bundle = bundleFor(locale)

	return function t(key, vars) {
		let text = bundle[key] || EXTRA[locale]?.[key] || key
		if (vars) {
			for (const [name, value] of Object.entries(vars)) {
				text = text.replace(`{${name}}`, String(value))
			}
		}

		return text
	}
}
