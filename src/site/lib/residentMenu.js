/*!
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * THE RESIDENT'S OWN MENU, APART FROM THE WEBSITE'S.
 *
 * The blue bar carries the website's pages (the CMS header menu). Everything
 * a signed-in resident does in their own area goes into a menu beside the
 * content, shown on every `/mijn` page and on no public page, so a public
 * page keeps its full width. This file decides what that menu holds and in
 * which groups. It imports only shared code, so
 * tests/site-resident-menu.spec.mjs runs it as node.
 *
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
 */

import {
	ACCOUNT_ROUTE,
	isAccountRoute,
	routeForNav,
} from '../../shared/portalNav.js'
import { themeCaseCollections } from '../pages/e/themeCases.js'

// The running-case counts per theme go with the menu: the shell reads them
// only for the signed-in menu, so the site entry does not carry them.
export { themeCaseCounts } from '../pages/e/themeCases.js'

// The two helpers a signed-out page needs live in residentArea.js, so the
// site's entry carries them without the rest of this file, which the shell
// loads once a resident is signed in (public-bundle-budget).
export { ownAreaLink, withAreaName } from './residentArea.js'

/** Shell sections about cases, in "Mijn zaken en verzoeken". */
const CASE_SECTIONS = ['cases', 'tasks', 'access']

/** The own-area pages for working with others, when the portal switches them on. */
const COLLABORATE_SECTIONS = ['samenwerken', 'acties', 'contacts']

/** Shell sections about messages, in the group named after the own area. */
const MESSAGE_SECTIONS = ['inbox', 'messages', 'news']

/** Shell sections about the resident, in the last group. */
const PROFILE_SECTIONS = ['details', 'account']

/**
 * Whether the resident menu shows: signed in, on a `/mijn` page, with
 * something to put in it. A public page never shows it.
 *
 * @param {object|null} session The session, or null.
 * @param {string} route The route on screen.
 * @param {Array<object>} nav The signed-in navigation.
 * @return {boolean} True when the menu shows.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
 */
export function showsResidentMenu(session, route, nav) {
	return (
		Boolean(session)
		&& isAccountRoute(route)
		&& Array.isArray(nav)
		&& nav.length > 0
	)
}

/**
 * What the menu items are built from: the translator, the inbox's unread
 * count, the real address of a route, the known rows (for a `badge` count)
 * and the resident's open tasks (for the tasks section's count).
 *
 * @typedef {object} MenuContext
 * @property {Array<object>} [entries] The signed-in navigation.
 * @property {(key: string, vars?: object) => string} t The translator.
 * @property {number} unread The inbox's unread count.
 * @property {(route: string) => string} hrefFor A real address for a route.
 * @property {Record<string, Array<object>>} [recordRows] Known rows, by `<app>:<collection>`.
 * @property {number} [openTasks] The resident's open tasks.
 * @property {Record<string, number>} [themeCases] The running cases per theme slug.
 * @property {string} [area] The name the portal gives its own area ("Mijn Zuiddrecht").
 */

/**
 * One menu item for a navigation entry.
 *
 * @param {object} entry The navigation entry.
 * @param {MenuContext} ctx What the item is built from.
 * @return {object} `{key, name, link, href, icon?, badge?, badgeLabel?}`.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-menu-must-show-icons-and-counts-in-groups-req-smo-006
 */
function itemFor(entry, ctx) {
	const link = routeForNav(entry)
	const item = {
		key: entry.key,
		name: entry.label,
		link,
		href: ctx.hrefFor(link),
	}
	// The page's declared icon, drawn before its label (REQ-SMO-006).
	if (typeof entry.icon === 'string' && entry.icon !== '') {
		item.icon = entry.icon
	}
	return withBadge(item, { entry, ctx })
}

/** The counts an item may carry, in order; a later one wins. */
const BADGES = [unreadBadge, openTasksBadge, rowsBadge]

/**
 * An item with the count its entry shows, if any: the unread messages beside
 * the inbox, the open tasks beside "My tasks", or the rows a page's `badge`
 * counts (resident-menu-badges-and-cards) once those rows are known.
 *
 * @param {object} item The item (changed in place).
 * @param {{entry: object, ctx: MenuContext}} source The entry and what it is built from.
 * @return {object} The item.
 * @spec openspec/specs/site-mijn-omgeving/spec.md#requirement-the-resident-menu-must-show-icons-and-counts-in-groups-req-smo-006
 */
function withBadge(item, source) {
	let badge = null
	for (const countOf of BADGES) {
		badge = countOf(source) || badge
	}
	if (badge) {
		item.badge = badge.badge
		item.badgeLabel = badge.badgeLabel
	}
	return item
}

/**
 * The inbox's count: its unread messages.
 *
 * @param {{entry: object, ctx: MenuContext}} source The entry and what it is built from.
 * @return {{badge: string, badgeLabel: string}|null} The count, or null.
 */
function unreadBadge({ entry, ctx }) {
	if (entry.special !== 'inbox' || !(Number(ctx.unread) > 0)) {
		return null
	}
	return {
		badge: String(ctx.unread),
		badgeLabel: ctx.t('{count} unread', { count: ctx.unread }),
	}
}

/**
 * The tasks section's count: the open tasks.
 *
 * @param {{entry: object, ctx: MenuContext}} source The entry and what it is built from.
 * @return {{badge: string, badgeLabel: string}|null} The count, or null.
 */
function openTasksBadge({ entry, ctx }) {
	const { openTasks = 0 } = ctx
	if (entry.special !== 'tasks' || !(Number(openTasks) > 0)) {
		return null
	}
	return {
		badge: String(openTasks),
		badgeLabel: ctx.t('{count} open', { count: openTasks }),
	}
}

/**
 * A page's count: the rows its `badge` counts, once those are known.
 *
 * @param {{entry: object, ctx: MenuContext}} source The entry and what it is built from.
 * @return {{badge: string, badgeLabel: string}|null} The count, or null.
 */
function rowsBadge({ entry, ctx }) {
	const { recordRows = {} } = ctx
	const counted = badgeRows(entry, recordRows)
	if (!counted || counted.length === 0) {
		return null
	}
	return {
		badge: String(counted.length),
		badgeLabel: ctx.t(entry.page.badge.label || '{count} open', {
			count: counted.length,
		}),
	}
}

/**
 * The rows a page's `badge` counts, or null when it declares none or they
 * are not known yet. A badge's `where` keeps only the rows whose field holds
 * one of its values: the handovers that wait, not every handover.
 *
 * @param {object} entry A navigation entry.
 * @param {Record<string, Array<object>>} recordRows The known rows.
 * @return {Array<object>|null} The rows.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-menu-entry-may-show-the-count-of-a-collection
 */
export function badgeRows(entry, recordRows) {
	const collection = entry?.page?.badge?.collection
	if (typeof collection !== 'string' || collection === '') {
		return null
	}
	const rows = recordRows?.[`${entry.contribution?.app || ''}:${collection}`]
	if (!Array.isArray(rows)) {
		return null
	}
	return rowsWhere(rows, entry.page.badge.where)
}

/**
 * The rows whose fields hold one of the listed values.
 *
 * @param {Array<object>} rows The rows.
 * @param {object|undefined} where The wanted values by field.
 * @return {Array<object>} The matching rows, all when there is no filter.
 */
function rowsWhere(rows, where) {
	if (!where || typeof where !== 'object') {
		return rows
	}
	const fields = Object.entries(where).filter(([, values]) =>
		Array.isArray(values),
	)
	return rows.filter((row) =>
		fields.every(([field, values]) => values.includes(row?.[field])),
	)
}

/**
 * How many open tasks a "My tasks" read holds: none when the read failed, so
 * the menu never shows a count it could not ask for.
 *
 * @param {{results?: Array<object>, failed?: boolean}|null} page The answer of the portal api's `fetchTasks()`.
 * @return {number} The count.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-menu-entry-may-show-the-count-of-a-collection
 */
