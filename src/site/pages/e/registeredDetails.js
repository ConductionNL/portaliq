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
	return addressLines(details.person?.address).filter((line) => line !== '').join(', ')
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
