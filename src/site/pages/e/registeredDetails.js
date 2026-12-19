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
	if (details?.available !== true || details.kind !== 'person') {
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
		.filter((card) => isTitledCard(card))
		.map((card) => detailsCardIn(card, lang, base))
}

/**
 * Whether a card is an object with a title.
 *
 * @param {unknown} card The card.
 * @return {boolean} True when it has one.
 */
function isTitledCard(card) {
	return (
		Boolean(card) && typeof card === 'object' && String(card.title || '') !== ''
	)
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
	return (Array.isArray(card.rows) ? card.rows : []).map((row, index) =>
		cardRow(row, (Array.isArray(own.rows) && own.rows[index]) || {}),
	)
}

/**
 * One row of a card, worded by its translation.
 *
 * @param {object} row The row.
 * @param {object} words The translation at the row's position.
 * @return {object} The row.
 */
function cardRow(row, words) {
	return {
		title: wordsOr(words.title, row.title),
		meta: wordsOr(words.meta, row.meta),
		route: String(row.route || ''),
		action: row.action === 'exportAll' ? 'exportAll' : '',
	}
}

/**
 * A translated text, else the portal's own, as a string.
 *
 * @param {unknown} translated The translation.
 * @param {unknown} own The portal's own wording.
 * @return {string} The text, '' when neither is given.
 */
function wordsOr(translated, own) {
	return String(translated || own || '')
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
	if (!link) {
		const text = raw
			.replace('{link}', '')
			.replace(/\s+([.,;:!?])/g, '$1')
			.trim()
		return { before: text, after: '' }
	}
	const at = raw.indexOf('{link}')
	if (at >= 0) {
		return {
			before: raw.slice(0, at),
			after: raw.slice(at + '{link}'.length),
		}
	}
	return { before: raw + (raw ? ' ' : ''), after: '' }
}

/**
 * A card's link in the page language, or null when it has no route.
 *
 * @param {object} card The card.
 * @param {object} own The card's translation.
 * @return {{label: string, route: string}|null} The link.
 */
function cardLink(card, own) {
	if (!card.link?.route) {
		return null
	}
	return {
		label: String(own.label || card.link.label || ''),
		route: String(card.link.route),
	}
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
	const link = cardLink(card, own)
	const { before, after } = lineAround(String(own.text || card.text || ''), link)
	return {
		title: String(own.title || card.title),
		rows: cardRows(card, own),
		before,
		link,
		after,
	}
}
