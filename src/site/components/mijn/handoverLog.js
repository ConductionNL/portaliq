// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// The log a block note shows (`log: {action, rowField}`, board
// commonground/PtCredentials): the answers of one endpoint action, called per
// row of the block, merged into one list. Plain functions without Vue, so node
// tests them.
//
// @spec openspec/changes/handover-log-block/specs/portal-contribution-contract/spec.md#requirement-a-note-may-show-the-merged-log-of-a-blocks-rows

/** The most rows whose log is read. */
export const MAX_ROWS = 10

/** The most lines drawn. */
export const MAX_LINES = 20

/** A name of an action or of a row field. */
const NAME = /^[A-Za-z][A-Za-z0-9_]{0,63}$/

/**
 * @param {unknown} value A value.
 * @return {boolean} Whether it is a plain object.
 */
function isPlain(value) {
	return Boolean(value) && typeof value === 'object' && !Array.isArray(value)
}

/**
 * The log a note names, or null when it is malformed or names a sensitive action.
 *
 * @param {object} note The note.
 * @param {Array<{id: string, sensitive?: boolean}>} actions The actions of the block's app.
 * @return {{action: string, rowField: string}|null} The log.
 */
export function logOf(note, actions) {
	const log = note?.log
	if (!isPlain(log) || !NAME.test(String(log.action || ''))) {
		return null
	}
	if (!NAME.test(String(log.rowField || ''))) {
		return null
	}
	const named = (Array.isArray(actions) ? actions : []).find(
		(action) => action?.id === log.action,
	)
	return named && named.sensitive !== true
		? { action: log.action, rowField: log.rowField }
		: null
}

/**
 * The ids to ask the log for: the rows' values of the field, once each, at most {@link MAX_ROWS}.
 *
 * @param {Array<object>} rows The block's rows.
 * @param {string} rowField The field that holds the row id.
 * @return {Array<string>} The ids.
 */
export function rowIdsFor(rows, rowField) {
	const ids = (Array.isArray(rows) ? rows : [])
		.map((row) => row?.[rowField])
		.filter((id) => typeof id === 'string' && id !== '')
	return [...new Set(ids)].slice(0, MAX_ROWS)
}

/**
 * @param {unknown} line One answered line.
 * @return {{at: string, actorName: string, text: string}|null} The line, or null without a time and a text.
 */
function lineOf(line) {
	if (!isPlain(line) || typeof line.at !== 'string' || line.at === '') {
		return null
	}
	const text = String(line.text || '').trim()
	return text === ''
		? null
		: { at: line.at, actorName: String(line.actorName || '').trim(), text }
}

/**
 * @param {unknown} answer One row's answer, or null when its call failed.
 * @return {Array<{at: string, actorName: string, text: string}>} Its lines.
 */
function linesOf(answer) {
	const results = isPlain(answer) && Array.isArray(answer.results) ? answer.results : []
	return results.map((line) => lineOf(line)).filter((line) => line !== null)
}

/**
 * The answers of the rows' calls merged into one log, newest first, at most {@link MAX_LINES}.
 * A failed call (null) adds no lines.
 *
 * @param {Array<object|null>} answers The answers, one per row.
 * @return {Array<{at: string, actorName: string, text: string}>} The lines.
 */
export function mergeLog(answers) {
	return (Array.isArray(answers) ? answers : [])
		.flatMap((answer) => linesOf(answer))
		.sort((a, b) => Date.parse(b.at) - Date.parse(a.at))
		.slice(0, MAX_LINES)
}
