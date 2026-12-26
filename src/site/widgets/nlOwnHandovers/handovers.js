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
 * The open handovers as lines of the card.
 *
 * @param {Array<object>} open The open handovers.
 * @param {number} limit How many lines, at most.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {(value: string) => string} dateText Formats a date.
 * @return {Array<{key: string, label: string, detail: string}>} The lines.
 * @spec openspec/changes/environment-handover-list/specs/client-environment-status/spec.md#requirement-the-access-details-card-lists-the-open-handovers
 */
export function handoverLines(open, limit, tr, dateText) {
	return open.slice(0, Math.max(0, limit)).map((row, index) => ({
		key: String(row.itemId ?? `${row.label ?? ''}-${index}`),
		label:
			typeof row.label === 'string' && row.label !== ''
				? row.label
				: tr('Access details'),
		detail: detailOf(row, tr, dateText),
	}))
}

/**
 * The words after a line's label: who sent it and until when it can be
 * viewed, or what state it is in.
 *
 * @param {object} row One handover.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {(value: string) => string} dateText Formats a date.
 * @return {string} The detail.
 */
function detailOf(row, tr, dateText) {
	if (row.status === 'rotation_requested') {
		const deadline = dated(row.rotationRequest?.deadlineAt, dateText)
		return deadline !== ''
			? tr('Rotation requested, ready by {date}.', { date: deadline })
			: tr('Rotation requested.')
	}
	if (row.status === 'shown') {
		return tr('Viewed, waiting for your confirmation.')
	}
	const from = typeof row.sentByName === 'string' ? row.sentByName.trim() : ''
	const until = dated(row.expiresAt, dateText)
	if (from !== '' && until !== '') {
		return tr('From {name}, to view once. Expires {date}.', {
			name: from,
			date: until,
		})
	}
	if (until !== '') {
		return tr('To view once. Expires {date}.', { date: until })
	}
	return from !== ''
		? tr('From {name}, to view once.', { name: from })
		: tr('To view once.')
}

/**
 * @param {unknown} value A stored date-time.
 * @param {(value: string) => string} dateText Formats a date.
 * @return {string} The date in words, '' when there is none.
 */
function dated(value, dateText) {
	return typeof value === 'string' && value !== '' ? dateText(value) : ''
}
