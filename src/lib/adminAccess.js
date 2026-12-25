/**
 * SPDX-FileCopyrightText: 2026 Conduction B.V. <info@conduction.nl>
 * SPDX-License-Identifier: EUPL-1.2
 *
 * Which pages of portaliq's Nextcloud app the signed-in user may use.
 *
 * The server hands four flags (`DashboardController::page`, `AdminMenuAccess`)
 * and the manifest's menu entries name the flag they need as a `visibleIf`
 * predicate on `access.<flag>`. CnAppNav evaluates those predicates against
 * `manifest.runtime`, so this module puts the flags there, and the router
 * guard below reads the SAME predicates, so a page hidden from the menu is not
 * reachable by typing its address either. The server still refuses every
 * write the user may not make; the menu only stops offering it.
 *
 * @spec openspec/specs/admin-ui/spec.md#requirement-the-app-menu-must-show-a-user-only-the-pages-their-role-may-use
 */

/** The flags the server hands, in a fixed order. */
export const ACCESS_FLAGS = ['admin', 'pages', 'accounts', 'accessRequests']

/** The prefix a menu predicate uses to name a flag. */
const PREFIX = 'access.'

/**
 * The flags as booleans: anything but `true` is false, and a missing answer
 * gives no administration at all.
 *
 * @param {unknown} raw What the server handed, or null.
 * @return {{admin: boolean, pages: boolean, accounts: boolean, accessRequests: boolean}}
 * @spec openspec/specs/admin-ui/spec.md#requirement-the-app-menu-must-show-a-user-only-the-pages-their-role-may-use
 */
export function normaliseAccess(raw) {
	const source = raw && typeof raw === 'object' ? raw : {}
	return Object.fromEntries(
		ACCESS_FLAGS.map((flag) => [flag, source[flag] === true]),
	)
}

/**
 * The manifest with the flags in `runtime.access`, where CnAppNav's
 * `visibleIf` predicates read them. The bundled manifest is not changed.
 *
 * @param {object} manifest The bundled manifest.
 * @param {object} access The normalised flags.
 * @return {object} A manifest carrying the flags.
 * @spec openspec/specs/admin-ui/spec.md#requirement-the-app-menu-must-show-a-user-only-the-pages-their-role-may-use
 */
export function withAccess(manifest, access) {
	return {
		...manifest,
		pages: scopedPortalList(manifest.pages, access),
		runtime: { ...(manifest.runtime || {}), access: { ...access } },
	}
}

/** The Portals admin list page, and the endpoint that lists a non-administrator's portals. */
export const PORTAL_LIST_PAGE = 'Portals'
export const ADMINISTRABLE_PORTALS_URL = '/apps/portaliq/api/portal-admin/portals'

/** The Portals list's `New portal` action: provisioning is for instance administrators. */
export const NEW_PORTAL_ACTION = 'new-portal'

/**
 * One list of the page's config without the new-portal action, or nothing
 * when the config holds no such list.
 *
 * @param {object} config The page's config.
 * @param {string} key The list's key.
 * @param {(action: object) => boolean} keep Keeps an action that is not the new-portal one.
 * @return {object} `{[key]: filtered}` or `{}`.
 */
function withoutNewPortal(config, key, keep) {
	return Array.isArray(config[key]) ? { [key]: config[key].filter(keep) } : {}
}

/**
 * The Portals list's config reading the administrable portals.
 *
 * @param {object} config The page's config.
 * @param {(action: object) => boolean} keep Keeps an action that is not the new-portal one.
 * @return {object} The narrowed config.
 */
function administrableConfig(config, keep) {
	return {
		...config,
		...withoutNewPortal(config, 'headerButtons', keep),
		...withoutNewPortal(config, 'headerActions', keep),
		entitySource: 'endpoint',
		sourceConfig: {
			url: ADMINISTRABLE_PORTALS_URL,
			rowsPath: 'results',
			totalPath: 'total',
			searchParam: '_search',
		},
		rowRoute: config.rowRoute || 'PortalDetail',
	}
}

/**
 * The pages with the Portals admin list narrowed for a user who is not an
 * instance administrator: that list reads its rows from portaliq's endpoint,
 * which keeps only the portals the user may administer
 * (`PortalAdminScope::mayAdminister`), and offers no `New portal`, which only
 * an instance administrator may use (PortalProvisionController). An instance administrator keeps the
 * list as declared, reading every portal from OpenRegister. Only this list
 * narrows; the portal schema's read rule and other staff screens stay as
 * they are (decision of 28 Nov 2026, option a).
 *
 * @param {Array<object>|undefined} pages The manifest's pages.
 * @param {object} access The normalised flags.
 * @return {Array<object>|undefined} The pages, the Portals page replaced for a non-administrator.
 * @spec openspec/changes/archive/2026-11-29-operate-portals-per-organisation/tasks.md#t12
 */
export function scopedPortalList(pages, access) {
	if (!Array.isArray(pages) || (access && access.admin === true)) {
		return pages
	}
	const notNewPortal = (action) =>
		action?.id !== NEW_PORTAL_ACTION && action?.action !== NEW_PORTAL_ACTION
	return pages.map((page) => {
		if (!page || page.id !== PORTAL_LIST_PAGE || page.type !== 'index') {
			return page
		}
		return {
			...page,
			config: administrableConfig(page.config || {}, notNewPortal),
		}
	})
}

/**
 * Whether a menu entry's access predicates pass. Only `access.<flag>` keys
 * are read here; every other `visibleIf` key is CnAppNav's to evaluate.
 *
 * @param {object} item A menu entry.
 * @param {object} access The normalised flags.
 * @return {boolean} True when every access predicate passes.
 * @spec openspec/specs/admin-ui/spec.md#requirement-the-app-menu-must-show-a-user-only-the-pages-their-role-may-use
 */
export function entryAllowed(item, access) {
	const condition = item && item.visibleIf
	if (!condition || typeof condition !== 'object') {
		return true
	}
	return Object.entries(condition)
		.filter(([key]) => key.startsWith(PREFIX))
		.every(([key, expected]) => access[key.slice(PREFIX.length)] === expected)
}

/**
 * Whether the user may open the page a route names: the menu entry that
 * leads to it must pass. A page no menu entry leads to (a detail page, a
 * wizard) is left to the server.
 *
 * @param {object} manifest The manifest.
 * @param {string} routeName The route name (a manifest page id).
 * @param {object} access The normalised flags.
 * @return {boolean} True when the page may open.
 * @spec openspec/specs/admin-ui/spec.md#requirement-the-app-menu-must-show-a-user-only-the-pages-their-role-may-use
 */
export function routeAllowed(manifest, routeName, access) {
	const entries = (manifest.menu || []).filter((item) => item.route === routeName)
	return entries.length === 0 || entries.some((item) => entryAllowed(item, access))
}
