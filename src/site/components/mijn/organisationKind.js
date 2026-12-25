// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The words the site names the organisation's kind with: "het waterschap",
// "de provincie", "de organisatie". The kind is the portal's organisation
// type label (`organisationTypeLabel`, a TOOI concept's Dutch label stored on
// save), never assumed: a portal without one is "de organisatie".
//
// Imports nothing, so the node tests read it as is.
//
// @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-names-its-organisation-type-from-tooi-req-pia-003

/**
 * The Dutch nouns that take "het"; every other kind takes "de".
 */
const HET = ['waterschap', 'ministerie']

/**
 * @param {string} label The portal's organisation type label.
 * @return {string} The label trimmed and in lower case.
 */
function nounOf(label) {
	return String(label || '')
		.trim()
		.toLowerCase()
}

/**
 * @param {string} locale The page language.
 * @return {boolean} Whether it is Dutch, which is the default.
 */
function isDutch(locale) {
	return String(locale || 'nl')
		.toLowerCase()
		.startsWith('nl')
}

/**
 * The organisation's kind with its article, in the page language.
 *
 * Dutch reads the label with its article ("het waterschap"). The label is
 * Dutch, so another language names no kind: "the organisation".
 *
 * @param {string} [label] The portal's organisation type label.
 * @param {string} [locale] The page language.
 * @return {string}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-the-portal-names-its-organisation-type-from-tooi-req-pia-003
 */
export function organisationKind(label = '', locale = 'nl') {
	const noun = nounOf(label)
	if (!isDutch(locale)) {
		return 'the organisation'
	}
	if (noun === '') {
		return 'de organisatie'
	}
	return `${HET.includes(noun) ? 'het' : 'de'} ${noun}`
}
