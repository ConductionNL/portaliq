/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The part a link list may draw under its links (board conduction/PtAccount:
 * "Je organisatie", the organisation's name and "Naar Team" under the
 * account menu). A caption, one line that may name the signed-in
 * organisation with `{organisationName}`, and one link. Each part has its
 * words per page language in `captions`, `texts` and the link's `labels`.
 * No Vue, so node tests it.
 *
 * @spec openspec/changes/link-list-footer/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-a-footer-under-its-links
 */

import { authoredLink } from '../../components/mijn/links.js'
import { eyebrowLine } from '../nlHeading/eyebrow.js'

/**
 * The footer to draw, or null when nothing in it has words.
 *
 * A line that only names the organisation is left out when no organisation is
 * signed in, so a half footer never shows. A link without an address this
 * site can open is left out.
 *
 * @param {unknown} footer The widget's `footer`: `{caption, captions, text, texts, link}`.
 * @param {string} language The page language, `nl` or `en`.
 * @param {string} organisation The signed-in organisation's name, or ''.
 * @return {{caption: string, text: string, link: {label: string, href: string, route: string}|null}|null} The footer.
 * @spec openspec/changes/link-list-footer/specs/portaliq-cms/spec.md#requirement-a-link-list-may-draw-a-footer-under-its-links
 */
export function listFooter(footer, language, organisation) {
	if (!isPlainObject(footer)) {
		return null
	}
	const caption = wordsOf(footer, 'caption', language)
	const text = eyebrowLine(wordsOf(footer, 'text', language), organisation)
	const link = footerLink(footer.link, language)
	if (caption === '' && text === '' && link === null) {
		return null
	}
	return { caption, text, link }
}

/**
 * @param {unknown} link The authored link: `{label, labels, href}`.
 * @param {string} language The page language.
 * @return {{label: string, href: string, route: string}|null} The link, or null.
 */
function footerLink(link, language) {
	if (!isPlainObject(link)) {
		return null
	}
	const authored = authoredLink(link.href)
	const label = wordsOf(link, 'label', language)
	if (authored === null || label === '') {
		return null
	}
	return { label, href: authored.href, route: authored.route }
}

/**
 * The words of one part in the page language: `<key>s.<language>` when the
 * author wrote them, else `<key>`.
 *
 * @param {object} footer The footer, or its link.
 * @param {string} key `caption`, `text` or `label`.
 * @param {string} language The page language.
 * @return {string} The words, or ''.
 */
function wordsOf(footer, key, language) {
	const own = isPlainObject(footer[`${key}s`]) ? footer[`${key}s`][language] : undefined
	const words = typeof own === 'string' && own.trim() !== '' ? own : footer[key]
	return typeof words === 'string' ? words.trim() : ''
}

/**
 * @param {unknown} value Anything.
 * @return {boolean} Whether it is a plain object.
 */
function isPlainObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}
