/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * The icon buttons and the account menu a designed header draws while signed
 * in, as a portal declares them in `headerTools` (boards conduction/PtHeader
 * and commonground/PtHeader: a bell with the unread count, a help button and
 * the person chip that opens a menu with the own area and signing out).
 */

import { inLanguage } from '../../lib/inLanguage.js'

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
 * The plain translator: a text with its `{name}` slots filled.
 *
 * @param {string} text The text.
 * @param {object} [vars] The values by slot name.
 * @return {string} The text.
 */
function fillSlots(text, vars) {
	return String(text).replace(/\{(\w+)\}/g, (m, k) =>
		vars && k in vars ? vars[k] : m,
	)
}

/**
 * The notifications tool, with the unread count in its label.
 *
 * @param {string} route The route the tool opens.
 * @param {object|null} ctx `{t, unread}`.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {{kind: string, route: string, label: string, count: string}} The tool.
 */
function notificationsAction(route, ctx, t) {
	const unread = unreadCount(ctx)
	return {
		kind: 'notifications',
		route,
		label:
			unread > 0
				? t('Notifications, {count} new', { count: unread })
				: t('Notifications'),
		count: unread > 0 ? String(unread) : '',
	}
}

/**
 * The unread count, 0 when it is none or not positive.
 *
 * @param {object|null} ctx `{unread}`.
 * @return {number} The count.
 */
function unreadCount(ctx) {
	return Number(ctx?.unread) > 0 ? Number(ctx.unread) : 0
}

/**
 * The header's signed-in tools for a portal.
 *
 * @param {object|null} config The portal's `headerTools`: `{accountMenu, menuItems, notifications, help, signIn, organisation}`.
 * @param {object} ctx `{t, unread, locale, session}`: the translator, the inbox's unread count, the page's language and the portal session.
 * @return {{accountMenu: boolean, actions: Array<{kind: string, route: string, label: string, count: string}>, organisation?: {route: string, name: string, label: string}}} The tools.
 */
export function headerToolsOf(config, ctx) {
	if (!isObject(config)) {
		return { accountMenu: false, actions: [] }
	}
	return {
		accountMenu: config.accountMenu === true,
		actions: actionsOf(config, ctx),
		...optionalToolsOf(config, ctx),
	}
}

/**
 * The tools that only exist when the portal declares them: the account
 * menu's extra entries, the signed-out word, the organisation chip, the
 * languages listed in the account menu (only with the menu itself) and the
 * languages as one globe button beside the bell (board conduction/PtChrome)
 * and the phone's menu as an icon on the logo row (board conduction/PtHomePhone).
 *
 * @param {object} config The portal's `headerTools`.
 * @param {object|null} ctx `{t, locale, session}`.
 * @return {object} The declared tools, none when nothing is declared.
 */
function optionalToolsOf(config, ctx) {
	const menuItems = menuItemsOf(config.menuItems, ctx?.locale)
	const signIn = inLanguage(config.signIn, ctx?.locale)
	return {
		...(menuItems.length > 0 ? { menuItems } : {}),
		...(signIn !== '' ? { signIn } : {}),
		...organisationOf(config, ctx),
		...accountMenuFlagsOf(config),
		...(config.accountMenu === true
		&& typeof config.accountEntryRoute === 'string'
		&& /^\/(?!\/)/.test(config.accountEntryRoute)
			? { accountEntryRoute: config.accountEntryRoute }
			: {}),
		...(config.languageMenu === true ? { languageMenu: true } : {}),
		...(config.compactMenu === true ? { compactMenu: true } : {}),
	}
}

/**
 * The headerTools flags that hold only with the account menu.
 *
 * @type {Array<string>}
 */
const ACCOUNT_MENU_FLAGS = [
	'languagesInMenu',
	'accountEntryFirst',
	'organisationSwitch',
	'phoneMenuHoldsAccount',
]

/**
 * The flags that hold only with the account menu (languagesInMenu,
 * accountEntryFirst, organisationSwitch, phoneMenuHoldsAccount), each
 * passed only as true.
 *
 * @param {object} config The portal's headerTools.
 * @return {object} The flags that are on.
 */
function accountMenuFlagsOf(config) {
	if (config.accountMenu !== true) {
		return {}
	}
	return Object.fromEntries(
		ACCOUNT_MENU_FLAGS.filter((flag) => config[flag] === true).map((flag) => [
			flag,
			true,
		]),
	)
}

/**
 * The notifications and help tools the portal names a route for.
 *
 * @param {object} config The portal's `headerTools`.
 * @param {object|null} ctx `{t, unread}`.
 * @return {Array<{kind: string, route: string, label: string, count: string}>} The tools.
 */
function actionsOf(config, ctx) {
	const t = ctx?.t || fillSlots
	const actions = []
	if (isRoute(config.notifications)) {
		actions.push(notificationsAction(config.notifications, ctx, t))
	}
	if (isRoute(config.help)) {
		actions.push(helpAction(config.help, t))
	}
	return actions
}

/**
 * The signed-in organisation as a chip that opens the route the portal
 * names, such as its registered details (board commonground/PtHeader: a
 * building, the client's name and a chevron left of the languages). Only with
 * a route and a session that names an organisation.
 *
 * @param {object} config The portal's `headerTools`, with its `organisation` route.
 * @param {object|null} ctx `{t, session}`.
 * @return {{organisation?: {route: string, name: string, label: string}}} The chip, or nothing.
 */
function organisationOf(config, ctx) {
	const name = String(ctx?.session?.organisationName || '').trim()
	if (!isRoute(config.organisation) || name === '') {
		return {}
	}
	const t = ctx?.t || fillSlots
	return {
		organisation: {
			route: config.organisation,
			name,
			label: t('{name}, your organisation', { name }),
		},
	}
}

/**
 * The extra entries of the account menu, each a route with its word per
 * language (board commonground/PtHeader: "Je gegevens" sits in the person's
 * menu, not as a tab). An entry without a route or a word is left out.
 *
 * @param {unknown} items The portal's `menuItems`: `[{route, label}]`, label as text or `{nl, en}`.
 * @param {string} [locale] The page's language.
 * @return {Array<{route: string, label: string}>} The entries.
 */
function menuItemsOf(items, locale) {
	return (Array.isArray(items) ? items : [])
		.filter((item) => isObject(item) && isRoute(item.route))
		.map((item) => ({
			route: item.route,
			label: inLanguage(item.label, locale),
		}))
		.filter((item) => item.label !== '')
}

/**
 * Whether a value is an object.
 *
 * @param {unknown} value The value.
 * @return {boolean} True for a non-null object.
 */
function isObject(value) {
	return Boolean(value) && typeof value === 'object'
}

/**
 * The help tool.
 *
 * @param {string} route The route the tool opens.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {{kind: string, route: string, label: string, count: string}} The tool.
 */
function helpAction(route, t) {
	return { kind: 'help', route, label: t('Help'), count: '' }
}