export function openTaskCount(page) {
	if (!page || page.failed === true || !Array.isArray(page.results)) {
		return 0
	}
	return page.results.length
}

/** The name a portal's layout calls each item by: a section, or `app:page`. */
const NAMES = new WeakMap()

/**
 * The resident menu in groups (defaultGroups): messages under the own area's
 * name, themes, "Mijn zaken en verzoeken", working together, the groups of the
 * contributed pages (a page's declared `group`, shared across apps, else one
 * group per app named as the app names itself), then "Uw gegevens". An empty
 * group is left out.
 *
 * TWO ITEMS NEVER READ THE SAME. The shell's own sections and an app's pages
 * come from two sources, and both may use one name: the shell's "Mijn zaken"
 * lists cases from every app, an app's "Mijn zaken" only its own. Where a
 * name occurs more than once, the app's item carries its app's name too, so
 * a screen reader user hears two different links.
 *
 * A page that declares `menu: false` keeps its route and stays out of the
 * menu. A page that declares `perRecord` is listed once per row of that
 * collection, under a group named after the row, linking to the page with
 * that row chosen (`/mijn/<app>/<page>/<id>`); until those rows are known
 * it is listed once, as any page (site-mijn-omgeving-components REQ-SMO-020).
 *
 * @param {Array<object>} nav The signed-in navigation (src/shared/portalNav.js).
 * @param {object} menu What the menu is built from.
 * @param {(key: string, vars?: object) => string} menu.t The translator.
 * @param {number} menu.unread The inbox's unread count.
 * @param {(route: string) => string} menu.hrefFor A real address for a route.
 * @param {Record<string, Array<object>>} [menu.recordRows] The rows of each
 *   `perRecord` collection, by `<app>:<collection>`.
 * @param {Array<{title: string, items: Array<string>}>|null} [menu.layout] The
 *   portal's own groups (`residentMenu.groups`), or none.
 * @param {Array<string>|null} [menu.leaveOut] Items the portal leaves out of the
 *   menu by name (`residentMenu.leaveOut`, resident-menu-leave-out).
 * @param {number} [menu.openTasks] The resident's open tasks, counted beside "My tasks".
 * @param {string} [menu.area] The name the portal gives its own area.
 * @return {Array<{key: string, title: string, items: Array<object>}>} The groups.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-contributed-page-may-name-the-menu-group-it-belongs-to-req-srm-005
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu
 */
export function residentMenuGroups(nav, menu) {
	const {
		t,
		hrefFor,
		layout = null,
		leaveOut = null,
		locale = '',
		onlyDeclared = false,
	} = menu
	const ctx = menuContext(nav, menu)
	// Left-out items go first: a name is only made distinct ("Mijn afspraken
	// (Mijn project)") against an item that is still in the menu.
	const groups = withoutLeftOut(
		defaultGroups(ctx).filter((group) => group.items.length > 0),
		leaveOut,
	)
	withDistinctNames(groups, t)
	return laidOut(groups, {
		layout,
		t,
		hrefFor,
		locale,
		onlyDeclared,
	})
}

/**
 * What every default group reads: the entries, the words and the known rows.
 *
 * @param {Array<object>} nav The navigation entries.
 * @param {object} menu The menu settings.
 * @return {object} The context.
 */
function menuContext(nav, menu) {
	const { recordRows = {}, openTasks = 0, layout = null } = menu
	return {
		entries: listOf(nav),
		t: menu.t,
		unread: menu.unread,
		hrefFor: menu.hrefFor,
		recordRows,
		openTasks,
		area: menu.area,
		themeCases: menu.themeCases || {},
		named: namesIn(layout),
	}
}

/**
 * The groups as the boards draw them (huisstijl/MijnMenu): messages under the
 * own area's name, themes, "Mijn zaken en verzoeken" (with the contributed
 * pages of that group), working together, the other contributed groups, and
 * "Uw gegevens". Empty groups are still in.
 *
 * @param {MenuContext} ctx What the items are built from.
 * @return {Array<{key: string, title: string, items: Array<object>}>} The groups.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
 */
function defaultGroups(ctx) {
	const { t } = ctx
	const { appGroups, recordGroups } = contributedGroups(ctx)
	const casesTitle = t('My cases and requests')
	const cases = sectionGroup(ctx, [
		`group:${casesTitle.toLowerCase()}`,
		casesTitle,
		CASE_SECTIONS,
	])
	return [
		sectionGroup(ctx, ['area', ctx.area || t('My area'), MESSAGE_SECTIONS]),
		themeGroup(ctx),
		mergedInto(cases, appGroups),
		sectionGroup(ctx, ['collaborate', t('Collaborate'), COLLABORATE_SECTIONS]),
		...appGroups,
		...recordGroups,
		sectionGroup(ctx, ['profile', t('Your details'), PROFILE_SECTIONS]),
	]
}

/**
 * A group with the items of the contributed group of the same key, which
 * leaves the contributed groups.
 *
 * @param {{key: string, items: Array<object>}} group The group.
 * @param {Array<{key: string, items: Array<object>}>} contributed The contributed groups (changed in place).
 * @return {{key: string, items: Array<object>}} The group.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
 */
function mergedInto(group, contributed) {
	const at = contributed.findIndex((other) => other.key === group.key)
	if (at >= 0) {
		group.items.push(...contributed.splice(at, 1)[0].items)
	}
	return group
}

/**
 * An item, remembered under the name a portal's layout calls it by.
 *
 * @param {object} item The item.
 * @param {string} name A section, or `app:page`.
 * @return {object} The item.
 */
function named(item, name) {
	NAMES.set(item, name)
	return item
}

/**
 * A group of the shell's own sections, in the order given.
 *
 * @param {MenuContext} ctx What the items are built from.
 * @param {[string, string, Array<string>]} group The group's key, heading and sections.
 * @return {{key: string, title: string, items: Array<object>}} The group.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
 */
function sectionGroup(ctx, [key, title, sections]) {
	return {
		key,
		title,
		items: sections
			.map((special) => ctx.entries.find((entry) => entry.special === special))
			.filter(Boolean)
			.map((entry) => named(itemFor(entry, ctx), entry.special)),
	}
}

/**
 * The life domains the portal groups the resident's items by (life-domain-theme-pages).
 *
 * @param {MenuContext} ctx What the items are built from.
 * @return {{key: string, title: string, items: Array<object>}} The group.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
 */
function themeGroup(ctx) {
	return {
		key: 'themes',
		title: ctx.t('Themes'),
		items: ctx.entries
			.filter((entry) => entry.theme)
			.map((entry) =>
				named(
					withRunningCases(itemFor(entry, ctx), { entry, ctx }),
					entry.key,
				),
			),
	}
}

/**
 * A theme's item with the count of the resident's running cases in that
 * theme beside it, once those cases are known (life-domain-theme-pages T10).
 *
 * @param {object} item The item (changed in place).
 * @param {{entry: object, ctx: MenuContext}} source The theme's navigation entry and what the items are built from.
 * @return {object} The item.
 * @spec openspec/changes/archive/2026-12-03-life-domain-theme-pages/tasks.md#t10
 */
function withRunningCases(item, source) {
	const { entry, ctx } = source
	const count = ctx.themeCases?.[entry.theme?.slug] || 0
	if (count > 0) {
		item.badge = String(count)
		item.badgeLabel = ctx.t('{count} running', { count })
	}
	return item
}

/**
 * Whether a page names the menu group it belongs to.
 *
 * @param {object} entry The navigation entry.
 * @return {boolean} True with a non-empty group name.
 */
function hasDeclaredGroup(entry) {
	return typeof entry.page?.group === 'string' && entry.page.group.trim() !== ''
}

/**
 * The key a portal's layout and leave-out use for an entry: `app:page`, or
 * `app:collection` for a step-up entry (locked, no page).
 *
 * @param {object} entry The navigation entry.
 * @return {string} The key.
 */
function itemKeyOf(entry) {
	const app = ownerOf(entry).app
	return entry.page
		? `${app}:${entry.page.id || ''}`
		: `${app}:${entry.stepUp?.collection || ''}`
}

