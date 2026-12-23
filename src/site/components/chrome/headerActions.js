/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The icon buttons and the account menu a designed header draws while signed
 * in, as a portal declares them in `headerTools` (boards conduction/PtHeader
 * and commonground/PtHeader: a bell with the unread count, a help button and
 * the person chip that opens a menu with the own area and signing out).
 */

/**
 * Whether a value is a route the shell can open: a path starting with "/".
 *
 * @param {unknown} value The declared value.
 * @return {boolean} True for a route.
 */
function isRoute(value) {
	return typeof value === 'string' && value.startsWith('/')
}

/**
 * The header's signed-in tools for a portal.
 *
 * @param {object|null} config The portal's `headerTools`: `{accountMenu, notifications, help}`.
 * @param {object} ctx `{t, unread}`: the translator and the inbox's unread count.
 * @return {{accountMenu: boolean, actions: Array<{kind: string, route: string, label: string, count: string}>}} The tools.
 */
export function headerToolsOf(config, ctx) {
	const t =
		ctx?.t
		|| ((text, vars) =>
			String(text).replace(/\{(\w+)\}/g, (m, k) =>
				vars && k in vars ? vars[k] : m,
			))
	const tools = { accountMenu: false, actions: [] }
	if (!config || typeof config !== 'object') {
		return tools
	}
	tools.accountMenu = config.accountMenu === true
	if (isRoute(config.notifications)) {
		const unread = Number(ctx?.unread) > 0 ? Number(ctx.unread) : 0
		tools.actions.push({
			kind: 'notifications',
			route: config.notifications,
			label:
				unread > 0
					? t('Notifications, {count} new', { count: unread })
					: t('Notifications'),
			count: unread > 0 ? String(unread) : '',
		})
	}
	if (isRoute(config.help)) {
		tools.actions.push({
			kind: 'help',
			route: config.help,
			label: t('Help'),
			count: '',
		})
	}
	return tools
}
