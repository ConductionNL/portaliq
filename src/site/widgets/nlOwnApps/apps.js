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

import { authoredLink } from '../../components/mijn/links.js'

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
 * @return {Array<{key: string, name: string, installed: string, available: string, state: string, tone: string, kind: string, usage: string, releaseNotes: string}>} The rows.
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
		kind: appKind(line),
		usage: trimmed(line.usage),
		releaseNotes: releaseNotesUrl(line.releaseNotesUrl),
	}
}

/**
 * The app store address of an app's release notes: only an https address on
 * apps.nextcloud.com is a link (REQ-CES-012).
 *
 * @param {*} value The address the server marked on the line.
 * @return {string} The address, or ''.
 */
export function releaseNotesUrl(value) {
	return typeof value === 'string' && value.startsWith('https://apps.nextcloud.com/apps/')
		? value
		: ''
}

/**
 * The kind of an app's state, the key a row action is chosen by:
 * `planned`, `trial`, `update`, `current`, or '' when nothing is known.
 *
 * @param {object} line The installed app.
 * @return {string} The kind.
 * @spec openspec/changes/environment-apps-table/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-table-with-an-action-per-app
 */
export function appKind(line) {
	if (line.state === 'planned' || line.state === 'trial') {
		return line.state
	}
	const version = line.availableVersionState
	return version === 'update' || version === 'current' ? version : ''
}

/**
 * The action of one row in the table (`actions: [{kind, label, labels?,
 * href}]`, board conduction/PtEnvironment "Actie"): the link authored for
 * the row's kind, else the one of kind `default`, in the page language; null
 * when neither is a label with a path in the site.
 *
 * @param {unknown} actions The placement's actions, one per kind.
 * @param {{kind: string, language: string}} row The row's kind (appKind) and the page language.
 * @return {{label: string, href: string, route: string}|null} The action.
 * @spec openspec/changes/environment-apps-table/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-table-with-an-action-per-app
 */
export function rowAction(actions, { kind, language }) {
	if (!Array.isArray(actions)) {
		return null
	}
	const of = (wanted) => actions.find((one) => one && one.kind === wanted)
	const own = kind !== '' ? cardLink(of(kind), language) : null
	return own || cardLink(of('default'), language)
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

/**
 * The line under the card's heading (board conduction/PtHome
 * "zuiddrecht.conduction.cloud · Nextcloud 31.0.4 · 212 gebruikers"): the
 * placement's template in the page language (`{nl, en}` or one text), its
 * `{field}` places filled from the environment row; a part whose field is
 * empty is left out with its separator.
 *
 * @param {Array<object>|null} rows The visitor's environment rows.
 * @param {{lede: unknown, routeParam: string, language: string}} ask The template, the environment the route names and the page language.
 * @return {string} The line, or ''.
 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
 */
export function environmentLede(rows, ask) {
	const template = textOf(ask.lede, ask.language)
	const row = Array.isArray(rows) ? environmentRow(rows, ask.routeParam) : null
	if (template === '' || !row) {
		return ''
	}
	return template
		.split(' · ')
		.map((part) => filledPart(part, row))
		.filter((part) => part !== '')
		.join(' · ')
}

/**
 * One part of the line with its places filled, or '' when a place is empty.
 *
 * @param {string} part The part.
 * @param {object} row The environment row.
 * @return {string} The filled part.
 */
function filledPart(part, row) {
	let empty = false
	const filled = part.replace(/\{([A-Za-z_][A-Za-z0-9_]*)\}/g, (match, field) => {
		const value = row[field]
		if (typeof value !== 'string' && typeof value !== 'number') {
			empty = true
			return ''
		}
		const text = String(value).trim()
		empty = empty || text === ''
		return text
	})
	return empty ? '' : filled.trim()
}

/**
 * The card's link beside the heading (`link: {label, labels?, href}`, board
 * conduction/PtHome "Alles over je omgeving"), in the page language; null
 * without a label or a path in the site.
 *
 * @param {unknown} link The placement's link.
 * @param {string} language The page language.
 * @return {{label: string, href: string, route: string}|null} The link.
 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
 */
export function cardLink(link, language) {
	if (!link || typeof link !== 'object') {
		return null
	}
	const label = textOf(link.labels?.[language] || link.label, language)
	const raw = typeof link.href === 'string' ? link.href.trim() : ''
	const address = /^\/(?!\/)\S*$/.test(raw) ? authoredLink(raw) : null
	return label !== '' && address ? { label, ...address } : null
}

/**
 * The mark of an app: its first two letters, the first upper case.
 *
 * @param {string} name The app's name.
 * @return {string} The mark.
 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
 */
export function appMark(name) {
	const letters = String(name || '').replace(/[^\p{L}\p{N}]/gu, '')
	return letters.slice(0, 1).toUpperCase() + letters.slice(1, 2).toLowerCase()
}

/**
 * A text in the page language from `{nl, en}` or a plain text.
 *
 * @param {unknown} value The authored text.
 * @param {string} language The page language.
 * @return {string} The text, or ''.
 * @spec openspec/changes/environment-apps-card/specs/client-environment-status/spec.md#requirement-the-apps-block-may-draw-as-a-card-with-the-environment-line
 */
export function localText(value, language) {
	return textOf(value, language)
}

/**
 * @param {unknown} value The authored text.
 * @param {string} language The page language.
 * @return {string} The text, or ''.
 */
function textOf(value, language) {
	if (value && typeof value === 'object') {
		return textOf(value[language] ?? value.nl, language)
	}
	return typeof value === 'string' ? value.trim() : ''
}
