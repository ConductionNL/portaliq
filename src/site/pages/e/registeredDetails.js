// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// "My details" on the site (identity-registered-details, ported from
// the React portal's RegisteredDetailsPage.jsx). Imports nothing, so the
// node specs run it as a plain script.

/**
 * The sentence for an answer that holds no record, as an English source key.
 *
 * @param {string} reason The reason the server gave.
 * @return {string} The sentence key.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-see-their-registered-details-req-srp-038
 */
export function reasonText(reason) {
	if (reason === 'no_registration_identifier') {
		return 'The portal cannot show registered details for this way of signing in.'
	}
	if (reason === 'not_found') {
		return 'No registered details were found for you.'
	}
	if (reason === 'no_account') {
		return 'There is no portal account for this sign-in.'
	}
	return 'Your registered details cannot be shown right now.'
}

/**
 * The two address lines of a BRP address: street and number, postcode and city.
 *
 * @param {object} address The mapped address.
 * @return {string[]} The two lines, each possibly ''.
 *
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-resident-must-see-their-registered-details-req-srp-038
 */
export function addressLines(address) {
	const a = address || {}
	return [
		[a.street, a.number].filter(Boolean).join(' '),
		[a.postcode, a.city].filter(Boolean).join(' '),
	]
}

/**
 * A resident's registered address on one line ("Populierenlaan 22, 2595 AB
 * Den Haag") from a registered-details answer, '' for any answer that holds
 * no person or no address.
 *
 * @param {object|null} details The answer of `fetchRegisteredDetails`.
 * @return {string} The address.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-side-column-note-may-name-whom-the-person-acts-for
 */
export function addressLine(details) {
	if (!details || details.available !== true || details.kind !== 'person') {
		return ''
	}
	return addressLines(details.person?.address)
		.filter((line) => line !== '')
		.join(', ')
}

/**
 * A resident's BSN as the server masks it ("****3021"), '' for any answer
 * that holds no person or no masked BSN. The whole BSN never reaches the
 * browser.
 *
 * @param {object|null} details The answer of `fetchRegisteredDetails`.
 * @return {string} The masked BSN.
 *
 * @spec openspec/specs/registered-details/spec.md#requirement-a-resident-sees-their-own-brp-record-req-ird-001
 */
export function maskedBsn(details) {
	if (!details || details.available !== true || details.kind !== 'person') {
		return ''
	}
	const masked = String(details.person?.bsnMasked || '')
	return /^\*{4}\d{4}$/.test(masked) ? masked : ''
}

/**
 * Whether My details says why it shows no registered record. It always does
 * when the source fails or the record is missing; when the way in carries no
 * registration identifier at all (an e-mail link on a business's customer
 * portal) and other apps' sections fill the page, it says nothing, since
 * there is no record to miss (board zuidwaard/PtAccount).
 *
 * @param {object|null} details The answer of `/portal/api/registered-details`.
 * @param {number} sections How many other apps' sections the page shows.
 * @return {boolean} Whether to show the reason.
 *
 * @spec openspec/specs/registered-details/spec.md#requirement-an-unavailable-source-says-so-req-ird-003
 */
export function showsUnavailable(details, sections) {
	if (!details || details.available === true) {
		return false
	}
	return !(details.reason === 'no_registration_identifier' && sections > 0)
}

/**
 * The portal's own cards at the end of My details, in the page language:
 * heading, rows and closing line from `translations[locale]` (or its base
 * language) where given, the card's own words otherwise. A translated row
 * keeps the route of the row at its position. The closing line is split
 * around `{link}` so the link sits inline; without the placeholder the link
 * follows the line.
 *
 * @param {Array<object>|null} cards The portal's `detailsCards`.
 * @param {string} locale The page language.
 * @return {Array<{title: string, rows: Array<{title: string, meta: string, route: string, action: string}>, before: string, link: {label: string, route: string}|null, after: string}>}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-word-its-own-cards-at-the-end-of-my-details
 */
export function detailsCardsIn(cards, locale) {
	if (!Array.isArray(cards)) {
		return []
	}
	const lang = String(locale || '')
	const base = lang.split('-')[0]
	return cards
		.filter(
			(card) =>
				card && typeof card === 'object' && String(card.title || '') !== '',
		)
		.map((card) => detailsCardIn(card, lang, base))
}

/**
 * One card's words: the card's own translation for the language, else the
 * portal's wording.
 *
 * @param {object} card The card.
 * @param {string} lang The page language.
 * @param {string} base The language without its region.
 * @return {object} The translation, or none.
 */
function ownWords(card, lang, base) {
	const all =
		card.translations && typeof card.translations === 'object'
			? card.translations
			: {}
	return all[lang] || all[base] || {}
}

/**
 * A card's rows, each worded by the translation at its position.
 *
 * @param {object} card The card.
 * @param {object} own The card's translation.
 * @return {Array<object>} The rows.
 */
function cardRows(card, own) {
	return (Array.isArray(card.rows) ? card.rows : []).map((row, index) => {
		const words = (Array.isArray(own.rows) && own.rows[index]) || {}
		return {
			title: String(words.title || row.title || ''),
			meta: String(words.meta || row.meta || ''),
			route: String(row.route || ''),
			action: row.action === 'exportAll' ? 'exportAll' : '',
		}
	})
}

/**
 * A card's closing line split around `{link}`, so the link sits inline;
 * a line that names a link the card does not have reads without it.
 *
 * @param {string} raw The closing line.
 * @param {object|null} link The card's link, or none.
 * @return {{before: string, after: string}} The text either side of the link.
 */
function lineAround(raw, link) {
	const text = link
		? raw
		: raw
				.replace('{link}', '')
				.replace(/\s+([.,;:!?])/g, '$1')
				.trim()
	const at = link ? text.indexOf('{link}') : -1
	if (at >= 0) {
		return {
			before: text.slice(0, at),
			after: text.slice(at + '{link}'.length),
		}
	}
	return { before: link ? text + (text ? ' ' : '') : text, after: '' }
}

/**
 * One card in the page language.
 *
 * @param {object} card The card.
 * @param {string} lang The page language.
 * @param {string} base The language without its region.
 * @return {object} The card.
 */
function detailsCardIn(card, lang, base) {
	const own = ownWords(card, lang, base)
	const link =
		card.link && card.link.route
			? {
					label: String(own.label || card.link.label || ''),
					route: String(card.link.route),
				}
			: null
	const { before, after } = lineAround(
		String(own.text || card.text || ''),
		link,
	)
	return {
		title: String(own.title || card.title),
		rows: cardRows(card, own),
		before,
		link,
		after,
	}
}
