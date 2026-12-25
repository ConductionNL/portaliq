// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The plain logic of the lookup answer
// (a-visitor-follows-a-job-by-reference-and-postcode): which values the
// address carries and whether they are worth asking about. No Vue, so node
// tests it.
//
// @spec openspec/changes/archive/2026-12-03-a-visitor-follows-a-job-by-reference-and-postcode/tasks.md#task-3

import { textLanguage } from '../../../shared/readingLanguage.js'

/** A field name an author may choose. */
const PARAM = /^[a-zA-Z0-9_-]{1,40}$/

/**
 * The name of a field in the address: the author's, else the default.
 *
 * @param {unknown} value The author's name.
 * @param {string} fallback The default.
 * @return {string} The name.
 */
export function paramName(value, fallback) {
	const name = String(value ?? '').trim()
	return PARAM.test(name) ? name : fallback
}

/**
 * @param {URLSearchParams} params The address's query.
 * @param {unknown} name The authored parameter name.
 * @param {string} fallback The name used when none is authored.
 * @return {string} The parameter's trimmed value, '' when absent.
 */
function queryValue(params, name, fallback) {
	return (params.get(paramName(name, fallback)) || '').trim()
}

/**
 * @param {object} block The block's props.
 * @return {string} The app's id, '' when it is not a usable id.
 */
function appOf(block) {
	const app = String(block?.app ?? '').trim()
	return /^[a-z][a-z0-9_]{0,63}$/.test(app) ? app : ''
}

/**
 * What to ask the app, or null when the address lacks the reference, the
 * postcode or the app.
 *
 * @param {string} search The address's query, e.g. `?reference=ZI-2026-0146&postcode=2999+DA`.
 * @param {object} block The block's props: `app`, `referenceParam`, `postcodeParam`.
 * @param {string} locale The page language.
 * @return {{app: string, reference: string, postcode: string, locale: string}|null}
 */
export function lookupQuery(search, block, locale) {
	const params = new URLSearchParams(search || '')
	const reference = queryValue(params, block?.referenceParam, 'reference')
	const postcode = queryValue(params, block?.postcodeParam, 'postcode')
	const app = appOf(block)
	if (reference === '' || postcode === '' || app === '') {
		return null
	}
	return {
		app,
		reference: reference.slice(0, 40),
		postcode: postcode.slice(0, 10),
		locale: textLanguage(locale),
	}
}
