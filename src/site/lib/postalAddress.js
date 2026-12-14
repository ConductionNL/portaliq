// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2

/**
 * A postal address as a person writes it on one line:
 * "Dijkweg 14, 2999 DA Zuiddrecht". It reads the usual spellings of each part
 * (street or streetName, houseNumber or number, postcode or postalCode, city
 * or locality), writes a Dutch postcode with its space, and names the country
 * only when it is not the Netherlands.
 *
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-collection-may-say-how-the-values-of-any-of-its-fields-read
 */

/**
 * The first part of an address that holds text.
 *
 * @param {object} address The address.
 * @param {string[]} keys The spellings of the part.
 * @return {string} The part, or ''.
 */
function partOf(address, keys) {
	for (const key of keys) {
		const value = address[key]
		if (
			(typeof value === 'string' || typeof value === 'number')
			&& String(value).trim() !== ''
		) {
			return String(value).trim()
		}
	}
	return ''
}

/**
 * A Dutch postcode with its space ("2999DA" reads "2999 DA"); any other as it is.
 *
 * @param {string} postcode The postcode.
 * @return {string} The postcode.
 */
function postcodeText(postcode) {
	const match = /^(\d{4})\s*([a-zA-Z]{2})$/.exec(postcode)
	return match ? `${match[1]} ${match[2].toUpperCase()}` : postcode
}

/**
 * An address object on one line; a string as it is; anything else ''.
 *
 * @param {unknown} address The address.
 * @return {string} The line.
 */
export function addressLine(address) {
	if (typeof address === 'string') {
		return address.trim()
	}
	if (!address || typeof address !== 'object' || Array.isArray(address)) {
		return ''
	}
	const street = [
		partOf(address, ['street', 'streetName']),
		partOf(address, ['houseNumber', 'number'])
			+ partOf(address, ['houseNumberAddition', 'addition', 'houseLetter']),
	]
		.filter(Boolean)
		.join(' ')
	const place = [
		postcodeText(partOf(address, ['postcode', 'postalCode', 'zip'])),
		partOf(address, ['city', 'locality', 'town']),
	]
		.filter(Boolean)
		.join(' ')
	const country = partOf(address, ['country'])
	const abroad =
		country !== ''
		&& !['NL', 'NLD', 'Nederland', 'Netherlands'].includes(country)
	return [street, place, abroad ? country : ''].filter(Boolean).join(', ')
}