/**
 * The groups of the contributed pages: a page in its declared or its app's
 * group, a `perRecord` page once per known row. A page with `menu: false`
 * is left out, unless the portal's own groups name it.
 *
 * @param {MenuContext} ctx What the items are built from.
 * @return {{appGroups: Array<object>, recordGroups: Array<object>}} The groups.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-contributed-page-may-name-the-menu-group-it-belongs-to-req-srm-005
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
 */
function contributedGroups(ctx) {
	const appGroups = []
	const recordGroups = []
	for (const entry of ctx.entries) {
		if (skipsMenu(entry, ctx)) {
			continue
		}
		const rows = perRecordRows(entry, ctx.recordRows)
		if (rows) {
			// With a declared group the rows are items of that group, each
			// with its subtitle ("Mijn kinderen": Vera, Sami); without one
			// each row heads a group of its own, as before.
			const grouped = hasDeclaredGroup(entry)
			addPerRecordItems(
				{ groups: grouped ? appGroups : recordGroups, entry, rows, grouped },
				ctx,
			)
			continue
		}
		groupIn(appGroups, pageGroupOf(entry)).items.push(
			named(
				{ ...itemFor(entry, ctx), source: appNameOf(entry) },
				// A step-up entry (locked) has no page: it goes by `app:collection`,
				// so a portal's layout and leaveOut reach it too.
				itemKeyOf(entry),
			),
		)
	}
	return { appGroups, recordGroups }
}

/**
 * Whether a navigation entry never reaches the menu.
 *
 * @param {object} entry A navigation entry.
 * @param {object} ctx The menu context.
 * @return {boolean}
 */
function skipsMenu(entry, ctx) {
	return Boolean(entry.special) || hiddenFromMenu(entry, ctx)
}

/**
 * Every item name a portal's own groups list (`residentMenu.groups`).
 *
 * @param {Array<{items?: Array<string>}>|null} layout The portal's groups, or none.
 * @return {Set<string>} The names.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-name-a-page-that-keeps-out-of-the-menu
 */
function namesIn(layout) {
	const names = new Set()
	for (const group of listOf(layout)) {
		for (const name of listOf(group?.items)) {
			if (typeof name === 'string') {
				names.add(name)
			} else if (renamedItem(name)) {
				names.add(renamedItem(name).item)
			}
		}
	}
	return names
}

/**
 * Whether a page stays out of the menu: it declares `menu: false` and the
 * portal's own groups do not name it as `app:page`. A portal that names such
 * a page opts in to it, as Mijn Lindenmark does for dossiq's documents page
 * (board frankendesk/PtHeader); every other portal keeps it out.
 *
 * @param {object} entry A navigation entry.
 * @param {{named: Set<string>}} ctx The names the portal's groups list.
 * @return {boolean} True when the page is left out.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-name-a-page-that-keeps-out-of-the-menu
 */
function hiddenFromMenu(entry, ctx) {
	if (entry.page?.menu !== false) {
		return false
	}
	return !ctx.named?.has(`${ownerOf(entry).app}:${entry.page.id || ''}`)
}

/**
 * The group with a key, added at the end when there is none yet.
 *
 * @param {Array<object>} groups The groups (changed in place).
 * @param {{key: string, title: string}} heading The group's key and heading.
 * @return {{key: string, title: string, items: Array<object>}} The group.
 */
function groupIn(groups, { key, title }) {
	let group = groups.find((candidate) => candidate.key === key)
	if (!group) {
		group = { key, title, items: [] }
		groups.push(group)
	}
	return group
}

/**
 * Where a name is used by more than one item, every app's item carries its
 * app's name too. Rows of a `perRecord` page never count. The bookkeeping
 * (`source`, `perRecord`) is taken off every item.
 *
 * @param {Array<{items: Array<object>}>} groups The groups (changed in place).
 * @param {(key: string, vars?: object) => string} t The translator.
 * @return {void}
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-the-residents-own-items-must-sit-in-a-menu-beside-the-content-req-srm-002
 */
function withDistinctNames(groups, t) {
	const counts = nameCounts(groups.flatMap((group) => group.items))
	for (const item of groups.flatMap((group) => group.items)) {
		withDistinctName(item, { counts, t })
	}
}

/**
 * How often each name is used, in lower case; rows of a `perRecord` page
 * never count.
 *
 * @param {Array<object>} items The items.
 * @return {Map<string, number>} The uses by name.
 */
function nameCounts(items) {
	const counts = new Map()
	for (const item of items) {
		if (!item.perRecord) {
			const name = item.name.toLowerCase()
			counts.set(name, (counts.get(name) || 0) + 1)
		}
	}
	return counts
}

/**
 * Take the bookkeeping off one item and add its app's name when its name is
 * used more than once.
 *
 * @param {object} item The item (changed in place).
 * @param {{counts: Map<string, number>, t: (key: string, vars?: object) => string}} names The uses by name and the translator.
 * @return {void}
 */
function withDistinctName(item, { counts, t }) {
	const source = item.source
	delete item.source
	delete item.perRecord
	// An app without a name adds nothing to tell two items apart: "()" is not a name.
	if (source && counts.get(item.name.toLowerCase()) > 1) {
		item.name = t('{label} ({source})', { label: item.name, source })
	}
}

/**
 * The menu item a route belongs to, so the menu marks where the resident is
 * on a page one level deeper too: the route itself when an item links to it,
 * else the deepest item the route lies under, else, for a cases collection's
 * page or a record of it (a case opened from "Mijn zaken"), the cases section. A route
 * that belongs to no item is handed back, and nothing is marked.
 *
 * @param {string} route The route on screen.
 * @param {object} menu The menu.
 * @param {Array<{items: Array<{link: string}>}>} menu.groups The menu's groups.
 * @param {Array<object>} [menu.nav] The signed-in navigation.
 * @param {object|null} [menu.contributions] The contributions aggregate (`{contributions: [{app, collections}]}`).
 * @return {string} The route of the item to mark, or the route itself.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 */
export function menuCurrentRoute(route, { groups, nav = [], contributions = null }) {
	const links = menuLinks(groups)
	if (isMarkedItself(route, links)) {
		return route || ''
	}
	return markedAbove(route, { links, nav, contributions })
}

/**
 * On `/mijn` itself, the item of the page that `/mijn` shows: a contributed
 * page marked `home: true` (the guardian's "Overzicht", board
 * wilgenboom/MijnOverzicht), when the menu holds its link; else ''.
 *
 * @param {Array<string>} links The menu's links.
 * @param {Array<object>} nav The signed-in navigation.
 * @return {string} The home page's link, or ''.
 * @spec openspec/changes/archive/2026-12-03-site-school-blocks/tasks.md#T12
 */
function homeLinkIn(links, nav) {
	const home = listOf(nav).find(
		(entry) => entry && !entry.special && entry.page?.home === true,
	)
	const link = home ? routeForNav(home) : ''
	return links.includes(link) ? link : ''
}

/**
 * The links the menu's items lead to.
 *
 * @param {Array<{items: Array<{link: string}>}>} groups The menu's groups.
 * @return {Array<string>} The links.
 */
function menuLinks(groups) {
	return listOf(groups)
		.flatMap((group) => listOf(group?.items))
		.map((item) => item?.link)
		.filter((link) => typeof link === 'string' && link !== '')
}

/**
 * Whether a route is handed back as it is: no route, or one an item links
 * to.
 *
 * @param {unknown} route The route on screen.
 * @param {Array<string>} links The menu's links.
 * @return {boolean}
 */
function isMarkedItself(route, links) {
	return typeof route !== 'string' || route === '' || links.includes(route)
}

/**
 * The deepest item a route lies under, else the cases section for a cases
 * page, else the route itself.
 *
 * @param {string} route The route on screen.
 * @param {{links: Array<string>, nav: Array<object>, contributions: object|null}} menu The menu's links, the navigation and the contributions aggregate.
 * @return {string} The route to mark.
 */
