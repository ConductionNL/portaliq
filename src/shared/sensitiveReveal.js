// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What a sensitive endpoint action answered, read for the reveal block
// (keepiq portal-handover, boards conduction/PtCredentialReveal and
// commonground/PtCredentialReveal). The values live only in the open
// component: nothing here stores, caches or logs them.

/**
 * The values a sensitive answer reveals: `fields` as a list of
 * `{label, value}`, or `values` as a map of label to value. Only text and
 * numbers are kept, each once, at most 20.
 *
 * @param {object|null} body The relayed answer.
 * @return {Array<{label: string, value: string}>} The values, in order.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md
 */
export function revealedFields(body) {
	const out = []
	for (const [label, value] of revealPairs(body)) {
		const text = typeof value === 'number' ? String(value) : value
		if (isRevealPair(label, text)) {
			out.push({ label: label.trim(), value: text })
		}
	}
	return out.slice(0, 20)
}

/**
 * The label and value pairs of a sensitive answer.
 *
 * @param {object} body The relayed answer.
 * @return {Array<Array<unknown>>} The pairs.
 */
function revealPairs(body) {
	if (!body || typeof body !== 'object') {
		return []
	}
	return Array.isArray(body.fields)
		? body.fields.map((field) => [field?.label, field?.value])
		: Object.entries(isPlainObject(body.values) ? body.values : {})
}

/**
 * @param {unknown} label The label.
 * @param {unknown} text The value as text.
 * @return {boolean} Whether both are non-empty text.
 */
function isRevealPair(label, text) {
	return (
		typeof label === 'string'
		&& label.trim() !== ''
		&& typeof text === 'string'
		&& text !== ''
	)
}

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is a plain object.
 */
function isPlainObject(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}

/**
 * The sender's note a sensitive answer carries, `{author, text}`, shown
 * above the values (board conduction/PtCredentialReveal, "Notitie van ...").
 * Text only; both parts trimmed, the text at most 500 characters.
 *
 * @param {object|null} body The relayed answer.
 * @return {{author: string, text: string}|null} The note, or null without a text.
 * @spec openspec/changes/reveal-card-board/specs/portal-contribution-contract/spec.md#requirement-the-reveal-card-shows-the-senders-note-and-the-trail
 */
export function revealedNote(body) {
	const note = isPlainObject(body) ? body.note : null
	const text = isPlainObject(note) ? noteText(note.text) : ''
	if (text === '') {
		return null
	}
	const author =
		typeof note.author === 'string' ? note.author.trim().slice(0, 120) : ''
	return { author, text }
}

/**
 * A note's text, trimmed and at most 500 characters; empty when it is not text.
 *
 * @param {unknown} text The note's text.
 * @return {string} The text.
 */
function noteText(text) {
	return typeof text === 'string' ? text.trim().slice(0, 500) : ''
}

/**
 * The note and the trail a sensitive answer carries, each only when present,
 * to spread onto the reveal outcome.
 *
 * @param {object|null} body The relayed answer.
 * @return {{note?: {author: string, text: string}, trail?: string[]}} The parts present.
 * @spec openspec/changes/reveal-card-board/specs/portal-contribution-contract/spec.md#requirement-the-reveal-card-shows-the-senders-note-and-the-trail
 */
export function revealContext(body) {
	const note = revealedNote(body)
	const trail = revealedTrail(body)
	return {
		...(note ? { note } : {}),
		...(trail.length > 0 ? { trail } : {}),
	}
}

/**
 * What the dialog keeps of a reveal outcome: the values, the note and the trail.
 *
 * @param {object} outcome The row action's outcome, with `revealed`.
 * @return {{fields: Array<{label: string, value: string}>, note: object|null, trail: string[]}} The reveal.
 * @spec openspec/changes/reveal-card-board/specs/portal-contribution-contract/spec.md#requirement-the-reveal-card-shows-the-senders-note-and-the-trail
 */
export function revealState(outcome) {
	return {
		fields: outcome.revealed,
		note: outcome.note || null,
		trail: outcome.trail || [],
	}
}

/**
 * The breadcrumb a sensitive answer names, as a list of labels, the last
 * being the page the client is on. Text only, at most 5 of 80 characters.
 *
 * @param {object|null} body The relayed answer.
 * @return {string[]} The labels, in order; empty without a trail.
 * @spec openspec/changes/reveal-card-board/specs/portal-contribution-contract/spec.md#requirement-the-reveal-card-shows-the-senders-note-and-the-trail
 */
export function revealedTrail(body) {
	const trail = body && typeof body === 'object' ? body.trail : null
	if (!Array.isArray(trail)) {
		return []
	}
	return trail
		.filter((label) => typeof label === 'string' && label.trim() !== '')
		.map((label) => label.trim().slice(0, 80))
		.slice(0, 5)
}

/**
 * The seconds a revealed value stays on screen: the action's own, else 60.
 *
 * @param {object} action The sensitive action.
 * @return {number} Whole seconds, 10 to 600.
 */
export function revealSeconds(action) {
	const seconds = Number(action?.hideAfterSeconds)
	return Number.isInteger(seconds) && seconds >= 10 && seconds <= 600
		? seconds
		: 60
}

/**
 * The time left as the countdown reads it, `m:ss`.
 *
 * @param {number} seconds Seconds left.
 * @return {string} The time left.
 */
export function timeLeft(seconds) {
	const whole = Math.max(0, Math.floor(seconds))
	return `${Math.floor(whole / 60)}:${String(whole % 60).padStart(2, '0')}`
}
