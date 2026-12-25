// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The description list's rows, made safe. Imports only the authored-link
// helper, so node tests it (tests/description-columns.spec.mjs).

import { authoredLink } from '../../components/mijn/links.js'

/**
 * The ways a description list may draw: `list` (stacked), `columns`, or
 * `facts` (each row a small tinted box, the term small above the value).
 */
export const DESCRIPTION_DISPLAYS = ['list', 'columns', 'facts']

/**
 * A description as the parts it reads in: text, then the link, then text.
 * The link stands where the description says `{link}`, else after it; a link
 * without words or a followable address is left out, and `{link}` with it.
 *
 * @param {string} description The authored description.
 * @param {object} link The authored `{label, href}`, or nothing.
 * @return {{before: string, link: object|null, after: string}}
 * @spec openspec/specs/site-look/spec.md#requirement-a-description-list-may-stand-in-columns-with-a-note-and-a-link
 */
export function descriptionParts(description, link) {
	const text = String(description ?? '')
	const label = String(link?.label ?? '').trim()
	const authored = label === '' ? null : authoredLink(link?.href)
	return partsAround(text, label, authored)
}

/**
 * @param {string} text The authored description.
 * @param {string} label The link's words.
 * @param {{href: string, route: (string|object|null)}|null} authored The followable link, or null.
 * @return {{before: string, link: object|null, after: string}}
 */
function partsAround(text, label, authored) {
	const at = text.indexOf('{link}')
	if (authored === null) {
		return {
			before: text.replace('{link}', '').replace(/\s+/g, ' ').trim(),
			link: null,
			after: '',
		}
	}
	const safe = { label, href: authored.href, route: authored.route }
	if (at === -1) {
		return {
			before: text.trim() === '' ? '' : `${text.trim()} `,
			link: safe,
			after: '',
		}
	}
	return {
		before: text.slice(0, at).trimStart(),
		link: safe,
		after: text.slice(at + '{link}'.length).trimEnd(),
	}
}

/**
 * The rows that have a term, each with its description in parts and a
 * smaller line under it (`note`).
 *
 * @param {Array<object>} items The authored rows.
 * @return {Array<{term: string, parts: object, note: string}>}
 * @spec openspec/specs/site-look/spec.md#requirement-a-description-list-may-stand-in-columns-with-a-note-and-a-link
 */
export function descriptionRows(items) {
	return (Array.isArray(items) ? items : [])
		.map((item) => ({
			term: String(item?.term ?? '').trim(),
			parts: descriptionParts(item?.description, item?.link),
			note: String(item?.note ?? '').trim(),
		}))
		.filter((row) => row.term !== '')
}

/**
 * @param {string} display The authored display.
 * @return {string} `list`, `columns` or `facts`.
 * @spec openspec/specs/site-look/spec.md#requirement-a-description-list-may-stand-in-columns-with-a-note-and-a-link
 * @spec openspec/specs/site-look/spec.md#requirement-a-description-list-may-stand-as-fact-boxes
 */
export function descriptionDisplay(display) {
	return DESCRIPTION_DISPLAYS.includes(display) ? display : 'list'
}
