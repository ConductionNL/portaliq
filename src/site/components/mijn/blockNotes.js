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
 * @param {{app?: string, collection?: string, type?: string}} where The block's app, collection id and type.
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
			&& candidate.place !== 'aside'
			&& candidate.collection === collection
			&& (!candidate.type || candidate.type === where?.type)
			&& (!candidate.app || candidate.app === app),
	)
	return noteIn(note, locale)
}

/**
 * The portal's notes for the page's side column (`place: aside`), in the
 * page language and in the portal's order: each whose block is on the page,
 * named by its collection and, when the note says, its block `type`.
 *
 * @param {Array<object>|null} notes The portal's `blockNotes`.
 * @param {{app?: string, blocks?: Array<{type: string, collection: string}>}} where The contributing app and the blocks on the page.
 * @param {string} locale The page language.
 * @return {Array<{title: string, text: string, lines?: Array<string>, label: string, route: string}>} The notes.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-portal-may-lay-out-the-blocks-an-app-contributes
 */
export function asideNotesFor(notes, where, locale) {
	if (!Array.isArray(notes)) {
		return []
	}
	const app = String(where?.app || '')
	const blocks = Array.isArray(where?.blocks) ? where.blocks : []
	const onPage = (candidate) =>
		blocks.some(
			(block) =>
				block?.collection === candidate.collection
				&& (!candidate.type || block?.type === candidate.type),
		)
	return notes
		.filter(
			(candidate) =>
				candidate
				&& typeof candidate === 'object'
				&& candidate.place === 'aside'
				&& onPage(candidate)
				&& (!candidate.app || candidate.app === app),
		)
		.map((note) => noteIn(note, locale))
		.filter((note) => note !== null)
}

/**
 * One note in the page language, or null without a text. A text of several
 * lines also comes as `lines` (absent otherwise), one per non-empty line, so a note can read
 * as a short list ("Uw rechten").
 *
 * @param {object|undefined} note The note.
 * @param {string} locale The page language.
 * @return {{title: string, text: string, lines?: Array<string>, label: string, route: string}|null} The note.
 */
function noteIn(note, locale) {
	if (!note) {
		return null
	}
	const words = wordsIn(note, locale)
	if (words.text === '') {
		return null
	}
	const route = String(note.route || '').trim()
	const linked = words.label !== '' && IN_SITE.test(route)
	const lines = words.text
		.split('\n')
		.map((line) => line.trim())
		.filter((line) => line !== '')
	const shaped = {
		title: words.title,
		text: words.text,
		label: linked ? words.label : '',
		route: linked ? route : '',
	}
	return lines.length > 1 ? { ...shaped, lines } : shaped
}
