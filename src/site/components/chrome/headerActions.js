/**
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
	const tools = { accountMenu: false, actions: [] }
	if (!isObject(config)) {
		return tools
	}
	const t = ctx?.t || fillSlots
	tools.accountMenu = config.accountMenu === true
	if (isRoute(config.notifications)) {
		tools.actions.push(notificationsAction(config.notifications, ctx, t))
	}
	if (isRoute(config.help)) {
		tools.actions.push(helpAction(config.help, t))
	}
	const menuItems = menuItemsOf(config.menuItems, ctx?.locale)
	if (menuItems.length > 0) {
		tools.menuItems = menuItems
	}
	return withOrganisation(
		withSignIn(tools, config.signIn, ctx?.locale),
		config.organisation,
		ctx?.session,
		t,
	)
}

/**
 * The tools with the signed-in organisation as a chip that opens the route
 * the portal names, such as its registered details (board
 * commonground/PtHeader: a building, the client's name and a chevron left of
 * the languages). Only with a route and a session that names an organisation.
 *
 * @param {object} tools The tools so far.
 * @param {unknown} route The portal's `organisation` route.
 * @param {object|null} session The portal session.
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {object} The tools.
 */
function withOrganisation(tools, route, session, t) {
	const name = String(session?.organisationName || '').trim()
	if (isRoute(route) && name !== '') {
		tools.organisation = {
			route,
			name,
			label: t('{name}, your organisation', { name }),
		}
	}
	return tools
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
 * The tools with the signed-out way in as a plain word, such as "Inloggen"
 * (board commonground/PtHeader); none keeps the account button.
 *
 * @param {object} tools The tools so far.
 * @param {unknown} signIn The portal's `signIn` word, per language.
 * @param {string} [locale] The page's language.
 * @return {object} The tools.
 */
function withSignIn(tools, signIn, locale) {
	const word = inLanguage(signIn, locale)
	if (word !== '') {
		tools.signIn = word
	}
	return tools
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
