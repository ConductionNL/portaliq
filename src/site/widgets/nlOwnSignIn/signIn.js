// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The sentence of the own sign-in block (client-organisation-users task 5,
// REQ-COU-006): pure, so a unit test can reach it without a browser.

/**
 * The date of the link in the visitor's language, or '' when it is not a date.
 *
 * @param {string} value An ISO date.
 * @param {string} locale The visitor's language.
 * @return {string} The date.
 */
export function sinceText(value, locale) {
	const time = typeof value === 'string' && value !== '' ? Date.parse(value) : NaN
	if (Number.isNaN(time)) {
		return ''
	}
	return new Intl.DateTimeFormat(locale || 'nl', { dateStyle: 'long' }).format(
		new Date(time),
	)
}

/**
 * What the block says about how the organisation signs in.
 *
 * @param {{configured: boolean, provider: string, domain: string, since: string}|null} link The reader's answer.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {string} locale The visitor's language.
 * @return {string} The sentence, or '' when there is no answer.
 */
export function signInSentence(link, tr, locale) {
	if (!link) {
		return ''
	}
	if (link.configured !== true) {
		return tr('Your organisation signs in with portal accounts.')
	}
	const since = sinceText(link.since, locale)
	const vars = { provider: link.provider, domain: link.domain, since }
	if (since === '') {
		return tr('Your organisation signs in through {provider} of {domain}.', vars)
	}
	return tr(
		'Your organisation signs in through {provider} of {domain} since {since}.',
		vars,
	)
}