function markedAbove(route, menu) {
	if (route === ACCOUNT_ROUTE) {
		return homeLinkIn(menu.links, menu.nav) || route
	}
	const under = menu.links
		.filter((link) => link !== ACCOUNT_ROUTE && route.startsWith(`${link}/`))
		.sort((a, b) => b.length - a.length)[0]
	return under || casesRouteFor(route, menu)
}

/**
 * A value that should be a list, or none.
 *
 * @param {unknown} value The value.
 * @return {Array} The list.
 */
function listOf(value) {
	return Array.isArray(value) ? value : []
}

/**
 * The cases section's link for a route on a cases collection's page, when
 * the menu holds that link; else the route itself.
 *
 * @param {string} route The route on screen.
 * @param {{links: Array<string>, nav: Array<object>, contributions: object|null}} menu The menu's links, the navigation and the contributions aggregate.
 * @return {string} The route to mark.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 */
function casesRouteFor(route, { links, nav, contributions }) {
	const entries = listOf(nav)
	const entry = entries.find((candidate) => showsRoute(candidate, route))
	const cases = entries.find((candidate) => candidate.special === 'cases')
	if (!entry || !cases || !isCasesPage(entry, contributions)) {
		return route
	}
	const link = routeForNav(cases)
	return links.includes(link) ? link : route
}

/**
 * Whether a contributed page shows a route: its own, or one under it.
 *
 * @param {object} candidate A navigation entry.
 * @param {string} route The route on screen.
 * @return {boolean}
 */
function showsRoute(candidate, route) {
	if (candidate.special) {
		return false
	}
	const own = routeForNav(candidate)
	return route === own || route.startsWith(`${own}/`)
}

/**
 * Whether a navigation entry's page shows a `cases` collection.
 *
 * @param {object} entry A navigation entry.
 * @param {object|null} contributions The contributions aggregate.
 * @return {boolean}
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 */
function isCasesPage(entry, contributions) {
	const app = entry.contribution?.app || ''
	const names = pageCollections(entry.page || {})
	return listOf(contributions?.contributions).some(
		(contribution) =>
			contribution?.app === app && offersCases(contribution, names),
	)
}

/**
 * The collections a page shows: its record's and its blocks'.
 *
 * @param {object} page The page.
 * @return {Array<string>} The collection ids.
 */
function pageCollections(page) {
	return [
		page.record?.collection,
		...listOf(page.blocks).map((block) => block?.collection),
	].filter((name) => typeof name === 'string' && name !== '')
}

/**
 * Whether a contribution offers one of these collections as its cases.
 *
 * @param {object} contribution The contribution.
 * @param {Array<string>} names The collection ids.
 * @return {boolean}
 */
function offersCases(contribution, names) {
	return listOf(contribution.collections).some(
		(collection) =>
			collection?.kind === 'cases' && names.includes(collection.id),
	)
}

/**
 * The groups without the items the portal leaves out by name, and without a
 * group that is empty then (resident-menu-leave-out).
 *
 * @param {Array<{key: string, title: string, items: Array<object>}>} groups The groups.
 * @param {Array<string>|null} leaveOut The names to leave out.
 * @return {Array<{key: string, title: string, items: Array<object>}>}
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-leave-items-out-of-the-resident-menu
 */
export function withoutLeftOut(groups, leaveOut) {
	const names = new Set(Array.isArray(leaveOut) ? leaveOut : [])
	if (names.size === 0) {
		return groups
	}
	return groups
		.map((group) => ({
			...group,
			items: group.items.filter((item) => !names.has(NAMES.get(item))),
		}))
		.filter((group) => group.items.length > 0)
}

/**
 * The groups in the portal's own layout, when it declares one: each declared
 * group in order with the items it names (`overview` opens `/mijn` itself),
 * without icons; then every item the layout does not name, in the groups the
 * site built, so nothing becomes unreachable. Without a layout the groups
 * are handed back as they are.
 *
 * @param {Array<{key: string, title: string, items: Array<object>}>} groups The site's own groups.
 * @param {object} portal The portal's layout.
 * @param {Array<{title: string, titles?: object, items: Array<string>}>|null} portal.layout The portal's groups.
 * @param {(key: string, vars?: object) => string} portal.t The translator.
 * @param {string} [portal.locale] The page language, for a group's `titles`.
 * @param {(route: string) => string} portal.hrefFor A real address for a route.
 * @param {boolean} [portal.onlyDeclared] Whether the declared groups are the whole menu: an item they do not place is left out.
 * @return {Array<{key: string, title: string, items: Array<object>}>}
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 */
export function laidOut(
	groups,
	{ layout, t, hrefFor, locale = '', onlyDeclared = false },
) {
	if (!Array.isArray(layout) || layout.length === 0) {
		return groups
	}
	const byName = itemsByName(groups)
	const placed = new Set()
	const out = []
	layout.forEach((group, index) => {
		const items = declaredItems(group, { byName, placed, t, hrefFor, locale })
		if (items.length > 0) {
			out.push({
				key: `layout:${index}`,
				title: groupTitleIn(group, locale),
				items,
			})
		}
	})
	// A portal that declares its groups as the whole menu (`onlyDeclared`)
	// leaves an item it does not place out, so no app tab stands under the
	// app's own name.
	return onlyDeclared === true ? out : withRestOf(out, { groups, placed })
}

/**
 * A portal group's title in the page language: `titles[locale]`, else
 * `titles` of its language (`en` for `en-GB`), else `title`, the site's own
 * language (resident-menu group titles per language).
 *
 * @param {{title?: string, titles?: object}} group The portal's group.
 * @param {string} [locale] The page language.
 * @return {string} The title.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-group-title-may-name-itself-in-each-language-of-the-site
 */
export function groupTitleIn(group, locale) {
	const titles =
		group?.titles && typeof group.titles === 'object' ? group.titles : {}
	return titleIn(titles, locale) || trimmed(group?.title)
}

/**
 * A value as trimmed text; none is ''.
 *
 * @param {unknown} value The value.
 * @return {string} The text.
 */
function trimmed(value) {
	return String(value ?? '').trim()
}

/**
 * The title in a language, else in its base language, else ''.
 *
 * @param {object} titles The titles per language.
 * @param {string} [locale] The page language.
 * @return {string} The title.
 */
function titleIn(titles, locale) {
	const lang = String(locale || '')
	return trimmed(titles[lang] || titles[lang.split('-')[0]])
}

/**
 * Every item under the name a portal's layout calls it by. A `perRecord`
 * page has one item per row, all under the page's name.
 *
 * @param {Array<{items: Array<object>}>} groups The site's own groups.
 * @return {Map<string, Array<object>>} The items by name.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-place-a-per-record-page-with-all-its-rows
 */
function itemsByName(groups) {
	const byName = new Map()
	for (const item of groups.flatMap((group) => group.items)) {
		const name = NAMES.get(item)
		if (name) {
			byName.set(name, [...(byName.get(name) || []), item])
		}
	}
	return byName
}

/**
 * An item without its icon: the portal's own groups draw none.
 *
 * @param {object} item The item.
 * @return {object} A copy without `icon`.
 */
function plainItem(item) {
	const copy = { ...item }
	delete copy.icon
	return copy
}

/**
 * The items a declared group names, each placed once.
 *
 * @param {{items?: Array<string>}} group The declared group.
 * @param {{byName: Map<string, Array<object>>, placed: Set<object>, t: (key: string, vars?: object) => string, hrefFor: (route: string) => string, locale?: string}} found The items by name, the items placed so far (changed in place), the translator, the address of a route and the page language.
 * @return {Array<object>} The items.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-place-a-per-record-page-with-all-its-rows
 * @spec openspec/changes/mijn-conduction-my-tickets-in-the-menu/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-name-a-placed-item-in-the-menu-only
 */
