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
	const usable = rows.filter((row) => row && typeof row === 'object')
	const wanted = String(routeParam || '')
	const row =
		wanted !== ''
			? usable.find((candidate) => String(candidate.id ?? '') === wanted)
			: usable[0]
	const apps = row ? row[field || 'apps'] : null
	return Array.isArray(apps)
		? apps.filter(
				(line) => line && typeof line === 'object' && line.enabled !== false,
			)
		: []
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
	return apps.map((line, index) => {
		const id = String(line.appId ?? '')
		const own = typeof line.name === 'string' ? line.name.trim() : ''
		const found =
			line.availableVersionState === 'current'
			|| line.availableVersionState === 'update'
		let available = ''
		if (line.availableVersionState === 'unreadable') {
			available = tr('Cannot be read right now.')
		} else if (found && line.availableVersion) {
			available = String(line.availableVersion)
		}
		let state = ''
		let tone = 'neutral'
		if (line.state === 'planned') {
			const day = typeof line.plannedFor === 'string' ? line.plannedFor : ''
			state =
				day !== ''
					? tr('Planned {date}', { date: dayText(day) })
					: tr('Planned')
			tone = 'info'
		} else if (line.state === 'trial') {
			state = tr('Trial')
			tone = 'info'
		} else if (line.availableVersionState === 'update') {
			state = tr('Update ready')
			tone = 'warning'
		} else if (line.availableVersionState === 'current') {
			state = tr('Up to date')
			tone = 'success'
		}
		return {
			key: id !== '' ? id : `app-${index}`,
			name: own !== '' ? own : id,
			installed: line.installedVersion ? String(line.installedVersion) : '',
			available,
			state,
			tone,
			usage: typeof line.usage === 'string' ? line.usage.trim() : '',
		}
	})
}
