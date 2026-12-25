// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What a collection without rows says (env-portal-match-1220 C): a calm
// sentence, the collection's own when it wrote one, and an action when it
// names one. Never a bare italic "Geen items.". No Vue, so node tests it.
//
// @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014

import { authoredLink } from '../mijn/links.js'

/**
 * @param {{kind?: string, empty?: {text?: string, action?: {label?: string, href?: string}}}} collection The collection.
 * @param {(key: string) => string} t The page's translator.
 * @return {{text: string, action: ({label: string, href: string}|null)}} The sentence and the action.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
 */
export function emptyState(collection, t) {
	const empty = collection?.empty
	const own = String(empty?.text ?? '').trim()
	const text =
		own
		|| (collection?.kind === 'inbox'
			? t('You have no messages yet.')
			: t('Nothing here right now.'))
	return { text, action: emptyAction(empty?.action) }
}

/**
 * @param {{label?: string, href?: string}|undefined} action The authored action.
 * @return {{label: string, href: string}|null} The action with a real address, or null.
 */
function emptyAction(action) {
	const label = String(action?.label ?? '').trim()
	const link = label ? authoredLink(action?.href) : null
	return link ? { label, href: link.href } : null
}

/**
 * The sentence an overview block wrote for no rows, in the page language
 * (`empties[lang]`), else its own `empty`; '' when it wrote none.
 *
 * @param {{empty?: string, empties?: Object<string, string>}|null} block The block.
 * @param {string} locale The page language (`nl`, `en-GB`).
 * @return {string} The sentence, or ''.
 * @spec openspec/specs/site-portal-parity/spec.md#requirement-a-contribution-page-must-render-its-blocks-req-srp-014
 */
export function blockEmptyText(block, locale) {
	const lang = String(locale || '').split('-')[0]
	const own = block?.empties?.[lang]
	return String(
		(typeof own === 'string' && own.trim()) || block?.empty || '',
	).trim()
}
