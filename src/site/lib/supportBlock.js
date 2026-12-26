// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The support block of the signed-in area: when support answers and whom to
// call during an outage, both read from the site's configuration (`support`).
// Plain functions without Vue, so node tests them.

/**
 * A trimmed string, else an empty one.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
const textOf = (value) => (typeof value === 'string' ? value.trim() : '')

/**
 * The value when it is an object, else an empty object.
 *
 * @param {unknown} value The value.
 * @return {object} The object.
 */
const objectOr = (value) => (value && typeof value === 'object' ? value : {})

/**
 * The destination when a visitor can follow it, else an empty string.
 *
 * @param {string} href The configured destination.
 * @return {string} The destination.
 */
const followable = (href) => (/^(tel:|mailto:|https:\/\/|\/)/.test(href) ? href : '')

/**
 * The outage line, or null without words.
 *
 * @param {unknown} line The site's `support.outage`.
 * @return {{text: string, href: string}|null} The line.
 */
function outageOf(line) {
	const own = objectOr(line)
	const text = textOf(own.text)
	return text ? { text, href: followable(textOf(own.href)) } : null
}

/**
 * What the block shows, or null when the site configures neither part.
 *
 * @param {object|null|undefined} support The public site's `support`.
 * @param {boolean} signedIn Whether a client is signed in.
 * @param {string} [locale] The page language; the site's `support.translations[lang]` words the hours and the outage line in it.
 * @return {{hours: string, outage: {text: string, href: string}|null}|null} The block.
 * @spec openspec/changes/client-support-contract/specs/client-support-contract/spec.md#requirement-the-client-knows-when-support-answers-and-how-to-report-an-outage-req-csp-005
 */
export function supportBlockOf(support, signedIn, locale = '') {
	const own = objectOr(signedIn ? support : null)
	const words = objectOr(objectOr(own.translations)[String(locale).slice(0, 2).toLowerCase()])
	const hours = textOf(words.hours) || textOf(own.hours)
	const outage = outageOf({
		...objectOr(own.outage),
		text: textOf(objectOr(words.outage).text) || objectOr(own.outage).text,
	})
	return hours || outage ? { hours, outage } : null
}