function declaredItems(group, found) {
	const { t, hrefFor } = found
	const items = []
	for (const name of Array.isArray(group?.items) ? group.items : []) {
		if (name === 'overview') {
			items.push({
				key: '__overview__',
				name: t('Overview'),
				link: ACCOUNT_ROUTE,
				href: hrefFor(ACCOUNT_ROUTE),
			})
			continue
		}
		const link = linkItem(name, found)
		if (link) {
			items.push(link)
			continue
		}
		items.push(...placedItems(name, found))
	}
	return items
}

/**
 * The items a declared name (or renamed item) places that are not placed
 * yet, marked as placed, each under the menu name a renamed item gives.
 *
 * @param {unknown} declared The declared item: a name or `{item, name?, names?}`.
 * @param {{byName: Map<string, Array<object>>, placed: Set<object>, locale?: string}} found The items by name, the items placed so far (changed in place) and the page language.
 * @return {Array<object>} The items.
 * @spec openspec/changes/mijn-conduction-my-tickets-in-the-menu/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-name-a-placed-item-in-the-menu-only
 */
function placedItems(declared, { byName, placed, locale }) {
	const renamed = renamedItem(declared, locale)
	const fresh = (
		byName.get(String(renamed ? renamed.item : declared)) || []
	).filter((item) => !placed.has(item))
	fresh.forEach((item) => placed.add(item))
	const name = renamed?.name || ''
	return fresh.map(plainItem).map((item) => (name ? { ...item, name } : item))
}

/**
 * A layout item that places a section or contributed page under a name of
 * its own in the menu only: `{item, name?, names?}`, where `item` is the
 * name the layout would otherwise use (pipelinq:organisationRequests) and
 * `names` holds the menu name per language. The page heading and the
 * breadcrumb keep their names (residentMenu.labels sets those). Anything
 * else is no renamed item.
 *
 * @param {unknown} declared The declared item.
 * @param {string} [locale] The page language.
 * @return {{item: string, name: string}|null} The item's name and its menu name ('' keeps the item's own), or null.
 * @spec openspec/changes/mijn-conduction-my-tickets-in-the-menu/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-name-a-placed-item-in-the-menu-only
 */
export function renamedItem(declared, locale = '') {
	const item = typeof declared?.item === 'string' ? declared.item.trim() : ''
	if (item === '') {
		return null
	}
	// Spreading leaves {} for absent names, so titleIn can read any value.
	return {
		item,
		name: titleIn({ ...declared.names }, locale) || trimmed(declared.name),
	}
}

/**
 * A layout item that is a plain link instead of a section's name:
 * `{name, names?, link}`, where `link` is an in-site route ("/uittreksels")
 * and `names` holds the name per language. Anything else is no link item.
 *
 * @param {unknown} declared The declared item.
 * @param {{hrefFor: (route: string) => string, locale?: string}} found The address of a route and the page language.
 * @return {object|null} The item, or null.
 * @spec openspec/changes/archive/2026-12-06-resident-menu-link-items/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-place-a-plain-link
 */
export function linkItem(declared, { hrefFor, locale = '' }) {
	const route = linkRouteOf(declared)
	const name = groupTitleIn(
		{ title: declared?.name, titles: declared?.names },
		locale,
	)
	if (route === '' || name === '') {
		return null
	}
	return {
		key: `link:${route}`,
		name,
		link: route,
		href: hrefFor(route),
	}
}

/**
 * The site-local route a declared link item leads to, or ''.
 *
 * @param {object} declared The declared item.
 * @return {string} The route.
 */
function linkRouteOf(declared) {
	if (!declared || typeof declared !== 'object') {
		return ''
	}
	const route = trimmed(declared.link)
	return route.startsWith('/') && !route.startsWith('//') ? route : ''
}

/**
 * The declared groups followed by every item the layout does not name, in
 * the site's own groups. The site's own group under the same heading as a
 * declared one joins it, so one heading never stands twice.
 *
 * @param {Array<object>} out The declared groups (changed in place).
 * @param {{groups: Array<object>, placed: Set<object>}} site The site's own groups and the items already placed.
 * @return {Array<object>} The groups.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-lay-out-the-resident-menu-and-its-cases-page
 */
function withRestOf(out, { groups, placed }) {
	for (const group of groups) {
		const rest = group.items.filter((item) => !placed.has(item))
		if (rest.length === 0) {
			continue
		}
		const same = out.find((candidate) => candidate.title === group.title)
		if (same) {
			same.items.push(...rest.map(plainItem))
		} else {
			out.push({ ...group, items: rest.map(plainItem) })
		}
	}
	return out
}

/**
 * Read the rows of every collection a page lists itself per row of
 * (`perRecord`) or counts (`badge`), and of every cases collection tagged
 * with a theme, scoped to the resident, by `<app>:<collection>`. A
 * collection that cannot be read is left out, and its pages are then listed
 * once, as any page.
 *
 * @param {Array<object>|null} contributions The aggregate's `contributions`.
 * @param {object} api The portal api (`fetchCollection`).
 * @return {Promise<Record<string, Array<object>>>} The rows.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
 */
export async function loadPerRecordRows(contributions, api) {
	const wanted = wantedCollections(contributions)
	// The cases collections tagged with a theme, to count the theme's running cases.
	for (const { key, collection } of themeCaseCollections(contributions)) {
		wanted.set(key, collection)
	}
	return fetchRows(wanted, api)
}

/**
 * The collection of a contribution an id names.
 *
 * @param {object} contribution The contribution.
 * @param {string|undefined} id The collection id.
 * @return {object|undefined} The collection.
 */
function collectionOfId(contribution, id) {
	return (contribution.collections || []).find(
		(candidate) => candidate && id && candidate.id === id,
	)
}

/**
 * The `<app>:<collection>` entries one page lists per row or counts.
 *
 * @param {object} contribution The contribution.
 * @param {object} page The page.
 * @return {Array<[string, object]>} The key and collection pairs.
 */
function pageWanted(contribution, page) {
	const found = []
	// The rows of a `perRecord` collection, and of a `badge` one to count.
	for (const id of [page?.perRecord, page?.badge?.collection]) {
		const collection = collectionOfId(contribution, id)
		if (collection) {
			found.push([`${contribution.app}:${collection.id}`, collection])
		}
	}
	return found
}

/**
 * The collections the contributed pages list per row or count.
 *
 * @param {Array<object>|null} contributions The aggregate's `contributions`.
 * @return {Map<string, object>} The collections by `<app>:<collection>`.
 */
function wantedCollections(contributions) {
	const wanted = new Map()
	for (const contribution of listOf(contributions)) {
		for (const page of contribution?.pages || []) {
			for (const [key, collection] of pageWanted(contribution, page)) {
				wanted.set(key, collection)
			}
		}
	}
	return wanted
}

/**
 * Read the rows of the wanted collections; one that fails is left out.
 *
 * @param {Map<string, object>} wanted The collections.
 * @param {object} api The portal api (`fetchCollection`).
 * @return {Promise<Record<string, Array<object>>>} The rows.
 */
async function fetchRows(wanted, api) {
	const rows = {}
	if (typeof api?.fetchCollection !== 'function') {
		return rows
	}
	await Promise.all(
		[...wanted].map(async ([key, collection]) => {
			try {
				const answer = await api.fetchCollection(collection, {
					orNull: true,
				})
				if (Array.isArray(answer)) {
					rows[key] = answer
				}
			} catch {
				// Listed once, as any page.
			}
		}),
	)
	return rows
}

/**
 * The rows a `perRecord` page is listed for, or null when it declares none
 * or they are not known yet.
 *
 * @param {object} entry A navigation entry of a contributed page.
 * @param {Record<string, Array<object>>} recordRows The known rows.
 * @return {Array<object>|null} The rows.
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
 */
export function perRecordRows(entry, recordRows) {
	const collection = entry.page?.perRecord
	if (typeof collection !== 'string' || collection === '') {
		return null
	}
	const rows = recordRows?.[`${entry.contribution?.app || ''}:${collection}`]
	return Array.isArray(rows) ? rows : null
}

