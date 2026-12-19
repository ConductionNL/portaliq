// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What a note shows, made safe. Imports only the authored-link helper, so
// node tests it (tests/note-card.spec.mjs).
//
// Board frankendesk/PtService (Mijn Lindenmark "Verhuizing doorgeven") draws
// a service page as cards: a card with a list ("Voordat u begint"), one with
// numbered steps ("Zo werkt het"), a tinted card with a sentence, a start
// card whose button stands before a line naming who is signed in, and in the
// aside cards with a button or a list of links.

import { authoredLink } from '../../components/mijn/links.js'

/**
 * The grounds a note may stand on. `card` is a white card with a rule,
 * `tint` a card on the set's primary-light tint.
 */
export const NOTE_TONES = ['subtle', 'inverse', 'card', 'tint']

/** The ways a toned note may draw: `''` (heading, text, list, buttons) or `action` (buttons, the text beside them). */
export const NOTE_DISPLAYS = ['', 'action']

/**
 * The marks a toned note's list may carry before each line in place of a
 * bullet: `emblem` is the set's emblem (board commonground/PtSignIn: the
 * CG mark before each of the three lines).
 */
export const NOTE_ITEM_MARKS = ['emblem']

/** The most buttons one note carries. */
export const MAX_NOTE_BUTTONS = 3

/** The most lines one note lists. */
export const MAX_NOTE_ITEMS = 12

/**
 * @param {string} tone The authored tone.
 * @return {string} The ground, or '' for the plain note.
 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
 */
export function noteTone(tone) {
	return NOTE_TONES.includes(tone) ? tone : ''
}

/**
 * @param {number|string} level The authored heading level.
 * @return {string} `h1` when the note carries the page heading, `h2` otherwise.
 * @spec openspec/specs/site-look/spec.md#requirement-a-toned-note-may-carry-the-page-heading-and-a-badge
 */
export function noteHeadingTag(level) {
	return Number(level) === 1 ? 'h1' : 'h2'
}

/**
 * @param {string} display The authored display.
 * @return {string} `''` or `action`.
 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
 */
export function noteDisplay(display) {
	return NOTE_DISPLAYS.includes(display) ? display : ''
}

/**
 * The buttons with a label and a usable address.
 *
 * @param {Array<object>} buttons The authored `{label, href}`.
 * @return {Array<{label: string, href: string, route: string|null}>}
 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
 */
export function noteButtons(buttons) {
	return (Array.isArray(buttons) ? buttons : [])
		.map((button) => {
			const link = authoredLink(button?.href)
			const label = String(button?.label ?? '').trim()
			return link && label ? { ...link, label } : null
		})
		.filter(Boolean)
		.slice(0, MAX_NOTE_BUTTONS)
}

/**
 * The note's list lines: a string is a line of text, `{label, href}` a link.
 * A link without a usable address stays as its words; an empty line drops.
 *
 * @param {Array<string|object>} items The authored lines.
 * @return {Array<{label: string, link: object|null}>}
 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
 */
export function noteItems(items) {
	return (Array.isArray(items) ? items : [])
		.map(noteItem)
		.filter(Boolean)
		.slice(0, MAX_NOTE_ITEMS)
}

/**
 * @param {string|object} item One authored line.
 * @return {{label: string, link: object|null}|null} The line, null when empty.
 */
function noteItem(item) {
	if (typeof item === 'string') {
		return lineItem(item.trim(), null)
	}
	return lineItem(String(item?.label ?? '').trim(), item?.href)
}

/**
 * @param {string} label The line's words.
 * @param {unknown} href The authored address, or null for a plain line.
 * @return {{label: string, link: object|null}|null} The line, null when it has no words.
 */
function lineItem(label, href) {
	if (label === '') {
		return null
	}
	return { label, link: authoredLink(href) || null }
}

/**
 * The note's text for this visitor: with a session and a `textSignedIn`, that
 * text with `{name}` as the visitor's name; else the authored `text`. A
 * signed-in text that needs a name the session does not carry falls back too,
 * so the card never reads "ingelogd als ." to anyone.
 *
 * @param {object} words The words.
 * @param {string} words.text The text everyone reads.
 * @param {string} words.textSignedIn The text a signed-in visitor reads.
 * @param {boolean} words.signedIn Whether a portal session is there.
 * @param {string} words.name The signed-in visitor's name, or ''.
 * @return {string}
 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
 */
export function noteText({ text, textSignedIn, signedIn, name }) {
	const own = trimmed(textSignedIn)
	const who = trimmed(name)
	if (signedIn === true && usableOwn(own, who)) {
		return own.split('{name}').join(who)
	}
	return String(text ?? '')
}

/**
 * @param {unknown} value A value.
 * @return {string} It as trimmed text, '' when absent.
 */
function trimmed(value) {
	return String(value ?? '').trim()
}

/**
 * @param {string} own The signed-in text.
 * @param {string} who The visitor's name, or ''.
 * @return {boolean} Whether the signed-in text can be read for this visitor.
 */
function usableOwn(own, who) {
	return own !== '' && (who !== '' || !own.includes('{name}'))
}

/**
 * The note's buttons for this visitor: a signed-in visitor gets
 * `buttonsSignedIn` when the note has them, everyone else `buttons`.
 *
 * @param {object} sets The button sets.
 * @param {Array<object>} sets.buttons The buttons everyone gets.
 * @param {Array<object>} sets.buttonsSignedIn The buttons a signed-in visitor gets.
 * @param {boolean} sets.signedIn Whether a portal session is there.
 * @return {Array<object>} The safe buttons.
 * @spec openspec/specs/site-look/spec.md#requirement-a-note-may-be-a-card-with-a-list-and-a-line-for-the-signed-in-visitor
 */
export function noteButtonsFor({ buttons, buttonsSignedIn, signedIn }) {
	const own = noteButtons(buttonsSignedIn)
	return signedIn === true && own.length > 0 ? own : noteButtons(buttons)
}

/**
 * @param {string} mark The authored list mark.
 * @return {string} `emblem`, or '' for the plain bullet.
 * @spec openspec/specs/site-look/spec.md#requirement-a-toned-note-may-carry-the-sets-logo-and-mark-its-lines-with-the-emblem
 */
export function noteItemMark(mark) {
	return NOTE_ITEM_MARKS.includes(mark) ? mark : ''
}
