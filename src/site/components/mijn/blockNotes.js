// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The portal's own note under a block an app contributes (`blockNotes`): an
// offer, a contract, a phone number, in the portal's words, so the app's
// page stays generic. Plain functions without Vue, so node tests them.
//
// @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block

/** An in-site path: one leading slash, no spaces. */
const IN_SITE = /^\/(?!\/)\S*$/

/**
 * The words of a note in the page language: `translations[locale]` (or its
 * language, `en` for `en-GB`) wins per word over the note's own.
 *
 * @param {object} note The note.
 * @param {string} locale The page language.
 * @return {{title: string, text: string, label: string}} The words.
 */
function wordsIn(note, locale) {
	const all =
		note.translations && typeof note.translations === 'object'
			? note.translations
			: {}
	const lang = String(locale || '')
	const own = all[lang] || all[lang.split('-')[0]] || {}
	const pick = (key) => String(own[key] || note[key] || '').trim()
	return { title: pick('title'), text: pick('text'), label: pick('label') }
}

/**
 * The portal's note under one block, in the page language:
 * `{title, text, label, route}`, or null when the portal places none there.
 * A note names its block by `collection`, and by `app` when it says which
 * app contributes it; the first matching note wins. A link without a label
 * or an in-site route is left out (label and route are then '').
 *
 * @param {Array<object>|null} notes The portal's `blockNotes`.
 * @param {{app?: string, collection?: string}} where The block's app and collection id.
 * @param {string} locale The page language.
 * @return {{title: string, text: string, label: string, route: string}|null} The note.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-place-a-note-under-a-contributed-block
 */
export function blockNoteFor(notes, where, locale) {
	const collection = String(where?.collection || '')
	if (!Array.isArray(notes) || collection === '') {
		return null
	}
	const app = String(where?.app || '')
	const note = notes.find(
		(candidate) =>
			candidate
			&& typeof candidate === 'object'
			&& candidate.collection === collection
			&& (!candidate.app || candidate.app === app),
	)
	if (!note) {
		return null
	}
	const words = wordsIn(note, locale)
	if (words.text === '') {
		return null
	}
	const route = String(note.route || '').trim()
	const linked = words.label !== '' && IN_SITE.test(route)
	return {
		title: words.title,
		text: words.text,
		label: linked ? words.label : '',
		route: linked ? route : '',
	}
}
