// SPDX-License-Identifier: EUPL-1.2
// Copyright (C) 2026 Conduction B.V.
//
// The plain logic of a `location` field on the request form (board FormMap,
// "Waar is het buurtfeest?"): what a chosen place is stored as, how a search
// reads as a postcode and house number, where the marker goes on the sketch,
// and the words. Imports nothing, so the node specs run it as is.
//
// The map is the sketch ground of the location map block, drawn without a map
// service. So the marker's point is a place on that sketch, as fractions of
// its width and height, never a coordinate; the address is the place.

/** The longest address kept; the server refuses more. */
export const MAX_ADDRESS = 300

/** How far one arrow key moves the marker, as a fraction of the sketch. */
export const KEY_STEP = 0.02

const WORDS = {
	nl: {
		search: 'Zoek een adres',
		searchHint: 'Postcode en huisnummer, of een straat en plaats.',
		find: 'Zoeken',
		notFound: 'Dit adres is niet gevonden. U kunt de plek ook zelf beschrijven.',
		map: 'Schetskaart. Klik op de kaart of gebruik de pijltjestoetsen om de markering te verplaatsen.',
		caption: 'Kaart: schets, geen echte kaartgegevens',
		chosen: 'Gekozen plek',
		onMap: 'punt op de kaart',
		clear: 'Plek wissen',
	},
	en: {
		search: 'Search an address',
		searchHint: 'Postcode and house number, or a street and town.',
		find: 'Search',
		notFound:
			'This address was not found. You can also describe the place yourself.',
		map: 'Sketch map. Click the map or use the arrow keys to move the marker.',
		caption: 'Map: sketch, no real map data',
		chosen: 'Chosen place',
		onMap: 'point on the map',
		clear: 'Clear the place',
	},
}

/**
 * The place field's words in the page language.
 *
 * @param {string} locale The page language.
 * @return {Record<string, string>} The words.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export function locationWords(locale) {
	return String(locale || '')
		.toLowerCase()
		.startsWith('en')
		? WORDS.en
		: WORDS.nl
}

/**
 * A number held between 0 and 1, rounded to four places.
 *
 * @param {number} value The number.
 * @return {number} The held number.
 */
function unit(value) {
	const number = Number(value)
	if (!Number.isFinite(number)) {
		return 0.5
	}
	return Math.round(Math.min(1, Math.max(0, number)) * 10000) / 10000
}

/**
 * Whether a value is a point on the sketch: x and y from 0 to 1.
 *
 * @param {*} value A value.
 * @return {boolean}
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export function isPoint(value) {
	return (
		!!value
		&& typeof value === 'object'
		&& ['x', 'y'].every(
			(axis) =>
				typeof value[axis] === 'number'
				&& value[axis] >= 0
				&& value[axis] <= 1,
		)
	)
}

/**
 * The place a field holds, whatever was stored: `{address, point}`.
 *
 * @param {*} value The field's answer.
 * @return {{address: string, point: {x: number, y: number}|null}} The place.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export function storedPlace(value) {
	if (!value || typeof value !== 'object' || Array.isArray(value)) {
		return { address: '', point: null }
	}
	return {
		address: typeof value.address === 'string' ? value.address : '',
		point: isPoint(value.point) ? value.point : null,
	}
}

/**
 * The answer a place makes: null while there is no address, so an optional
 * field left empty is not answered and a required one says so.
 *
 * @param {string} address The address or description.
 * @param {{x: number, y: number}|null} point The marker, or none.
 * @return {{address: string, point: {x: number, y: number}|null}|null} The answer.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export function placeAnswer(address, point) {
	const text = String(address || '').slice(0, MAX_ADDRESS)
	if (text.trim() === '') {
		return null
	}
	return {
		address: text,
		point: isPoint(point) ? { x: unit(point.x), y: unit(point.y) } : null,
	}
}

/**
 * The review's answer for a place field, and its "Gekozen plek" line: the
 * address, or ''.
 *
 * @param {*} value The field's answer.
 * @return {string} The text.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export function locationAnswer(value) {
	return storedPlace(value).address.trim()
}

/** A Dutch postcode and a house number, with an optional letter or addition. */
const POSTCODE_SEARCH =
	/^\s*(\d{4})\s?([a-z]{2})[\s,]+(\d{1,5})\s*([a-z])?(?:\s*-?\s*([a-z0-9]{1,4}))?\s*$/i

/**
 * A search as the address lookup reads it: a postcode and house number, or
 * null when the search is something else (a street, a place, a description).
 *
 * @param {string} search What the resident typed.
 * @return {{postcode: string, number: string, letter: string, addition: string}|null} The address block.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export function postcodeSearch(search) {
	const match = POSTCODE_SEARCH.exec(String(search || ''))
	if (!match) {
		return null
	}
	return {
		postcode: `${match[1]} ${match[2].toUpperCase()}`,
		number: match[3],
		letter: (match[4] || '').toUpperCase(),
		addition: (match[5] || '').toUpperCase(),
	}
}

/**
 * A found address on one line: "Lindelaan 12A, 2801 AB Zuiddrecht".
 *
 * @param {object} found The lookup's answer (`street`, `town`) with the block searched.
 * @param {{postcode: string, number: string, letter: string, addition: string}} block The block searched.
 * @return {string} The line, or '' when the lookup found no street.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export function foundLine(found, block) {
	const street = String(found?.street || '').trim()
	if (street === '') {
		return ''
	}
	const addition = block.addition ? `-${block.addition}` : ''
	const house = `${block.number}${block.letter}${addition}`
	const town = String(found?.town || '').trim()
	return `${street} ${house}, ${[block.postcode, town].filter(Boolean).join(' ')}`
}

/**
 * The point under a click or drag on the sketch.
 *
 * @param {{left: number, top: number, width: number, height: number}} rect The sketch's box on the screen.
 * @param {number} clientX The pointer's x.
 * @param {number} clientY The pointer's y.
 * @return {{x: number, y: number}} The point.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export function pointAt(rect, clientX, clientY) {
	const width = Number(rect?.width) || 1
	const height = Number(rect?.height) || 1
	return {
		x: unit((clientX - (Number(rect?.left) || 0)) / width),
		y: unit((clientY - (Number(rect?.top) || 0)) / height),
	}
}

/** The arrow keys and the way each moves the marker. */
const ARROWS = {
	ArrowLeft: [-1, 0],
	ArrowRight: [1, 0],
	ArrowUp: [0, -1],
	ArrowDown: [0, 1],
}

/**
 * The point an arrow key moves the marker to; the middle when there is no
 * marker yet; null for any other key.
 *
 * @param {{x: number, y: number}|null} point The marker, or none.
 * @param {string} key The key pressed.
 * @return {{x: number, y: number}|null} The new point.
 * @spec openspec/changes/resident-identity-in-forms/specs/portal-form-identity/spec.md#requirement-a-request-form-may-ask-for-a-place
 */
export function movedPoint(point, key) {
	if (!Object.hasOwn(ARROWS, key)) {
		return null
	}
	if (!isPoint(point)) {
		return { x: 0.5, y: 0.5 }
	}
	const [dx, dy] = ARROWS[key]
	return { x: unit(point.x + dx * KEY_STEP), y: unit(point.y + dy * KEY_STEP) }
}
