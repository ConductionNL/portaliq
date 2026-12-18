// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-environment back-ups block draws (client-environment-status
// task 2, REQ-CES-008): the latest back-up runs of one of the visitor's own
// environments and the last restore test, from stackiq's
// `clientEnvironmentBackups` rows (`backupRun`: `kind` daily, database,
// offsite-copy or restore-test; `result` succeeded, failed or running;
// `startedAt`, `sizeBytes`). The schedule, retention and location are facts
// of the environment row (`nlOwnFacts`). The rows come from the shell's
// subject-scoped read only (REQ-CES-001).

/**
 * A stored date-time as epoch milliseconds, or -Infinity.
 *
 * @param {unknown} value The value.
 * @return {number} The time.
 */
function timeOf(value) {
	const time = typeof value === 'string' ? new Date(value).getTime() : Number.NaN
	return Number.isNaN(time) ? -Infinity : time
}

/**
 * The runs of one environment, newest first: the environment the route
 * names, else the first row's. A route naming an environment that is not
 * the visitor's finds nothing.
 *
 * @param {Array<object>|null} rows The visitor's back-up rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @return {Array<object>} The runs.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-back-ups-and-can-ask-for-a-restore-req-ces-008
 */
export function backupRuns(rows, routeParam) {
	if (!Array.isArray(rows)) {
		return []
	}
	const wanted =
		String(routeParam || '') !== ''
			? String(routeParam)
			: String(rows.find((row) => row && row.environment)?.environment ?? '')
	return rows
		.filter((row) => row && typeof row === 'object')
		.filter((row) => wanted === '' || String(row.environment ?? '') === wanted)
		.sort((a, b) => timeOf(b.startedAt) - timeOf(a.startedAt))
}

/** The units of a size, each a thousand of the one before. */
const SIZE_UNITS = ['kB', 'MB', 'GB', 'TB']

/**
 * A size in words with the decimal mark of the page language: "418 GB", "1,8 TB".
 *
 * @param {unknown} bytes The size.
 * @param {string} [locale] The page language.
 * @return {string} The words, or '' without a size.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-back-ups-and-can-ask-for-a-restore-req-ces-008
 */
export function bigSize(bytes, locale = 'nl') {
	const size = Number(bytes)
	if (!isSize(bytes, size)) {
		return ''
	}
	const { value, unit } = scaled(size)
	const decimals = unit >= 2 && value < 10 ? 1 : 0
	return `${inLanguage(roundedSize(value, decimals), decimals, locale)} ${SIZE_UNITS[unit]}`
}

/**
 * @param {number} value The size in its unit.
 * @param {number} decimals The digits after the mark.
 * @return {number} The size kept, or whole and at least 1.
 */
function roundedSize(value, decimals) {
	return decimals === 1 ? value : Math.max(1, Math.round(value))
}

/**
 * @param {number} size The size in bytes.
 * @return {{value: number, unit: number}} The size in thousands, and the index of its unit.
 */
function scaled(size) {
	let value = size / 1000
	let unit = 0
	while (value >= 1000 && unit < SIZE_UNITS.length - 1) {
		value /= 1000
		unit += 1
	}
	return { value, unit }
}

/**
 * @param {unknown} bytes The size as given.
 * @param {number} size The size as a number.
 * @return {boolean} Whether it is a positive, finite size.
 */
function isSize(bytes, size) {
	return bytes !== null && bytes !== undefined && Number.isFinite(size) && size > 0
}

/**
 * A number with the decimal mark of the page language, through Intl; the
 * plain number when the language is not one Intl knows.
 *
 * @param {number} value The number.
 * @param {number} decimals The digits after the mark.
 * @param {string} locale The page language.
 * @return {string} The number in words.
 */
function inLanguage(value, decimals, locale) {
	try {
		return new Intl.NumberFormat(String(locale || 'nl'), {
			minimumFractionDigits: decimals,
			maximumFractionDigits: decimals,
			useGrouping: false,
		}).format(value)
	} catch {
		return value.toFixed(decimals)
	}
}

/** The kinds of run, in words. */
const RUN_KINDS = {
	daily: 'Daily back-up',
	database: 'Database back-up',
	'offsite-copy': 'Copy elsewhere',
	'restore-test': 'Restore test',
}

/** The results of a run, as words and a tone. */
const RUN_RESULTS = {
	succeeded: ['Succeeded', 'success'],
	failed: ['Failed', 'error'],
	running: ['Running', 'info'],
}

/**
 * The runs as rows of the block, and the last restore test apart: the
 * kind in words, when it started, the result in a badge and the size.
 *
 * @param {Array<object>} runs The runs, newest first.
 * @param {number} limit How many back-up rows, at most.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {(value: string) => string} whenText Formats a date-time.
 * @param {string} [locale] The page language.
 * @return {{runs: Array<object>, restoreTest: object|null}} The rows.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-back-ups-and-can-ask-for-a-restore-req-ces-008
 */
export function backupItems(runs, limit, tr, whenText, locale = 'nl') {
	const item = (row, index) => backupItem(row, index, tr, whenText, locale)
	const testRow = runs.find((row) => row.kind === 'restore-test')
	return {
		runs: runs
			.filter((row) => row.kind !== 'restore-test')
			.slice(0, Math.max(0, limit))
			.map(item),
		restoreTest: testRow ? item(testRow, 0) : null,
	}
}

/**
 * @param {object} row One run.
 * @param {number} index Its place in the list.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {(value: string) => string} whenText Formats a date-time.
 * @param {string} locale The page language.
 * @return {{key: string, kind: string, when: string, result: string, tone: string, size: string}} The row.
 */
function backupItem(row, index, tr, whenText, locale) {
	const kind =
		typeof row.kind === 'string' && RUN_KINDS[row.kind] ? row.kind : 'daily'
	const result = RUN_RESULTS[row.result] || ['Unknown', 'neutral']
	return {
		key: String(row.id ?? `${row.startedAt ?? ''}-${index}`),
		kind: tr(RUN_KINDS[kind]),
		when: startedText(row, whenText),
		result: tr(result[0]),
		tone: result[1],
		size: bigSize(row.sizeBytes, locale),
	}
}

/**
 * @param {object} row One run.
 * @param {(value: string) => string} whenText Formats a date-time.
 * @return {string} When it started, '' when unknown.
 */
function startedText(row, whenText) {
	return typeof row.startedAt === 'string' && row.startedAt !== ''
		? whenText(row.startedAt)
		: ''
}