/**
 * The title fields a row's menu item is named by: the `records` (switcher)
 * declaration first, as for its subline, then `record`. A page that
 * declares both names a child "Vera" in the menu and "Vera Hulstkamp" on
 * the page (boards wilgenboom/MijnOverzicht and Detail).
 *
 * @param {object} page The page.
 * @return {Array<string>|undefined} The fields.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-per-record-page-in-a-group-lists-each-row-with-its-subtitle
 */
function titleFieldsOf(page) {
	return page?.records?.titleFields || page?.record?.titleFields
}

/**
 * List a `perRecord` page once per row, each under the row's own group, or,
 * when `grouped`, as items of the page's declared group with each row's name
 * and subtitle.
 *
 * @param {object} target Where the rows go.
 * @param {Array<object>} target.groups The groups so far (changed in place).
 * @param {object} target.entry The page's navigation entry.
 * @param {Array<object>} target.rows The rows.
 * @param {boolean} [target.grouped] Whether the rows are items of the page's declared group.
 * @param {MenuContext} ctx What the items are built from.
 * @return {void}
 * @spec openspec/specs/portal-contribution-contract/spec.md#requirement-a-contributed-page-may-place-itself-in-the-menu-per-record-or-as-home-req-smo-020
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-per-record-page-in-a-group-lists-each-row-with-its-subtitle
 */
function addPerRecordItems(target, ctx) {
	const fields = titleFieldsOf(target.entry.page)
	for (const row of target.rows) {
		const id = rowId(row)
		const title = recordName(row, fields)
		if (id !== '' && title !== '') {
			addRowItem({ ...target, row: { row, id, title } }, ctx)
		}
	}
}

/**
 * A row's id, wherever the envelope keeps it, or ''.
 *
 * @param {object} row The row.
 * @return {string}
 */
function rowId(row) {
	return String(row?.id || row?.uuid || row?.['@self']?.id || '')
}

/**
 * One row's item of a `perRecord` page, under the page's group or the row's
 * own, named after the page so a portal's layout can place it.
 *
 * @param {{groups: Array<object>, entry: object, grouped?: boolean, row: {row: object, id: string, title: string}}} target Where it goes and the row with its id and name.
 * @param {MenuContext} ctx What the items are built from.
 * @return {void}
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portals-layout-may-place-a-per-record-page-with-all-its-rows
 */
function addRowItem(
	{ groups, entry, grouped = false, row: { row, id, title } },
	ctx,
) {
	const app = entry.contribution?.app || ''
	const heading = grouped
		? pageGroupOf(entry)
		: { key: `record:${app}:${entry.page.perRecord}:${id}`, title }
	// A row's item never shows a page's `badge` count.
	const item = itemFor(entry, { ...ctx, recordRows: {}, openTasks: 0 })
	if (grouped) {
		nameAfterRow(item, { row, title, entry })
	}
	const link = `${item.link}/${encodeURIComponent(id)}`
	// One page per row reads the same under each row's heading on purpose;
	// it never makes another item take its app's name.
	const rowItem = {
		...item,
		key: `${entry.key}:${id}`,
		link,
		href: ctx.hrefFor(link),
		perRecord: true,
	}
	groupIn(groups, heading).items.push(
		named(rowItem, `${app}:${entry.page?.id || ''}`),
	)
}

/**
 * Make an item the row's own: its name, and its subtitle as a second line.
 *
 * @param {object} item The item (changed in place).
 * @param {{row: object, title: string, entry: object}} source The row, its name and the page's navigation entry.
 * @return {void}
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-per-record-page-in-a-group-lists-each-row-with-its-subtitle
 */
function nameAfterRow(item, { row, title, entry }) {
	item.name = title
	const subtitleFields =
		entry.page?.records?.subtitleFields || entry.page?.record?.subtitleFields
	const subline = Array.isArray(subtitleFields)
		? subtitleFields
				.map((field) => row?.[field])
				.filter((value) => typeof value === 'string' && value.trim() !== '')
				.join(' · ')
		: ''
	if (subline !== '') {
		item.subline = subline
	}
}

/**
 * A row's name: its title fields, else name, title or given name.
 *
 * @param {object} row The row.
 * @param {Array<string>} [fields] The title fields.
 * @return {string} The name.
 */
function recordName(row, fields) {
	const names =
		Array.isArray(fields) && fields.length > 0
			? fields
			: ['name', 'title', 'givenName']
	return names
		.map((field) => row?.[field])
		.filter((value) => typeof value === 'string' && value.trim() !== '')
		.join(' ')
}

/**
 * The app an entry belongs to: a contributed page's contribution, or for a
 * step-up entry (a page shown locked until the resident signs in more
 * securely) the app its `stepUp` names.
 *
 * @param {object} entry A navigation entry.
 * @return {{app: string, label: string}} The app's id and display name, possibly empty.
 */
function ownerOf(entry) {
	const source = entry.contribution
		? entry.contribution
		: { app: entry.stepUp?.app, label: entry.stepUp?.appLabel }

	return { app: source.app || '', label: source.label || '' }
}

/**
 * The name an app goes by in the menu: its display name, else its id.
 *
 * @param {object} entry A navigation entry of a contributed page.
 * @return {string} The name.
 */
function appNameOf(entry) {
	const owner = ownerOf(entry)
	return owner.label || owner.app
}

/**
 * The group a contributed page sits in. A page that declares `group` shares
 * one heading with every page of that group, from any app; a page without
 * one sits under its app's name, as before.
 *
 * @param {object} entry A navigation entry of a contributed page.
 * @return {{key: string, title: string}} The group's key and heading.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-contributed-page-may-name-the-menu-group-it-belongs-to-req-srm-005
 */
export function pageGroupOf(entry) {
	const declared = entry.page?.group
	if (typeof declared === 'string' && declared.trim() !== '') {
		const title = declared.trim()
		return { key: `group:${title.toLowerCase()}`, title }
	}
	return {
		key: `app:${ownerOf(entry).app}`,
		title: appNameOf(entry),
	}
}

/**
 * The resident menu as one bar menu, for a portal that draws it in the header
 * (`residentMenu.inHeader`, board rijkshuisstijl/PtHeader): each group one
 * entry named by its title. A group of one item is that item under the
 * group's name, with its count (the unread messages beside Berichtenbox); a
 * group of more opens its items as a dropdown and leads to the first.
 *
 * @param {Array<{key: string, title: string, items: Array<object>}>} groups The groups.
 * @param {string} title The menu's accessible name.
 * @return {{title: string, items: Array<object>}|null} The menu, or null without groups.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */
export function residentBarMenu(groups, title) {
	const items = listOf(groups)
		.filter((group) => Array.isArray(group.items) && group.items.length > 0)
		.map(barEntry)
	// An entry whose address holds a sibling's ("/mijn" above "/mijn/inbox")
	// is that sibling's neighbour in the bar, not its section: it marks only
	// its own page.
	for (const entry of items) {
		if (holdsSibling(entry, items)) {
			entry.exact = true
		}
	}
	return items.length > 0 ? { title, items } : null
}

/**
 * The count of an item as bar fields, or none.
 *
 * @param {{badge?: string, badgeLabel?: string}} item The item.
 * @return {object} The fields.
 */
function badgeFields(item) {
	return item.badge ? { badge: item.badge, badgeLabel: item.badgeLabel } : {}
}

/**
 * One item of a group as a dropdown item of the bar.
 *
 * @param {object} item The item.
 * @return {object} The dropdown item.
 */
function barSubItem(item) {
	return {
		key: item.key,
		name: item.name,
		link: item.link,
		href: item.href,
		...badgeFields(item),
	}
}

/**
 * The bar menu with the portal's one-line description under each dropdown
 * item it describes (`residentMenu.descriptions`, board conduction/PtChrome:
 * the Tickets flyout); the menu itself when there are none.
 *
 * @param {{title: string, items: Array<object>}|null} menu The bar menu, from residentBarMenu().
 * @param {{descriptions?: object, locale?: string}|null} describe The descriptions and the page language.
 * @return {{title: string, items: Array<object>}|null} The menu.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */
