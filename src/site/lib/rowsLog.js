/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 */

/**
 * The most rows whose log a list page reads at once.
 */
export const MAX_LOGGED_ROWS = 6

/**
 * One timeline over the logs of several rows (board commonground/PtCredentials
 * "Logboek": the log of every handover of the environment, newest first): the
 * entries of every log that was read, ordered by their moment, newest first,
 * an entry without a moment last, at most `limit`. Null when no log was read.
 *
 * @param {Array<{label?: string, entries?: Array<object>}|null>} timelines The logs read per row, null where one could not be read.
 * @param {number} limit The most entries kept.
 * @return {{label: string, entries: Array<object>}|null} The timeline.
 * @spec openspec/changes/list-log-over-rows/specs/portal-contribution-contract/spec.md#requirement-a-list-page-may-show-one-log-over-its-rows
 */
export function mergedTimeline(timelines, limit = 8) {
	const read = (Array.isArray(timelines) ? timelines : []).filter(
		(one) => one && Array.isArray(one.entries),
	)
	if (read.length === 0) {
		return null
	}
	const entries = read
		.flatMap((one, t) => one.entries.map((entry, e) => ({ ...entry, id: `${t}-${entry?.id ?? e}` })))
		.map((entry, order) => ({ entry, order, at: Date.parse(entry.occurredAt || '') }))
		.sort((a, b) => byMomentNewestFirst(a, b))
		.map(({ entry }) => entry)
	return { label: '', entries: entries.slice(0, Math.max(0, limit)) }
}

/**
 * Read the log of the first rows of a list, each through `readLog`, and merge
 * them into one timeline; a row whose log cannot be read is left out.
 *
 * @param {Array<object>} rows The list's rows.
 * @param {function(object): Promise<object|null>} readLog Reads one row's log.
 * @param {number} limit The most entries kept.
 * @return {Promise<{label: string, entries: Array<object>}|null>} The timeline.
 * @spec openspec/changes/list-log-over-rows/specs/portal-contribution-contract/spec.md#requirement-a-list-page-may-show-one-log-over-its-rows
 */
export async function readRowsLog(rows, readLog, limit = 8) {
	const first = (Array.isArray(rows) ? rows : []).slice(0, MAX_LOGGED_ROWS)
	const timelines = await Promise.all(
		first.map((row) => Promise.resolve().then(() => readLog(row)).catch(() => null)),
	)
	return mergedTimeline(timelines, limit)
}

/**
 * Newest first; an entry without a moment after every dated one, in the order read.
 *
 * @param {{at: number, order: number}} a One entry.
 * @param {{at: number, order: number}} b The other.
 * @return {number} The order.
 */
function byMomentNewestFirst(a, b) {
	const aDated = Number.isFinite(a.at)
	const bDated = Number.isFinite(b.at)
	if (aDated && bDated && a.at !== b.at) {
		return b.at - a.at
	}
	if (aDated !== bDated) {
		return aDated ? -1 : 1
	}
	return a.order - b.order
}
