// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The link-columns widget's columns, made safe. Imports only the authored-link
// helper, so node tests it (tests/link-columns-ruled.spec.mjs).

import { authoredLink } from '../../components/mijn/links.js'
import { listLines } from '../nlList/lines.js'

/** The most columns one band shows. */
export const MAX_COLUMNS = 4

/** The looks a band may take: `links` (lists of links) or `ruled`. */
export const COLUMN_LOOKS = ['links', 'ruled']

/**
 * An authored `{label, href}` as a followable link, or null.
 *
 * @param {object} link The authored link.
 * @return {{label: string, href: string, route: string}|null}
 * @spec openspec/specs/site-look/spec.md#requirement-link-columns-may-be-ruled-with-a-text-a-list-and-a-more-link
 */
export function columnLink(link) {
	const label = String(link?.label ?? '').trim()
	const authored = authoredLink(link?.href)
	if (label === '' || authored === null) {
		return null
	}
	return { label, href: authored.href, route: authored.route }
}

/**
 * The columns with something to show, four at most. A column holds a title,
 * a line of text, bulleted lines, links and one link under it (`more`); a
 * link without words or a followable address is left out, and a column left
 * with nothing but its title is dropped.
 *
 * @param {Array<object>} columns The authored columns.
 * @return {Array<{title: string, text: string, items: Array<object>, links: Array<object>, more: object|null}>}
 * @spec openspec/specs/portaliq-cms/spec.md#requirement-link-columns-draw-a-heading-over-columns-of-links-on-a-band
 * @spec openspec/specs/site-look/spec.md#requirement-link-columns-may-be-ruled-with-a-text-a-list-and-a-more-link
 */
export function linkColumns(columns) {
	return (Array.isArray(columns) ? columns : [])
		.map(columnOf)
		.filter(hasContent)
		.slice(0, MAX_COLUMNS)
}

/**
 * @param {object} column The authored column.
 * @return {object} The column with its links and more link made safe.
 */
function columnOf(column) {
	return {
		title: String(column?.title ?? '').trim(),
		text: String(column?.text ?? '').trim(),
		items: listLines(column?.items),
		links: (Array.isArray(column?.links) ? column.links : [])
			.map(columnLink)
			.filter((link) => link !== null),
		more:
			column?.more && typeof column.more === 'object'
				? columnLink(column.more)
				: null,
	}
}

/**
 * @param {object} column A made-safe column.
 * @return {boolean} Whether it holds more than its title.
 */
function hasContent(column) {
	return (
		column.links.length > 0
		|| column.text !== ''
		|| column.items.length > 0
		|| column.more !== null
	)
}

/**
 * @param {string} look The authored look.
 * @return {string} `links` or `ruled`.
 * @spec openspec/specs/site-look/spec.md#requirement-link-columns-may-be-ruled-with-a-text-a-list-and-a-more-link
 */
export function columnLook(look) {
	return COLUMN_LOOKS.includes(look) ? look : 'links'
}