export function withDescriptions(menu, describe) {
	if (!menu || !descriptionsOf(describe)) {
		return menu
	}
	return {
		...menu,
		items: menu.items.map((entry) => describedEntry(entry, describe)),
	}
}

/**
 * A bar entry whose dropdown items carry their descriptions.
 *
 * @param {object} entry The bar entry.
 * @param {object} describe The descriptions and the page language.
 * @return {object} The entry.
 */
function describedEntry(entry, describe) {
	if (!Array.isArray(entry.items)) {
		return entry
	}
	return {
		...entry,
		items: entry.items.map((item) => describedItem(item, describe)),
	}
}

/**
 * A dropdown item with its description, or itself without one.
 *
 * @param {object} item The dropdown item.
 * @param {object} describe The descriptions and the page language.
 * @return {object} The item.
 */
function describedItem(item, describe) {
	const description = descriptionOf(item, describe)
	return description === '' ? item : { ...item, description }
}

/**
 * The portal's descriptions map, or null when it declares none.
 *
 * @param {{descriptions?: object}|null} describe The descriptions and the page language.
 * @return {object|null} The map.
 */
function descriptionsOf(describe) {
	const descriptions = describe?.descriptions
	return descriptions && typeof descriptions === 'object' ? descriptions : null
}

/**
 * The page language, then the language without its region.
 *
 * @param {string} [locale] The page language.
 * @return {string[]} The two.
 */
function localeChain(locale) {
	const lang = String(locale || '')
	return [lang, lang.split('-')[0]]
}

/**
 * The texts a name carries in the map, or null when it carries none.
 *
 * @param {object} descriptions The map.
 * @param {*} name An item name or route.
 * @return {object|null} The texts per language.
 */
function describedBy(descriptions, name) {
	return typeof name === 'string' && Object.hasOwn(descriptions, name)
		? descriptions[name]
		: null
}

/**
 * The portal's one-line description of a dropdown item in the page language
 * (`residentMenu.descriptions`), by the item's name (`app:page`, a section)
 * or, for a plain link, its route; '' when it names none.
 *
 * @param {{key?: string, link?: string}} item The item.
 * @param {{descriptions?: object, locale?: string}|null} describe The descriptions and the page language.
 * @return {string} The description, or ''.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */
export function descriptionOf(item, describe) {
	const descriptions = descriptionsOf(describe)
	if (!item || !descriptions) {
		return ''
	}
	const langs = localeChain(describe.locale)
	for (const name of [item.key, item.link]) {
		const text = nameIn(describedBy(descriptions, name), langs)
		if (text !== '') {
			return text
		}
	}
	return ''
}

/**
 * The group's title carries the sum of its items' counts (board
 * conduction/PtHeader: Tickets 3), each item keeps its own.
 *
 * @param {Array<object>} items The group's items.
 * @return {object} The fields of the sum, or none.
 */
function groupTotalBadge(items) {
	const counted = items.filter((item) => Number(item.badge) > 0)
	if (counted.length === 0) {
		return {}
	}
	const total = String(counted.reduce((sum, item) => sum + Number(item.badge), 0))
	const label = counted.length === 1 ? counted[0].badgeLabel || total : total
	return { badge: total, badgeLabel: label }
}

/**
 * One group as an entry of the bar.
 *
 * @param {{key: string, title: string, items: Array<object>}} group The group.
 * @return {object} The entry.
 */
function barEntry(group) {
	const entry = entryOf(group)
	if (group.items.length === 1) {
		return { ...entry, ...badgeFields(group.items[0]) }
	}
	return {
		...entry,
		items: group.items.map(barSubItem),
		...groupTotalBadge(group.items),
	}
}

/**
 * The bar menu with the portal's counted line under each dropdown it
 * summarises (`residentMenu.summaries`, board conduction/PtChrome: "3 open,
 * 1 waiting for you"); the menu itself when there are none.
 *
 * @param {{title: string, items: Array<object>}|null} menu The bar menu, from residentBarMenu().
 * @param {{summaries?: object, badges?: object, recordRows?: object, locale?: string}|null} describe The summaries, the portal's counts, the loaded rows and the page language.
 * @return {{title: string, items: Array<object>}|null} The menu.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */
export function withSummaries(menu, describe) {
	if (!menu || !describe?.summaries || typeof describe.summaries !== 'object') {
		return menu
	}
	return {
		...menu,
		items: menu.items.map((entry) => summarisedEntry(entry, describe)),
	}
}

/**
 * A bar entry with the counted line under its dropdown, or itself without one.
 *
 * @param {object} entry The bar entry.
 * @param {object} describe The summaries, counts, rows and page language.
 * @return {object} The entry.
 */
function summarisedEntry(entry, describe) {
	if (!Array.isArray(entry.items)) {
		return entry
	}
	const summary = summaryOf(entry.items, describe)
	if (summary === '') {
		return entry
	}
	const under = summarisedItemUnder(entry.items, describe)
	return under === null
		? { ...entry, summary }
		: withLineUnder(entry, { under, summary })
}

/**
 * A bar entry whose summarised item carries the counted line in place of its
 * description (`placement: "item"`, board conduction/PtChrome: Mijn tickets).
 *
 * @param {object} entry The bar entry.
 * @param {{under: object, summary: string}} line The item the line stands under, and the line.
 * @return {object} The entry.
 * @spec openspec/changes/mijn-conduction-counted-ticket-line/specs/site-resident-menu/spec.md#requirement-a-dropdown-summary-may-stand-under-its-own-item
 */
function withLineUnder(entry, { under, summary }) {
	return {
		...entry,
		items: entry.items.map((item) =>
			item === under ? { ...item, description: summary } : item,
		),
	}
}

/**
 * The item a summary stands under instead of the foot of its dropdown: the
 * summarised item of `summaryOf()` when its summary says `placement: "item"`,
 * else null.
 *
 * @param {Array<object>} items The dropdown's items.
 * @param {{summaries: object}} describe The summaries, counts, rows and page language.
 * @return {object|null} The item, or null.
 * @spec openspec/changes/mijn-conduction-counted-ticket-line/specs/site-resident-menu/spec.md#requirement-a-dropdown-summary-may-stand-under-its-own-item
 */
function summarisedItemUnder(items, describe) {
	const item = items.find((one) => summarisedRows(one?.key, describe).length > 0)
	return item && describe.summaries[item.key]?.placement === 'item' ? item : null
}

/**
 * The counted line under a dropdown (`residentMenu.summaries`, board
 * conduction/PtChrome: "3 open, 1 waiting for you"): the text of the first
 * item the portal summarises that has counted rows, in the page language,
 * with `{count}` the counted rows and each named count the rows its `where`
 * keeps; '' when none applies or nothing is counted.
 *
 * @param {Array<object>} items The group's items.
 * @param {{summaries?: object, badges?: object, recordRows?: object, locale?: string}|null} describe The summaries, the portal's counts, the loaded rows and the page language.
 * @return {string} The line, or ''.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-draw-the-resident-menu-in-the-header-bar
 */
export function summaryOf(items, describe) {
	const summaries = describe?.summaries
	if (!summaries || typeof summaries !== 'object' || !Array.isArray(items)) {
		return ''
	}
	const item = items.find((one) => summarisedRows(one?.key, describe).length > 0)
	return item ? summaryLine(item.key, describe) : ''
}

/**
 * The line of one summarised item that has counted rows.
 *
 * @param {string} key The item's name (`app:page`).
 * @param {{summaries: object, locale?: string}} describe The summaries, counts, rows and page language.
 * @return {string} The line, or '' without a text in the page language.
 */
function summaryLine(key, describe) {
	const { texts, counts } = describe.summaries[key]
	const rows = summarisedRows(key, describe)
	const values = summaryValues(rows, counts)
	const text = summaryWording(
		declaredSummaryText(texts, localeChain(describe.locale)),
		values,
	)
	return text === '' ? '' : filledSummary(text, values)
}

