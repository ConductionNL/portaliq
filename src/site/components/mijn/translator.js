// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The translator the mijn omgeving components share, and the page language it
// reads. No Vue, so tests/mijn-components.spec.mjs runs it as node.
//
// @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004

import { textLanguage } from '../../../shared/readingLanguage.js'
import strings from './strings.js'

/** The languages this folder's words are written in. */
export const CARRIED = Object.keys(strings)

/**
 * A translator that falls back to this folder's strings.
 *
 * @param {((key: string) => string)|null} t The site's translator.
 * @param {string} [locale] The page language.
 * @return {(key: string, vars?: object) => string}
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-tasks-and-messages-must-render-as-action-rows-with-text-badges-req-smo-004
 */
export function mijnTranslator(t, locale) {
	const own = strings[pageLanguage(locale)] || strings.en
	return function translate(key, vars) {
		const site = typeof t === 'function' ? t(key) : key
		const text = site !== key || !Object.hasOwn(own, key) ? site : own[key]
		return fillVars(text, vars || {})
	}
}

/**
 * @param {unknown} text The text with `{name}` places.
 * @param {object} vars The values by name.
 * @return {string} The text with the places filled.
 */
function fillVars(text, vars) {
	let filled = text
	for (const [name, value] of Object.entries(vars)) {
		filled = String(filled).split(`{${name}}`).join(String(value))
	}
	return String(filled)
}

/**
 * The page language: one this folder carries (`nl`, `en`, `fr`, `de`),
 * English for any other.
 *
 * @param {string} [locale] The locale handed in.
 * @return {string}
 */
export function pageLanguage(locale) {
	return textLanguage(locale, CARRIED)
}
