// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the open-handovers list on the environment page draws
// (environment-handover-list, portaliq#5293): the visitor's own keepiq
// `credentialHandovers` rows that still ask something of them, each as one
// line (its label, who sent it, and its expiry or state), and a count of
// those ready to view for beside the card's heading. The rows come from the
// shell's subject-scoped read only, and keepiq's list never carries a secret
// value: this module reads the label, status, names and dates and nothing
// else, so no secret can reach the card.

/** The statuses that still ask something of the client, in the order shown. */
const OPEN_STATUSES = ['sent', 'shown', 'rotation_requested']

/**
 * A stored date-time as epoch milliseconds, or Infinity.
 *
 * @param {unknown} value The value.
 * @return {number} The time.
 */
function timeOf(value) {
	const time = typeof value === 'string' ? new Date(value).getTime() : Number.NaN
	return Number.isNaN(time) ? Infinity : time
}

/**
 * The open handovers, ready-to-view first, then by expiry, soonest first.
 *
 * @param {Array<object>|null} rows The visitor's handover rows.
 * @return {Array<object>} The open ones.
 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
 */
export function openHandovers(rows) {
	if (!Array.isArray(rows)) {
		return []
	}
	return rows
		.filter((row) => row && typeof row === 'object')
		.filter((row) => OPEN_STATUSES.includes(row.status))
		.sort(
			(a, b) =>
				OPEN_STATUSES.indexOf(a.status) - OPEN_STATUSES.indexOf(b.status)
				|| timeOf(a.expiresAt) - timeOf(b.expiresAt),
		)
}

/**
 * How many handovers are ready to view: the count beside the heading.
 *
 * @param {Array<object>} open The open handovers.
 * @return {number} The count.
 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
 */
export function readyCount(open) {
	return open.filter((row) => row.status === 'sent').length
}

/**
 * How a line is worded: at most how many lines, the translator and how a date
 * is written.
 *
 * @typedef {object} Words
 * @property {number} [limit] How many lines, at most.
 * @property {(key: string, vars?: object) => string} tr The translator.
 * @property {(value: string) => string} dateText Formats a date.
 */

/**
 * The open handovers as lines of the card.
 *
 * @param {Array<object>} open The open handovers.
 * @param {Words} words The line limit, the translator and the date writer.
 * @return {Array<{key: string, label: string, detail: string}>} The lines.
 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
 */
export function handoverLines(open, words) {
	return open.slice(0, Math.max(0, words.limit)).map((row, index) => ({
		key: String(row.itemId ?? `${row.label ?? ''}-${index}`),
		label:
			typeof row.label === 'string' && row.label !== ''
				? row.label
				: words.tr('Access details'),
		detail: detailOf(row, words),
	}))
}

/**
 * The words after a line's label: who sent it and until when it can be
 * viewed, or what state it is in.
 *
 * @param {object} row One handover.
 * @param {Words} words The translator and date writer.
 * @return {string} The detail.
 */
function detailOf(row, words) {
	if (row.status === 'rotation_requested') {
		return rotationDetail(row, words)
	}
	if (row.status === 'shown') {
		return words.tr('Viewed, waiting for your confirmation.')
	}
	return sentDetail(row, words)
}

/**
 * A rotation request, with its deadline when it has one.
 *
 * @param {object} row One handover.
 * @param {Words} words The translator and date writer.
 * @return {string} The detail.
 */
function rotationDetail(row, words) {
	const deadline = dated(row.rotationRequest?.deadlineAt, words.dateText)
	return deadline !== ''
		? words.tr('Rotation requested, ready by {date}.', { date: deadline })
		: words.tr('Rotation requested.')
}

/** The sentence for a waiting handover, by whether a sender and an expiry are known. */
const SENT_KEYS = {
	'true:true': 'From {name}, to view once. Expires {date}.',
	'false:true': 'To view once. Expires {date}.',
	'true:false': 'From {name}, to view once.',
	'false:false': 'To view once.',
}

/**
 * A handover waiting to be viewed: who sent it and when it expires, as far
 * as the row says.
 *
 * @param {object} row One handover.
 * @param {Words} words The translator and date writer.
 * @return {string} The detail.
 */
function sentDetail(row, words) {
	const name = typeof row.sentByName === 'string' ? row.sentByName.trim() : ''
	const date = dated(row.expiresAt, words.dateText)
	return words.tr(SENT_KEYS[`${name !== ''}:${date !== ''}`], { name, date })
}

/**
 * @param {unknown} value A stored date-time.
 * @param {(value: string) => string} dateText Formats a date.
 * @return {string} The date in words, '' when there is none.
 */
function dated(value, dateText) {
	return typeof value === 'string' && value !== '' ? dateText(value) : ''
}