/**
 * The counts a summary line can name: `count` is the counted rows, each named
 * count the rows its `where` keeps.
 *
 * @param {Array<object>} rows The counted rows.
 * @param {Record<string, object>|undefined} counts The named counts, each a `where`.
 * @return {Record<string, number>} The count of each name.
 */
function summaryValues(rows, counts) {
	const values = { count: rows.length }
	for (const [name, where] of Object.entries(counts || {})) {
		values[name] = rowsWhere(rows, where).length
	}
	return values
}

/**
 * A summary's text as declared in the page language (page language, then its
 * base): a plain string, or `{one, other, by}`.
 *
 * @param {object} texts The texts per language.
 * @param {Array<string>} langs The page language and its base.
 * @return {string|object} The declared text, or ''.
 */
function declaredSummaryText(texts, langs) {
	if (!texts || typeof texts !== 'object') {
		return ''
	}
	return texts[langs[0]] || texts[langs[1]] || ''
}

/**
 * The wording of a declared summary text: a plain string as it is, or for
 * `{one, other, by}` `one` when the count named by `by` (default `count`) is
 * 1 and `other` otherwise.
 *
 * @param {string|object} text The declared text.
 * @param {Record<string, number>} values The count of each name.
 * @return {string} The text.
 */
function summaryWording(text, values) {
	if (typeof text !== 'object') {
		return String(text).trim()
	}
	const one = values[text.by || 'count'] === 1
	return String((one ? text.one : text.other) || '').trim()
}

/**
 * The rows a summarised item counts: those of the portal's count beside it
 * (`residentMenu.badges`), as the shell loaded them; none when the item is
 * not summarised or not counted.
 *
 * @param {string|undefined} key The item's name (`app:page`).
 * @param {{summaries: object, badges?: object, recordRows?: object}} describe The summaries, counts and loaded rows.
 * @return {Array<object>} The rows.
 */
function summarisedRows(key, describe) {
	const badge = describe.badges?.[key]
	if (
		typeof key !== 'string'
		|| !Object.hasOwn(describe.summaries, key)
		|| !badge
	) {
		return []
	}
	const entry = { contribution: { app: key.split(':')[0] }, page: { badge } }
	return badgeRows(entry, describe.recordRows) || []
}

/**
 * A summary's text with its counts filled in.
 *
 * @param {string} text The text.
 * @param {Record<string, number>} values The count of each name.
 * @return {string} The line.
 */
function filledSummary(text, values) {
	return text.replace(/\{([A-Za-z]+)\}/g, (whole, name) =>
		Object.hasOwn(values, name) ? String(values[name]) : whole,
	)
}

/**
 * The plain entry of a group: its key, name and address from its first item.
 *
 * @param {object} group The group.
 * @return {{key: string, name: string, link: string, href: string}} The entry.
 */
function entryOf(group) {
	const [first] = group.items
	return {
		key: group.key,
		name: group.title || first.name,
		link: first.link,
		href: first.href,
	}
}

/**
 * Whether another entry's address lies under this entry's address.
 *
 * @param {object} entry The entry.
 * @param {Array<object>} items All entries.
 * @return {boolean}
 */
function holdsSibling(entry, items) {
	return items.some(
		(other) =>
			other !== entry && String(other.link || '').startsWith(`${entry.link}/`),
	)
}

/**
 * The contributions with the counts a portal declares for contributed pages
 * (`residentMenu.badges`): a page the portal names as `app:page` counts the
 * rows of the collection it gives (`collection`, optional `where` and
 * `label`), as a page's own `badge` does. A page that declares its own badge
 * keeps it. Board conduction/PtHeader counts the open tickets beside Tickets
 * without pipelinq declaring a badge.
 *
 * @param {Array<object>|null|undefined} contributions The contributions.
 * @param {Record<string, {collection: string, where?: object, label?: string}>|null|undefined} badges The portal's counts, by item name.
 * @return {Array<object>|null|undefined} The contributions; a counted page is a copy.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-menu-entry-may-show-the-count-of-a-collection
 */
export function withPortalBadges(contributions, badges) {
	if (!badges || typeof badges !== 'object' || !Array.isArray(contributions)) {
		return contributions
	}
	return contributions.map((contribution) => withPageBadges(contribution, badges))
}

/**
 * The count the portal declares for a page, or null.
 *
 * @param {object} badges The portal's counts, by item name.
 * @param {{app: string, page: object}} where The contribution's app and the page.
 * @return {object|null} The count.
 */
function declaredBadge(badges, where) {
	const { app, page } = where
	const key = `${app}:${page?.id}`
	return page && Object.hasOwn(badges, key) ? badges[key] : null
}

/**
 * Whether a declared count names a collection.
 *
 * @param {unknown} badge The declared count.
 * @return {boolean}
 */
function namesCollection(badge) {
	return (
		Boolean(badge)
		&& typeof badge === 'object'
		&& typeof badge.collection === 'string'
		&& badge.collection !== ''
	)
}

/**
 * A page with the declared count, unless it has its own.
 *
 * @param {object} page The page.
 * @param {object|null} badge The declared count.
 * @return {object} The page, or a copy with the count.
 */
function pageWithBadge(page, badge) {
	if (!namesCollection(badge) || page.badge) {
		return page
	}
	return { ...page, badge: { ...badge } }
}

/**
 * A contribution with the portal's counts on its pages; itself when none.
 *
 * @param {object} contribution The contribution.
 * @param {object} badges The portal's counts, by item name.
 * @return {object} The contribution.
 */
function withPageBadges(contribution, badges) {
	if (!contribution || !Array.isArray(contribution.pages)) {
		return contribution
	}
	const pages = contribution.pages.map((page) =>
		pageWithBadge(page, declaredBadge(badges, { app: contribution.app, page })),
	)
	const changed = pages.some((page, at) => page !== contribution.pages[at])
	return changed ? { ...contribution, pages } : contribution
}

/**
 * @param {object} entry A navigation entry.
 * @param {object} labels The portal's names per entry key.
 * @return {object|null} The names of that entry, or null.
 */
function labelsFor(entry, labels) {
	return entry && Object.hasOwn(labels, entry.key) ? labels[entry.key] : null
}

/**
 * @param {object|null} names An entry's names per language.
 * @param {string[]} langs The language, then the language without its region.
 * @return {string} The name in that language, or ''.
 */
function nameIn(names, langs) {
	if (!names || typeof names !== 'object') {
		return ''
	}
	return String(names[langs[0]] || names[langs[1]] || '').trim()
}

/**
 * @param {Array} nav The navigation.
 * @param {object} labels The portal's names per entry key.
 * @return {boolean} True when there is a navigation and names to put on it.
 */
function canName(nav, labels) {
	return Boolean(labels) && typeof labels === 'object' && Array.isArray(nav)
}

/**
 * The navigation with a portal's own names for contributed pages
 * (`residentMenu.labels`): an entry the portal names in the page language,
 * or in that language's base (`en` for `en-GB`), reads that name in the
 * menu, the page heading and the breadcrumb; every other entry keeps the
 * app's. Board zuidwaard/PtInvoices calls shillinq's "Mijn rekeningen"
 * "Facturen".
 *
 * @param {Array<{key: string, label: string}>} nav The navigation entries.
 * @param {Record<string, Record<string, string>>|null|undefined} labels The portal's names, by item name and language.
 * @param {string} [locale] The page language.
 * @return {Array<{key: string, label: string, appLabel?: string}>} The entries; a renamed one is a copy that keeps the app's own label as `appLabel`, so a block heading repeating it stays hidden.
 * @spec openspec/specs/site-resident-menu/spec.md#requirement-a-portal-may-name-a-contributed-page-its-own-way
 */
export function withPortalNames(nav, labels, locale = '') {
	if (!canName(nav, labels)) {
		return nav
	}
	const lang = String(locale || '')
	const base = lang.split('-')[0]
	return nav.map((entry) => {
		const name = nameIn(labelsFor(entry, labels), [lang, base])
		return name === '' ? entry : { ...entry, label: name, appLabel: entry.label }
	})
}
