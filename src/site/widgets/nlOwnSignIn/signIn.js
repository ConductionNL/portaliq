// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The read and the sentence of the own sign-in block (client-organisation-users
// task 5, REQ-COU-006): pure, so a unit test can reach them without a browser.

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
 * The sentence for an organisation with its own identity provider.
 *
 * @param {{provider: string, domain: string, since: string}} link The configured link.
 * @param {{tr: (key: string, vars?: object) => string, locale: string}} voice The translator and the visitor's language.
 * @return {string} The sentence.
 */
function providerSentence(link, voice) {
	const since = sinceText(link.since, voice.locale)
	const vars = { provider: link.provider, domain: link.domain, since }
	if (since === '') {
		return voice.tr(
			'Your organisation signs in through {provider} of {domain}.',
			vars,
		)
	}
	return voice.tr(
		'Your organisation signs in through {provider} of {domain} since {since}.',
		vars,
	)
}

/**
 * What the block says about how the organisation signs in.
 *
 * @param {{configured: boolean, provider: string, domain: string, since: string}|null} link The reader's answer.
 * @param {{tr: (key: string, vars?: object) => string, locale: string}} voice The translator and the visitor's language.
 * @return {string} The sentence, or '' when there is no answer.
 */
export function signInSentence(link, voice) {
	if (!link) {
		return ''
	}
	if (link.configured !== true) {
		return voice.tr('Your organisation signs in with portal accounts.')
	}
	return providerSentence(link, voice)
}

/**
 * Read the link through the portal api; a 403 means the visitor is no administrator.
 *
 * @param {{request: (method: string, path: string) => Promise<{ok: boolean, status: number, json?: object}>}} api The shell's portal api.
 * @return {Promise<{link: object|null, forbidden: boolean, failed: boolean}>} What the block shows.
 */
export async function readSignInLink(api) {
	const answer = await api.request('GET', '/team/sign-in')
	if (answer.status === 403) {
		return { link: null, forbidden: true, failed: false }
	}
	if (answer.ok && answer.json && typeof answer.json === 'object') {
		return { link: answer.json, forbidden: false, failed: false }
	}
	return { link: null, forbidden: false, failed: true }
}
