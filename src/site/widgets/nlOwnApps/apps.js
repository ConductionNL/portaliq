// SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
// SPDX-License-Identifier: EUPL-1.2
//
// What the own-environment apps block draws (client-environment-status
// task 2, REQ-CES-005): the apps installed in one of the visitor's own
// environments, each with its installed version, the newest version in the
// Nextcloud app store and a state. The server marks each line with
// `availableVersion` and `availableVersionState` (`current`, `update`,
// `unknown`, `unreadable`) when the collection declares `appStore`; a line
// may also carry its own `state` (`planned`, `trial`), a `plannedFor` day
// and a `usage` note. The rows come from the shell's subject-scoped read
// only (REQ-CES-001).

/**
 * The installed apps of one environment: the row the route names, else the
 * first row's. A route naming an environment that is not the visitor's
 * finds nothing. Apps switched off are left out.
 *
 * @param {Array<object>|null} rows The visitor's environment rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @param {string} field The row's field that lists the apps.
 * @return {Array<object>} The installed apps.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-each-app-with-its-version-and-what-is-next-req-ces-005
 */
export function installedApps(rows, routeParam, field) {
	if (!Array.isArray(rows)) {
		return []
	}
	const row = environmentRow(rows, routeParam)
	const apps = row ? row[field || 'apps'] : null
	return Array.isArray(apps) ? apps.filter(isEnabledApp) : []
}

/**
 * @param {Array<object>} rows The visitor's environment rows.
 * @param {string} routeParam The environment id the route carries, or ''.
 * @return {object|undefined} The row the route names, else the first row.
 */
function environmentRow(rows, routeParam) {
	const usable = rows.filter((row) => row && typeof row === 'object')
	const wanted = String(routeParam || '')
	return wanted !== ''
		? usable.find((candidate) => String(candidate.id ?? '') === wanted)
		: usable[0]
}

/**
 * @param {unknown} line One app line.
 * @return {boolean} Whether it is an object that is not switched off.
 */
function isEnabledApp(line) {
	return Boolean(line) && typeof line === 'object' && line.enabled !== false
}

/**
 * The installed apps as rows of the block: name, installed version, what is
 * available, the state as words and a tone, and the usage note.
 *
 * @param {Array<object>} apps The installed apps.
 * @param {(key: string, vars?: object) => string} tr The translator.
 * @param {(value: string) => string} dayText Formats a day.
 * @return {Array<{key: string, name: string, installed: string, available: string, state: string, tone: string, usage: string}>} The rows.
 * @spec openspec/changes/client-environment-status/specs/client-environment-status/spec.md#requirement-the-client-sees-each-app-with-its-version-and-what-is-next-req-ces-005
 */
export function appItems(apps, tr, dayText) {
	return apps.map((line, index) => appRow(line, { index, tr, dayText }))
}

/**
 * One installed app as a row of the block.
 *
 * @param {object} line The installed app.
 * @param {{index: number, tr: Function, dayText: Function}} fmt Its position (a key when it has no id), the translator and the day formatter.
 * @return {object} The row.
 */
function appRow(line, fmt) {
	const { index, tr } = fmt
	const id = String(line.appId ?? '')
	const { state, tone } = appState(line, fmt)
	return {
		key: id || `app-${index}`,
		name: trimmed(line.name) || id,
		installed: String(line.installedVersion || ''),
		available: availableText(line, tr),
		state,
		tone,
		usage: trimmed(line.usage),
	}
}

/**
 * A text without its surrounding blanks, or '' for anything else.
 *
 * @param {*} value The value.
 * @return {string} The text.
 */
function trimmed(value) {
	return typeof value === 'string' ? value.trim() : ''
}

/**
 * What is available for an app, as words or a version.
 *
 * @param {object} line The installed app.
 * @param {(key: string) => string} tr The translator.
 * @return {string} The text, or ''.
 */
function availableText(line, tr) {
	const found =
		line.availableVersionState === 'current'
		|| line.availableVersionState === 'update'
	if (line.availableVersionState === 'unreadable') {
		return tr('Cannot be read right now.')
	}
	return found && line.availableVersion ? String(line.availableVersion) : ''
}

/**
 * "Planned" with the day when one is known.
 *
 * @param {object} line The installed app.
 * @param {{tr: Function, dayText: Function}} fmt The translator and the day formatter.
 * @return {string} The text.
 */
function plannedText(line, fmt) {
	const { tr, dayText } = fmt
	const day = trimmedAsIs(line.plannedFor)
	return day !== '' ? tr('Planned {date}', { date: dayText(day) }) : tr('Planned')
}

/**
 * A text as it is, or '' for anything else.
 *
 * @param {*} value The value.
 * @return {string} The text.
 */
function trimmedAsIs(value) {
	return typeof value === 'string' ? value : ''
}

/**
 * The state of an app as words and a tone.
 *
 * @param {object} line The installed app.
 * @param {{tr: Function, dayText: Function}} fmt The translator and the day formatter.
 * @return {{state: string, tone: string}} The state.
 */
function appState(line, fmt) {
	if (line.state === 'planned') {
		return { state: plannedText(line, fmt), tone: 'info' }
	}
	if (line.state === 'trial') {
		return { state: fmt.tr('Trial'), tone: 'info' }
	}
	return versionState(line.availableVersionState, fmt.tr)
}

/**
 * The state of an app that follows from its available version.
 *
 * @param {string} version The available version state.
 * @param {(text: string) => string} tr The translator.
 * @return {{state: string, tone: string}} The state and its tone.
 */
function versionState(version, tr) {
	if (version === 'update') {
		return { state: tr('Update ready'), tone: 'warning' }
	}
	if (version === 'current') {
		return { state: tr('Up to date'), tone: 'success' }
	}
	return { state: '', tone: 'neutral' }
}
